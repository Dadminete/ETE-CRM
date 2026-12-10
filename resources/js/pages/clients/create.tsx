import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { type ChangeEvent, type FormEvent, useEffect, useState } from 'react';
import InputError from '@/components/input-error';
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
import { Textarea } from '@/components/ui/textarea';

type ReferralClient = {
    id: string;
    codigo_cliente: string;
    nombre: string;
    apellidos: string;
};

type ServiceOption = {
    id: string;
    nombre: string;
    tipo: string;
    precio_base: string | null;
    moneda: string;
};

type PlanOption = {
    id: number;
    nombre: string;
    precio: string;
    moneda: string;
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

type ClientCreateFormData = {
    nombre: string;
    apellidos: string;
    cedula: string;
    telefono: string;
    telefono_secundario: string;
    email: string;
    direccion: string;
    sector_barrio: string;
    ciudad: string;
    provincia: string;
    codigo_postal: string;
    coordenadas_lat: string;
    coordenadas_lng: string;
    fecha_suscripcion: string;
    sexo: string;
    foto_url: string;
    contacto: string;
    contacto_emergencia: string;
    telefono_emergencia: string;
    referencia_direccion: string;
    tipo_cliente: string;
    categoria_cliente: string;
    estado: string;
    motivo_estado: string;
    limite_crediticio: string;
    credito_disponible: string;
    dias_credito: string;
    descuento_porcentaje: string;
    notas: string;
    referido_por: string;
    fecha_ingreso: string;
    photo: File | null;
    subscriptions: SubscriptionFormData[];
};

type Props = {
    statuses: string[];
    referralClients: ReferralClient[];
    services: ServiceOption[];
    plans: PlanOption[];
    canManageServices: boolean;
};

type TextFieldProps = {
    id: string;
    label: string;
    value: string;
    error?: string;
    type?: 'text' | 'email' | 'tel' | 'url' | 'date' | 'number';
    required?: boolean;
    min?: string;
    max?: string;
    step?: string;
    onChange: (value: string) => void;
};

function TextField({
    id,
    label,
    value,
    error,
    type = 'text',
    required = false,
    min,
    max,
    step,
    onChange,
}: TextFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type={type}
                value={value}
                required={required}
                min={min}
                max={max}
                step={step}
                aria-invalid={Boolean(error)}
                onChange={(event) => onChange(event.target.value)}
            />
            <InputError message={error} />
        </div>
    );
}

function today(): string {
    const date = new Date();
    const localDate = new Date(
        date.getTime() - date.getTimezoneOffset() * 60_000,
    );

    return localDate.toISOString().slice(0, 10);
}

function newSubscription(): SubscriptionFormData {
    return {
        servicio_id: '',
        plan_id: '',
        fecha_inicio: today(),
        fecha_proximo_pago: '',
        precio_mensual: '',
        dia_facturacion: '1',
        notas_servicio: '',
    };
}

export default function CreateClient({
    statuses,
    referralClients,
    services,
    plans,
    canManageServices,
}: Props) {
    const [photoPreviewUrl, setPhotoPreviewUrl] = useState<string | null>(null);
    const form = useForm<ClientCreateFormData>({
        nombre: '',
        apellidos: '',
        cedula: '',
        telefono: '',
        telefono_secundario: '',
        email: '',
        direccion: '',
        sector_barrio: '',
        ciudad: '',
        provincia: '',
        codigo_postal: '',
        coordenadas_lat: '',
        coordenadas_lng: '',
        fecha_suscripcion: '',
        sexo: '',
        foto_url: '',
        contacto: '',
        contacto_emergencia: '',
        telefono_emergencia: '',
        referencia_direccion: '',
        tipo_cliente: 'residencial',
        categoria_cliente: 'NUEVO',
        estado: 'activo',
        motivo_estado: '',
        limite_crediticio: '0',
        credito_disponible: '0',
        dias_credito: '0',
        descuento_porcentaje: '0',
        notas: '',
        referido_por: '',
        fecha_ingreso: '',
        photo: null,
        subscriptions: [],
    });

    useEffect(() => {
        if (!form.data.photo) {
            setPhotoPreviewUrl(null);

            return;
        }

        const previewUrl = URL.createObjectURL(form.data.photo);
        setPhotoPreviewUrl(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [form.data.photo]);

    function setField(
        field: Exclude<keyof ClientCreateFormData, 'photo' | 'subscriptions'>,
        value: string,
    ): void {
        form.setData((data) => ({ ...data, [field]: value }));
    }

    function updateSubscription(
        index: number,
        field: keyof SubscriptionFormData,
        value: string,
    ): void {
        const subscriptions = form.data.subscriptions.map((subscription, i) =>
            i === index ? { ...subscription, [field]: value } : subscription,
        );

        form.setData('subscriptions', subscriptions);
    }

    function updateSubscriptionPrice(
        index: number,
        field: 'servicio_id' | 'plan_id',
        value: string,
    ): void {
        form.setData(
            'subscriptions',
            form.data.subscriptions.map((subscription, i) => {
                if (i !== index) {
                    return subscription;
                }

                const serviceId =
                    field === 'servicio_id' ? value : subscription.servicio_id;
                const planId =
                    field === 'plan_id' ? value : subscription.plan_id;
                const plan = plans.find(
                    (option) => String(option.id) === planId,
                );
                const service = services.find(
                    (option) => option.id === serviceId,
                );

                return {
                    ...subscription,
                    [field]: value,
                    precio_mensual: plan?.precio ?? service?.precio_base ?? '',
                };
            }),
        );
    }

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        form.post('/clients', {
            forceFormData: true,
            preserveScroll: true,
        });
    }

    function setPhoto(event: ChangeEvent<HTMLInputElement>): void {
        form.setData('photo', event.target.files?.[0] ?? null);
    }

    return (
        <>
            <Head title="Crear cliente" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-3">
                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="-ml-3 w-fit"
                    >
                        <Link href="/clients">
                            <ArrowLeft className="size-4" />
                            Volver al listado de clientes
                        </Link>
                    </Button>
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Crear cliente
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Completa los datos del cliente y agrega una o varias
                            suscripciones. El ID, el código y las marcas de
                            creación del sistema se generan automáticamente.
                        </p>
                    </div>
                </header>

                <form onSubmit={submit} className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Datos personales y contacto</CardTitle>
                            <CardDescription>
                                Identificación y medios de contacto del cliente.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <TextField
                                id="nombre"
                                label="Nombre"
                                value={form.data.nombre}
                                error={form.errors.nombre}
                                required
                                onChange={(value) => setField('nombre', value)}
                            />
                            <TextField
                                id="apellidos"
                                label="Apellidos"
                                value={form.data.apellidos}
                                error={form.errors.apellidos}
                                required
                                onChange={(value) =>
                                    setField('apellidos', value)
                                }
                            />
                            <TextField
                                id="cedula"
                                label="Cédula"
                                value={form.data.cedula}
                                error={form.errors.cedula}
                                onChange={(value) => setField('cedula', value)}
                            />
                            <TextField
                                id="sexo"
                                label="Sexo"
                                value={form.data.sexo}
                                error={form.errors.sexo}
                                onChange={(value) => setField('sexo', value)}
                            />
                            <TextField
                                id="email"
                                label="Correo electrónico"
                                type="email"
                                value={form.data.email}
                                error={form.errors.email}
                                onChange={(value) => setField('email', value)}
                            />
                            <TextField
                                id="telefono"
                                label="Teléfono principal"
                                type="tel"
                                value={form.data.telefono}
                                error={form.errors.telefono}
                                onChange={(value) =>
                                    setField('telefono', value)
                                }
                            />
                            <TextField
                                id="telefono_secundario"
                                label="Teléfono secundario"
                                type="tel"
                                value={form.data.telefono_secundario}
                                error={form.errors.telefono_secundario}
                                onChange={(value) =>
                                    setField('telefono_secundario', value)
                                }
                            />
                            <TextField
                                id="contacto"
                                label="Persona de contacto"
                                value={form.data.contacto}
                                error={form.errors.contacto}
                                onChange={(value) =>
                                    setField('contacto', value)
                                }
                            />
                            <TextField
                                id="fecha_suscripcion"
                                label="Fecha de suscripción"
                                type="date"
                                value={form.data.fecha_suscripcion}
                                error={form.errors.fecha_suscripcion}
                                onChange={(value) =>
                                    setField('fecha_suscripcion', value)
                                }
                            />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Foto del cliente</CardTitle>
                            <CardDescription>
                                Esta imagen corresponde al cliente, no al
                                contacto de emergencia.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="photo">
                                    Subir foto del cliente
                                </Label>
                                <Input
                                    id="photo"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={setPhoto}
                                />
                                <p className="text-xs text-muted-foreground">
                                    JPG, PNG o WebP; máximo 5 MB.
                                </p>
                                <InputError message={form.errors.photo} />
                            </div>
                            {photoPreviewUrl && (
                                <div className="flex items-center gap-3">
                                    <img
                                        src={photoPreviewUrl}
                                        alt="Vista previa de la foto del cliente"
                                        className="size-20 rounded-md object-cover"
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        Vista previa de la foto que se guardará
                                        con el cliente.
                                    </p>
                                </div>
                            )}
                            <div className="sm:col-span-2">
                                <TextField
                                    id="foto_url"
                                    label="URL de la foto (opcional)"
                                    type="url"
                                    value={form.data.foto_url}
                                    error={form.errors.foto_url}
                                    onChange={(value) =>
                                        setField('foto_url', value)
                                    }
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Dirección</CardTitle>
                            <CardDescription>
                                Ubicación y referencias para el servicio.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div className="grid gap-2 sm:col-span-2 lg:col-span-3">
                                <Label htmlFor="direccion">Dirección</Label>
                                <Textarea
                                    id="direccion"
                                    value={form.data.direccion}
                                    onChange={(event) =>
                                        setField(
                                            'direccion',
                                            event.target.value,
                                        )
                                    }
                                    className="min-h-20"
                                />
                                <InputError message={form.errors.direccion} />
                            </div>
                            <TextField
                                id="sector_barrio"
                                label="Sector / barrio"
                                value={form.data.sector_barrio}
                                error={form.errors.sector_barrio}
                                onChange={(value) =>
                                    setField('sector_barrio', value)
                                }
                            />
                            <TextField
                                id="ciudad"
                                label="Ciudad"
                                value={form.data.ciudad}
                                error={form.errors.ciudad}
                                onChange={(value) => setField('ciudad', value)}
                            />
                            <TextField
                                id="provincia"
                                label="Provincia"
                                value={form.data.provincia}
                                error={form.errors.provincia}
                                onChange={(value) =>
                                    setField('provincia', value)
                                }
                            />
                            <TextField
                                id="codigo_postal"
                                label="Código postal"
                                value={form.data.codigo_postal}
                                error={form.errors.codigo_postal}
                                onChange={(value) =>
                                    setField('codigo_postal', value)
                                }
                            />
                            <TextField
                                id="coordenadas_lat"
                                label="Latitud"
                                type="number"
                                min="-90"
                                max="90"
                                step="any"
                                value={form.data.coordenadas_lat}
                                error={form.errors.coordenadas_lat}
                                onChange={(value) =>
                                    setField('coordenadas_lat', value)
                                }
                            />
                            <TextField
                                id="coordenadas_lng"
                                label="Longitud"
                                type="number"
                                min="-180"
                                max="180"
                                step="any"
                                value={form.data.coordenadas_lng}
                                error={form.errors.coordenadas_lng}
                                onChange={(value) =>
                                    setField('coordenadas_lng', value)
                                }
                            />
                            <div className="grid gap-2 sm:col-span-2 lg:col-span-3">
                                <Label htmlFor="referencia_direccion">
                                    Referencia de dirección
                                </Label>
                                <Textarea
                                    id="referencia_direccion"
                                    value={form.data.referencia_direccion}
                                    onChange={(event) =>
                                        setField(
                                            'referencia_direccion',
                                            event.target.value,
                                        )
                                    }
                                    className="min-h-20"
                                />
                                <InputError
                                    message={form.errors.referencia_direccion}
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Administración y facturación</CardTitle>
                            <CardDescription>
                                Estado, clasificación y condiciones de crédito.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <TextField
                                id="tipo_cliente"
                                label="Tipo de cliente"
                                value={form.data.tipo_cliente}
                                error={form.errors.tipo_cliente}
                                onChange={(value) =>
                                    setField('tipo_cliente', value)
                                }
                            />
                            <TextField
                                id="categoria_cliente"
                                label="Categoría de cliente"
                                value={form.data.categoria_cliente}
                                error={form.errors.categoria_cliente}
                                onChange={(value) =>
                                    setField('categoria_cliente', value)
                                }
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="estado">Estado</Label>
                                <NativeSelect
                                    id="estado"
                                    value={form.data.estado}
                                    onChange={(event) =>
                                        setField('estado', event.target.value)
                                    }
                                >
                                    {statuses.map((status) => (
                                        <option key={status} value={status}>
                                            {status}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <InputError message={form.errors.estado} />
                            </div>
                            {form.data.estado.toLowerCase() !== 'activo' && (
                                <div className="grid gap-2 sm:col-span-2 lg:col-span-3">
                                    <Label htmlFor="motivo_estado">
                                        Motivo de inactivación
                                    </Label>
                                    <Textarea
                                        id="motivo_estado"
                                        value={form.data.motivo_estado}
                                        onChange={(event) =>
                                            setField(
                                                'motivo_estado',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Explica por qué el cliente se registra inactivo"
                                        minLength={10}
                                        maxLength={1000}
                                        rows={3}
                                        required
                                    />
                                    <InputError
                                        message={form.errors.motivo_estado}
                                    />
                                </div>
                            )}
                            <TextField
                                id="limite_crediticio"
                                label="Límite crediticio"
                                type="number"
                                min="0"
                                step="0.01"
                                value={form.data.limite_crediticio}
                                error={form.errors.limite_crediticio}
                                onChange={(value) =>
                                    setField('limite_crediticio', value)
                                }
                            />
                            <TextField
                                id="credito_disponible"
                                label="Crédito disponible"
                                type="number"
                                min="0"
                                step="0.01"
                                value={form.data.credito_disponible}
                                error={form.errors.credito_disponible}
                                onChange={(value) =>
                                    setField('credito_disponible', value)
                                }
                            />
                            <TextField
                                id="dias_credito"
                                label="Días de crédito"
                                type="number"
                                min="0"
                                step="1"
                                value={form.data.dias_credito}
                                error={form.errors.dias_credito}
                                onChange={(value) =>
                                    setField('dias_credito', value)
                                }
                            />
                            <TextField
                                id="descuento_porcentaje"
                                label="Descuento (%)"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                value={form.data.descuento_porcentaje}
                                error={form.errors.descuento_porcentaje}
                                onChange={(value) =>
                                    setField('descuento_porcentaje', value)
                                }
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="referido_por">
                                    Referido por
                                </Label>
                                <NativeSelect
                                    id="referido_por"
                                    value={form.data.referido_por}
                                    onChange={(event) =>
                                        setField(
                                            'referido_por',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Sin referido</option>
                                    {referralClients.map((client) => (
                                        <option
                                            key={client.id}
                                            value={client.id}
                                        >
                                            {client.nombre} {client.apellidos} (
                                            {client.codigo_cliente})
                                        </option>
                                    ))}
                                </NativeSelect>
                                <InputError
                                    message={form.errors.referido_por}
                                />
                            </div>
                            <TextField
                                id="fecha_ingreso"
                                label="Fecha de ingreso"
                                type="date"
                                value={form.data.fecha_ingreso}
                                error={form.errors.fecha_ingreso}
                                onChange={(value) =>
                                    setField('fecha_ingreso', value)
                                }
                            />
                            <div className="grid gap-2 sm:col-span-2 lg:col-span-3">
                                <Label htmlFor="notas">Notas</Label>
                                <Textarea
                                    id="notas"
                                    value={form.data.notas}
                                    onChange={(event) =>
                                        setField('notas', event.target.value)
                                    }
                                    className="min-h-24"
                                />
                                <InputError message={form.errors.notas} />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Contacto de emergencia</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2">
                            <TextField
                                id="contacto_emergencia"
                                label="Contacto de emergencia"
                                value={form.data.contacto_emergencia}
                                error={form.errors.contacto_emergencia}
                                onChange={(value) =>
                                    setField('contacto_emergencia', value)
                                }
                            />
                            <TextField
                                id="telefono_emergencia"
                                label="Teléfono de emergencia"
                                type="tel"
                                value={form.data.telefono_emergencia}
                                error={form.errors.telefono_emergencia}
                                onChange={(value) =>
                                    setField('telefono_emergencia', value)
                                }
                            />
                        </CardContent>
                    </Card>

                    {canManageServices && (
                        <Card>
                            <CardHeader className="flex flex-row items-start justify-between gap-4">
                                <div>
                                    <CardTitle>Servicios y planes</CardTitle>
                                    <CardDescription className="mt-1">
                                        Agrega las suscripciones iniciales del
                                        cliente. Puedes agregar varias o
                                        completar este paso después.
                                    </CardDescription>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="shrink-0"
                                    disabled={
                                        form.data.subscriptions.length >= 20
                                    }
                                    onClick={() =>
                                        form.setData('subscriptions', [
                                            ...form.data.subscriptions,
                                            newSubscription(),
                                        ])
                                    }
                                >
                                    <Plus className="size-4" />
                                    Agregar suscripción
                                </Button>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <InputError
                                    message={form.errors.subscriptions}
                                />
                                {services.length === 0 &&
                                    plans.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            No hay servicios ni planes activos.
                                            El cliente puede crearse y se pueden
                                            agregar suscripciones cuando el
                                            catálogo esté disponible.
                                        </p>
                                    )}
                                {form.data.subscriptions.map(
                                    (subscription, index) => (
                                        <div
                                            key={index}
                                            className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-3"
                                        >
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`service-${index}`}
                                                >
                                                    Servicio
                                                </Label>
                                                <NativeSelect
                                                    id={`service-${index}`}
                                                    value={
                                                        subscription.servicio_id
                                                    }
                                                    onChange={(event) =>
                                                        updateSubscriptionPrice(
                                                            index,
                                                            'servicio_id',
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        Sin servicio
                                                    </option>
                                                    {services.map((service) => (
                                                        <option
                                                            key={service.id}
                                                            value={service.id}
                                                        >
                                                            {service.nombre} (
                                                            {service.tipo})
                                                        </option>
                                                    ))}
                                                </NativeSelect>
                                                <InputError
                                                    message={
                                                        form.errors[
                                                            `subscriptions.${index}.servicio_id`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`plan-${index}`}
                                                >
                                                    Plan
                                                </Label>
                                                <NativeSelect
                                                    id={`plan-${index}`}
                                                    value={subscription.plan_id}
                                                    onChange={(event) =>
                                                        updateSubscriptionPrice(
                                                            index,
                                                            'plan_id',
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        Sin plan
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
                                                </NativeSelect>
                                                <InputError
                                                    message={
                                                        form.errors[
                                                            `subscriptions.${index}.plan_id`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <TextField
                                                id={`precio-${index}`}
                                                label="Precio mensual"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={
                                                    subscription.precio_mensual
                                                }
                                                error={
                                                    form.errors[
                                                        `subscriptions.${index}.precio_mensual`
                                                    ]
                                                }
                                                onChange={(value) =>
                                                    updateSubscription(
                                                        index,
                                                        'precio_mensual',
                                                        value,
                                                    )
                                                }
                                            />
                                            <TextField
                                                id={`inicio-${index}`}
                                                label="Fecha de inicio"
                                                type="date"
                                                value={
                                                    subscription.fecha_inicio
                                                }
                                                error={
                                                    form.errors[
                                                        `subscriptions.${index}.fecha_inicio`
                                                    ]
                                                }
                                                onChange={(value) =>
                                                    updateSubscription(
                                                        index,
                                                        'fecha_inicio',
                                                        value,
                                                    )
                                                }
                                            />
                                            <TextField
                                                id={`proximo-pago-${index}`}
                                                label="Próximo pago"
                                                type="date"
                                                value={
                                                    subscription.fecha_proximo_pago
                                                }
                                                error={
                                                    form.errors[
                                                        `subscriptions.${index}.fecha_proximo_pago`
                                                    ]
                                                }
                                                onChange={(value) =>
                                                    updateSubscription(
                                                        index,
                                                        'fecha_proximo_pago',
                                                        value,
                                                    )
                                                }
                                            />
                                            <TextField
                                                id={`dia-facturacion-${index}`}
                                                label="Día de facturación"
                                                type="number"
                                                min="1"
                                                max="31"
                                                step="1"
                                                value={
                                                    subscription.dia_facturacion
                                                }
                                                error={
                                                    form.errors[
                                                        `subscriptions.${index}.dia_facturacion`
                                                    ]
                                                }
                                                onChange={(value) =>
                                                    updateSubscription(
                                                        index,
                                                        'dia_facturacion',
                                                        value,
                                                    )
                                                }
                                            />
                                            <div className="grid gap-2 sm:col-span-2 lg:col-span-3">
                                                <Label
                                                    htmlFor={`subscription-notes-${index}`}
                                                >
                                                    Notas del servicio
                                                </Label>
                                                <Textarea
                                                    id={`subscription-notes-${index}`}
                                                    value={
                                                        subscription.notas_servicio
                                                    }
                                                    onChange={(event) =>
                                                        updateSubscription(
                                                            index,
                                                            'notas_servicio',
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="min-h-20"
                                                />
                                                <InputError
                                                    message={
                                                        form.errors[
                                                            `subscriptions.${index}.notas_servicio`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <div className="sm:col-span-2 lg:col-span-3">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        form.setData(
                                                            'subscriptions',
                                                            form.data.subscriptions.filter(
                                                                (_, rowIndex) =>
                                                                    rowIndex !==
                                                                    index,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 className="size-4" />
                                                    Quitar suscripción
                                                </Button>
                                            </div>
                                        </div>
                                    ),
                                )}
                            </CardContent>
                        </Card>
                    )}

                    <footer className="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                        <Button asChild variant="outline">
                            <Link href="/clients">Cancelar</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing
                                ? 'Guardando cliente…'
                                : 'Crear cliente'}
                        </Button>
                    </footer>
                </form>
            </div>
        </>
    );
}

CreateClient.layout = {
    breadcrumbs: [
        { title: 'Clientes', href: '/clients' },
        { title: 'Crear cliente', href: '/clients/create' },
    ],
};
