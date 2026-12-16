import { Head, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    CalendarClock,
    CircleDollarSign,
    Clock3,
    Plus,
    ReceiptText,
    type LucideIcon,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import {
    CatalogPagination,
    type CatalogPaginationData,
} from '@/components/catalog-pagination';
import InputError from '@/components/input-error';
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

type Option = {
    id: string;
    nombre: string;
    apellidos?: string;
    codigo_cliente?: string;
    tipo?: string;
    moneda?: string;
};
type Invoice = {
    id: string;
    numero_factura: string;
    cliente: string;
    fecha_factura: string;
    fecha_vencimiento: string | null;
    total: string;
    estado: string;
};
type Receivable = {
    id: string;
    factura_id: string;
    numero_documento: string;
    fecha_vencimiento: string | null;
    monto_pendiente: string;
    estado: string;
};
type PastDueReceivable = {
    id: string;
    factura_id: string;
    numero_documento: string;
    cliente_id: string;
    codigo_cliente: string;
    cliente: string;
    telefono: string | null;
    email: string | null;
    fecha_vencimiento: string | null;
    dias_vencido: number;
    monto_pendiente: string;
};
type Props = {
    clients: Option[];
    financialAccounts: Option[];
    invoices: Invoice[];
    receivables: Receivable[];
    pastDueReceivables: CatalogPaginationData & {
        data: PastDueReceivable[];
    };
    pastDueMetrics: {
        clients: number;
        invoices: number;
        balance: number;
    };
    canManage: boolean;
    canRecordPayments: boolean;
};
type InvoiceItem = {
    concepto: string;
    cantidad: string;
    precio_unitario: string;
    descuento: string;
    itbis_porcentaje: string;
};

const money = (value: number | string) =>
    new Intl.NumberFormat('es-DO', {
        style: 'currency',
        currency: 'DOP',
    }).format(Number(value));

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

export default function Invoices({
    clients,
    financialAccounts,
    invoices,
    receivables,
    pastDueReceivables,
    pastDueMetrics,
    canManage,
    canRecordPayments,
}: Props) {
    const [items, setItems] = useState<InvoiceItem[]>([
        {
            concepto: '',
            cantidad: '1',
            precio_unitario: '',
            descuento: '0',
            itbis_porcentaje: '18',
        },
    ]);
    const invoiceForm = useForm({
        cliente_id: '',
        fecha_factura: new Date().toISOString().slice(0, 10),
        fecha_vencimiento: '',
        tipo_factura: 'servicio',
        forma_pago: '',
        observaciones: '',
        items,
    });
    const paymentForm = useForm({
        factura_id: '',
        cuenta_financiera_id: '',
        fecha_pago: new Date().toISOString().slice(0, 10),
        monto: '',
        descuento: '0',
        metodo_pago: 'efectivo',
        numero_referencia: '',
        observaciones: '',
    });

    function updateItem(
        index: number,
        field: keyof InvoiceItem,
        value: string,
    ) {
        const next = items.map((item, itemIndex) =>
            itemIndex === index ? { ...item, [field]: value } : item,
        );
        setItems(next);
        invoiceForm.setData('items', next);
    }

    function submitInvoice(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        invoiceForm.post('/invoices', {
            preserveScroll: true,
            onSuccess: () => {
                const emptyItem = {
                    concepto: '',
                    cantidad: '1',
                    precio_unitario: '',
                    descuento: '0',
                    itbis_porcentaje: '18',
                };
                setItems([emptyItem]);
                invoiceForm.reset();
            },
        });
    }

    function submitPayment(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        paymentForm.post('/invoices/payments', {
            preserveScroll: true,
            onSuccess: () =>
                paymentForm.reset(
                    'monto',
                    'descuento',
                    'numero_referencia',
                    'observaciones',
                ),
        });
    }

    return (
        <>
            <Head title="Cuentas por cobrar" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="relative overflow-hidden rounded-3xl border bg-card p-6 shadow-sm md:p-8">
                    <div className="pointer-events-none absolute -top-20 -right-12 size-64 rounded-full bg-primary/10 blur-3xl" />
                    <div className="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-4">
                            <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-sm">
                                <ReceiptText className="size-6" />
                            </span>
                            <div>
                                <p className="text-sm font-medium text-primary">
                                    Gestión financiera
                                </p>
                                <h1 className="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                                    Cuentas por cobrar
                                </h1>
                                <p className="mt-2 max-w-2xl text-sm text-muted-foreground">
                                    Facturas con saldo pendiente que superaron
                                    cinco días desde su vencimiento.
                                </p>
                            </div>
                        </div>
                        <Badge
                            variant="outline"
                            className="w-fit rounded-full bg-background/80 px-3 py-1.5"
                        >
                            <CalendarClock className="mr-2 size-4 text-primary" />
                            Incluye el día 5 de gracia
                        </Badge>
                    </div>
                </header>

                <section
                    aria-label="Resumen de cuentas por cobrar"
                    className="grid gap-4 md:grid-cols-3"
                >
                    <MetricCard
                        title="Clientes en mora"
                        value={pastDueMetrics.clients.toLocaleString('es-DO')}
                        caption="Clientes con al menos una factura vencida"
                        icon={AlertCircle}
                        tone="bg-amber-500/10 text-amber-600 dark:text-amber-400"
                    />
                    <MetricCard
                        title="Facturas vencidas"
                        value={pastDueMetrics.invoices.toLocaleString('es-DO')}
                        caption="Saldos pendientes fuera del período de gracia"
                        icon={Clock3}
                        tone="bg-sky-500/10 text-sky-600 dark:text-sky-400"
                    />
                    <MetricCard
                        title="Saldo por cobrar"
                        value={money(pastDueMetrics.balance)}
                        caption="Monto pendiente de las facturas vencidas"
                        icon={CircleDollarSign}
                        tone="bg-primary/10 text-primary"
                    />
                </section>

                <Card className="overflow-hidden">
                    <CardHeader className="border-b bg-muted/20">
                        <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <CardTitle>
                                    Clientes con pagos atrasados
                                </CardTitle>
                                <CardDescription className="mt-1">
                                    Se muestran facturas impagas desde el quinto
                                    día después de su fecha de vencimiento.
                                </CardDescription>
                            </div>
                            <Badge variant="secondary" className="w-fit">
                                {pastDueReceivables.total.toLocaleString(
                                    'es-DO',
                                )}{' '}
                                facturas
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[760px] text-sm">
                                <thead>
                                    <tr className="border-b bg-muted/30 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <th className="px-5 py-3 font-medium">
                                            Cliente
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Factura
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Vencimiento
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Atraso
                                        </th>
                                        <th className="px-5 py-3 text-right font-medium">
                                            Saldo pendiente
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {pastDueReceivables.data.map(
                                        (receivable) => (
                                            <tr
                                                key={receivable.id}
                                                className="border-b transition-colors last:border-0 hover:bg-muted/20"
                                            >
                                                <td className="px-5 py-4">
                                                    <div className="flex items-center gap-3">
                                                        <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 font-semibold text-primary">
                                                            {receivable.cliente
                                                                .split(' ')
                                                                .filter(Boolean)
                                                                .slice(0, 2)
                                                                .map((part) =>
                                                                    part
                                                                        .charAt(
                                                                            0,
                                                                        )
                                                                        .toUpperCase(),
                                                                )
                                                                .join('')}
                                                        </span>
                                                        <div className="min-w-0">
                                                            <p className="font-medium">
                                                                {
                                                                    receivable.cliente
                                                                }
                                                            </p>
                                                            <p className="text-xs text-muted-foreground">
                                                                {
                                                                    receivable.codigo_cliente
                                                                }
                                                                {receivable.telefono
                                                                    ? ` · ${receivable.telefono}`
                                                                    : ''}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-4">
                                                    <span className="font-mono text-xs">
                                                        {
                                                            receivable.numero_documento
                                                        }
                                                    </span>
                                                </td>
                                                <td className="px-4 py-4 text-muted-foreground">
                                                    {formatDate(
                                                        receivable.fecha_vencimiento,
                                                    )}
                                                </td>
                                                <td className="px-4 py-4">
                                                    <Badge
                                                        variant="destructive"
                                                        className="rounded-full"
                                                    >
                                                        {
                                                            receivable.dias_vencido
                                                        }{' '}
                                                        días
                                                    </Badge>
                                                </td>
                                                <td className="px-5 py-4 text-right font-semibold tabular-nums">
                                                    {money(
                                                        receivable.monto_pendiente,
                                                    )}
                                                </td>
                                            </tr>
                                        ),
                                    )}
                                    {pastDueReceivables.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="px-6 py-16 text-center"
                                            >
                                                <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                                    <CircleDollarSign className="size-6" />
                                                </span>
                                                <p className="font-medium">
                                                    Todo al día
                                                </p>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    No hay facturas que hayan
                                                    superado los cinco días de
                                                    gracia.
                                                </p>
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="px-5">
                            <CatalogPagination
                                pagination={pastDueReceivables}
                                itemLabel="facturas"
                            />
                        </div>
                    </CardContent>
                </Card>

                {canRecordPayments && (
                    <Card id="registrar-pago">
                        <CardHeader>
                            <CardTitle>Registrar un pago</CardTitle>
                            <CardDescription>
                                Aplica el pago a una factura pendiente y
                                selecciona la cuenta donde se recibió.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                className="grid gap-4 md:grid-cols-3"
                                onSubmit={submitPayment}
                            >
                                <div>
                                    <Label>Factura pendiente</Label>
                                    <select
                                        className="h-9 w-full rounded-md border bg-background px-3"
                                        value={paymentForm.data.factura_id}
                                        onChange={(event) =>
                                            paymentForm.setData(
                                                'factura_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">Seleccione...</option>
                                        {receivables.map((receivable) => (
                                            <option
                                                key={receivable.id}
                                                value={receivable.factura_id}
                                            >
                                                {receivable.numero_documento} ·
                                                pendiente{' '}
                                                {money(
                                                    receivable.monto_pendiente,
                                                )}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={paymentForm.errors.factura_id}
                                    />
                                </div>
                                <div>
                                    <Label>Cuenta financiera</Label>
                                    <select
                                        className="h-9 w-full rounded-md border bg-background px-3"
                                        value={
                                            paymentForm.data
                                                .cuenta_financiera_id
                                        }
                                        onChange={(event) =>
                                            paymentForm.setData(
                                                'cuenta_financiera_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">Seleccione...</option>
                                        {financialAccounts.map((account) => (
                                            <option
                                                key={account.id}
                                                value={account.id}
                                            >
                                                {account.nombre} ({account.tipo}
                                                )
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={
                                            paymentForm.errors
                                                .cuenta_financiera_id
                                        }
                                    />
                                </div>
                                <div>
                                    <Label>Fecha</Label>
                                    <Input
                                        type="date"
                                        value={paymentForm.data.fecha_pago}
                                        onChange={(event) =>
                                            paymentForm.setData(
                                                'fecha_pago',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div>
                                    <Label>Monto</Label>
                                    <Input
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        value={paymentForm.data.monto}
                                        onChange={(event) =>
                                            paymentForm.setData(
                                                'monto',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={paymentForm.errors.monto}
                                    />
                                </div>
                                <div>
                                    <Label>Descuento</Label>
                                    <Input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={paymentForm.data.descuento}
                                        onChange={(event) =>
                                            paymentForm.setData(
                                                'descuento',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div>
                                    <Label>Método de pago</Label>
                                    <Input
                                        value={paymentForm.data.metodo_pago}
                                        onChange={(event) =>
                                            paymentForm.setData(
                                                'metodo_pago',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="md:col-span-3">
                                    <Button
                                        type="submit"
                                        disabled={paymentForm.processing}
                                    >
                                        Aplicar pago
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                {canManage && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Plus className="size-5 text-primary" />
                                Nueva factura
                            </CardTitle>
                            <CardDescription>
                                Los impuestos y totales se calculan en el
                                servidor.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                className="grid gap-4"
                                onSubmit={submitInvoice}
                            >
                                <div className="grid gap-4 md:grid-cols-3">
                                    <div>
                                        <Label>Cliente</Label>
                                        <select
                                            className="h-9 w-full rounded-md border bg-background px-3"
                                            value={invoiceForm.data.cliente_id}
                                            onChange={(event) =>
                                                invoiceForm.setData(
                                                    'cliente_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Seleccione...
                                            </option>
                                            {clients.map((client) => (
                                                <option
                                                    key={client.id}
                                                    value={client.id}
                                                >
                                                    {client.codigo_cliente} ·{' '}
                                                    {client.nombre}{' '}
                                                    {client.apellidos}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={
                                                invoiceForm.errors.cliente_id
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label>Fecha</Label>
                                        <Input
                                            type="date"
                                            value={
                                                invoiceForm.data.fecha_factura
                                            }
                                            onChange={(event) =>
                                                invoiceForm.setData(
                                                    'fecha_factura',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label>Vencimiento</Label>
                                        <Input
                                            type="date"
                                            value={
                                                invoiceForm.data
                                                    .fecha_vencimiento
                                            }
                                            onChange={(event) =>
                                                invoiceForm.setData(
                                                    'fecha_vencimiento',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>
                                {items.map((item, index) => (
                                    <div
                                        key={index}
                                        className="grid gap-3 rounded-xl border bg-muted/10 p-4 md:grid-cols-[2fr_1fr_1fr_1fr_1fr]"
                                    >
                                        <div>
                                            <Label>Concepto</Label>
                                            <Input
                                                value={item.concepto}
                                                onChange={(event) =>
                                                    updateItem(
                                                        index,
                                                        'concepto',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div>
                                            <Label>Cantidad</Label>
                                            <Input
                                                type="number"
                                                min="0.001"
                                                step="0.001"
                                                value={item.cantidad}
                                                onChange={(event) =>
                                                    updateItem(
                                                        index,
                                                        'cantidad',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div>
                                            <Label>Precio</Label>
                                            <Input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={item.precio_unitario}
                                                onChange={(event) =>
                                                    updateItem(
                                                        index,
                                                        'precio_unitario',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div>
                                            <Label>Descuento</Label>
                                            <Input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={item.descuento}
                                                onChange={(event) =>
                                                    updateItem(
                                                        index,
                                                        'descuento',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div>
                                            <Label>ITBIS %</Label>
                                            <Input
                                                type="number"
                                                min="0"
                                                max="100"
                                                step="0.01"
                                                value={item.itbis_porcentaje}
                                                onChange={(event) =>
                                                    updateItem(
                                                        index,
                                                        'itbis_porcentaje',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    </div>
                                ))}
                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            const next = [
                                                ...items,
                                                {
                                                    concepto: '',
                                                    cantidad: '1',
                                                    precio_unitario: '',
                                                    descuento: '0',
                                                    itbis_porcentaje: '18',
                                                },
                                            ];
                                            setItems(next);
                                            invoiceForm.setData('items', next);
                                        }}
                                    >
                                        <Plus className="size-4" />
                                        Agregar concepto
                                    </Button>
                                    <Button
                                        type="submit"
                                        disabled={invoiceForm.processing}
                                    >
                                        Crear y contabilizar
                                    </Button>
                                </div>
                                <InputError
                                    message={invoiceForm.errors.items}
                                />
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Facturas recientes</CardTitle>
                        <CardDescription>
                            Últimas facturas emitidas, incluyendo las que aún
                            están dentro del período de gracia.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full min-w-[600px] text-sm">
                            <thead>
                                <tr className="border-b text-left text-muted-foreground">
                                    <th className="p-2">Número</th>
                                    <th>Cliente</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                    <th className="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                {invoices.map((invoice) => (
                                    <tr
                                        key={invoice.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="p-2 font-mono text-xs">
                                            {invoice.numero_factura}
                                        </td>
                                        <td>{invoice.cliente}</td>
                                        <td>
                                            {formatDate(invoice.fecha_factura)}
                                        </td>
                                        <td>
                                            <Badge variant="outline">
                                                {invoice.estado}
                                            </Badge>
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {money(invoice.total)}
                                        </td>
                                    </tr>
                                ))}
                                {invoices.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="py-8 text-center text-muted-foreground"
                                        >
                                            Todavía no hay facturas emitidas.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function MetricCard({
    title,
    value,
    caption,
    icon: Icon,
    tone,
}: {
    title: string;
    value: string;
    caption: string;
    icon: LucideIcon;
    tone: string;
}) {
    return (
        <Card className="transition-shadow hover:shadow-md">
            <CardHeader className="flex-row items-start justify-between">
                <div className="space-y-1">
                    <CardDescription>{title}</CardDescription>
                    <CardTitle className="text-3xl tracking-tight">
                        {value}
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
