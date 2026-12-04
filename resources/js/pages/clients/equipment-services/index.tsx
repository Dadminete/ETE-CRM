import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Search, Wrench } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type ClientRow = {
    id: string;
    codigo_cliente: string;
    nombre: string;
    apellidos: string;
    estado: string;
    subscriptions_count: number;
    active_subscriptions_count: number;
    equipments_count: number;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    clients: {
        data: ClientRow[];
        links: PaginationLink[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: {
        search: string;
    };
};

export default function ClientEquipmentServicesIndex({
    clients,
    filters,
}: Props) {
    const [searchTerm, setSearchTerm] = useState(filters.search);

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
                '/clients/equipment-services',
                { search, page: 1 },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                },
            );
        }, 300);

        return () => window.clearTimeout(timeout);
    }, [filters.search, searchTerm]);

    const previousLink = clients.links[0];
    const nextLink = clients.links[clients.links.length - 1];
    const pageLinks = clients.links.filter((link) => /^\d+$/.test(link.label));

    return (
        <>
            <Head title="Equipos y servicios" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header>
                    <div className="mb-2 flex items-center gap-2 text-sm text-muted-foreground">
                        <Wrench className="size-4" />
                        Administración de clientes
                    </div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Equipos &amp; Servicios
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Selecciona un cliente para consultar sus servicios,
                        planes y equipos.
                    </p>
                </header>

                <Card className="min-w-0">
                    <CardHeader className="gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <CardTitle>Directorio de clientes</CardTitle>
                            <CardDescription className="mt-1">
                                {clients.total}{' '}
                                {clients.total === 1 ? 'cliente' : 'clientes'}
                            </CardDescription>
                        </div>
                        <div className="relative min-w-0 sm:w-80">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={searchTerm}
                                onChange={(event) =>
                                    setSearchTerm(event.target.value)
                                }
                                placeholder="Buscar por cliente o código..."
                                aria-label="Buscar clientes para equipos y servicios"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                    </CardHeader>

                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[820px] text-left text-sm">
                                <thead>
                                    <tr className="border-y bg-muted/40 text-xs text-muted-foreground">
                                        <th className="px-5 py-3">Cliente</th>
                                        <th className="px-4 py-3">Código</th>
                                        <th className="px-4 py-3">Estado</th>
                                        <th className="px-4 py-3">
                                            Servicios activos
                                        </th>
                                        <th className="px-4 py-3">Equipos</th>
                                        <th className="px-5 py-3 text-right">
                                            Gestión
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {clients.data.map((client) => (
                                        <tr
                                            key={client.id}
                                            className="border-b transition-colors last:border-0 hover:bg-muted/30"
                                        >
                                            <td className="px-5 py-3.5 font-medium">
                                                {client.nombre}{' '}
                                                {client.apellidos}
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <Badge variant="outline">
                                                    {client.codigo_cliente}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3.5">
                                                {client.estado}
                                            </td>
                                            <td className="px-4 py-3.5">
                                                {
                                                    client.active_subscriptions_count
                                                }
                                                <span className="ml-1 text-muted-foreground">
                                                    de{' '}
                                                    {client.subscriptions_count}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3.5">
                                                {client.equipments_count}
                                            </td>
                                            <td className="px-5 py-3.5 text-right">
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                    size="sm"
                                                >
                                                    <Link
                                                        href={`/clients/${client.id}/equipment-services`}
                                                        prefetch={false}
                                                    >
                                                        Administrar
                                                        <ArrowRight className="size-4" />
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                    {clients.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="px-5 py-14 text-center text-muted-foreground"
                                            >
                                                {searchTerm
                                                    ? 'No encontramos clientes con esa búsqueda.'
                                                    : 'Aún no hay clientes registrados.'}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        <footer className="flex flex-col gap-4 border-t px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-sm text-muted-foreground">
                                Mostrando {clients.from ?? 0}–{clients.to ?? 0}{' '}
                                de {clients.total}
                            </p>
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
                                {pageLinks
                                    .filter((link) => {
                                        const page = Number(link.label);

                                        return (
                                            page === 1 ||
                                            page === clients.last_page ||
                                            Math.abs(
                                                page - clients.current_page,
                                            ) <= 1
                                        );
                                    })
                                    .map((link) => (
                                        <Button
                                            key={link.label}
                                            variant={
                                                link.active
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            size="icon"
                                            asChild
                                        >
                                            <Link
                                                href={link.url ?? '#'}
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
                                    ))}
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
        </>
    );
}
