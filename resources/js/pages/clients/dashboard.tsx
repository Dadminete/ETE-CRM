import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Boxes,
    CalendarDays,
    CircleAlert,
    Gauge,
    PackageCheck,
    ReceiptText,
    UserPlus,
    UserRoundCheck,
    UserRoundX,
    UsersRound,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

type Metric = {
    title: string;
    value: number;
    description: string;
    icon: LucideIcon;
    iconClass: string;
};

type Breakdown = {
    label: string;
    count: number;
};

type ClientRow = {
    id: string;
    codigo_cliente: string;
    nombre: string;
    estado: string;
    fecha_ingreso: string | null;
};

type CurrencySummary = {
    currency: string;
    count: number;
    amount: string;
};

type ServicesSummary = {
    activeSubscriptions: number;
    clientsWithActiveSubscriptions: number;
    equipmentCount: number;
    overdueSubscriptions: number;
    upcomingPayments: {
        id: string;
        numero_contrato: string;
        fecha_proximo_pago: string;
        cliente_id: string;
        codigo_cliente: string;
        cliente: string;
        servicio: string;
    }[];
};

type Props = {
    metrics: {
        totalClients: number;
        activeClients: number;
        inactiveClients: number;
        newThisMonth: number;
    };
    statusBreakdown: Breakdown[];
    categoryBreakdown: Breakdown[];
    recentClients: ClientRow[];
    services: ServicesSummary | null;
    receivables: CurrencySummary[] | null;
    monthlyPayments: CurrencySummary[] | null;
};

const chartColors = [
    'bg-primary',
    'bg-teal-500',
    'bg-sky-500',
    'bg-amber-500',
    'bg-violet-500',
];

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
    }).format(Number.isFinite(amount) ? amount : 0);

    return `${currency} ${formatted}`;
}

function MetricCard({ metric }: { metric: Metric }) {
    const Icon = metric.icon;

    return (
        <Card className="relative overflow-hidden">
            <CardHeader className="flex-row items-start justify-between">
                <div className="space-y-1">
                    <CardDescription>{metric.title}</CardDescription>
                    <CardTitle className="text-3xl tracking-tight">
                        {metric.value.toLocaleString('es-DO')}
                    </CardTitle>
                </div>
                <span
                    className={`flex size-11 items-center justify-center rounded-xl ${metric.iconClass}`}
                >
                    <Icon className="size-5" />
                </span>
            </CardHeader>
            <CardContent>
                <p className="text-xs text-muted-foreground">
                    {metric.description}
                </p>
            </CardContent>
            <div className="absolute inset-x-0 bottom-0 h-0.5 bg-gradient-to-r from-primary/45 via-primary/10 to-transparent" />
        </Card>
    );
}

function BreakdownCard({
    title,
    description,
    items,
    total,
}: {
    title: string;
    description: string;
    items: Breakdown[];
    total: number;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent className="space-y-5">
                {items.length > 0 ? (
                    items.map((item, index) => {
                        const percentage =
                            total > 0 ? (item.count / total) * 100 : 0;

                        return (
                            <div
                                key={item.label}
                                className="grid gap-2"
                            >
                                <div className="flex items-center justify-between gap-3 text-sm">
                                    <span className="truncate font-medium">
                                        {item.label}
                                    </span>
                                    <span className="shrink-0 text-muted-foreground">
                                        {item.count.toLocaleString('es-DO')}
                                    </span>
                                </div>
                                <div
                                    role="progressbar"
                                    aria-label={`${item.label}: ${item.count}`}
                                    aria-valuemin={0}
                                    aria-valuemax={total}
                                    aria-valuenow={item.count}
                                    className="h-2 overflow-hidden rounded-full bg-muted"
                                >
                                    <div
                                        className={`h-full rounded-full transition-[width] ${chartColors[index % chartColors.length]}`}
                                        style={{ width: `${percentage}%` }}
                                    />
                                </div>
                            </div>
                        );
                    })
                ) : (
                    <p className="py-5 text-center text-sm text-muted-foreground">
                        Aún no hay información para mostrar.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

function CurrencySummaryCard({
    title,
    description,
    icon: Icon,
    rows,
}: {
    title: string;
    description: string;
    icon: LucideIcon;
    rows: CurrencySummary[];
}) {
    return (
        <Card>
            <CardHeader className="flex-row items-start justify-between">
                <div className="space-y-1">
                    <CardTitle>{title}</CardTitle>
                    <CardDescription>{description}</CardDescription>
                </div>
                <Icon className="size-5 text-muted-foreground" />
            </CardHeader>
            <CardContent className="space-y-3">
                {rows.length > 0 ? (
                    rows.map((row) => (
                        <div
                            key={row.currency}
                            className="flex items-center justify-between gap-3 rounded-xl border border-border/70 bg-muted/20 p-3"
                        >
                            <div>
                                <p className="font-medium">
                                    {formatAmount(row.amount, row.currency)}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {row.count}{' '}
                                    {row.count === 1 ? 'registro' : 'registros'}
                                </p>
                            </div>
                            <Badge variant="outline">{row.currency}</Badge>
                        </div>
                    ))
                ) : (
                    <p className="py-5 text-center text-sm text-muted-foreground">
                        No hay movimientos registrados para mostrar.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

export default function ClientsDashboard({
    metrics,
    statusBreakdown,
    categoryBreakdown,
    recentClients,
    services,
    receivables,
    monthlyPayments,
}: Props) {
    const metricCards: Metric[] = [
        {
            title: 'Total de clientes',
            value: metrics.totalClients,
            description: 'Registros en la cartera de clientes',
            icon: UsersRound,
            iconClass: 'bg-primary/10 text-primary',
        },
        {
            title: 'Clientes activos',
            value: metrics.activeClients,
            description: 'Clientes con estado activo',
            icon: UserRoundCheck,
            iconClass: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
        },
        {
            title: 'Clientes no activos',
            value: metrics.inactiveClients,
            description: 'Inactivos y clientes en otros estados',
            icon: UserRoundX,
            iconClass: 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
        },
        {
            title: 'Nuevos este mes',
            value: metrics.newThisMonth,
            description: 'Según la fecha de ingreso registrada',
            icon: UserPlus,
            iconClass: 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
        },
    ];

    return (
        <>
            <Head title="Dashboard de clientes" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="flex items-start gap-3">
                        <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-sm">
                            <UsersRound className="size-6" />
                        </span>
                        <div>
                            <p className="text-sm font-medium text-primary">
                                Gestión de clientes
                            </p>
                            <h1 className="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                                Dashboard de clientes
                            </h1>
                            <p className="mt-1 max-w-2xl text-sm text-muted-foreground">
                                Resumen de la cartera, servicios y actividad
                                reciente de tus clientes.
                            </p>
                        </div>
                    </div>
                    <Button asChild className="w-full sm:w-auto">
                        <Link href="/clients">
                            Ver directorio
                            <ArrowRight className="size-4" />
                        </Link>
                    </Button>
                </header>

                <section
                    aria-label="Indicadores principales de clientes"
                    className="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4"
                >
                    {metricCards.map((metric) => (
                        <MetricCard key={metric.title} metric={metric} />
                    ))}
                </section>

                <section className="grid gap-6 xl:grid-cols-2">
                    <BreakdownCard
                        title="Estado de la cartera"
                        description="Distribución de clientes según su estado."
                        items={statusBreakdown}
                        total={metrics.totalClients}
                    />
                    <BreakdownCard
                        title="Tipos de cliente"
                        description="Clasificación de los clientes registrados."
                        items={categoryBreakdown}
                        total={metrics.totalClients}
                    />
                </section>

                <section className="grid gap-6 xl:grid-cols-2">
                    <Card>
                        <CardHeader className="flex-row items-start justify-between">
                            <div className="space-y-1">
                                <CardTitle>Clientes recientes</CardTitle>
                                <CardDescription>
                                    Últimos registros incorporados a la cartera.
                                </CardDescription>
                            </div>
                            <UsersRound className="size-5 text-muted-foreground" />
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {recentClients.length > 0 ? (
                                recentClients.map((client) => (
                                    <Link
                                        key={client.id}
                                        href={`/clients/${client.id}`}
                                        className="flex items-center gap-3 rounded-xl p-2 transition-colors hover:bg-muted/60"
                                    >
                                        <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-xs font-semibold text-primary">
                                            {client.nombre
                                                .split(/\s+/)
                                                .slice(0, 2)
                                                .map((part) => part[0])
                                                .join('')
                                                .toUpperCase()}
                                        </span>
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate text-sm font-medium">
                                                {client.nombre}
                                            </span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {client.codigo_cliente} ·{' '}
                                                {formatDate(client.fecha_ingreso)}
                                            </span>
                                        </span>
                                        <Badge
                                            variant={
                                                client.estado.toLowerCase() ===
                                                'activo'
                                                    ? 'secondary'
                                                    : 'outline'
                                            }
                                        >
                                            {client.estado
                                                .charAt(0)
                                                .toUpperCase() +
                                                client.estado.slice(1)}
                                        </Badge>
                                    </Link>
                                ))
                            ) : (
                                <p className="py-8 text-center text-sm text-muted-foreground">
                                    Aún no hay clientes registrados.
                                </p>
                            )}
                            <Button
                                variant="ghost"
                                size="sm"
                                asChild
                                className="mt-2 w-full justify-between"
                            >
                                <Link href="/clients">
                                    Explorar todos los clientes
                                    <ArrowRight className="size-4" />
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>

                    {services && (
                        <Card>
                            <CardHeader className="flex-row items-start justify-between">
                                <div className="space-y-1">
                                    <CardTitle>Servicios y equipos</CardTitle>
                                    <CardDescription>
                                        Resumen de las instalaciones asociadas
                                        a clientes.
                                    </CardDescription>
                                </div>
                                <PackageCheck className="size-5 text-muted-foreground" />
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-2 gap-3">
                                    <div className="rounded-xl border border-border/70 bg-muted/20 p-3">
                                        <div className="flex items-center gap-2 text-muted-foreground">
                                            <Gauge className="size-4" />
                                            <span className="text-xs">
                                                Suscripciones activas
                                            </span>
                                        </div>
                                        <p className="mt-2 text-2xl font-semibold">
                                            {services.activeSubscriptions.toLocaleString(
                                                'es-DO',
                                            )}
                                        </p>
                                    </div>
                                    <div className="rounded-xl border border-border/70 bg-muted/20 p-3">
                                        <div className="flex items-center gap-2 text-muted-foreground">
                                            <Boxes className="size-4" />
                                            <span className="text-xs">
                                                Equipos registrados
                                            </span>
                                        </div>
                                        <p className="mt-2 text-2xl font-semibold">
                                            {services.equipmentCount.toLocaleString(
                                                'es-DO',
                                            )}
                                        </p>
                                    </div>
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    <Badge variant="secondary">
                                        {services.clientsWithActiveSubscriptions}{' '}
                                        {services.clientsWithActiveSubscriptions ===
                                        1
                                            ? 'cliente con servicio'
                                            : 'clientes con servicio'}
                                    </Badge>
                                    <Badge
                                        variant={
                                            services.overdueSubscriptions > 0
                                                ? 'destructive'
                                                : 'outline'
                                        }
                                    >
                                        <CircleAlert className="size-3" />
                                        {services.overdueSubscriptions}{' '}
                                        {services.overdueSubscriptions === 1
                                            ? 'vencimiento atrasado'
                                            : 'vencimientos atrasados'}
                                    </Badge>
                                </div>

                                <div className="border-t border-border/70 pt-3">
                                    <div className="mb-2 flex items-center justify-between gap-3">
                                        <div>
                                            <h3 className="text-sm font-semibold">
                                                Próximos vencimientos
                                            </h3>
                                            <p className="text-xs text-muted-foreground">
                                                Fechas programadas para los
                                                próximos 7 días.
                                            </p>
                                        </div>
                                        <CalendarDays className="size-4 text-muted-foreground" />
                                    </div>
                                    {services.upcomingPayments.length > 0 ? (
                                        <div className="space-y-1">
                                            {services.upcomingPayments.map(
                                                (payment) => (
                                                    <Link
                                                        key={payment.id}
                                                        href={`/clients/${payment.cliente_id}`}
                                                        className="flex items-center justify-between gap-3 rounded-lg px-2 py-2 text-sm transition-colors hover:bg-muted/60"
                                                    >
                                                        <span className="min-w-0">
                                                            <span className="block truncate font-medium">
                                                                {payment.cliente}
                                                            </span>
                                                            <span className="block truncate text-xs text-muted-foreground">
                                                                {payment.servicio}{' '}
                                                                ·{' '}
                                                                {payment.numero_contrato}
                                                            </span>
                                                        </span>
                                                        <span className="shrink-0 text-right text-xs text-muted-foreground">
                                                            {formatDate(
                                                                payment.fecha_proximo_pago,
                                                            )}
                                                        </span>
                                                    </Link>
                                                ),
                                            )}
                                        </div>
                                    ) : (
                                        <p className="py-4 text-center text-sm text-muted-foreground">
                                            No hay vencimientos programados
                                            para los próximos días.
                                        </p>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    )}
                </section>

                {(receivables !== null || monthlyPayments !== null) && (
                    <section className="grid gap-6 xl:grid-cols-2">
                        {receivables !== null && (
                            <CurrencySummaryCard
                                title="Cuentas por cobrar"
                                description="Balances pendientes agrupados por moneda."
                                icon={ReceiptText}
                                rows={receivables}
                            />
                        )}
                        {monthlyPayments !== null && (
                            <CurrencySummaryCard
                                title="Pagos de este mes"
                                description="Pagos confirmados agrupados por moneda."
                                icon={Wallet}
                                rows={monthlyPayments}
                            />
                        )}
                    </section>
                )}
            </div>
        </>
    );
}
