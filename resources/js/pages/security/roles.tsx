import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowRight, LockKeyhole, Plus, ShieldCheck, UsersRound } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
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
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type Permission = {
    id: number;
    name: string;
    label: string;
    module: string;
};

type PermissionGroup = {
    module: string;
    label: string;
    permissions: Permission[];
};

type Role = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_system: boolean;
    is_active: boolean;
    users_count: number;
    permission_ids: number[];
    permissions: Permission[];
};

type Props = {
    roles: Role[];
    permissionGroups: PermissionGroup[];
};

export default function RolesPage({ roles, permissionGroups }: Props) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [selectedRole, setSelectedRole] = useState<Role | null>(null);
    const form = useForm({
        name: '',
        description: '',
        permission_ids: [] as number[],
    });

    function openCreateDialog() {
        setSelectedRole(null);
        form.reset();
        form.clearErrors();
        setDialogOpen(true);
    }

    function openEditDialog(role: Role) {
        setSelectedRole(role);
        form.setData({
            name: role.name,
            description: role.description ?? '',
            permission_ids: role.permission_ids,
        });
        form.clearErrors();
        setDialogOpen(true);
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (selectedRole) {
            form.patch(`/security/roles/${selectedRole.id}`, {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            });

            return;
        }

        form.post('/security/roles', {
            preserveScroll: true,
            onSuccess: () => {
                setDialogOpen(false);
                form.reset();
            },
        });
    }

    function togglePermission(permissionId: number, checked: boolean) {
        form.setData(
            'permission_ids',
            checked
                ? [...form.data.permission_ids, permissionId]
                : form.data.permission_ids.filter((id) => id !== permissionId),
        );
    }

    function toggleRole(role: Role) {
        if (
            role.is_active &&
            !window.confirm(
                `¿Desactivar "${role.name}"? Sus usuarios perderán los permisos asignados.`,
            )
        ) {
            return;
        }

        router.patch(
            `/security/roles/${role.id}/status`,
            { is_active: !role.is_active },
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Roles de acceso" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div className="mb-2 flex items-center gap-2 text-sm text-muted-foreground">
                            <ShieldCheck className="size-4" />
                            Seguridad del CRM
                        </div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Roles de acceso
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Define qué puede consultar o administrar cada tipo de usuario.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href="/security/permissions">
                                <LockKeyhole className="size-4" />
                                Catálogo de permisos
                            </Link>
                        </Button>
                        <Button onClick={openCreateDialog}>
                            <Plus className="size-4" />
                            Crear rol
                        </Button>
                    </div>
                </header>

                <div className="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                    {roles.map((role) => (
                        <Card key={role.id} className="flex flex-col">
                            <CardHeader>
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <CardTitle>{role.name}</CardTitle>
                                        <CardDescription className="mt-1">
                                            {role.slug}
                                        </CardDescription>
                                    </div>
                                    <Badge
                                        variant={
                                            role.is_active ? 'secondary' : 'outline'
                                        }
                                    >
                                        {role.is_active ? 'Activo' : 'Inactivo'}
                                    </Badge>
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {role.description ?? 'Sin descripción.'}
                                </p>
                            </CardHeader>
                            <CardContent className="flex flex-1 flex-col gap-4">
                                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <UsersRound className="size-4" />
                                    {role.users_count}{' '}
                                    {role.users_count === 1
                                        ? 'usuario asignado'
                                        : 'usuarios asignados'}
                                    {role.is_system && (
                                        <Badge variant="outline">Sistema</Badge>
                                    )}
                                </div>

                                <div className="flex flex-wrap gap-1.5">
                                    {role.permissions.length > 0 ? (
                                        role.permissions.map((permission) => (
                                            <Badge
                                                key={permission.id}
                                                variant="outline"
                                                className="font-normal"
                                            >
                                                {permission.label}
                                            </Badge>
                                        ))
                                    ) : (
                                        <p className="text-sm text-muted-foreground">
                                            No tiene permisos asignados.
                                        </p>
                                    )}
                                </div>

                                <div className="mt-auto flex flex-wrap gap-2 border-t pt-4">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={role.slug === 'administrator'}
                                        onClick={() => openEditDialog(role)}
                                    >
                                        Configurar permisos
                                    </Button>
                                    {!role.is_system && (
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => toggleRole(role)}
                                        >
                                            {role.is_active
                                                ? 'Desactivar rol'
                                                : 'Activar rol'}
                                        </Button>
                                    )}
                                </div>
                                {role.slug === 'administrator' && (
                                    <p className="text-xs text-muted-foreground">
                                        El rol Administrador está protegido para evitar perder el acceso de emergencia.
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>

                {roles.length === 0 && (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-muted-foreground">
                            Todavía no hay roles configurados.
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Asignar roles a usuarios</CardTitle>
                        <CardDescription>
                            Abre un perfil de usuario para asignar o cambiar sus roles y su vigencia.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Button variant="outline" asChild>
                            <Link href="/users">
                                Ir al directorio de usuarios
                                <ArrowRight className="size-4" />
                            </Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {selectedRole
                                ? `Configurar ${selectedRole.name}`
                                : 'Crear rol'}
                        </DialogTitle>
                        <DialogDescription>
                            Selecciona solo los permisos necesarios para las tareas de este rol.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submit} className="space-y-5">
                        <div className="grid gap-2">
                            <Label htmlFor="role-name">Nombre del rol</Label>
                            <Input
                                id="role-name"
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                disabled={selectedRole?.is_system}
                                required={!selectedRole?.is_system}
                            />
                            <InputError message={form.errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="role-description">Descripción</Label>
                            <Textarea
                                id="role-description"
                                className="min-h-20"
                                value={form.data.description}
                                onChange={(event) =>
                                    form.setData('description', event.target.value)
                                }
                                rows={2}
                            />
                            <InputError message={form.errors.description} />
                        </div>

                        <div className="grid gap-4">
                            <div>
                                <h3 className="text-sm font-medium">
                                    Permisos por módulo
                                </h3>
                                <p className="text-xs text-muted-foreground">
                                    Los permisos de administración incluyen automáticamente el permiso de consulta correspondiente.
                                </p>
                            </div>
                            {permissionGroups.map((group) => (
                                <fieldset
                                    key={group.module}
                                    className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2"
                                >
                                    <legend className="px-1 text-sm font-medium">
                                        {group.label}
                                    </legend>
                                    {group.permissions.map((permission) => (
                                        <label
                                            key={permission.id}
                                            htmlFor={`permission-${permission.id}`}
                                            className="flex cursor-pointer items-start gap-3"
                                        >
                                            <Checkbox
                                                id={`permission-${permission.id}`}
                                                checked={form.data.permission_ids.includes(
                                                    permission.id,
                                                )}
                                                onCheckedChange={(checked) =>
                                                    togglePermission(
                                                        permission.id,
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            <span className="grid gap-0.5">
                                                <span className="text-sm font-medium">
                                                    {permission.label}
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    {permission.name}
                                                </span>
                                            </span>
                                        </label>
                                    ))}
                                </fieldset>
                            ))}
                            <InputError message={form.errors.permission_ids} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setDialogOpen(false)}
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                disabled={
                                    form.processing ||
                                    form.data.permission_ids.length === 0
                                }
                            >
                                {form.processing
                                    ? 'Guardando…'
                                    : selectedRole
                                      ? 'Guardar cambios'
                                      : 'Crear rol'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
