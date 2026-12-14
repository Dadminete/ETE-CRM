import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    ArrowUpDown,
    ContactRound,
    Pencil,
    Plus,
    Search,
    UserCheck,
    UserPlus,
    UserX,
    X,
} from 'lucide-react';
import { Fragment, useEffect, useRef, useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { useInitials } from '@/hooks/use-initials';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type ClientRow = {
    id: string;
    codigo_cliente: string;
    nombre: string;
    apellidos: string;
    cedula: string | null;
    telefono: string | null;
    email: string | null;
    sexo: string | null;
    direccion: string | null;
    estado: string;
    fecha_ingreso: string | null;
    photo_url: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type ClientPagination = {
    data: ClientRow[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

type ClientSort =
    | 'codigo_cliente'
    | 'cedula'
    | 'email'
    | 'fecha_ingreso'
    | 'nombre'
    | 'telefono';

type ClientFilters = {
    estado: string;
    search: string;
    sort: ClientSort;
    direction: 'asc' | 'desc';
    per_page: number;
};

type ClientFormData = {
    nombre: string;
    apellidos: string;
    cedula: string;
    telefono: string;
    email: string;
    photo: File | null;
};

type Props = {
    clients: ClientPagination;
    filters: ClientFilters;
    listingScope: 'clients' | 'inactive';
    statuses: string[];
    canManageClients: boolean;
};

function statusFilterLabel(status: string): string {
    if (status === 'all') {
        return 'Todos los estados';
    }

    if (status === 'all_non_active') {
        return 'Todos los estados no activos';
    }

    if (status === 'activo') {
        return 'Activos';
    }

    if (status === 'inactivo') {
        return 'Inactivos';
    }

    return status;
}

type SortHeaderProps = {
    label: string;
    column: ClientSort;
    filters: ClientFilters;
    onSort: (column: ClientSort) => void;
};

function SortHeader({ label, column, filters, onSort }: SortHeaderProps) {
    const active = filters.sort === column;
    const SortIcon = !active
        ? ArrowUpDown
        : filters.direction === 'asc'
          ? ArrowUp
          : ArrowDown;

    return (
        <button
            type="button"
            className="inline-flex items-center gap-1.5 font-medium transition-colors hover:text-foreground"
            onClick={() => onSort(column)}
        >
            {label}
            <SortIcon
                className={
                    active
                        ? 'size-3.5 text-primary'
                        : 'size-3.5 text-muted-foreground/60'
                }
            />
        </button>
    );
}

type ClientTextFieldProps = {
    id: string;
    label: string;
    value: string;
    error?: string;
    type?: 'text' | 'tel' | 'email';
    required?: boolean;
    onChange: (value: string) => void;
};

function ClientTextField({
    id,
    label,
    value,
    error,
    type = 'text',
    required = false,
    onChange,
}: ClientTextFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type={type}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                required={required}
            />
            <InputError message={error} />
        </div>
    );
}

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    const date = new Date(`${value.slice(0, 10)}T00:00:00`);

    return Number.isNaN(date.getTime())
        ? value
        : new Intl.DateTimeFormat('es-DO', {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
          }).format(date);
}

export default function ClientsIndex({
    clients,
    filters,
    listingScope,
    statuses,
    canManageClients,
}: Props) {
    const listingUrl =
        listingScope === 'inactive' ? '/clients/inactive' : '/clients';
    const photoInput = useRef<HTMLInputElement>(null);
    const getInitials = useInitials();
    const [searchTerm, setSearchTerm] = useState(filters.search);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingClient, setEditingClient] = useState<ClientRow | null>(null);
    const [statusDialogOpen, setStatusDialogOpen] = useState(false);
    const [statusClient, setStatusClient] = useState<ClientRow | null>(null);
    const statusForm = useForm<{ estado: string; motivo: string }>({
        estado: 'inactivo',
        motivo: '',
    });
    const form = useForm<ClientFormData>({
        nombre: '',
        apellidos: '',
        cedula: '',
        telefono: '',
        email: '',
        photo: null,
    });

    useEffect(() => {
        setSearchTerm(filters.search);
    }, [filters.search]);

    useEffect(() => {
        const search = searchTerm.trim();

        if (search === filters.search) {
            return;
        }

        const timeout = window.setTimeout(() => {
            router.get(
                listingUrl,
                {
                    estado: filters.estado,
                    search,
                    sort: filters.sort,
                    direction: filters.direction,
                    per_page: filters.per_page,
                    page: 1,
                },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                },
            );
        }, 300);

        return () => window.clearTimeout(timeout);
    }, [
        filters.direction,
        filters.estado,
        filters.per_page,
        filters.search,
        filters.sort,
        listingUrl,
        searchTerm,
    ]);

    function updateTable(
        updates: Partial<ClientFilters> & { page?: number },
    ): void {
        router.get(
            listingUrl,
            {
                estado: filters.estado,
                search: searchTerm.trim(),
                sort: filters.sort,
                direction: filters.direction,
                per_page: filters.per_page,
                ...updates,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function sortBy(column: ClientSort): void {
        const direction =
            filters.sort === column && filters.direction === 'asc'
                ? 'desc'
                : 'asc';

        updateTable({ sort: column, direction, page: 1 });
    }

    function queryStringForListing(): string {
        const query = new URLSearchParams(window.location.search);

        if (listingScope === 'inactive') {
            query.set('listing', 'inactive');
        }

        const search = query.toString();

        return search === '' ? '' : `?${search}`;
    }

    function toggleClientStatus(client: ClientRow): void {
        const isInactive = client.estado.trim().toLowerCase() === 'inactivo';

        if (!isInactive) {
            setStatusClient(client);
            statusForm.reset();
            statusForm.clearErrors();
            setStatusDialogOpen(true);

            return;
        }

        router.patch(
            `/clients/${client.id}/status${queryStringForListing()}`,
            { estado: 'activo' },
            { preserveScroll: true },
        );
    }

    function submitStatusChange(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (!statusClient) {
            return;
        }

        statusForm.patch(
            `/clients/${statusClient.id}/status${queryStringForListing()}`,
            {
                preserveScroll: true,
                onSuccess: () => {
                    statusForm.reset();
                    statusForm.clearErrors();
                    setStatusDialogOpen(false);
                    setStatusClient(null);
                },
            },
        );
    }

    function openEditDialog(client: ClientRow): void {
        setEditingClient(client);
        form.setData({
            nombre: client.nombre,
            apellidos: client.apellidos,
            cedula: client.cedula ?? '',
            telefono: client.telefono ?? '',
            email: client.email ?? '',
            photo: null,
        });
        form.clearErrors();
        if (photoInput.current) {
            photoInput.current.value = '';
        }
        setDialogOpen(true);
    }

    function handleDialogOpenChange(open: boolean): void {
        if (!open && form.processing) {
            return;
        }

        setDialogOpen(open);

        if (!open) {
            setEditingClient(null);
            form.reset();
            form.clearErrors();
            if (photoInput.current) {
                photoInput.current.value = '';
            }
        }
    }

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        const query = queryStringForListing();
        const actionUrl = editingClient
            ? `/clients/${editingClient.id}${query}`
            : `/clients${query}`;

        form.transform((data) =>
            editingClient ? { ...data, _method: 'PATCH' } : data,
        );
        form.post(actionUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                form.clearErrors();
                setEditingClient(null);
                setDialogOpen(false);
                if (photoInput.current) {
                    photoInput.current.value = '';
                }
            },
        });
    }

    const previousLink = clients.links[0];
    const nextLink = clients.links[clients.links.length - 1];
    const pageLinks = clients.links.filter((link) => /^\d+$/.test(link.label));
    const visiblePageLinks = pageLinks.filter((link) => {
        const page = Number(link.label);

        return (
            page === 1 ||
            page === clients.last_page ||
            Math.abs(page - clients.current_page) <= 1
        );
    });

    return (
        <>
            <Head title="Clientes" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header>
                    <div className="mb-2 flex items-center gap-2 text-sm text-muted-foreground">
                        <ContactRound className="size-4" />
                        Administración del CRM
                    </div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {listingScope === 'inactive'
                            ? 'Listado de clientes inactivos'
                            : 'Clientes'}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {listingScope === 'inactive'
                            ? 'Consulta clientes en cualquier estado, excepto activos.'
                            : 'Busca, consulta y administra la información de tus clientes.'}
                    </p>
                </header>

                <Card className="min-w-0">
                    <CardHeader className="gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <CardTitle>
                                {listingScope === 'inactive'
                                    ? 'Directorio de clientes no activos'
                                    : 'Directorio de clientes'}
                            </CardTitle>
                            <CardDescription className="mt-1">
                                {clients.total}{' '}
                                {clients.total === 1
                                    ? 'cliente registrado'
                                    : 'clientes registrados'}
                            </CardDescription>
                        </div>
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <div className="relative min-w-0 sm:w-80">
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    value={searchTerm}
                                    onChange={(event) =>
                                        setSearchTerm(event.target.value)
                                    }
                                    placeholder="Buscar por nombre, código, cédula..."
                                    aria-label="Buscar clientes"
                                    maxLength={100}
                                    className="pr-9 pl-9"
                                />
                                {searchTerm && (
                                    <button
                                        type="button"
                                        aria-label="Limpiar búsqueda"
                                        onClick={() => setSearchTerm('')}
                                        className="absolute top-1/2 right-3 -translate-y-1/2 text-muted-foreground transition-colors hover:text-foreground"
                                    >
                                        <X className="size-4" />
                                    </button>
                                )}
                            </div>
                            <label className="flex items-center gap-2">
                                <span className="sr-only">
                                    Filtrar clientes por estado
                                </span>
                                <NativeSelect
                                    value={filters.estado}
                                    onChange={(event) =>
                                        updateTable({
                                            estado: event.target.value,
                                            page: 1,
                                        })
                                    }
                                    className="w-full sm:w-auto"
                                    aria-label="Filtrar clientes por estado"
                                >
                                    {statuses.map((status) => (
                                        <option key={status} value={status}>
                                            {statusFilterLabel(status)}
                                        </option>
                                    ))}
                                    <option
                                        value={
                                            listingScope === 'inactive'
                                                ? 'all_non_active'
                                                : 'all'
                                        }
                                    >
                                        {statusFilterLabel(
                                            listingScope === 'inactive'
                                                ? 'all_non_active'
                                                : 'all',
                                        )}
                                    </option>
                                </NativeSelect>
                            </label>
                            {canManageClients && (
                                <Button asChild className="shrink-0">
                                    <Link href="/clients/create">
                                        <UserPlus className="size-4" />
                                        Nuevo cliente
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </CardHeader>

                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[1200px] text-left text-sm">
                                <thead>
                                    <tr className="border-y bg-muted/40 text-xs text-muted-foreground">
                                        <th
                                            className="px-5 py-3"
                                            aria-sort={
                                                filters.sort === 'nombre'
                                                    ? filters.direction ===
                                                      'asc'
                                                        ? 'ascending'
                                                        : 'descending'
                                                    : 'none'
                                            }
                                        >
                                            <SortHeader
                                                label="Cliente"
                                                column="nombre"
                                                filters={filters}
                                                onSort={sortBy}
                                            />
                                        </th>
                                        <th
                                            className="px-4 py-3"
                                            aria-sort={
                                                filters.sort ===
                                                'codigo_cliente'
                                                    ? filters.direction ===
                                                      'asc'
                                                        ? 'ascending'
                                                        : 'descending'
                                                    : 'none'
                                            }
                                        >
                                            <SortHeader
                                                label="Código"
                                                column="codigo_cliente"
                                                filters={filters}
                                                onSort={sortBy}
                                            />
                                        </th>
                                        <th
                                            className="px-4 py-3"
                                            aria-sort={
                                                filters.sort === 'telefono'
                                                    ? filters.direction ===
                                                      'asc'
                                                        ? 'ascending'
                                                        : 'descending'
                                                    : 'none'
                                            }
                                        >
                                            <SortHeader
                                                label="Teléfono"
                                                column="telefono"
                                                filters={filters}
                                                onSort={sortBy}
                                            />
                                        </th>
                                        <th className="px-4 py-3">Sexo</th>
                                        <th className="px-4 py-3">Dirección</th>
                                        <th
                                            className="px-4 py-3"
                                            aria-sort={
                                                filters.sort === 'fecha_ingreso'
                                                    ? filters.direction ===
                                                      'asc'
                                                        ? 'ascending'
                                                        : 'descending'
                                                    : 'none'
                                            }
                                        >
                                            <SortHeader
                                                label="Fecha de ingreso"
                                                column="fecha_ingreso"
                                                filters={filters}
                                                onSort={sortBy}
                                            />
                                        </th>
                                        <th className="px-4 py-3">Estado</th>
                                        {canManageClients && (
                                            <th className="px-5 py-3 text-right">
                                                Acciones
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {clients.data.map((client) => {
                                        const fullName = `${client.nombre} ${client.apellidos}`;
                                        const isInactive =
                                            client.estado
                                                .trim()
                                                .toLowerCase() === 'inactivo';

                                        return (
                                            <tr
                                                key={client.id}
                                                className="border-b transition-colors last:border-0 hover:bg-muted/30"
                                            >
                                                <td className="px-5 py-3.5">
                                                    <div className="flex min-w-0 items-center gap-3">
                                                        <Avatar className="size-12 shrink-0 shadow-sm ring-2 ring-background">
                                                            <AvatarImage
                                                                src={
                                                                    client.photo_url ??
                                                                    undefined
                                                                }
                                                                alt={fullName}
                                                                loading="lazy"
                                                                className="object-cover"
                                                            />
                                                            <AvatarFallback className="bg-primary/10 font-medium text-primary">
                                                                {getInitials(
                                                                    fullName,
                                                                )}
                                                            </AvatarFallback>
                                                        </Avatar>
                                                        <Link
                                                            href={`/clients/${client.id}`}
                                                            className="truncate font-medium transition-colors hover:text-primary"
                                                        >
                                                            {fullName}
                                                        </Link>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3.5">
                                                    <Badge variant="outline">
                                                        {client.codigo_cliente}
                                                    </Badge>
                                                </td>
                                                <td className="px-4 py-3.5 text-muted-foreground">
                                                    {client.telefono ??
                                                        'Sin teléfono'}
                                                </td>
                                                <td className="px-4 py-3.5 text-muted-foreground">
                                                    {client.sexo ?? '—'}
                                                </td>
                                                <td
                                                    className="max-w-64 truncate px-4 py-3.5 text-muted-foreground"
                                                    title={
                                                        client.direccion ??
                                                        undefined
                                                    }
                                                >
                                                    {client.direccion ?? '—'}
                                                </td>
                                                <td className="px-4 py-3.5 text-muted-foreground">
                                                    {formatDate(
                                                        client.fecha_ingreso,
                                                    )}
                                                </td>
                                                <td className="px-4 py-3.5">
                                                    <Badge
                                                        variant="outline"
                                                        className={
                                                            isInactive
                                                                ? 'border-amber-200 bg-amber-50 text-amber-800'
                                                                : client.estado
                                                                        .trim()
                                                                        .toLowerCase() ===
                                                                    'activo'
                                                                  ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                                  : ''
                                                        }
                                                    >
                                                        {client.estado}
                                                    </Badge>
                                                </td>
                                                {canManageClients && (
                                                    <td className="px-5 py-3.5 text-right">
                                                        <div className="flex justify-end gap-2">
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="icon"
                                                                aria-label={`Editar ${fullName}`}
                                                                title={`Editar ${fullName}`}
                                                                onClick={() =>
                                                                    openEditDialog(
                                                                        client,
                                                                    )
                                                                }
                                                            >
                                                                <Pencil className="size-4" />
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="icon"
                                                                aria-label={
                                                                    isInactive
                                                                        ? `Activar ${fullName}`
                                                                        : `Marcar inactivo a ${fullName}`
                                                                }
                                                                title={
                                                                    isInactive
                                                                        ? 'Activar cliente'
                                                                        : 'Marcar cliente como inactivo'
                                                                }
                                                                onClick={() =>
                                                                    toggleClientStatus(
                                                                        client,
                                                                    )
                                                                }
                                                            >
                                                                {isInactive ? (
                                                                    <UserCheck className="size-4 text-emerald-700" />
                                                                ) : (
                                                                    <UserX className="size-4 text-amber-700" />
                                                                )}
                                                            </Button>
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        );
                                    })}
                                    {clients.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={
                                                    canManageClients ? 8 : 7
                                                }
                                                className="px-5 py-14 text-center"
                                            >
                                                <div className="mx-auto flex max-w-sm flex-col items-center gap-2">
                                                    <Search className="size-8 text-muted-foreground/50" />
                                                    <p className="font-medium">
                                                        {searchTerm
                                                            ? 'No encontramos clientes con esa búsqueda'
                                                            : 'Aún no hay clientes registrados'}
                                                    </p>
                                                    {searchTerm && (
                                                        <Button
                                                            type="button"
                                                            variant="link"
                                                            onClick={() =>
                                                                setSearchTerm(
                                                                    '',
                                                                )
                                                            }
                                                        >
                                                            Limpiar búsqueda
                                                        </Button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        <footer className="flex flex-col gap-4 border-t px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div className="flex flex-col gap-2 text-sm text-muted-foreground sm:flex-row sm:items-center sm:gap-4">
                                <p>
                                    Mostrando {clients.from ?? 0}–
                                    {clients.to ?? 0} de {clients.total}
                                </p>
                                <label className="flex items-center gap-2">
                                    <span>Filas por página</span>
                                    <NativeSelect
                                        value={filters.per_page}
                                        onChange={(event) =>
                                            updateTable({
                                                per_page: Number(
                                                    event.target.value,
                                                ),
                                                page: 1,
                                            })
                                        }
                                        className="h-8 w-auto rounded-lg px-2"
                                        aria-label="Filas por página"
                                    >
                                        {[10, 15, 25, 50].map((size) => (
                                            <option key={size} value={size}>
                                                {size}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </label>
                            </div>

                            <nav
                                aria-label="Paginación de clientes"
                                className="flex items-center gap-1"
                            >
                                {previousLink?.url ? (
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        asChild
                                    >
                                        <Link
                                            href={previousLink.url}
                                            aria-label="Página anterior"
                                            prefetch={false}
                                        >
                                            <ArrowLeft className="size-4" />
                                        </Link>
                                    </Button>
                                ) : (
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        aria-label="Página anterior"
                                        disabled
                                    >
                                        <ArrowLeft className="size-4" />
                                    </Button>
                                )}
                                {visiblePageLinks.map((link, index) => {
                                    const page = Number(link.label);
                                    const previousPage =
                                        index > 0
                                            ? Number(
                                                  visiblePageLinks[index - 1]
                                                      .label,
                                              )
                                            : page;

                                    return (
                                        <Fragment key={link.label}>
                                            {page - previousPage > 1 && (
                                                <span
                                                    className="px-1 text-sm text-muted-foreground"
                                                    aria-hidden="true"
                                                >
                                                    …
                                                </span>
                                            )}
                                            {link.url ? (
                                                <Button
                                                    variant={
                                                        link.active
                                                            ? 'default'
                                                            : 'outline'
                                                    }
                                                    size="icon"
                                                    className="size-8"
                                                    asChild
                                                >
                                                    <Link
                                                        href={link.url}
                                                        aria-current={
                                                            link.active
                                                                ? 'page'
                                                                : undefined
                                                        }
                                                        prefetch={false}
                                                    >
                                                        {link.label}
                                                    </Link>
                                                </Button>
                                            ) : (
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    className="size-8"
                                                    disabled
                                                >
                                                    {link.label}
                                                </Button>
                                            )}
                                        </Fragment>
                                    );
                                })}
                                {nextLink?.url ? (
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        asChild
                                    >
                                        <Link
                                            href={nextLink.url}
                                            aria-label="Página siguiente"
                                            prefetch={false}
                                        >
                                            <ArrowRight className="size-4" />
                                        </Link>
                                    </Button>
                                ) : (
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        aria-label="Página siguiente"
                                        disabled
                                    >
                                        <ArrowRight className="size-4" />
                                    </Button>
                                )}
                            </nav>
                        </footer>
                    </CardContent>
                </Card>
            </div>

            {canManageClients && (
                <Dialog open={dialogOpen} onOpenChange={handleDialogOpenChange}>
                    <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                        <DialogHeader>
                            <DialogTitle>
                                {editingClient
                                    ? 'Editar cliente'
                                    : 'Agregar cliente'}
                            </DialogTitle>
                            <DialogDescription>
                                {editingClient
                                    ? `Actualiza los datos de ${editingClient.nombre} ${editingClient.apellidos}.`
                                    : 'Completa los datos del nuevo cliente. El código se genera automáticamente.'}
                            </DialogDescription>
                        </DialogHeader>

                        <form onSubmit={submit} className="space-y-5">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <ClientTextField
                                    id="nombre"
                                    label="Nombre"
                                    value={form.data.nombre}
                                    error={form.errors.nombre}
                                    required
                                    onChange={(value) =>
                                        form.setData('nombre', value)
                                    }
                                />
                                <ClientTextField
                                    id="apellidos"
                                    label="Apellidos"
                                    value={form.data.apellidos}
                                    error={form.errors.apellidos}
                                    required
                                    onChange={(value) =>
                                        form.setData('apellidos', value)
                                    }
                                />
                                <ClientTextField
                                    id="cedula"
                                    label="Cédula"
                                    value={form.data.cedula}
                                    error={form.errors.cedula}
                                    onChange={(value) =>
                                        form.setData('cedula', value)
                                    }
                                />
                                <ClientTextField
                                    id="telefono"
                                    label="Teléfono"
                                    type="tel"
                                    value={form.data.telefono}
                                    error={form.errors.telefono}
                                    onChange={(value) =>
                                        form.setData('telefono', value)
                                    }
                                />
                                <ClientTextField
                                    id="email"
                                    label="Correo electrónico"
                                    type="email"
                                    value={form.data.email}
                                    error={form.errors.email}
                                    onChange={(value) =>
                                        form.setData('email', value)
                                    }
                                />

                                <div className="grid gap-2">
                                    <Label htmlFor="photo">
                                        {editingClient
                                            ? 'Reemplazar foto'
                                            : 'Foto del cliente'}
                                    </Label>
                                    <Input
                                        ref={photoInput}
                                        id="photo"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        onChange={(event) =>
                                            form.setData(
                                                'photo',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        JPG, PNG o WebP; máximo 5 MB.
                                    </p>
                                    <InputError message={form.errors.photo} />
                                </div>
                            </div>

                            {editingClient && (
                                <div className="flex items-center gap-3 rounded-lg border bg-muted/30 p-3">
                                    <Avatar className="size-12 ring-2 ring-background">
                                        <AvatarImage
                                            src={
                                                editingClient.photo_url ??
                                                undefined
                                            }
                                            alt={`${editingClient.nombre} ${editingClient.apellidos}`}
                                            className="object-cover"
                                        />
                                        <AvatarFallback className="bg-primary/10 font-medium text-primary">
                                            {getInitials(
                                                `${editingClient.nombre} ${editingClient.apellidos}`,
                                            )}
                                        </AvatarFallback>
                                    </Avatar>
                                    <p className="text-sm text-muted-foreground">
                                        {editingClient.photo_url
                                            ? 'Foto actual. Selecciona otra imagen solo si deseas reemplazarla.'
                                            : 'Este cliente todavía no tiene foto.'}
                                    </p>
                                </div>
                            )}

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={form.processing}
                                    onClick={() =>
                                        handleDialogOpenChange(false)
                                    }
                                >
                                    Cancelar
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    {form.processing ? (
                                        'Guardando…'
                                    ) : (
                                        <>
                                            {editingClient ? (
                                                <Pencil className="size-4" />
                                            ) : (
                                                <Plus className="size-4" />
                                            )}
                                            {editingClient
                                                ? 'Guardar cambios'
                                                : 'Crear cliente'}
                                        </>
                                    )}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            )}

            {canManageClients && (
                <Dialog
                    open={statusDialogOpen}
                    onOpenChange={(open) => {
                        if (!open && statusForm.processing) {
                            return;
                        }

                        setStatusDialogOpen(open);
                        if (!open) {
                            setStatusClient(null);
                            statusForm.reset();
                            statusForm.clearErrors();
                        }
                    }}
                >
                    <DialogContent className="sm:max-w-lg">
                        <DialogHeader>
                            <DialogTitle>Inhabilitar cliente</DialogTitle>
                            <DialogDescription>
                                {statusClient
                                    ? `Indica por qué ${statusClient.nombre} ${statusClient.apellidos} dejará de estar activo.`
                                    : 'Indica el motivo para inhabilitar este cliente.'}
                            </DialogDescription>
                        </DialogHeader>
                        <form
                            onSubmit={submitStatusChange}
                            className="space-y-4"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="motivo-inactivacion">
                                    Motivo
                                </Label>
                                <Textarea
                                    id="motivo-inactivacion"
                                    value={statusForm.data.motivo}
                                    onChange={(event) =>
                                        statusForm.setData(
                                            'motivo',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Describe la razón de la inactivación"
                                    minLength={10}
                                    maxLength={1000}
                                    rows={4}
                                    required
                                    aria-invalid={
                                        statusForm.errors.motivo
                                            ? true
                                            : undefined
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    Escribe al menos 10 caracteres.
                                </p>
                                <InputError
                                    message={statusForm.errors.motivo}
                                />
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={statusForm.processing}
                                    onClick={() => setStatusDialogOpen(false)}
                                >
                                    Cancelar
                                </Button>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    disabled={statusForm.processing}
                                >
                                    {statusForm.processing
                                        ? 'Guardando…'
                                        : 'Inhabilitar cliente'}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            )}
        </>
    );
}

ClientsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Clientes',
            href: '/clients',
        },
    ],
};
