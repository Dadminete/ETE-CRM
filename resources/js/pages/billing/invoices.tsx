import { Head, useForm } from '@inertiajs/react';
import { Receipt, Plus } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Option = { id: string; nombre: string; apellidos?: string; codigo_cliente?: string; tipo?: string; moneda?: string };
type Invoice = { id: string; numero_factura: string; cliente: string; fecha_factura: string; fecha_vencimiento: string | null; total: string; estado: string };
type Receivable = { id: string; factura_id: string; numero_documento: string; fecha_vencimiento: string | null; monto_pendiente: string; estado: string };
type Props = { clients: Option[]; financialAccounts: Option[]; invoices: Invoice[]; receivables: Receivable[]; canManage: boolean; canRecordPayments: boolean };
type InvoiceItem = { concepto: string; cantidad: string; precio_unitario: string; descuento: string; itbis_porcentaje: string };

const money = (value: number | string) => new Intl.NumberFormat('es-DO', { style: 'currency', currency: 'DOP' }).format(Number(value));

export default function Invoices({ clients, financialAccounts, invoices, receivables, canManage, canRecordPayments }: Props) {
    const [items, setItems] = useState<InvoiceItem[]>([{ concepto: '', cantidad: '1', precio_unitario: '', descuento: '0', itbis_porcentaje: '18' }]);
    const invoiceForm = useForm({ cliente_id: '', fecha_factura: new Date().toISOString().slice(0, 10), fecha_vencimiento: '', tipo_factura: 'servicio', forma_pago: '', observaciones: '', items });
    const paymentForm = useForm({ factura_id: '', cuenta_financiera_id: '', fecha_pago: new Date().toISOString().slice(0, 10), monto: '', descuento: '0', metodo_pago: 'efectivo', numero_referencia: '', observaciones: '' });

    function updateItem(index: number, field: keyof InvoiceItem, value: string) {
        const next = items.map((item, itemIndex) => itemIndex === index ? { ...item, [field]: value } : item);
        setItems(next);
        invoiceForm.setData('items', next);
    }

    function submitInvoice(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        invoiceForm.post('/invoices', { preserveScroll: true, onSuccess: () => { setItems([{ concepto: '', cantidad: '1', precio_unitario: '', descuento: '0', itbis_porcentaje: '18' }]); invoiceForm.reset(); } });
    }

    function submitPayment(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        paymentForm.post('/invoices/payments', { preserveScroll: true, onSuccess: () => paymentForm.reset('monto', 'descuento', 'numero_referencia', 'observaciones') });
    }

    return (
        <>
            <Head title="Facturas" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex items-center gap-3"><Receipt className="size-7 text-primary" /><div><h1 className="text-2xl font-semibold tracking-tight">Facturación y cobros</h1><p className="text-sm text-muted-foreground">Cada factura genera cuentas por cobrar; cada cobro afecta caja/banco y el asiento correspondiente.</p></div></header>
                {canManage && <Card><CardHeader><CardTitle>Nueva factura</CardTitle><CardDescription>Los impuestos y totales se calculan en el servidor.</CardDescription></CardHeader><CardContent><form className="grid gap-4" onSubmit={submitInvoice}>
                    <div className="grid gap-4 md:grid-cols-3">
                        <div><Label>Cliente</Label><select className="h-9 w-full rounded-md border bg-background px-3" value={invoiceForm.data.cliente_id} onChange={(event) => invoiceForm.setData('cliente_id', event.target.value)}><option value="">Seleccione...</option>{clients.map((client) => <option key={client.id} value={client.id}>{client.codigo_cliente} · {client.nombre} {client.apellidos}</option>)}</select><InputError message={invoiceForm.errors.cliente_id} /></div>
                        <div><Label>Fecha</Label><Input type="date" value={invoiceForm.data.fecha_factura} onChange={(event) => invoiceForm.setData('fecha_factura', event.target.value)} /></div>
                        <div><Label>Vencimiento</Label><Input type="date" value={invoiceForm.data.fecha_vencimiento} onChange={(event) => invoiceForm.setData('fecha_vencimiento', event.target.value)} /></div>
                    </div>
                    {items.map((item, index) => <div key={index} className="grid gap-3 rounded-lg border p-3 md:grid-cols-[2fr_1fr_1fr_1fr_1fr]">
                        <div><Label>Concepto</Label><Input value={item.concepto} onChange={(event) => updateItem(index, 'concepto', event.target.value)} /></div>
                        <div><Label>Cantidad</Label><Input type="number" min="0.001" step="0.001" value={item.cantidad} onChange={(event) => updateItem(index, 'cantidad', event.target.value)} /></div>
                        <div><Label>Precio</Label><Input type="number" min="0" step="0.01" value={item.precio_unitario} onChange={(event) => updateItem(index, 'precio_unitario', event.target.value)} /></div>
                        <div><Label>Descuento</Label><Input type="number" min="0" step="0.01" value={item.descuento} onChange={(event) => updateItem(index, 'descuento', event.target.value)} /></div>
                        <div><Label>ITBIS %</Label><Input type="number" min="0" max="100" step="0.01" value={item.itbis_porcentaje} onChange={(event) => updateItem(index, 'itbis_porcentaje', event.target.value)} /></div>
                    </div>)}
                    <div className="flex gap-2"><Button type="button" variant="outline" onClick={() => { const next = [...items, { concepto: '', cantidad: '1', precio_unitario: '', descuento: '0', itbis_porcentaje: '18' }]; setItems(next); invoiceForm.setData('items', next); }}><Plus className="size-4" />Agregar concepto</Button><Button type="submit" disabled={invoiceForm.processing}>Crear y contabilizar</Button></div>
                    <InputError message={invoiceForm.errors.items} />
                </form></CardContent></Card>}

                {canRecordPayments && <Card><CardHeader><CardTitle>Aplicar pago</CardTitle></CardHeader><CardContent><form className="grid gap-4 md:grid-cols-3" onSubmit={submitPayment}>
                    <div><Label>Factura pendiente</Label><select className="h-9 w-full rounded-md border bg-background px-3" value={paymentForm.data.factura_id} onChange={(event) => paymentForm.setData('factura_id', event.target.value)}><option value="">Seleccione...</option>{receivables.map((receivable) => <option key={receivable.id} value={receivable.factura_id}>{receivable.numero_documento} · pendiente {money(receivable.monto_pendiente)}</option>)}</select><InputError message={paymentForm.errors.factura_id} /></div>
                    <div><Label>Cuenta financiera</Label><select className="h-9 w-full rounded-md border bg-background px-3" value={paymentForm.data.cuenta_financiera_id} onChange={(event) => paymentForm.setData('cuenta_financiera_id', event.target.value)}><option value="">Seleccione...</option>{financialAccounts.map((account) => <option key={account.id} value={account.id}>{account.nombre} ({account.tipo})</option>)}</select><InputError message={paymentForm.errors.cuenta_financiera_id} /></div>
                    <div><Label>Fecha</Label><Input type="date" value={paymentForm.data.fecha_pago} onChange={(event) => paymentForm.setData('fecha_pago', event.target.value)} /></div>
                    <div><Label>Monto</Label><Input type="number" min="0.01" step="0.01" value={paymentForm.data.monto} onChange={(event) => paymentForm.setData('monto', event.target.value)} /><InputError message={paymentForm.errors.monto} /></div>
                    <div><Label>Descuento</Label><Input type="number" min="0" step="0.01" value={paymentForm.data.descuento} onChange={(event) => paymentForm.setData('descuento', event.target.value)} /></div>
                    <div><Label>Método</Label><Input value={paymentForm.data.metodo_pago} onChange={(event) => paymentForm.setData('metodo_pago', event.target.value)} /></div>
                    <div className="md:col-span-3"><Button type="submit" disabled={paymentForm.processing}>Aplicar pago</Button></div>
                </form></CardContent></Card>}

                <Card><CardHeader><CardTitle>Facturas recientes</CardTitle></CardHeader><CardContent className="overflow-x-auto"><table className="w-full text-sm"><thead><tr className="border-b text-left"><th className="p-2">Número</th><th>Cliente</th><th>Fecha</th><th>Estado</th><th className="text-right">Total</th></tr></thead><tbody>{invoices.map((invoice) => <tr key={invoice.id} className="border-b"><td className="p-2 font-mono text-xs">{invoice.numero_factura}</td><td>{invoice.cliente}</td><td>{invoice.fecha_factura}</td><td>{invoice.estado}</td><td className="text-right">{money(invoice.total)}</td></tr>)}</tbody></table></CardContent></Card>
            </div>
        </>
    );
}
