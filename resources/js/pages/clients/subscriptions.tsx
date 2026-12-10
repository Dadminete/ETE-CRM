import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarClock,
    CalendarDays,
    CircleAlert,
    Gauge,
    Search,
    X,
} from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';

type SubscriptionRow = {
    id: string;
    cliente_id: string;
    codigo_cliente: string;
    cliente: string;
    numero_contrato: string;
    servicio: string | null;
    plan: string | null;
    fecha_inicio: string;
    fecha_vencimiento: string | null;
    fecha_proximo_pago: string | null;
    estado: string;
    precio_mensual: string;
    moneda: string;
};

type Props = {
    subscriptions: CatalogPaginationData & { data: SubscriptionRow[] };
    filters: {
        search: string;
        estado: string;
        per_page: number;
    };
    statuses: string[];
    metrics: {
        total: number;
        active: number;
        upcoming: number;
        overdue: number;
    };
};

const subscriptionStatusLabel = (status: string): string =>
    status.charAt(0).toUpperCase() + status.slice(1);

function formatDate(value: string | null): string {
    if (!value) {
        return 'Sin fecha';
    }

    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    return new Intl.DateTimeFormat('es-DO', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(year, month - 1, day));
}

function formatAmount(value: string, currency: string): string {
    const amount = Number(value);
    const formatted = new Intl.NumberFormat('es-DO', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount);

    return Number.isFinite(amount)
        ? `${currency} ${formatted}`
        : `${currency} ${value}`;
}

function isOverdue(value: string | null): boolean {
    if (value === null) {
        return false;
    }

    const now = new Date();
    const today = [
        now.getFullYear(),
        String(now.getMonth() + 1).padStart(2, '0'),
        String(now.getDate()).padStart(2, '0'),
    ].join('-');

    return value.slice(0, 10) < today;
}

function MetricCard({
    title,
    value,
    caption,
    icon: Icon,
    tone,
}: {
    title: string;
    value: number;
    caption: string;
    icon: typeof Gauge;
    tone: string;
}) {
    return (
        <Card>
            <CardHeader className="flex-row items-start justify-between">
                <div className="space-y-1">
                    <CardDescription>{title}</CardDescription>
                    <CardTitle className="text-3xl tracking-tight">
                        {value.toLocaleString('es-DO')}
                    </CardTitle>
                </div>
                <span
                    className={`flex size-10 items-center justify-center rounded-xl ${tone}`}
                >
                    <Icon className="size-5" />
                </span>
            </CardHeader>
            <CardContent>
                <p className="text-xs text-muted-foreground">{caption}</p>
            </CardContent>
        </Card>
    );
}

export default function ClientSubscriptions({
    subscriptions,
    filters,
    statuses,
    metrics,
}: Props) {
    const [searchTerm, setSearchTerm] = useState(filters.search);
    const [selectedStatus, setSelectedStatus] = useState(filters.estado);

    useEffect(() => {
        setSearchTerm(filters.search);
        setSelectedStatus(filters.estado);
    }, [filters.estado, filters.search]);

    function submitFilters(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        router.get(
            '/clients/subscriptions',
            {
                search: searchTerm.trim(),
                estado: selectedStatus,
                per_page: filters.per_page,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function clearFilters(): void {
        setSearchTerm('');
        setSelectedStatus('all');
        router.get(
            '/clients/subscriptions',
            { estado: 'all', per_page: filters.per_page },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    const metricsCards = [
        {
            title: 'Suscripciones',
            value: metrics.total,
            caption: 'Contratos registrados',
            icon: CalendarDays,
            tone: 'bg-primary/10 text-primary',
        },
        {
            title: 'Activas',
            value: metrics.active,
            caption: 'Servicios actualmente activos',
            icon: Gauge,
            tone: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
        },
        {
            title: 'Próximos 7 días',
            value: metrics.upcoming,
            caption: 'Fechas de pago programadas',
            icon: CalendarClock,
            tone: 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
        },
        {
            title: 'Fecha vencida',
            value: metrics.overdue,
            caption: 'Suscripciones activas con pago anterior a hoy',
            icon: CircleAlert,
            tone: 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
        },
    ];

    return (
        <>
            <Head title="Suscripciones de clientes" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="flex items-start gap-3">
                        <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-sm">
                            <CalendarDays className="size-6" />
                        </span>
                        <div>
                            <p className="text-sm font-medium text-primary">
                                Clientes y servicios
                            </p>
                            <h1 className="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                                Suscripciones
                            </h1>
                            <p className="mt-1 max-w-2xl text-sm text-muted-foreground">
                                Consulta contratos, planes y fechas de cobro
                                programadas de tus clientes.
                            </p>
                        </div>
                    </div>
                    <Button
                        variant="outline"
                        asChild
                        className="w-full sm:w-auto"
                    >
                        <Link href="/clients/equipment-services">
                            Gestionar equipos y servicios
                            <ArrowRight className="size-4" />
                        </Link>
                    </Button>
                </header>

                <section
                    aria-label="Indicadores de suscripciones"
                    className="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4"
                >
                    {metricsCards.map((metric) => (
                        <MetricCard key={metric.title} {...metric} />
                    ))}
                </section>

                <Card>
                    <CardHeader>
                        <CardTitle>Listado de suscripciones</CardTitle>
                        <CardDescription>
                            Busca por cliente, código, contrato, servicio o
                            plan; filtra por estado.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submitFilters}
                            className="mb-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_220px_auto_auto]"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="subscription-search">
                                    Buscar
                                </Label>
                                <div className="relative">
                                    <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        id="subscription-search"
                                        value={searchTerm}
                                        onChange={(event) =>
                                            setSearchTerm(event.target.value)
                                        }
                                        placeholder="Cliente, contrato, servicio..."
                                        className="pl-9"
                                    />
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="subscription-status">
                                    Estado
                                </Label>
                                <NativeSelect
                                    id="subscription-status"
                                    value={selectedStatus}
                                    onChange={(event) =>
                                        setSelectedStatus(event.target.value)
                                    }
                                >
                                    <option value="all">
                                        Todos los estados
                                    </option>
                                    {statuses.map((status) => (
                                        <option key={status} value={status}>
                                            {subscriptionStatusLabel(status)}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </div>
                            <Button type="submit" className="self-end">
                                <Search className="size-4" />
                                Filtrar
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                className="self-end"
                                onClick={clearFilters}
                                disabled={
                                    searchTerm === '' &&
                                    selectedStatus === 'all'
                                }
                            >
                                <X className="size-4" />
                                Limpiar
                            </Button>
                        </form>

                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[980px] text-left text-sm">
                                <thead>
                                    <tr className="border-b text-xs text-muted-foreground">
                                        <th className="pr-4 pb-3 font-medium">
                                            Cliente
                                        </th>
                                        <th className="pr-4 pb-3 font-medium">
                                            Contrato
                                        </th>
                                        <th className="pr-4 pb-3 font-medium">
                                            Servicio / plan
                                        </th>
                                        <th className="pr-4 pb-3 font-medium">
                                            Precio mensual
                                        </th>
                                        <th className="pr-4 pb-3 font-medium">
                                            Estado
                                        </th>
                                        <th className="pr-4 pb-3 font-medium">
                                            Próximo cobro
                                        </th>
                                        <th className="pb-3 text-right font-medium">
                                            Acción
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {subscriptions.data.map((subscription) => {
                                        const overdue =
                                            subscription.estado.toLowerCase() ===
                                                'activo' &&
                                            isOverdue(
                                                subscription.fecha_proximo_pago,
                                            );

                                        return (
                                            <tr
                                                key={subscription.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="py-4 pr-4">
                                                    <Link
                                                        href={`/clients/${subscription.cliente_id}`}
                                                        className="group"
                                                    >
                                                        <span className="block font-medium group-hover:text-primary">
                                                            {
                                                                subscription.cliente
                                                            }
                                                        </span>
                                                        <span className="text-xs text-muted-foreground">
                                                            {
                                                                subscription.codigo_cliente
                                                            }
                                                        </span>
                                                    </Link>
                                                </td>
                                                <td className="py-4 pr-4 font-medium">
                                                    <span className="block">
                                                        {
                                                            subscription.numero_contrato
                                                        }
                                                    </span>
                                                    <span className="text-xs font-normal text-muted-foreground">
                                                        Desde{' '}
                                                        {formatDate(
                                                            subscription.fecha_inicio,
                                                        )}
                                                    </span>
                                                </td>
                                                <td className="py-4 pr-4">
                                                    <span className="block font-medium">
                                                        {subscription.servicio ??
                                                            'Servicio'}
                                                    </span>
                                                    <span className="text-xs text-muted-foreground">
                                                        {subscription.plan ??
                                                            'Sin plan asociado'}
                                                    </span>
                                                </td>
                                                <td className="py-4 pr-4 whitespace-nowrap">
                                                    {formatAmount(
                                                        subscription.precio_mensual,
                                                        subscription.moneda,
                                                    )}
                                                </td>
                                                <td className="py-4 pr-4">
                                                    <Badge
                                                        variant={
                                                            subscription.estado.toLowerCase() ===
                                                            'activo'
                                                                ? 'secondary'
                                                                : 'outline'
                                                        }
                                                    >
                                                        {subscriptionStatusLabel(
                                                            subscription.estado,
                                                        )}
                                                    </Badge>
                                                </td>
                                                <td
                                                    className={`py-4 pr-4 whitespace-nowrap ${overdue ? 'font-medium text-destructive' : 'text-muted-foreground'}`}
                                                >
                                                    {subscription.fecha_proximo_pago
                                                        ? formatDate(
                                                              subscription.fecha_proximo_pago,
                                                          )
                                                        : 'Sin fecha definida'}
                                                    {overdue && (
                                                        <span className="mt-1 block text-xs">
                                                            Fecha vencida
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="py-4 text-right">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={`/clients/${subscription.cliente_id}/equipment-services`}
                                                        >
                                                            Gestionar
                                                        </Link>
                                                    </Button>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                    {subscriptions.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={7}
                                                className="py-12 text-center text-muted-foreground"
                                            >
                                                No se encontraron suscripciones
                                                con esos filtros.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <CatalogPagination
                            pagination={subscriptions}
                            itemLabel="suscripciones"
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
