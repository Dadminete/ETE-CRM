import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarDays,
    Check,
    CircleDollarSign,
    Clock3,
    LockKeyhole,
    Mail,
    ShieldCheck,
    UserRound,
    Wallet,
    type LucideIcon,
} from 'lucide-react';
import { useInitials } from '@/hooks/use-initials';
import InputError from '@/components/input-error';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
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

type UserProfile = {
    id: number;
    name: string;
    username: string;
    email: string;
    avatar: string | null;
    email_verified_at: string | null;
    created_at: string | null;
    updated_at: string | null;
};

type RoleAssignment = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
    assigned_at: string | null;
    expires_at: string | null;
    assignment_is_active: boolean;
};

type PermissionGroup = {
    module: string;
    label: string;
    permissions: { name: string; label: string }[];
};

type Props = {
    user: UserProfile;
    roles: RoleAssignment[];
    permissionGroups: PermissionGroup[];
    availableRoles: { id: number; name: string }[];
    canAssignRoles: boolean;
};

function formatDate(value: string | null): string {
    if (!value) {
        return 'No disponible';
    }

    return new Intl.DateTimeFormat('es', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

export default function UserShow({
    user,
    roles,
    permissionGroups,
    availableRoles,
    canAssignRoles,
}: Props) {
    const getInitials = useInitials();
    const activeRoles = roles.filter((role) => role.assignment_is_active);
    const roleForm = useForm({
        roles: activeRoles.map((role) => role.id),
        expires_at: '',
    });

    function saveRoles(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();
        roleForm.patch(`/users/${user.id}/roles`, {
            preserveScroll: true,
        });
    }

    function toggleRole(roleId: number, checked: boolean) {
        roleForm.setData(
            'roles',
            checked
                ? [...roleForm.data.roles, roleId]
                : roleForm.data.roles.filter((id) => id !== roleId),
        );
    }

    return (
        <>
            <Head title={`Usuario: ${user.name}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-start gap-3">
                        <Button
                            variant="outline"
                            size="icon"
                            asChild
                            aria-label="Volver a usuarios"
                        >
                            <Link href="/users">
                                <ArrowLeft className="size-4" />
                            </Link>
                        </Button>
                        <div>
                            <p className="mb-1 text-sm text-muted-foreground">
                                Usuarios / Perfil
                            </p>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Perfil del usuario
                            </h1>
                        </div>
                    </div>
                    <Badge variant={user.email_verified_at ? 'secondary' : 'outline'}>
                        {user.email_verified_at ? 'Correo verificado' : 'Correo pendiente'}
                    </Badge>
                </header>

                <section className="grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(320px,0.8fr)]">
                    <Card>
                        <CardContent className="flex flex-col gap-5 pt-6 sm:flex-row sm:items-center">
                            <Avatar className="size-24">
                                <AvatarImage
                                    src={user.avatar ?? undefined}
                                    alt={user.name}
                                />
                                <AvatarFallback className="text-2xl">
                                    {getInitials(user.name)}
                                </AvatarFallback>
                            </Avatar>
                            <div className="min-w-0 flex-1">
                                <h2 className="text-xl font-semibold">
                                    {user.name}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    @{user.username}
                                </p>
                                <a
                                    href={`mailto:${user.email}`}
                                    className="mt-2 inline-flex items-center gap-2 text-sm text-primary hover:underline"
                                >
                                    <Mail className="size-4" />
                                    {user.email}
                                </a>
                                <div className="mt-4 flex flex-wrap gap-2">
                                    {activeRoles.length > 0 ? (
                                        activeRoles.map((role) => (
                                            <Badge
                                                key={role.id}
                                                variant="outline"
                                                className="gap-1.5"
                                            >
                                                <ShieldCheck className="size-3.5" />
                                                {role.name}
                                            </Badge>
                                        ))
                                    ) : (
                                        <Badge variant="outline">Sin rol activo</Badge>
                                    )}
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <UserRound className="size-5 text-primary" />
                                Información de registro
                            </CardTitle>
                            <CardDescription>
                                Datos registrados para esta cuenta.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2 xl:grid-cols-1">
                            <InfoItem
                                icon={CalendarDays}
                                label="Fecha de registro"
                                value={formatDate(user.created_at)}
                            />
                            <InfoItem
                                icon={Mail}
                                label="Correo verificado"
                                value={formatDate(user.email_verified_at)}
                            />
                            <InfoItem
                                icon={Clock3}
                                label="Última actualización"
                                value={formatDate(user.updated_at)}
                            />
                            <InfoItem
                                icon={UserRound}
                                label="ID de usuario"
                                value={String(user.id)}
                            />
                        </CardContent>
                    </Card>
                </section>

                {canAssignRoles && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ShieldCheck className="size-5 text-primary" />
                                Administrar roles del usuario
                            </CardTitle>
                            <CardDescription>
                                Asigna uno o más roles activos. La fecha de vigencia, si se indica, aplica a todos los roles seleccionados.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={saveRoles}
                                className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_280px]"
                            >
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {availableRoles.map((role) => (
                                        <label
                                            key={role.id}
                                            htmlFor={`user-role-${role.id}`}
                                            className="flex cursor-pointer items-center gap-3 rounded-lg border p-3"
                                        >
                                            <Checkbox
                                                id={`user-role-${role.id}`}
                                                checked={roleForm.data.roles.includes(
                                                    role.id,
                                                )}
                                                onCheckedChange={(checked) =>
                                                    toggleRole(
                                                        role.id,
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            <span className="text-sm font-medium">
                                                {role.name}
                                            </span>
                                        </label>
                                    ))}
                                    {availableRoles.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            No hay roles activos disponibles.
                                        </p>
                                    )}
                                    <InputError message={roleForm.errors.roles} />
                                </div>
                                <div className="flex flex-col gap-3">
                                    <div className="grid gap-2">
                                        <Label htmlFor="assignment-expires-at">
                                            Vigencia hasta (opcional)
                                        </Label>
                                        <Input
                                            id="assignment-expires-at"
                                            type="datetime-local"
                                            value={roleForm.data.expires_at}
                                            onChange={(event) =>
                                                roleForm.setData(
                                                    'expires_at',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={roleForm.errors.expires_at}
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={
                                            roleForm.processing ||
                                            roleForm.data.roles.length === 0
                                        }
                                    >
                                        {roleForm.processing
                                            ? 'Guardando…'
                                            : 'Guardar asignaciones'}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <section className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <LockKeyhole className="size-5 text-primary" />
                                Roles y permisos
                            </CardTitle>
                            <CardDescription>
                                Accesos efectivos según los roles activos asignados.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-5">
                            {roles.length > 0 ? (
                                <div className="space-y-3">
                                    {roles.map((role) => (
                                        <div
                                            key={role.id}
                                            className="flex flex-col gap-1 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {role.name}
                                                </p>
                                                {role.description && (
                                                    <p className="text-sm text-muted-foreground">
                                                        {role.description}
                                                    </p>
                                                )}
                                            </div>
                                            <Badge
                                                variant={
                                                    role.assignment_is_active
                                                        ? 'secondary'
                                                        : 'outline'
                                                }
                                            >
                                                {role.assignment_is_active
                                                    ? 'Activo'
                                                    : 'Inactivo'}
                                            </Badge>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                                    No hay roles asignados a esta cuenta.
                                </p>
                            )}

                            {permissionGroups.length > 0 ? (
                                <div className="space-y-4">
                                    {permissionGroups.map((group) => (
                                        <div key={group.module}>
                                            <h3 className="mb-2 text-sm font-medium">
                                                {group.label}
                                            </h3>
                                            <ul className="grid gap-2 sm:grid-cols-2">
                                                {group.permissions.map((permission) => (
                                                    <li
                                                        key={permission.name}
                                                        className="flex items-center gap-2 text-sm text-muted-foreground"
                                                    >
                                                        <Check className="size-4 shrink-0 text-emerald-600" />
                                                        {permission.label}
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Esta cuenta no tiene permisos efectivos.
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <div className="grid content-start gap-6">
                        <EmptyRecordsCard
                            icon={Wallet}
                            title="Pagos de nómina recientes"
                            description="El sistema todavía no registra pagos de nómina asociados a esta cuenta."
                        />
                        <EmptyRecordsCard
                            icon={CircleDollarSign}
                            title="Comisiones"
                            description="El sistema todavía no registra comisiones asociadas a esta cuenta."
                        />
                    </div>
                </section>
            </div>
        </>
    );
}

function InfoItem({
    icon: Icon,
    label,
    value,
}: {
    icon: LucideIcon;
    label: string;
    value: string;
}) {
    return (
        <div className="flex items-start gap-3">
            <Icon className="mt-0.5 size-4 text-muted-foreground" />
            <div>
                <p className="text-xs text-muted-foreground">{label}</p>
                <p className="text-sm font-medium">{value}</p>
            </div>
        </div>
    );
}

function EmptyRecordsCard({
    icon: Icon,
    title,
    description,
}: {
    icon: LucideIcon;
    title: string;
    description: string;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Icon className="size-5 text-primary" />
                    {title}
                </CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent>
                <div className="flex items-center gap-3 rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                    <Clock3 className="size-4 shrink-0" />
                    Sin registros disponibles
                </div>
            </CardContent>
        </Card>
    );
}
