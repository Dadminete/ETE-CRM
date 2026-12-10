import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, Check, LockKeyhole, ShieldAlert, ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

type AssignedRole = {
    id: number;
    name: string;
    is_active: boolean;
};

type Permission = {
    id: number;
    name: string;
    label: string;
    description: string | null;
    is_active: boolean;
    is_system: boolean;
    roles: AssignedRole[];
};

type PermissionGroup = {
    module: string;
    label: string;
    permissions: Permission[];
};

function togglePermission(permission: Permission) {
    const isActive = !permission.is_active;

    if (permission.name === 'roles.manage' && !isActive) {
        return;
    }

    if (
        permission.is_active &&
        !window.confirm(
            `¿Desactivar "${permission.label}"? Los usuarios perderán este acceso de inmediato.`,
        )
    ) {
        return;
    }

    router.patch(
        `/security/permissions/${permission.id}/status`,
        { is_active: isActive },
        { preserveScroll: true },
    );
}

export default function PermissionsPage({
    permissionGroups,
}: {
    permissionGroups: PermissionGroup[];
}) {
    return (
        <>
            <Head title="Permisos del sistema" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div className="mb-2 flex items-center gap-2 text-sm text-muted-foreground">
                            <LockKeyhole className="size-4" />
                            Seguridad del CRM
                        </div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Catálogo de permisos
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Capacidades disponibles y los roles que actualmente las tienen asignadas.
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href="/security/roles">
                            Configurar roles
                            <ArrowRight className="size-4" />
                        </Link>
                    </Button>
                </header>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <ShieldAlert className="size-5 text-primary" />
                            Control de acceso
                        </CardTitle>
                        <CardDescription>
                            El catálogo se define junto con las funciones del CRM. Asigna cada permiso desde la configuración de roles; los cambios se aplican inmediatamente.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-2">
                        <Badge variant="outline">Principio de mínimo privilegio</Badge>
                        <Badge variant="outline">Administrador protegido</Badge>
                        <Badge variant="outline">Roles inactivos no conceden acceso</Badge>
                    </CardContent>
                </Card>

                <div className="grid gap-6">
                    {permissionGroups.map((group) => (
                        <Card key={group.module}>
                            <CardHeader>
                                <CardTitle>{group.label}</CardTitle>
                                <CardDescription>
                                    {group.permissions.length}{' '}
                                    {group.permissions.length === 1
                                        ? 'permiso'
                                        : 'permisos'}
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="divide-y">
                                {group.permissions.map((permission) => (
                                    <div
                                        key={permission.id}
                                        className="grid gap-3 py-4 first:pt-0 last:pb-0 md:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_auto_auto] md:items-center"
                                    >
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-medium">
                                                    {permission.label}
                                                </p>
                                                <Badge
                                                    variant={
                                                        permission.is_active
                                                            ? 'secondary'
                                                            : 'outline'
                                                    }
                                                >
                                                    {permission.is_active
                                                        ? 'Activo'
                                                        : 'Inactivo'}
                                                </Badge>
                                                {permission.is_system && (
                                                    <Badge variant="outline">
                                                        Sistema
                                                    </Badge>
                                                )}
                                            </div>
                                            <code className="text-xs text-muted-foreground">
                                                {permission.name}
                                            </code>
                                            {permission.description && (
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {permission.description}
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex flex-wrap gap-1.5">
                                            {permission.roles.length > 0 ? (
                                                permission.roles.map((role) => (
                                                    <Badge
                                                        key={role.id}
                                                        variant={
                                                            role.is_active
                                                                ? 'outline'
                                                                : 'secondary'
                                                        }
                                                    >
                                                        {role.name}
                                                    </Badge>
                                                ))
                                            ) : (
                                                <span className="text-sm text-muted-foreground">
                                                    Sin roles asignados
                                                </span>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-1 text-xs text-muted-foreground">
                                            {permission.is_active ? (
                                                <>
                                                    <Check className="size-4 text-emerald-600" />
                                                    Disponible
                                                </>
                                            ) : (
                                                <>
                                                    <ShieldAlert className="size-4 text-amber-600" />
                                                    Deshabilitado
                                                </>
                                            )}
                                        </div>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={
                                                permission.name ===
                                                    'roles.manage' &&
                                                permission.is_active
                                            }
                                            onClick={() =>
                                                togglePermission(permission)
                                            }
                                        >
                                            {permission.is_active
                                                ? 'Desactivar'
                                                : 'Activar'}
                                        </Button>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    ))}
                    {permissionGroups.length === 0 && (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-muted-foreground">
                                No hay permisos definidos para el sistema.
                            </CardContent>
                        </Card>
                    )}
                </div>

                <Card>
                    <CardContent className="flex flex-col gap-3 pt-6 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <ShieldCheck className="size-4" />
                            No se permiten permisos personalizados que no estén conectados a una función del sistema.
                        </div>
                        <Button variant="outline" asChild>
                            <Link href="/security/roles">Administrar permisos por rol</Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
