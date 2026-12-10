import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    ShieldCheck,
    UserPlus,
    UsersRound,
} from 'lucide-react';
import { useRef, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { useInitials } from '@/hooks/use-initials';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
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

type RoleOption = {
    id: number;
    name: string;
    description: string | null;
};

type UserRow = {
    id: number;
    name: string;
    username: string;
    email: string;
    avatar: string | null;
    email_verified_at: string | null;
    created_at: string | null;
    role: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type UserPagination = {
    data: UserRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

type Props = {
    users: UserPagination;
    roles: RoleOption[];
    canCreateUsers: boolean;
};

export default function UsersIndex({ users, roles, canCreateUsers }: Props) {
    const avatarInput = useRef<HTMLInputElement>(null);
    const getInitials = useInitials();
    const form = useForm({
        name: '',
        username: '',
        email: '',
        password: '',
        password_confirmation: '',
        role_id: '',
        confirm_email_ownership: false,
        avatar: null as File | null,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/users', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                if (avatarInput.current) {
                    avatarInput.current.value = '';
                }
            },
        });
    }

    return (
        <>
            <Head title="Usuarios" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div className="mb-2 flex items-center gap-2 text-sm text-muted-foreground">
                            <UsersRound className="size-4" />
                            Administración del CRM
                        </div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Usuarios
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {canCreateUsers
                                ? 'Crea cuentas y asigna el nivel de acceso de cada persona.'
                                : 'Consulta las cuentas y sus niveles de acceso.'}
                        </p>
                    </div>
                    <Badge
                        variant="outline"
                        className="w-fit gap-1.5 px-3 py-1"
                    >
                        <ShieldCheck className="size-3.5" />
                        Acceso protegido por roles
                    </Badge>
                </header>

                <div
                    className={
                        canCreateUsers
                            ? 'grid items-start gap-6 2xl:grid-cols-[minmax(0,1fr)_400px]'
                            : 'grid items-start gap-6'
                    }
                >
                    <Card className="min-w-0">
                        <CardHeader>
                            <div className="flex items-center justify-between gap-4">
                                <div>
                                    <CardTitle>
                                        Directorio de usuarios
                                    </CardTitle>
                                    <CardDescription className="mt-1">
                                        {users.total}{' '}
                                        {users.total === 1
                                            ? 'cuenta registrada'
                                            : 'cuentas registradas'}
                                    </CardDescription>
                                </div>
                                <UsersRound className="size-5 text-muted-foreground" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[640px] text-left text-sm">
                                    <thead>
                                        <tr className="border-b text-xs text-muted-foreground">
                                            <th className="pr-4 pb-3 font-medium">
                                                Usuario
                                            </th>
                                            <th className="pr-4 pb-3 font-medium">
                                                Correo
                                            </th>
                                            <th className="pr-4 pb-3 font-medium">
                                                Rol
                                            </th>
                                            <th className="pb-3 font-medium">
                                                Estado
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {users.data.map((user) => (
                                            <tr
                                                key={user.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="py-4 pr-4">
                                                    <div className="flex items-center gap-3">
                                                        <Avatar className="size-9">
                                                            <AvatarImage
                                                                src={
                                                                    user.avatar ??
                                                                    undefined
                                                                }
                                                                alt={user.name}
                                                            />
                                                            <AvatarFallback>
                                                                {getInitials(
                                                                    user.name,
                                                                )}
                                                            </AvatarFallback>
                                                        </Avatar>
                                                        <Link
                                                            href={`/users/${user.id}`}
                                                            className="group"
                                                        >
                                                            <div className="font-medium">
                                                                {user.name}
                                                            </div>
                                                            <div className="text-xs text-muted-foreground">
                                                                @{user.username}
                                                            </div>
                                                        </Link>
                                                    </div>
                                                </td>
                                                <td className="py-4 pr-4 text-muted-foreground">
                                                    {user.email}
                                                </td>
                                                <td className="py-4 pr-4">
                                                    {user.role ?? (
                                                        <span className="text-muted-foreground">
                                                            Sin rol
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="py-4">
                                                    {user.email_verified_at ? (
                                                        <Badge variant="secondary">
                                                            Activo
                                                        </Badge>
                                                    ) : (
                                                        <Badge variant="outline">
                                                            Pendiente
                                                        </Badge>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                        {users.data.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={4}
                                                    className="py-10 text-center text-muted-foreground"
                                                >
                                                    Aún no hay usuarios
                                                    registrados.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>

                            <div className="mt-4 flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-xs text-muted-foreground">
                                    {users.from ?? 0}–{users.to ?? 0} de{' '}
                                    {users.total}
                                </p>
                                <nav
                                    aria-label="Paginación de usuarios"
                                    className="flex items-center gap-1"
                                >
                                    {users.links.map((link, index) => {
                                        const label = link.label
                                            .replace('&laquo;', '‹')
                                            .replace('&raquo;', '›');
                                        const isArrow =
                                            label.includes('Previous') ||
                                            label.includes('Next');
                                        const content = isArrow ? (
                                            label.includes('Previous') ? (
                                                <ArrowLeft className="size-4" />
                                            ) : (
                                                <ArrowRight className="size-4" />
                                            )
                                        ) : (
                                            label
                                        );

                                        return link.url ? (
                                            <Button
                                                key={`${link.label}-${index}`}
                                                variant={
                                                    link.active
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={link.url}
                                                    aria-label={
                                                        isArrow
                                                            ? label
                                                            : undefined
                                                    }
                                                    aria-current={
                                                        link.active
                                                            ? 'page'
                                                            : undefined
                                                    }
                                                >
                                                    {content}
                                                </Link>
                                            </Button>
                                        ) : (
                                            <span
                                                key={`${link.label}-${index}`}
                                                className="flex size-8 items-center justify-center rounded-md text-sm text-muted-foreground"
                                                aria-hidden="true"
                                            >
                                                {content}
                                            </span>
                                        );
                                    })}
                                </nav>
                            </div>
                        </CardContent>
                    </Card>

                    {canCreateUsers && (
                        <Card>
                        <CardHeader>
                            <div className="flex items-center gap-3">
                                <div className="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <UserPlus className="size-5" />
                                </div>
                                <div>
                                    <CardTitle>Crear usuario</CardTitle>
                                    <CardDescription className="mt-1">
                                        Los campos marcados son obligatorios.
                                    </CardDescription>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={submit}
                                className="grid gap-4 md:grid-cols-2"
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="name">
                                        Nombre completo
                                    </Label>
                                    <Input
                                        id="name"
                                        value={form.data.name}
                                        onChange={(event) =>
                                            form.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        autoComplete="name"
                                        required
                                    />
                                    <InputError message={form.errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="username">
                                        Nombre de usuario
                                    </Label>
                                    <Input
                                        id="username"
                                        value={form.data.username}
                                        onChange={(event) =>
                                            form.setData(
                                                'username',
                                                event.target.value,
                                            )
                                        }
                                        autoComplete="username"
                                        placeholder="ej. maria.garcia"
                                        required
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Se usará para iniciar sesión. Admite
                                        letras, números, puntos, guiones y
                                        guiones bajos.
                                    </p>
                                    <InputError
                                        message={form.errors.username}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">
                                        Correo electrónico
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={form.data.email}
                                        onChange={(event) =>
                                            form.setData(
                                                'email',
                                                event.target.value,
                                            )
                                        }
                                        autoComplete="email"
                                        required
                                    />
                                    <InputError message={form.errors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="avatar">
                                        Foto de perfil
                                    </Label>
                                    <Input
                                        ref={avatarInput}
                                        id="avatar"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        onChange={(event) =>
                                            form.setData(
                                                'avatar',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        JPG, PNG o WebP; máximo 5 MB.
                                    </p>
                                    <InputError message={form.errors.avatar} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="role_id">
                                        Rol de acceso
                                    </Label>
                                    <Select
                                        value={form.data.role_id}
                                        onValueChange={(value) =>
                                            form.setData('role_id', value)
                                        }
                                    >
                                        <SelectTrigger
                                            id="role_id"
                                            className="w-full"
                                        >
                                            <SelectValue placeholder="Selecciona un rol" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {roles.map((role) => (
                                                <SelectItem
                                                    key={role.id}
                                                    value={String(role.id)}
                                                >
                                                    {role.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={form.errors.role_id} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password">
                                        Contraseña inicial
                                    </Label>
                                    <Input
                                        id="password"
                                        type="password"
                                        value={form.data.password}
                                        onChange={(event) =>
                                            form.setData(
                                                'password',
                                                event.target.value,
                                            )
                                        }
                                        autoComplete="new-password"
                                        minLength={12}
                                        required
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Debe tener al menos 12 caracteres.
                                    </p>
                                    <InputError
                                        message={form.errors.password}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password_confirmation">
                                        Confirmar contraseña
                                    </Label>
                                    <Input
                                        id="password_confirmation"
                                        type="password"
                                        value={form.data.password_confirmation}
                                        onChange={(event) =>
                                            form.setData(
                                                'password_confirmation',
                                                event.target.value,
                                            )
                                        }
                                        autoComplete="new-password"
                                        minLength={12}
                                        required
                                    />
                                </div>

                                <div className="flex items-start gap-3 rounded-xl border border-border/70 bg-muted/20 p-3 md:col-span-2">
                                    <Checkbox
                                        id="confirm_email_ownership"
                                        checked={
                                            form.data.confirm_email_ownership
                                        }
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'confirm_email_ownership',
                                                checked === true,
                                            )
                                        }
                                    />
                                    <div className="grid gap-1">
                                        <Label
                                            htmlFor="confirm_email_ownership"
                                            className="cursor-pointer text-sm font-medium"
                                        >
                                            Correo comprobado
                                        </Label>
                                        <p className="text-xs text-muted-foreground">
                                            Confirmo que la persona tiene acceso
                                            a este correo.
                                        </p>
                                        <InputError
                                            message={
                                                form.errors
                                                    .confirm_email_ownership
                                            }
                                        />
                                    </div>
                                </div>

                                <Button
                                    type="submit"
                                    className="w-full md:col-span-2"
                                    disabled={
                                        form.processing || roles.length === 0
                                    }
                                >
                                    {form.processing
                                        ? 'Creando cuenta…'
                                        : 'Crear usuario'}
                                </Button>
                                {roles.length === 0 && (
                                    <p className="text-sm text-destructive md:col-span-2">
                                        No hay roles activos disponibles.
                                        Contacta al administrador.
                                    </p>
                                )}
                            </form>
                        </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Usuarios',
            href: '/users',
        },
    ],
};
