import { Head, router, useForm } from '@inertiajs/react';
import { PackageCheck, Pencil, Plus, ToggleLeft } from 'lucide-react';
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

type ServiceRow = {
    id: string;
    nombre: string;
    descripcion: string | null;
    descripcion_corta: string | null;
    categoria_id: string;
    categoria: string | null;
    tipo: string;
    es_recurrente: boolean;
    requiere_plan: boolean;
    precio_base: string | null;
    moneda: string;
    unidad_tiempo: string | null;
    imagen: string | null;
    caracteristicas: string[];
    activo: boolean;
    destacado: boolean;
    orden: number;
};

type ServiceFormData = {
    nombre: string;
    descripcion: string;
    descripcion_corta: string;
    categoria_id: string;
    tipo: string;
    es_recurrente: boolean;
    requiere_plan: boolean;
    precio_base: string;
    moneda: string;
    unidad_tiempo: string;
    imagen: string;
    caracteristicas: string[];
    activo: boolean;
    destacado: boolean;
    orden: string;
};

type Props = {
    services: CatalogPaginationData & { data: ServiceRow[] };
    categories: CategoryOption[];
    canManage: boolean;
};

function splitLines(value: string): string[] {
    return value
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);
}

export default function ServicesIndex({
    services,
    categories,
    canManage,
}: Props) {
    const [editing, setEditing] = useState<ServiceRow | null>(null);
    const form = useForm<ServiceFormData>({
        nombre: '',
        descripcion: '',
        descripcion_corta: '',
        categoria_id: '',
        tipo: '',
        es_recurrente: false,
        requiere_plan: false,
        precio_base: '',
        moneda: 'DOP',
        unidad_tiempo: '',
        imagen: '',
        caracteristicas: [],
        activo: true,
        destacado: false,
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
            form.patch(`/services/${editing.id}`, options);
        } else {
            form.post('/services', options);
        }
    }

    function edit(service: ServiceRow) {
        setEditing(service);
        form.clearErrors();
        form.setData({
            nombre: service.nombre,
            descripcion: service.descripcion ?? '',
            descripcion_corta: service.descripcion_corta ?? '',
            categoria_id: service.categoria_id,
            tipo: service.tipo,
            es_recurrente: service.es_recurrente,
            requiere_plan: service.requiere_plan,
            precio_base: service.precio_base ?? '',
            moneda: service.moneda,
            unidad_tiempo: service.unidad_tiempo ?? '',
            imagen: service.imagen ?? '',
            caracteristicas: service.caracteristicas ?? [],
            activo: service.activo,
            destacado: service.destacado,
            orden: String(service.orden),
        });
    }

    function cancelEdit() {
        setEditing(null);
        form.reset();
        form.clearErrors();
    }

    return (
        <>
            <Head title="Servicios" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex items-center gap-3">
                    <PackageCheck className="size-6 text-primary" />
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Servicios
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Administra el catálogo de servicios y sus
                            condiciones.
                        </p>
                    </div>
                </header>

                <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_440px]">
                    <Card className="min-w-0">
                        <CardHeader>
                            <CardTitle>Listado de servicios</CardTitle>
                            <CardDescription>
                                {services.total}{' '}
                                {services.total === 1
                                    ? 'servicio registrado'
                                    : 'servicios registrados'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[700px] text-left text-sm">
                                    <thead>
                                        <tr className="border-b text-xs text-muted-foreground">
                                            <th className="pr-4 pb-3 font-medium">
                                                Servicio
                                            </th>
                                            <th className="pr-4 pb-3 font-medium">
                                                Categoría / tipo
                                            </th>
                                            <th className="pr-4 pb-3 font-medium">
                                                Precio base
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
                                        {services.data.map((service) => (
                                            <tr
                                                key={service.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="py-4 pr-4">
                                                    <div className="font-medium">
                                                        {service.nombre}
                                                    </div>
                                                    {service.descripcion_corta && (
                                                        <div className="mt-1 max-w-xs truncate text-xs text-muted-foreground">
                                                            {
                                                                service.descripcion_corta
                                                            }
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="py-4 pr-4">
                                                    <div>
                                                        {service.categoria ??
                                                            '—'}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {service.tipo}
                                                    </div>
                                                </td>
                                                <td className="py-4 pr-4 text-muted-foreground">
                                                    {service.precio_base ===
                                                    null
                                                        ? '—'
                                                        : `${service.moneda} ${service.precio_base}`}
                                                </td>
                                                <td className="py-4 pr-4">
                                                    <div className="flex flex-wrap gap-1">
                                                        <Badge
                                                            variant={
                                                                service.activo
                                                                    ? 'secondary'
                                                                    : 'outline'
                                                            }
                                                        >
                                                            {service.activo
                                                                ? 'Activo'
                                                                : 'Inactivo'}
                                                        </Badge>
                                                        {service.destacado && (
                                                            <Badge variant="outline">
                                                                Destacado
                                                            </Badge>
                                                        )}
                                                    </div>
                                                </td>
                                                {canManage && (
                                                    <td className="py-4">
                                                        <div className="flex flex-wrap gap-2">
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    edit(
                                                                        service,
                                                                    )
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
                                                                        `/services/${service.id}/status`,
                                                                        {},
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                <ToggleLeft />
                                                                {service.activo
                                                                    ? 'Desactivar'
                                                                    : 'Activar'}
                                                            </Button>
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                        {services.data.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={canManage ? 5 : 4}
                                                    className="py-10 text-center text-muted-foreground"
                                                >
                                                    Aún no hay servicios
                                                    registrados.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                            <CatalogPagination
                                pagination={services}
                                itemLabel="servicios"
                            />
                        </CardContent>
                    </Card>

                    {canManage && (
                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    {editing
                                        ? 'Editar servicio'
                                        : 'Nuevo servicio'}
                                </CardTitle>
                                <CardDescription>
                                    Configura la categoría, el tipo, el precio y
                                    las características.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form className="grid gap-4" onSubmit={submit}>
                                    <div className="grid gap-2">
                                        <Label htmlFor="service-name">
                                            Nombre
                                        </Label>
                                        <Input
                                            id="service-name"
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
                                        <Label htmlFor="service-category">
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
                                            <SelectTrigger id="service-category">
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
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="service-type">
                                                Tipo
                                            </Label>
                                            <Input
                                                id="service-type"
                                                placeholder="internet"
                                                value={form.data.tipo}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'tipo',
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                            />
                                            <InputError
                                                message={form.errors.tipo}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="service-time-unit">
                                                Unidad de tiempo
                                            </Label>
                                            <Input
                                                id="service-time-unit"
                                                placeholder="mes"
                                                value={form.data.unidad_tiempo}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'unidad_tiempo',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={
                                                    form.errors.unidad_tiempo
                                                }
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="service-short-description">
                                            Descripción corta
                                        </Label>
                                        <Input
                                            id="service-short-description"
                                            value={form.data.descripcion_corta}
                                            onChange={(event) =>
                                                form.setData(
                                                    'descripcion_corta',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                form.errors.descripcion_corta
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="service-description">
                                            Descripción
                                        </Label>
                                        <textarea
                                            id="service-description"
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
                                            <Label htmlFor="service-base-price">
                                                Precio base
                                            </Label>
                                            <Input
                                                id="service-base-price"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={form.data.precio_base}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'precio_base',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={
                                                    form.errors.precio_base
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="service-currency">
                                                Moneda
                                            </Label>
                                            <Input
                                                id="service-currency"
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
                                    <div className="grid gap-2">
                                        <Label htmlFor="service-image">
                                            Imagen (URL o ruta)
                                        </Label>
                                        <Input
                                            id="service-image"
                                            value={form.data.imagen}
                                            onChange={(event) =>
                                                form.setData(
                                                    'imagen',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={form.errors.imagen}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="service-features">
                                            Características (una por línea)
                                        </Label>
                                        <textarea
                                            id="service-features"
                                            className="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            value={form.data.caracteristicas.join(
                                                '\n',
                                            )}
                                            onChange={(event) =>
                                                form.setData(
                                                    'caracteristicas',
                                                    splitLines(
                                                        event.target.value,
                                                    ),
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                form.errors.caracteristicas
                                            }
                                        />
                                        <InputError
                                            message={
                                                form.errors['caracteristicas.0']
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <label className="flex items-center gap-2 text-sm">
                                            <Checkbox
                                                checked={
                                                    form.data.es_recurrente
                                                }
                                                onCheckedChange={(checked) =>
                                                    form.setData(
                                                        'es_recurrente',
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            Recurrente
                                        </label>
                                        <label className="flex items-center gap-2 text-sm">
                                            <Checkbox
                                                checked={
                                                    form.data.requiere_plan
                                                }
                                                onCheckedChange={(checked) =>
                                                    form.setData(
                                                        'requiere_plan',
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            Requiere plan
                                        </label>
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
                                            Servicio activo
                                        </label>
                                        <label className="flex items-center gap-2 text-sm">
                                            <Checkbox
                                                checked={form.data.destacado}
                                                onCheckedChange={(checked) =>
                                                    form.setData(
                                                        'destacado',
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            Destacado
                                        </label>
                                    </div>
                                    <InputError
                                        message={form.errors.es_recurrente}
                                    />
                                    <InputError
                                        message={form.errors.requiere_plan}
                                    />
                                    <InputError message={form.errors.activo} />
                                    <InputError
                                        message={form.errors.destacado}
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="service-order">
                                            Orden
                                        </Label>
                                        <Input
                                            id="service-order"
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
                                                  : 'Crear servicio'}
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
                                                registrar servicios.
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
