import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarDays,
    Check,
    CircleDollarSign,
    CreditCard,
    FileText,
    MapPin,
    Mail,
    Package,
    Phone,
    Receipt,
    Router,
    ShieldAlert,
    UserRound,
    UsersRound,
    Wallet,
    Wifi,
    type LucideIcon,
} from 'lucide-react';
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

type ClientProfile = {
    id: string;
    codigo_cliente: string;
    cedula: string | null;
    nombre: string;
    apellidos: string;
    telefono: string | null;
    telefono_secundario: string | null;
    email: string | null;
    direccion: string | null;
    sector_barrio: string | null;
    ciudad: string | null;
    provincia: string | null;
    codigo_postal: string | null;
    coordenadas_lat: string | null;
    coordenadas_lng: string | null;
    fecha_suscripcion: string | null;
    sexo: string | null;
    photo_url: string | null;
    contacto: string | null;
    contacto_emergencia: string | null;
    telefono_emergencia: string | null;
    referencia_direccion: string | null;
    tipo_cliente: string;
    categoria_cliente: string;
    estado: string;
    motivo_estado: string | null;
    limite_crediticio: string;
    credito_disponible: string;
    dias_credito: number;
    descuento_porcentaje: string;
    notas: string | null;
    fecha_ingreso: string | null;
    created_at: string | null;
    updated_at: string | null;
    referrer: {
        id: string;
        codigo_cliente: string;
        nombre: string;
    } | null;
};

type SubscriptionRow = {
    id: string;
    numero_contrato: string;
    servicio: string | null;
    tipo_servicio: string | null;
    categoria_servicio: string | null;
    plan: string | null;
    categoria_plan: string | null;
    velocidad_subida_kbps: number | null;
    velocidad_bajada_mbps: number | null;
    estado: string;
    fecha_inicio: string;
    fecha_vencimiento: string | null;
    fecha_instalacion: string | null;
    fecha_proximo_pago: string | null;
    precio_mensual: string;
    descuento_aplicado: string;
    dia_facturacion: number;
    tipo_conexion: string | null;
    mikrotik_identificador: string | null;
    mikrotik_estado: string | null;
    notas_instalacion: string | null;
    notas_servicio: string | null;
};

type EquipmentRow = {
    id: string;
    suscripcion_id: string | null;
    contrato: string | null;
    tipo: string;
    marca: string | null;
    modelo: string | null;
    numero_serie: string | null;
    mac_address: string | null;
    fecha_instalacion: string | null;
    estado: string;
    notas: string | null;
    wifi_photo_url: string | null;
    cpe_photo_url: string | null;
};

type ContractRow = {
    id: string;
    numero_contrato: string;
    servicio: string | null;
    fecha_inicio: string;
    fecha_fin: string | null;
    estado: string;
    precio_mensual: string;
    direccion_instalacion: string | null;
    observaciones: string | null;
};

type InvoiceDetail = {
    concepto: string;
    cantidad: string;
    precio_unitario: string;
    descuento: string;
    impuesto: string;
    total: string;
};

type InvoiceRow = {
    id: string;
    numero_factura: string;
    tipo: string;
    fecha: string;
    fecha_vencimiento: string | null;
    periodo_inicio: string | null;
    periodo_fin: string | null;
    subtotal: string;
    descuento: string;
    itbis: string;
    total: string;
    estado: string;
    forma_pago: string | null;
    observaciones: string | null;
    detalles: InvoiceDetail[];
};

type PaymentRow = {
    id: string;
    numero_pago: string;
    numero_factura: string | null;
    fecha_pago: string;
    monto: string;
    descuento: string;
    moneda: string;
    metodo_pago: string;
    numero_referencia: string | null;
    estado: string;
    observaciones: string | null;
};

type ReceivableRow = {
    id: string;
    numero_documento: string;
    fecha_emision: string;
    fecha_vencimiento: string | null;
    monto_original: string;
    monto_pendiente: string;
    moneda: string;
    estado: string;
    dias_vencido: number;
};

type Props = {
    client: ClientProfile;
    subscriptions: SubscriptionRow[];
    equipments: EquipmentRow[];
    contracts: ContractRow[];
    invoices: InvoiceRow[];
    invoiceSummary: { count: number | string; total: string };
    payments: PaymentRow[];
    receivables: ReceivableRow[];
    access: {
        services: boolean;
        invoices: boolean;
        payments: boolean;
    };
};

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    const datePart = value.slice(0, 10);
    const date = new Date(`${datePart}T00:00:00`);

    return Number.isNaN(date.getTime())
        ? value
        : new Intl.DateTimeFormat('es-DO', {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
          }).format(date);
}

function formatCurrency(
    value: string | number | null,
    currency = 'DOP',
): string {
    if (value === null || value === '') {
        return '—';
    }

    return new Intl.NumberFormat('es-DO', {
        style: 'currency',
        currency,
    }).format(Number(value));
}

function readable(value: string | number | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return String(value);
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
            <Icon className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
            <div className="min-w-0">
                <p className="text-xs text-muted-foreground">{label}</p>
                <p className="text-sm font-medium break-words">{value}</p>
            </div>
        </div>
    );
}

function SectionTitle({
    icon: Icon,
    title,
    description,
    action,
}: {
    icon: LucideIcon;
    title: string;
    description?: string;
    action?: React.ReactNode;
}) {
    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <CardTitle className="flex items-center gap-2">
                    <Icon className="size-5 text-primary" />
                    {title}
                </CardTitle>
                {description && (
                    <CardDescription className="mt-1">
                        {description}
                    </CardDescription>
                )}
            </div>
            {action}
        </div>
    );
}

export default function ClientShow({
    client,
    subscriptions,
    equipments,
    contracts,
    invoices,
    invoiceSummary,
    payments,
    receivables,
    access,
}: Props) {
    const getInitials = useInitials();
    const fullName = `${client.nombre} ${client.apellidos}`;
    const activeSubscriptions = subscriptions.filter(
        (subscription) => subscription.estado.toLowerCase() === 'activo',
    ).length;
    const receivableTotal = receivables.reduce(
        (total, receivable) => total + Number(receivable.monto_pendiente),
        0,
    );
    const address = [
        client.direccion,
        client.sector_barrio,
        client.ciudad,
        client.provincia,
        client.codigo_postal,
    ]
        .filter(Boolean)
        .join(', ');

    return (
        <>
            <Head title={`Cliente: ${fullName}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-start gap-3">
                        <Button
                            variant="outline"
                            size="icon"
                            asChild
                            aria-label="Volver a clientes"
                        >
                            <Link href="/clients">
                                <ArrowLeft className="size-4" />
                            </Link>
                        </Button>
                        <div>
                            <p className="mb-1 text-sm text-muted-foreground">
                                Clientes / Perfil
                            </p>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Perfil del cliente
                            </h1>
                        </div>
                    </div>
                    {access.services && (
                        <Button variant="outline" asChild>
                            <Link
                                href={`/clients/${client.id}/equipment-services`}
                            >
                                <Router className="size-4" />
                                Gestionar servicios y equipos
                            </Link>
                        </Button>
                    )}
                </header>

                <section className="grid gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(320px,0.8fr)]">
                    <Card>
                        <CardContent className="flex flex-col gap-5 pt-6 sm:flex-row sm:items-center">
                            <Avatar className="size-24">
                                <AvatarImage
                                    src={client.photo_url ?? undefined}
                                    alt={fullName}
                                />
                                <AvatarFallback className="text-2xl">
                                    {getInitials(fullName)}
                                </AvatarFallback>
                            </Avatar>
                            <div className="min-w-0 flex-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <h2 className="text-xl font-semibold">
                                        {fullName}
                                    </h2>
                                    <Badge
                                        variant="outline"
                                        className={
                                            client.estado.toLowerCase() ===
                                            'activo'
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                : 'border-amber-200 bg-amber-50 text-amber-800'
                                        }
                                    >
                                        {client.estado}
                                    </Badge>
                                </div>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Código: {client.codigo_cliente}
                                </p>
                                <div className="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                                    {client.telefono && (
                                        <a
                                            href={`tel:${client.telefono}`}
                                            className="inline-flex items-center gap-2 text-primary hover:underline"
                                        >
                                            <Phone className="size-4" />
                                            {client.telefono}
                                        </a>
                                    )}
                                    {client.email && (
                                        <a
                                            href={`mailto:${client.email}`}
                                            className="inline-flex items-center gap-2 text-primary hover:underline"
                                        >
                                            <Mail className="size-4" />
                                            {client.email}
                                        </a>
                                    )}
                                </div>
                                {address && (
                                    <p className="mt-3 flex items-start gap-2 text-sm text-muted-foreground">
                                        <MapPin className="mt-0.5 size-4 shrink-0" />
                                        {address}
                                    </p>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <SectionTitle
                                icon={CreditCard}
                                title="Resumen de cuenta"
                                description="Crédito, servicios y facturación del cliente."
                            />
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2">
                            <InfoItem
                                icon={Wallet}
                                label="Límite de crédito"
                                value={formatCurrency(client.limite_crediticio)}
                            />
                            <InfoItem
                                icon={CircleDollarSign}
                                label="Crédito disponible"
                                value={formatCurrency(
                                    client.credito_disponible,
                                )}
                            />
                            <InfoItem
                                icon={Wifi}
                                label="Servicios activos"
                                value={
                                    access.services
                                        ? String(activeSubscriptions)
                                        : 'Sin permiso'
                                }
                            />
                            <InfoItem
                                icon={Receipt}
                                label="Facturas registradas"
                                value={
                                    access.invoices
                                        ? String(invoiceSummary.count)
                                        : 'Sin permiso'
                                }
                            />
                            <InfoItem
                                icon={CircleDollarSign}
                                label="Total facturado"
                                value={
                                    access.invoices
                                        ? formatCurrency(invoiceSummary.total)
                                        : 'Sin permiso'
                                }
                            />
                            <InfoItem
                                icon={Wallet}
                                label="Balance pendiente"
                                value={
                                    access.invoices
                                        ? formatCurrency(receivableTotal)
                                        : 'Sin permiso'
                                }
                            />
                        </CardContent>
                    </Card>
                </section>

                <section className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <SectionTitle
                                icon={UserRound}
                                title="Información del cliente"
                                description="Datos personales y condiciones registradas."
                            />
                        </CardHeader>
                        <CardContent className="grid gap-5 sm:grid-cols-2">
                            <InfoItem
                                icon={UserRound}
                                label="Cédula"
                                value={readable(client.cedula)}
                            />
                            <InfoItem
                                icon={UsersRound}
                                label="Sexo"
                                value={readable(client.sexo)}
                            />
                            <InfoItem
                                icon={UsersRound}
                                label="Tipo de cliente"
                                value={client.tipo_cliente}
                            />
                            <InfoItem
                                icon={UsersRound}
                                label="Categoría"
                                value={client.categoria_cliente}
                            />
                            <InfoItem
                                icon={CalendarDays}
                                label="Fecha de suscripción"
                                value={formatDate(client.fecha_suscripcion)}
                            />
                            <InfoItem
                                icon={CalendarDays}
                                label="Fecha de ingreso"
                                value={formatDate(client.fecha_ingreso)}
                            />
                            <InfoItem
                                icon={CreditCard}
                                label="Días de crédito"
                                value={String(client.dias_credito)}
                            />
                            <InfoItem
                                icon={CircleDollarSign}
                                label="Descuento"
                                value={`${client.descuento_porcentaje}%`}
                            />
                            <InfoItem
                                icon={UserRound}
                                label="Cliente referido por"
                                value={
                                    client.referrer
                                        ? `${client.referrer.nombre} (${client.referrer.codigo_cliente})`
                                        : '—'
                                }
                            />
                            <InfoItem
                                icon={CalendarDays}
                                label="Última actualización"
                                value={formatDate(client.updated_at)}
                            />
                            {client.motivo_estado && (
                                <InfoItem
                                    icon={ShieldAlert}
                                    label="Último motivo de inactivación"
                                    value={client.motivo_estado}
                                />
                            )}
                            <InfoItem
                                icon={MapPin}
                                label="Coordenadas"
                                value={
                                    client.coordenadas_lat &&
                                    client.coordenadas_lng
                                        ? `${client.coordenadas_lat}, ${client.coordenadas_lng}`
                                        : '—'
                                }
                            />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <SectionTitle
                                icon={Phone}
                                title="Contacto y dirección"
                            />
                        </CardHeader>
                        <CardContent className="grid gap-5 sm:grid-cols-2">
                            <InfoItem
                                icon={Phone}
                                label="Teléfono secundario"
                                value={readable(client.telefono_secundario)}
                            />
                            <InfoItem
                                icon={MapPin}
                                label="Dirección"
                                value={readable(client.direccion)}
                            />
                            <InfoItem
                                icon={MapPin}
                                label="Sector / barrio"
                                value={readable(client.sector_barrio)}
                            />
                            <InfoItem
                                icon={MapPin}
                                label="Ciudad"
                                value={readable(client.ciudad)}
                            />
                            <InfoItem
                                icon={MapPin}
                                label="Provincia"
                                value={readable(client.provincia)}
                            />
                            <InfoItem
                                icon={MapPin}
                                label="Código postal"
                                value={readable(client.codigo_postal)}
                            />
                            <InfoItem
                                icon={UserRound}
                                label="Contacto principal"
                                value={readable(client.contacto)}
                            />
                            <InfoItem
                                icon={UserRound}
                                label="Contacto de emergencia"
                                value={readable(client.contacto_emergencia)}
                            />
                            <InfoItem
                                icon={Phone}
                                label="Teléfono de emergencia"
                                value={readable(client.telefono_emergencia)}
                            />
                            <InfoItem
                                icon={MapPin}
                                label="Referencia de dirección"
                                value={readable(client.referencia_direccion)}
                            />
                        </CardContent>
                    </Card>
                </section>

                {client.notas && (
                    <Card>
                        <CardHeader>
                            <SectionTitle
                                icon={FileText}
                                title="Notas del cliente"
                            />
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm whitespace-pre-wrap text-muted-foreground">
                                {client.notas}
                            </p>
                        </CardContent>
                    </Card>
                )}

                <section className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <SectionTitle
                                icon={Wifi}
                                title="Planes y servicios"
                                description={
                                    access.services
                                        ? `${subscriptions.length} suscripciones registradas`
                                        : 'El acceso a servicios está restringido para tu cuenta.'
                                }
                            />
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {access.services ? (
                                subscriptions.length > 0 ? (
                                    subscriptions.map((subscription) => (
                                        <div
                                            key={subscription.id}
                                            className="rounded-lg border p-4"
                                        >
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div>
                                                    <p className="font-medium">
                                                        {subscription.servicio ??
                                                            'Servicio sin especificar'}
                                                    </p>
                                                    <p className="text-sm text-muted-foreground">
                                                        Contrato{' '}
                                                        {
                                                            subscription.numero_contrato
                                                        }
                                                    </p>
                                                </div>
                                                <Badge variant="outline">
                                                    {subscription.estado}
                                                </Badge>
                                            </div>
                                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                                <InfoItem
                                                    icon={Package}
                                                    label="Plan"
                                                    value={readable(
                                                        subscription.plan,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={Wifi}
                                                    label="Velocidad"
                                                    value={
                                                        subscription.velocidad_bajada_mbps !==
                                                            null &&
                                                        subscription.velocidad_subida_kbps !==
                                                            null
                                                            ? `${subscription.velocidad_bajada_mbps} Mbps / ${subscription.velocidad_subida_kbps} Kbps`
                                                            : '—'
                                                    }
                                                />
                                                <InfoItem
                                                    icon={CircleDollarSign}
                                                    label="Precio mensual"
                                                    value={formatCurrency(
                                                        subscription.precio_mensual,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={CalendarDays}
                                                    label="Próximo pago"
                                                    value={formatDate(
                                                        subscription.fecha_proximo_pago,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={CalendarDays}
                                                    label="Inicio / instalación"
                                                    value={`${formatDate(subscription.fecha_inicio)} / ${formatDate(subscription.fecha_instalacion)}`}
                                                />
                                                <InfoItem
                                                    icon={CalendarDays}
                                                    label="Fin de servicio"
                                                    value={formatDate(
                                                        subscription.fecha_vencimiento,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={Router}
                                                    label="Identificador de red"
                                                    value={readable(
                                                        subscription.mikrotik_identificador,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={Wifi}
                                                    label="Estado de red / conexión"
                                                    value={`${readable(subscription.mikrotik_estado)} / ${readable(subscription.tipo_conexion)}`}
                                                />
                                            </div>
                                            {(subscription.notas_servicio ||
                                                subscription.notas_instalacion) && (
                                                <p className="mt-4 border-t pt-3 text-sm text-muted-foreground">
                                                    {[
                                                        subscription.notas_servicio,
                                                        subscription.notas_instalacion,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </p>
                                            )}
                                        </div>
                                    ))
                                ) : (
                                    <EmptyState text="Este cliente todavía no tiene suscripciones registradas." />
                                )
                            ) : (
                                <RestrictedState text="No tienes permiso para consultar los planes y servicios de este cliente." />
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <SectionTitle
                                icon={Router}
                                title="Equipos instalados"
                                description={
                                    access.services
                                        ? `${equipments.length} equipos registrados`
                                        : 'El acceso a equipos está restringido para tu cuenta.'
                                }
                            />
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {access.services ? (
                                equipments.length > 0 ? (
                                    equipments.map((equipment) => (
                                        <div
                                            key={equipment.id}
                                            className="rounded-lg border p-4"
                                        >
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div>
                                                    <p className="font-medium">
                                                        {[
                                                            equipment.tipo,
                                                            equipment.marca,
                                                            equipment.modelo,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(' ')}
                                                    </p>
                                                    <p className="text-sm text-muted-foreground">
                                                        {equipment.contrato
                                                            ? `Contrato ${equipment.contrato}`
                                                            : 'Sin contrato asociado'}
                                                    </p>
                                                </div>
                                                <Badge variant="outline">
                                                    {equipment.estado}
                                                </Badge>
                                            </div>
                                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                                <InfoItem
                                                    icon={Package}
                                                    label="Número de serie"
                                                    value={readable(
                                                        equipment.numero_serie,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={Wifi}
                                                    label="Dirección MAC"
                                                    value={readable(
                                                        equipment.mac_address,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={CalendarDays}
                                                    label="Instalación"
                                                    value={formatDate(
                                                        equipment.fecha_instalacion,
                                                    )}
                                                />
                                            </div>
                                            {(equipment.wifi_photo_url ||
                                                equipment.cpe_photo_url) && (
                                                <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                                    {equipment.wifi_photo_url && (
                                                        <img
                                                            src={
                                                                equipment.wifi_photo_url
                                                            }
                                                            alt={`Foto WiFi ${equipment.tipo}`}
                                                            className="h-36 w-full rounded-md border object-contain"
                                                        />
                                                    )}
                                                    {equipment.cpe_photo_url && (
                                                        <img
                                                            src={
                                                                equipment.cpe_photo_url
                                                            }
                                                            alt={`Foto CPE ${equipment.tipo}`}
                                                            className="h-36 w-full rounded-md border object-contain"
                                                        />
                                                    )}
                                                </div>
                                            )}
                                            {equipment.notas && (
                                                <p className="mt-4 border-t pt-3 text-sm text-muted-foreground">
                                                    {equipment.notas}
                                                </p>
                                            )}
                                        </div>
                                    ))
                                ) : (
                                    <EmptyState text="Este cliente todavía no tiene equipos registrados." />
                                )
                            ) : (
                                <RestrictedState text="No tienes permiso para consultar los equipos de este cliente." />
                            )}
                        </CardContent>
                    </Card>
                </section>

                <Card>
                    <CardHeader>
                        <SectionTitle
                            icon={FileText}
                            title="Contratos"
                            description={
                                access.services
                                    ? `${contracts.length} contratos registrados`
                                    : 'El acceso a contratos está restringido para tu cuenta.'
                            }
                        />
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {access.services ? (
                            contracts.length > 0 ? (
                                contracts.map((contract) => (
                                    <div
                                        key={contract.id}
                                        className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-4"
                                    >
                                        <InfoItem
                                            icon={FileText}
                                            label="Contrato / servicio"
                                            value={`${contract.numero_contrato} / ${readable(contract.servicio)}`}
                                        />
                                        <InfoItem
                                            icon={CalendarDays}
                                            label="Vigencia"
                                            value={`${formatDate(contract.fecha_inicio)} – ${formatDate(contract.fecha_fin)}`}
                                        />
                                        <InfoItem
                                            icon={CircleDollarSign}
                                            label="Precio mensual"
                                            value={formatCurrency(
                                                contract.precio_mensual,
                                            )}
                                        />
                                        <InfoItem
                                            icon={Check}
                                            label="Estado"
                                            value={contract.estado}
                                        />
                                        {contract.direccion_instalacion && (
                                            <p className="text-sm text-muted-foreground sm:col-span-2">
                                                Instalación:{' '}
                                                {contract.direccion_instalacion}
                                            </p>
                                        )}
                                        {contract.observaciones && (
                                            <p className="text-sm text-muted-foreground sm:col-span-2">
                                                {contract.observaciones}
                                            </p>
                                        )}
                                    </div>
                                ))
                            ) : (
                                <EmptyState text="No hay contratos registrados para este cliente." />
                            )
                        ) : (
                            <RestrictedState text="No tienes permiso para consultar los contratos de este cliente." />
                        )}
                    </CardContent>
                </Card>

                <section className="grid gap-6 xl:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <SectionTitle
                                icon={Receipt}
                                title="Facturas"
                                description={
                                    access.invoices
                                        ? `${invoiceSummary.count} facturas · ${formatCurrency(invoiceSummary.total)} facturado`
                                        : 'El acceso a facturación está restringido para tu cuenta.'
                                }
                            />
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {access.invoices ? (
                                invoices.length > 0 ? (
                                    invoices.map((invoice) => (
                                        <div
                                            key={invoice.id}
                                            className="rounded-lg border p-4"
                                        >
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div>
                                                    <p className="font-medium">
                                                        {invoice.numero_factura}
                                                    </p>
                                                    <p className="text-sm text-muted-foreground">
                                                        {invoice.tipo} ·{' '}
                                                        {formatDate(
                                                            invoice.fecha,
                                                        )}
                                                    </p>
                                                </div>
                                                <Badge variant="outline">
                                                    {invoice.estado}
                                                </Badge>
                                            </div>
                                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                                <InfoItem
                                                    icon={CircleDollarSign}
                                                    label="Total"
                                                    value={formatCurrency(
                                                        invoice.total,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={CalendarDays}
                                                    label="Vencimiento"
                                                    value={formatDate(
                                                        invoice.fecha_vencimiento,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={CreditCard}
                                                    label="Forma de pago"
                                                    value={readable(
                                                        invoice.forma_pago,
                                                    )}
                                                />
                                                <InfoItem
                                                    icon={CalendarDays}
                                                    label="Período facturado"
                                                    value={`${formatDate(invoice.periodo_inicio)} – ${formatDate(invoice.periodo_fin)}`}
                                                />
                                            </div>
                                            {invoice.detalles.length > 0 && (
                                                <div className="mt-4 overflow-x-auto border-t pt-3">
                                                    <table className="w-full min-w-[420px] text-left text-sm">
                                                        <thead>
                                                            <tr className="text-xs text-muted-foreground">
                                                                <th className="py-2 pr-3 font-medium">
                                                                    Concepto
                                                                </th>
                                                                <th className="py-2 pr-3 font-medium">
                                                                    Cantidad
                                                                </th>
                                                                <th className="py-2 text-right font-medium">
                                                                    Total
                                                                </th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            {invoice.detalles.map(
                                                                (
                                                                    detail,
                                                                    index,
                                                                ) => (
                                                                    <tr
                                                                        key={`${invoice.id}-${index}`}
                                                                        className="border-t"
                                                                    >
                                                                        <td className="py-2 pr-3">
                                                                            {
                                                                                detail.concepto
                                                                            }
                                                                        </td>
                                                                        <td className="py-2 pr-3 text-muted-foreground">
                                                                            {
                                                                                detail.cantidad
                                                                            }
                                                                        </td>
                                                                        <td className="py-2 text-right">
                                                                            {formatCurrency(
                                                                                detail.total,
                                                                            )}
                                                                        </td>
                                                                    </tr>
                                                                ),
                                                            )}
                                                        </tbody>
                                                    </table>
                                                </div>
                                            )}
                                            <p className="mt-3 text-xs text-muted-foreground">
                                                Subtotal{' '}
                                                {formatCurrency(
                                                    invoice.subtotal,
                                                )}
                                                {' · '}Descuento{' '}
                                                {formatCurrency(
                                                    invoice.descuento,
                                                )}
                                                {' · '}ITBIS{' '}
                                                {formatCurrency(invoice.itbis)}
                                            </p>
                                            {invoice.observaciones && (
                                                <p className="mt-2 text-sm text-muted-foreground">
                                                    {invoice.observaciones}
                                                </p>
                                            )}
                                        </div>
                                    ))
                                ) : (
                                    <EmptyState text="Este cliente todavía no tiene facturas registradas." />
                                )
                            ) : (
                                <RestrictedState text="No tienes permiso para consultar las facturas de este cliente." />
                            )}
                        </CardContent>
                    </Card>

                    <div className="grid content-start gap-6">
                        <Card>
                            <CardHeader>
                                <SectionTitle
                                    icon={Wallet}
                                    title="Cuentas por cobrar"
                                    description={
                                        access.invoices
                                            ? `${receivables.length} documentos · ${formatCurrency(receivableTotal)} pendiente`
                                            : 'El acceso a facturación está restringido para tu cuenta.'
                                    }
                                />
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {access.invoices ? (
                                    receivables.length > 0 ? (
                                        receivables.map((receivable) => (
                                            <div
                                                key={receivable.id}
                                                className="flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <div>
                                                    <p className="font-medium">
                                                        {
                                                            receivable.numero_documento
                                                        }
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        Emitido{' '}
                                                        {formatDate(
                                                            receivable.fecha_emision,
                                                        )}
                                                        {' · '}Vence{' '}
                                                        {formatDate(
                                                            receivable.fecha_vencimiento,
                                                        )}
                                                    </p>
                                                </div>
                                                <div className="text-left sm:text-right">
                                                    <p className="font-medium">
                                                        {formatCurrency(
                                                            receivable.monto_pendiente,
                                                            receivable.moneda,
                                                        )}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {receivable.estado}
                                                        {receivable.dias_vencido >
                                                        0
                                                            ? ` · ${receivable.dias_vencido} días vencido`
                                                            : ''}
                                                    </p>
                                                </div>
                                            </div>
                                        ))
                                    ) : (
                                        <EmptyState text="No hay cuentas por cobrar registradas para este cliente." />
                                    )
                                ) : (
                                    <RestrictedState text="No tienes permiso para consultar las cuentas por cobrar." />
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <SectionTitle
                                    icon={Wallet}
                                    title="Pagos recibidos"
                                    description={
                                        access.payments
                                            ? `${payments.length} pagos registrados`
                                            : 'El acceso a pagos está restringido para tu cuenta.'
                                    }
                                />
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {access.payments ? (
                                    payments.length > 0 ? (
                                        payments.map((payment) => (
                                            <div
                                                key={payment.id}
                                                className="flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <div>
                                                    <p className="font-medium">
                                                        {payment.numero_pago}
                                                        {payment.numero_factura
                                                            ? ` · ${payment.numero_factura}`
                                                            : ''}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {formatDate(
                                                            payment.fecha_pago,
                                                        )}
                                                        {' · '}
                                                        {payment.metodo_pago}
                                                        {payment.numero_referencia
                                                            ? ` · Ref. ${payment.numero_referencia}`
                                                            : ''}
                                                    </p>
                                                </div>
                                                <div className="text-left sm:text-right">
                                                    <p className="font-medium">
                                                        {formatCurrency(
                                                            payment.monto,
                                                            payment.moneda,
                                                        )}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {payment.estado}
                                                    </p>
                                                </div>
                                            </div>
                                        ))
                                    ) : (
                                        <EmptyState text="Este cliente todavía no tiene pagos registrados." />
                                    )
                                ) : (
                                    <RestrictedState text="No tienes permiso para consultar los pagos de este cliente." />
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </section>
            </div>
        </>
    );
}

function EmptyState({ text }: { text: string }) {
    return (
        <div className="flex items-center gap-3 rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
            <FileText className="size-4 shrink-0" />
            {text}
        </div>
    );
}

function RestrictedState({ text }: { text: string }) {
    return (
        <div className="flex items-center gap-3 rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
            <ShieldAlert className="size-4 shrink-0" />
            {text}
        </div>
    );
}
