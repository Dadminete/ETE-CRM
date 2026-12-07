import { Head, router, useForm } from '@inertiajs/react';
import { Layers3, Pencil, Plus, ToggleLeft } from 'lucide-react';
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

type CategoryRow = {
    id: string;
    nombre: string;
    descripcion: string | null;
    icono: string | null;
    color: string | null;
    activo: boolean;
    orden: number;
    services_count: number;
    plans_count: number;
};

type CategoryFormData = {
    nombre: string;
    descripcion: string;
    icono: string;
    color: string;
    activo: boolean;
    orden: string;
};

type Props = {
    categories: CatalogPaginationData & { data: CategoryRow[] };
    canManage: boolean;
};

export default function CategoriesIndex({ categories, canManage }: Props) {
    const [editing, setEditing] = useState<CategoryRow | null>(null);
    const form = useForm<CategoryFormData>({
        nombre: '',
        descripcion: '',
        icono: '',
        color: '',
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
            form.patch(`/services/categories/${editing.id}`, options);
        } else {
            form.post('/services/categories', options);
        }
    }

    function edit(category: CategoryRow) {
        setEditing(category);
        form.clearErrors();
        form.setData({
            nombre: category.nombre,
            descripcion: category.descripcion ?? '',
            icono: category.icono ?? '',
            color: category.color ?? '',
            activo: category.activo,
            orden: String(category.orden),
        });
    }

    function cancelEdit() {
        setEditing(null);
        form.reset();
        form.clearErrors();
    }

    return (
        <>
            <Head title="Categorías de servicios" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex items-center gap-3">
                    <Layers3 className="size-6 text-primary" />
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Categorías
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Organiza los servicios y planes del catálogo.
                        </p>
                    </div>
                </header>

                <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                    <Card className="min-w-0">
                        <CardHeader>
                            <CardTitle>Listado de categorías</CardTitle>
                            <CardDescription>
                                {categories.total}{' '}
                                {categories.total === 1
                                    ? 'categoría registrada'
                                    : 'categorías registradas'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[640px] text-left text-sm">
                                    <thead>
                                        <tr className="border-b text-xs text-muted-foreground">
                                            <th className="pr-4 pb-3 font-medium">
                                                Categoría
                                            </th>
                                            <th className="pr-4 pb-3 font-medium">
                                                Servicios / planes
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
                                        {categories.data.map((category) => (
                                            <tr
                                                key={category.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="py-4 pr-4">
                                                    <div className="font-medium">
                                                        {category.nombre}
                                                    </div>
                                                    {category.descripcion && (
                                                        <div className="mt-1 max-w-xs truncate text-xs text-muted-foreground">
                                                            {
                                                                category.descripcion
                                                            }
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="py-4 pr-4 text-muted-foreground">
                                                    {category.services_count} /{' '}
                                                    {category.plans_count}
                                                </td>
                                                <td className="py-4 pr-4">
                                                    <Badge
                                                        variant={
                                                            category.activo
                                                                ? 'secondary'
                                                                : 'outline'
                                                        }
                                                    >
                                                        {category.activo
                                                            ? 'Activa'
                                                            : 'Inactiva'}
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
                                                                    edit(
                                                                        category,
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
                                                                        `/services/categories/${category.id}/status`,
                                                                        {},
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                <ToggleLeft />
                                                                {category.activo
                                                                    ? 'Desactivar'
                                                                    : 'Activar'}
                                                            </Button>
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                        {categories.data.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={canManage ? 4 : 3}
                                                    className="py-10 text-center text-muted-foreground"
                                                >
                                                    Aún no hay categorías
                                                    registradas.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                            <CatalogPagination
                                pagination={categories}
                                itemLabel="categorías"
                            />
                        </CardContent>
                    </Card>

                    {canManage && (
                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    {editing
                                        ? 'Editar categoría'
                                        : 'Nueva categoría'}
                                </CardTitle>
                                <CardDescription>
                                    Define el nombre, la presentación y el orden
                                    del catálogo.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form className="grid gap-4" onSubmit={submit}>
                                    <div className="grid gap-2">
                                        <Label htmlFor="category-name">
                                            Nombre
                                        </Label>
                                        <Input
                                            id="category-name"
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
                                        <Label htmlFor="category-description">
                                            Descripción
                                        </Label>
                                        <textarea
                                            id="category-description"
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
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="category-icon">
                                                Icono
                                            </Label>
                                            <Input
                                                id="category-icon"
                                                value={form.data.icono}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'icono',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={form.errors.icono}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="category-color">
                                                Color
                                            </Label>
                                            <Input
                                                id="category-color"
                                                placeholder="#2563eb"
                                                value={form.data.color}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'color',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={form.errors.color}
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="category-order">
                                            Orden
                                        </Label>
                                        <Input
                                            id="category-order"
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
                                        Categoría activa
                                    </label>
                                    <InputError message={form.errors.activo} />
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="submit"
                                            disabled={form.processing}
                                        >
                                            <Plus />
                                            {form.processing
                                                ? 'Guardando…'
                                                : editing
                                                  ? 'Guardar cambios'
                                                  : 'Crear categoría'}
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
