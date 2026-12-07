import { Head, router, useForm } from '@inertiajs/react';
import { Gauge, Pencil, Plus, ToggleLeft } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    CatalogPagination,
    type CatalogPaginationData,
} from '@/components/catalog-pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type CategoryOption = {
    id: string;
    nombre: string;
};

type PlanRow = {
    id: number;
    nombre: string;
    descripcion: string | null;
    categoria_id: string;
    categoria: string | null;
    precio: string;
    moneda: string;
    subida_kbps: number;
    bajada_mbps: number;
    detalles: string[];
    activo: boolean;
    orden: number;
};

type PlanFormData = {
    nombre: string;
    descripcion: string;
    categoria_id: string;
    precio: string;
    moneda: string;
    subida_kbps: string;
    bajada_mbps: string;
    detalles: string[];
    activo: boolean;
    orden: string;
};

type Props = {
    plans: CatalogPaginationData & { data: PlanRow[] };
    categories: CategoryOption[];
    canManage: boolean;
};

function splitLines(value: string): string[] {
    return value
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);
}

export default function PlansIndex({ plans, categories, canManage }: Props) {
    const [editing, setEditing] = useState<PlanRow | null>(null);
    const form = useForm<PlanFormData>({
        nombre: '',
        descripcion: '',
        categoria_id: '',
        precio: '',
        moneda: 'DOP',
        subida_kbps: '0',
        bajada_mbps: '0',
        detalles: [],
        activo: true,
        orden: '0',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setEditing(null);
            },
        };

        if (editing) {
            form.patch(`/services/plans/${editing.id}`, options);
        } else {
            form.post('/services/plans', options);
        }
    }

    function edit(plan: PlanRow) {
        setEditing(plan);
        form.clearErrors();
        form.setData({
            nombre: plan.nombre,
            descripcion: plan.descripcion ?? '',
            categoria_id: plan.categoria_id,
            precio: plan.precio,
            moneda: plan.moneda,
            subida_kbps: String(plan.subida_kbps),
            bajada_mbps: String(plan.bajada_mbps),
            detalles: plan.detalles ?? [],
            activo: plan.activo,
            orden: String(plan.orden),
        });
    }

    function cancelEdit() {
        setEditing(null);
        form.reset();
        form.clearErrors();
    }

    return (
        <>
            <Head title="Planes" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex items-center gap-3">
                    <Gauge className="size-6 text-primary" />
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Planes
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Administra precios, velocidades y características de
                            cada plan.
                        </p>
                    </div>
                </header>

                <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
                    <Card className="min-w-0">
                        <CardHeader>
                            <CardTitle>Listado de planes</CardTitle>
                            <CardDescription>
                                {plans.total}{' '}
                                {plans.total === 1
                                    ? 'plan registrado'
                                    : 'planes registrados'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[700px] text-left text-sm">
                                    <thead>
                                        <tr className="border-b text-xs text-muted-foreground">
                                            <th className="pr-4 pb-3 font-medium">
                                                Plan
                                            </th>
                                            <th className="pr-4 pb-3 font-medium">
                                                Categoría
                                            </th>
                                            <th className="pr-4 pb-3 font-medium">
                                                Velocidad
                                            </th>
                                            <th className="pr-4 pb-3 font-medium">
                                                Precio
                                            </th>
                                            <th className="pr-4 pb-3 font-medium">
                                                Estado
                                            </th>
                                            {canManage && (
                                                <th className="pb-3 font-medium">
                                                    Acciones
                                                </th>
                                            )}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {plans.data.map((plan) => (
                                            <tr
                                                key={plan.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="py-4 pr-4">
                                                    <div className="font-medium">
                                                        {plan.nombre}
                                                    </div>
                                                    {plan.descripcion && (
                                                        <div className="mt-1 max-w-xs truncate text-xs text-muted-foreground">
                                                            {plan.descripcion}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="py-4 pr-4 text-muted-foreground">
                                                    {plan.categoria ?? '—'}
                                                </td>
                                                <td className="py-4 pr-4 text-muted-foreground">
                                                    ↓ {plan.bajada_mbps} Mbps /
                                                    ↑ {plan.subida_kbps} Kbps
                                                </td>
                                                <td className="py-4 pr-4">
                                                    {plan.moneda} {plan.precio}
                                                </td>
                                                <td className="py-4 pr-4">
                                                    <Badge
                                                        variant={
                                                            plan.activo
                                                                ? 'secondary'
                                                                : 'outline'
                                                        }
                                                    >
                                                        {plan.activo
                                                            ? 'Activo'
                                                            : 'Inactivo'}
                                                    </Badge>
                                                </td>
                                                {canManage && (
                                                    <td className="py-4">
                                                        <div className="flex flex-wrap gap-2">
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    edit(plan)
                                                                }
                                                            >
                                                                <Pencil />{' '}
                                                                Editar
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="ghost"
                                                                onClick={() =>
                                                                    router.patch(
                                                                        `/services/plans/${plan.id}/status`,
                                                                        {},
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                <ToggleLeft />
                                                                {plan.activo
                                                                    ? 'Desactivar'
                                                                    : 'Activar'}
                                                            </Button>
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                        {plans.data.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={canManage ? 6 : 5}
                                                    className="py-10 text-center text-muted-foreground"
                                                >
                                                    Aún no hay planes
                                                    registrados.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                            <CatalogPagination
                                pagination={plans}
                                itemLabel="planes"
                            />
                        </CardContent>
                    </Card>

                    {canManage && (
                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    {editing ? 'Editar plan' : 'Nuevo plan'}
                                </CardTitle>
                                <CardDescription>
                                    Completa los datos comerciales y de
                                    velocidad del plan.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form className="grid gap-4" onSubmit={submit}>
                                    <div className="grid gap-2">
                                        <Label htmlFor="plan-name">
                                            Nombre
                                        </Label>
                                        <Input
                                            id="plan-name"
                                            value={form.data.nombre}
                                            onChange={(event) =>
                                                form.setData(
                                                    'nombre',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={form.errors.nombre}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="plan-category">
                                            Categoría
                                        </Label>
                                        <Select
                                            value={form.data.categoria_id}
                                            onValueChange={(value) =>
                                                form.setData(
                                                    'categoria_id',
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger id="plan-category">
                                                <SelectValue placeholder="Selecciona una categoría" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {categories.map((category) => (
                                                    <SelectItem
                                                        key={category.id}
                                                        value={category.id}
                                                    >
                                                        {category.nombre}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={form.errors.categoria_id}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="plan-description">
                                            Descripción
                                        </Label>
                                        <textarea
                                            id="plan-description"
                                            className="min-h-20 rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            value={form.data.descripcion}
                                            onChange={(event) =>
                                                form.setData(
                                                    'descripcion',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={form.errors.descripcion}
                                        />
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_100px]">
                                        <div className="grid gap-2">
                                            <Label htmlFor="plan-price">
                                                Precio
                                            </Label>
                                            <Input
                                                id="plan-price"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={form.data.precio}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'precio',
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                            />
                                            <InputError
                                                message={form.errors.precio}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="plan-currency">
                                                Moneda
                                            </Label>
                                            <Input
                                                id="plan-currency"
                                                maxLength={3}
                                                value={form.data.moneda}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'moneda',
                                                        event.target.value.toUpperCase(),
                                                    )
                                                }
                                                required
                                            />
                                            <InputError
                                                message={form.errors.moneda}
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="plan-download">
                                                Descarga (Mbps)
                                            </Label>
                                            <Input
                                                id="plan-download"
                                                type="number"
                                                min="0"
                                                value={form.data.bajada_mbps}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'bajada_mbps',
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                            />
                                            <InputError
                                                message={
                                                    form.errors.bajada_mbps
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="plan-upload">
                                                Subida (Kbps)
                                            </Label>
                                            <Input
                                                id="plan-upload"
                                                type="number"
                                                min="0"
                                                value={form.data.subida_kbps}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'subida_kbps',
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                            />
                                            <InputError
                                                message={
                                                    form.errors.subida_kbps
                                                }
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="plan-details">
                                            Detalles (uno por línea)
                                        </Label>
                                        <textarea
                                            id="plan-details"
                                            className="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            value={form.data.detalles.join(
                                                '\n',
                                            )}
                                            onChange={(event) =>
                                                form.setData(
                                                    'detalles',
                                                    splitLines(
                                                        event.target.value,
                                                    ),
                                                )
                                            }
                                        />
                                        <InputError
                                            message={form.errors.detalles}
                                        />
                                        <InputError
                                            message={form.errors['detalles.0']}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="plan-order">
                                            Orden
                                        </Label>
                                        <Input
                                            id="plan-order"
                                            type="number"
                                            min="0"
                                            value={form.data.orden}
                                            onChange={(event) =>
                                                form.setData(
                                                    'orden',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={form.errors.orden}
                                        />
                                    </div>
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={form.data.activo}
                                            onCheckedChange={(checked) =>
                                                form.setData(
                                                    'activo',
                                                    checked === true,
                                                )
                                            }
                                        />
                                        Plan activo
                                    </label>
                                    <InputError message={form.errors.activo} />
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="submit"
                                            disabled={
                                                form.processing ||
                                                categories.length === 0
                                            }
                                        >
                                            <Plus />
                                            {form.processing
                                                ? 'Guardando…'
                                                : editing
                                                  ? 'Guardar cambios'
                                                  : 'Crear plan'}
                                        </Button>
                                        {editing && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={cancelEdit}
                                            >
                                                Cancelar
                                            </Button>
                                        )}
                                        {categories.length === 0 && (
                                            <p className="text-xs text-muted-foreground">
                                                Crea una categoría antes de
                                                registrar planes.
                                            </p>
                                        )}
                                    </div>
                                </form>
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </>
    );
}
