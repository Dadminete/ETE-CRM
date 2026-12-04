import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Cable, ImagePlus, Plus, Router, Wifi } from 'lucide-react';
import { useRef, type FormEvent } from 'react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ClientInfo = {
    id: string;
    codigo_cliente: string;
    nombre: string;
    apellidos: string;
    telefono: string | null;
    direccion: string | null;
    sexo: string | null;
    estado: string;
    photo_url: string | null;
};

type SubscriptionRow = {
    id: string;
    numero_contrato: string;
    servicio: string | null;
    tipo_servicio: string | null;
    plan: string | null;
    estado: string;
    fecha_inicio: string;
    fecha_proximo_pago: string | null;
    precio_mensual: string;
    mikrotik_identificador: string | null;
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

type ServiceOption = {
    id: string;
    nombre: string;
    tipo: string;
    precio_base: string | null;
};

type PlanOption = {
    id: number;
    nombre: string;
    precio: string;
    moneda: string;
    subida_kbps: number;
    bajada_mbps: number;
};

type SubscriptionFormData = {
    servicio_id: string;
    plan_id: string;
    fecha_inicio: string;
    fecha_proximo_pago: string;
    precio_mensual: string;
    dia_facturacion: string;
    notas_servicio: string;
};

type EquipmentFormData = {
    suscripcion_id: string;
    tipo: string;
    marca: string;
    modelo: string;
    numero_serie: string;
    mac_address: string;
    fecha_instalacion: string;
    notas: string;
    wifi_photo: File | null;
    cpe_photo: File | null;
};

type EquipmentPhotoFormData = {
    wifi_photo: File | null;
    cpe_photo: File | null;
};

type Props = {
    client: ClientInfo;
    subscriptions: SubscriptionRow[];
    equipments: EquipmentRow[];
    services: ServiceOption[];
    plans: PlanOption[];
    canManage: boolean;
};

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

function formatCurrency(value: string): string {
    return new Intl.NumberFormat('es-DO', {
        style: 'currency',
        currency: 'DOP',
    }).format(Number(value));
}

function statusClass(status: string): string {
    return status.toLowerCase() === 'activo'
        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
        : 'border-amber-200 bg-amber-50 text-amber-800';
}

function EquipmentPhotoUpload({
    clientId,
    equipment,
    canManage,
}: {
    clientId: string;
    equipment: EquipmentRow;
    canManage: boolean;
}) {
    const form = useForm<EquipmentPhotoFormData>({
        wifi_photo: null,
        cpe_photo: null,
    });
    const wifiPhotoInput = useRef<HTMLInputElement>(null);
    const cpePhotoInput = useRef<HTMLInputElement>(null);

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        form.post(`/clients/${clientId}/equipment/${equipment.id}/photos`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                if (wifiPhotoInput.current) {
                    wifiPhotoInput.current.value = '';
                }
                if (cpePhotoInput.current) {
                    cpePhotoInput.current.value = '';
                }
            },
        });
    }

    return (
        <div className="mt-4 border-t pt-4">
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="grid gap-2">
                    <p className="text-sm font-medium">Equipo WiFi</p>
                    <Avatar className="h-32 w-full rounded-md border bg-muted/30">
                        <AvatarImage
                            src={equipment.wifi_photo_url ?? undefined}
                            alt={`Equipo WiFi de ${equipment.tipo}`}
                            className="object-contain"
                        />
                        <AvatarFallback className="w-full rounded-md bg-muted/30 text-muted-foreground">
                            <Router className="size-8" />
                        </AvatarFallback>
                    </Avatar>
                </div>
                <div className="grid gap-2">
                    <p className="text-sm font-medium">CPE</p>
                    <Avatar className="h-32 w-full rounded-md border bg-muted/30">
                        <AvatarImage
                            src={equipment.cpe_photo_url ?? undefined}
                            alt={`CPE de ${equipment.tipo}`}
                            className="object-contain"
                        />
                        <AvatarFallback className="w-full rounded-md bg-muted/30 text-muted-foreground">
                            <Cable className="size-8" />
                        </AvatarFallback>
                    </Avatar>
                </div>
            </div>
            {canManage && (
                <form onSubmit={submit} className="mt-4 grid gap-3">
                    <div className="grid gap-1.5">
                        <Label htmlFor={`wifi-photo-${equipment.id}`}>
                            Subir foto WiFi
                        </Label>
                        <Input
                            ref={wifiPhotoInput}
                            id={`wifi-photo-${equipment.id}`}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) =>
                                form.setData(
                                    'wifi_photo',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                        />
                        <InputError message={form.errors.wifi_photo} />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor={`cpe-photo-${equipment.id}`}>
                            Subir foto CPE
                        </Label>
                        <Input
                            ref={cpePhotoInput}
                            id={`cpe-photo-${equipment.id}`}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) =>
                                form.setData(
                                    'cpe_photo',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                        />
                        <InputError message={form.errors.cpe_photo} />
                    </div>
                    <div>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={
                                form.processing ||
                                (!form.data.wifi_photo && !form.data.cpe_photo)
                            }
                        >
                            <ImagePlus className="size-4" />
                            Guardar fotos
                        </Button>
                    </div>
                </form>
            )}
        </div>
    );
}

export default function ClientEquipmentServicesShow({
    client,
    subscriptions,
    equipments,
    services,
    plans,
    canManage,
}: Props) {
    const equipmentWifiInput = useRef<HTMLInputElement>(null);
    const equipmentCpeInput = useRef<HTMLInputElement>(null);
    const subscriptionForm = useForm<SubscriptionFormData>({
        servicio_id: '',
        plan_id: '',
        fecha_inicio: '',
        fecha_proximo_pago: '',
        precio_mensual: '',
        dia_facturacion: '1',
        notas_servicio: '',
    });
    const equipmentForm = useForm<EquipmentFormData>({
        suscripcion_id: '',
        tipo: '',
        marca: '',
        modelo: '',
        numero_serie: '',
        mac_address: '',
        fecha_instalacion: '',
        notas: '',
        wifi_photo: null,
        cpe_photo: null,
    });

    function submitSubscription(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        subscriptionForm.post(`/clients/${client.id}/subscriptions`, {
            preserveScroll: true,
            onSuccess: () => subscriptionForm.reset(),
        });
    }

    function submitEquipment(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        equipmentForm.post(`/clients/${client.id}/equipment`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                equipmentForm.reset();
                if (equipmentWifiInput.current) {
                    equipmentWifiInput.current.value = '';
                }
                if (equipmentCpeInput.current) {
                    equipmentCpeInput.current.value = '';
                }
            },
        });
    }

    return (
        <>
            <Head title={`Equipos y servicios - ${client.nombre}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <Button
                            asChild
                            variant="ghost"
                            size="sm"
                            className="mb-2 -ml-3"
                        >
                            <Link
                                href="/clients/equipment-services"
                                prefetch={false}
                            >
                                <ArrowLeft className="size-4" />
                                Volver a clientes
                            </Link>
                        </Button>
                        <div className="flex items-center gap-3">
                            <Avatar className="size-14 shrink-0 shadow-sm ring-2 ring-background">
                                <AvatarImage
                                    src={client.photo_url ?? undefined}
                                    alt={`${client.nombre} ${client.apellidos}`}
                                    className="object-cover"
                                />
                                <AvatarFallback className="bg-primary/10 font-medium text-primary">
                                    {client.nombre.charAt(0)}
                                    {client.apellidos.charAt(0)}
                                </AvatarFallback>
                            </Avatar>
                            <div>
                                <div className="mb-1 flex flex-wrap items-center gap-2">
                                    <h1 className="text-2xl font-semibold tracking-tight">
                                        {client.nombre} {client.apellidos}
                                    </h1>
                                    <Badge variant="outline">
                                        {client.codigo_cliente}
                                    </Badge>
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    Servicios, suscripciones y equipos asociados
                                    al cliente.
                                </p>
                            </div>
                        </div>
                    </div>
                    <Badge
                        variant="outline"
                        className={statusClass(client.estado)}
                    >
                        Cliente: {client.estado}
                    </Badge>
                </header>

                <Card>
                    <CardHeader>
                        <CardTitle>Datos del cliente</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                        <div className="sm:col-span-2 lg:col-span-2">
                            <p className="text-muted-foreground">Dirección</p>
                            <p className="font-medium">
                                {client.direccion ?? '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">Teléfono</p>
                            <p className="font-medium">
                                {client.telefono ?? '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">Sexo</p>
                            <p className="font-medium">{client.sexo ?? '—'}</p>
                        </div>
                    </CardContent>
                </Card>

                <section className="grid gap-6 xl:grid-cols-[minmax(0,1.3fr)_minmax(360px,0.7fr)]">
                    <Card className="min-w-0">
                        <CardHeader>
                            <div className="flex items-center gap-2">
                                <Wifi className="size-5 text-primary" />
                                <CardTitle>Servicios y planes</CardTitle>
                            </div>
                            <CardDescription>
                                {subscriptions.length} suscripciones registradas
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-5">
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[760px] text-left text-sm">
                                    <thead>
                                        <tr className="border-y bg-muted/40 text-xs text-muted-foreground">
                                            <th className="px-3 py-2.5">
                                                Contrato
                                            </th>
                                            <th className="px-3 py-2.5">
                                                Servicio / plan
                                            </th>
                                            <th className="px-3 py-2.5">
                                                Estado
                                            </th>
                                            <th className="px-3 py-2.5">
                                                Inicio
                                            </th>
                                            <th className="px-3 py-2.5">
                                                Próximo pago
                                            </th>
                                            <th className="px-3 py-2.5 text-right">
                                                Mensualidad
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {subscriptions.map((subscription) => (
                                            <tr
                                                key={subscription.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="px-3 py-3 font-medium">
                                                    {
                                                        subscription.numero_contrato
                                                    }
                                                </td>
                                                <td className="px-3 py-3">
                                                    <p>
                                                        {subscription.servicio ??
                                                            'Servicio no especificado'}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {subscription.plan ??
                                                            subscription.tipo_servicio ??
                                                            'Sin plan'}
                                                    </p>
                                                </td>
                                                <td className="px-3 py-3">
                                                    <Badge
                                                        variant="outline"
                                                        className={statusClass(
                                                            subscription.estado,
                                                        )}
                                                    >
                                                        {subscription.estado}
                                                    </Badge>
                                                </td>
                                                <td className="px-3 py-3 text-muted-foreground">
                                                    {formatDate(
                                                        subscription.fecha_inicio,
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 text-muted-foreground">
                                                    {formatDate(
                                                        subscription.fecha_proximo_pago,
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    {formatCurrency(
                                                        subscription.precio_mensual,
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                        {subscriptions.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={6}
                                                    className="px-3 py-8 text-center text-muted-foreground"
                                                >
                                                    Este cliente aún no tiene
                                                    suscripciones.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>

                            {canManage && (
                                <div className="rounded-lg border bg-muted/20 p-4">
                                    <h2 className="mb-3 font-medium">
                                        Asignar servicio o plan
                                    </h2>
                                    {services.length === 0 &&
                                    plans.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            Todavía no hay servicios ni planes
                                            activos en el catálogo. Primero
                                            deben registrarse en el módulo
                                            Servicios.
                                        </p>
                                    ) : (
                                        <form
                                            onSubmit={submitSubscription}
                                            className="grid gap-3 md:grid-cols-2"
                                        >
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="subscription-service">
                                                    Servicio
                                                </Label>
                                                <select
                                                    id="subscription-service"
                                                    value={
                                                        subscriptionForm.data
                                                            .servicio_id
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'servicio_id',
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                                >
                                                    <option value="">
                                                        Seleccionar servicio
                                                    </option>
                                                    {services.map((service) => (
                                                        <option
                                                            key={service.id}
                                                            value={service.id}
                                                        >
                                                            {service.nombre}
                                                        </option>
                                                    ))}
                                                </select>
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .servicio_id
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="subscription-plan">
                                                    Plan
                                                </Label>
                                                <select
                                                    id="subscription-plan"
                                                    value={
                                                        subscriptionForm.data
                                                            .plan_id
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'plan_id',
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                                >
                                                    <option value="">
                                                        Seleccionar plan
                                                    </option>
                                                    {plans.map((plan) => (
                                                        <option
                                                            key={plan.id}
                                                            value={plan.id}
                                                        >
                                                            {plan.nombre} —{' '}
                                                            {plan.bajada_mbps}{' '}
                                                            Mbps
                                                        </option>
                                                    ))}
                                                </select>
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .plan_id
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="start-date">
                                                    Fecha de inicio
                                                </Label>
                                                <Input
                                                    id="start-date"
                                                    type="date"
                                                    value={
                                                        subscriptionForm.data
                                                            .fecha_inicio
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'fecha_inicio',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .fecha_inicio
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="next-payment-date">
                                                    Próximo pago
                                                </Label>
                                                <Input
                                                    id="next-payment-date"
                                                    type="date"
                                                    value={
                                                        subscriptionForm.data
                                                            .fecha_proximo_pago
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'fecha_proximo_pago',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .fecha_proximo_pago
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="monthly-price">
                                                    Mensualidad (DOP)
                                                </Label>
                                                <Input
                                                    id="monthly-price"
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    value={
                                                        subscriptionForm.data
                                                            .precio_mensual
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'precio_mensual',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .precio_mensual
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="billing-day">
                                                    Día de facturación
                                                </Label>
                                                <Input
                                                    id="billing-day"
                                                    type="number"
                                                    min="1"
                                                    max="31"
                                                    value={
                                                        subscriptionForm.data
                                                            .dia_facturacion
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'dia_facturacion',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .dia_facturacion
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5 md:col-span-2">
                                                <Label htmlFor="subscription-notes">
                                                    Notas
                                                </Label>
                                                <Input
                                                    id="subscription-notes"
                                                    value={
                                                        subscriptionForm.data
                                                            .notas_servicio
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'notas_servicio',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                            </div>
                                            <div className="md:col-span-2">
                                                <Button
                                                    type="submit"
                                                    disabled={
                                                        subscriptionForm.processing
                                                    }
                                                >
                                                    <Plus className="size-4" />
                                                    Registrar suscripción
                                                </Button>
                                            </div>
                                        </form>
                                    )}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="min-w-0">
                        <CardHeader>
                            <div className="flex items-center gap-2">
                                <Router className="size-5 text-primary" />
                                <CardTitle>Equipos del cliente</CardTitle>
                            </div>
                            <CardDescription>
                                {equipments.length} equipos registrados
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-5">
                            <div className="space-y-3">
                                {equipments.map((equipment) => (
                                    <div
                                        key={equipment.id}
                                        className="rounded-lg border p-3"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex min-w-0 items-start gap-2">
                                                <Cable className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                                <div className="min-w-0">
                                                    <p className="font-medium">
                                                        {equipment.tipo}
                                                        {equipment.marca
                                                            ? ` · ${equipment.marca}`
                                                            : ''}
                                                        {equipment.modelo
                                                            ? ` ${equipment.modelo}`
                                                            : ''}
                                                    </p>
                                                    <p className="mt-1 text-xs break-all text-muted-foreground">
                                                        Serie:{' '}
                                                        {equipment.numero_serie ??
                                                            '—'}
                                                        {' · '}
                                                        MAC:{' '}
                                                        {equipment.mac_address ??
                                                            '—'}
                                                    </p>
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        Instalado:{' '}
                                                        {formatDate(
                                                            equipment.fecha_instalacion,
                                                        )}
                                                        {equipment.contrato
                                                            ? ` · ${equipment.contrato}`
                                                            : ''}
                                                    </p>
                                                </div>
                                            </div>
                                            <Badge
                                                variant="outline"
                                                className={statusClass(
                                                    equipment.estado,
                                                )}
                                            >
                                                {equipment.estado}
                                            </Badge>
                                        </div>
                                        {equipment.notas && (
                                            <p className="mt-2 border-t pt-2 text-sm text-muted-foreground">
                                                {equipment.notas}
                                            </p>
                                        )}
                                        <EquipmentPhotoUpload
                                            clientId={client.id}
                                            equipment={equipment}
                                            canManage={canManage}
                                        />
                                    </div>
                                ))}
                                {equipments.length === 0 && (
                                    <p className="rounded-lg border border-dashed px-4 py-8 text-center text-sm text-muted-foreground">
                                        Este cliente aún no tiene equipos
                                        registrados.
                                    </p>
                                )}
                            </div>

                            {canManage && (
                                <div className="rounded-lg border bg-muted/20 p-4">
                                    <h2 className="mb-3 font-medium">
                                        Registrar equipo
                                    </h2>
                                    <form
                                        onSubmit={submitEquipment}
                                        className="grid gap-3"
                                    >
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="equipment-type">
                                                    Tipo *
                                                </Label>
                                                <Input
                                                    id="equipment-type"
                                                    value={
                                                        equipmentForm.data.tipo
                                                    }
                                                    onChange={(event) =>
                                                        equipmentForm.setData(
                                                            'tipo',
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="ONT, router, antena..."
                                                />
                                                <InputError
                                                    message={
                                                        equipmentForm.errors
                                                            .tipo
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="equipment-brand">
                                                    Marca
                                                </Label>
                                                <Input
                                                    id="equipment-brand"
                                                    value={
                                                        equipmentForm.data.marca
                                                    }
                                                    onChange={(event) =>
                                                        equipmentForm.setData(
                                                            'marca',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        equipmentForm.errors
                                                            .marca
                                                    }
                                                />
                                            </div>
                                        </div>
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="equipment-model">
                                                    Modelo
                                                </Label>
                                                <Input
                                                    id="equipment-model"
                                                    value={
                                                        equipmentForm.data
                                                            .modelo
                                                    }
                                                    onChange={(event) =>
                                                        equipmentForm.setData(
                                                            'modelo',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        equipmentForm.errors
                                                            .modelo
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="equipment-serial">
                                                    Número de serie
                                                </Label>
                                                <Input
                                                    id="equipment-serial"
                                                    value={
                                                        equipmentForm.data
                                                            .numero_serie
                                                    }
                                                    onChange={(event) =>
                                                        equipmentForm.setData(
                                                            'numero_serie',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        equipmentForm.errors
                                                            .numero_serie
                                                    }
                                                />
                                            </div>
                                        </div>
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="equipment-mac">
                                                    Dirección MAC
                                                </Label>
                                                <Input
                                                    id="equipment-mac"
                                                    value={
                                                        equipmentForm.data
                                                            .mac_address
                                                    }
                                                    onChange={(event) =>
                                                        equipmentForm.setData(
                                                            'mac_address',
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="AA:BB:CC:DD:EE:FF"
                                                />
                                                <InputError
                                                    message={
                                                        equipmentForm.errors
                                                            .mac_address
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="equipment-install-date">
                                                    Fecha de instalación
                                                </Label>
                                                <Input
                                                    id="equipment-install-date"
                                                    type="date"
                                                    value={
                                                        equipmentForm.data
                                                            .fecha_instalacion
                                                    }
                                                    onChange={(event) =>
                                                        equipmentForm.setData(
                                                            'fecha_instalacion',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        equipmentForm.errors
                                                            .fecha_instalacion
                                                    }
                                                />
                                            </div>
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="equipment-subscription">
                                                Suscripción relacionada
                                            </Label>
                                            <select
                                                id="equipment-subscription"
                                                value={
                                                    equipmentForm.data
                                                        .suscripcion_id
                                                }
                                                onChange={(event) =>
                                                    equipmentForm.setData(
                                                        'suscripcion_id',
                                                        event.target.value,
                                                    )
                                                }
                                                className="h-9 rounded-md border bg-background px-3 text-sm"
                                            >
                                                <option value="">
                                                    Sin suscripción relacionada
                                                </option>
                                                {subscriptions.map(
                                                    (subscription) => (
                                                        <option
                                                            key={
                                                                subscription.id
                                                            }
                                                            value={
                                                                subscription.id
                                                            }
                                                        >
                                                            {
                                                                subscription.numero_contrato
                                                            }{' '}
                                                            ·{' '}
                                                            {subscription.servicio ??
                                                                subscription.plan ??
                                                                'Servicio'}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            <InputError
                                                message={
                                                    equipmentForm.errors
                                                        .suscripcion_id
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="equipment-notes">
                                                Notas
                                            </Label>
                                            <Input
                                                id="equipment-notes"
                                                value={equipmentForm.data.notas}
                                                onChange={(event) =>
                                                    equipmentForm.setData(
                                                        'notas',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={
                                                    equipmentForm.errors.notas
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-3">
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="new-equipment-wifi-photo">
                                                    Foto WiFi
                                                </Label>
                                                <Input
                                                    ref={equipmentWifiInput}
                                                    id="new-equipment-wifi-photo"
                                                    type="file"
                                                    accept="image/jpeg,image/png,image/webp"
                                                    onChange={(event) =>
                                                        equipmentForm.setData(
                                                            'wifi_photo',
                                                            event.target
                                                                .files?.[0] ??
                                                                null,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        equipmentForm.errors
                                                            .wifi_photo
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="new-equipment-cpe-photo">
                                                    Foto CPE
                                                </Label>
                                                <Input
                                                    ref={equipmentCpeInput}
                                                    id="new-equipment-cpe-photo"
                                                    type="file"
                                                    accept="image/jpeg,image/png,image/webp"
                                                    onChange={(event) =>
                                                        equipmentForm.setData(
                                                            'cpe_photo',
                                                            event.target
                                                                .files?.[0] ??
                                                                null,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        equipmentForm.errors
                                                            .cpe_photo
                                                    }
                                                />
                                            </div>
                                        </div>
                                        <Button
                                            type="submit"
                                            disabled={equipmentForm.processing}
                                        >
                                            <Plus className="size-4" />
                                            Guardar equipo
                                        </Button>
                                    </form>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </section>
            </div>
        </>
    );
}
