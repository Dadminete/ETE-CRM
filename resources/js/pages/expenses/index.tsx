import { Head, useForm } from '@inertiajs/react';
import { ReceiptText } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Account = { id: string; nombre: string; tipo?: string; codigo?: string };
type Expense = { id: string; numero_gasto: string; fecha_gasto: string; categoria: string; concepto: string; monto: string; proveedor: string | null; cuenta_financiera: string; cuenta_gasto: string; estado: string };
type Props = { expenses: Expense[]; financialAccounts: Account[]; expenseAccounts: Account[]; canManage: boolean };
const money = (value: number | string) => new Intl.NumberFormat('es-DO', { style: 'currency', currency: 'DOP' }).format(Number(value));

export default function ExpensesIndex({ expenses, financialAccounts, expenseAccounts, canManage }: Props) {
    const form = useForm({ fecha_gasto: new Date().toISOString().slice(0, 10), cuenta_financiera_id: '', cuenta_gasto_id: '', categoria: '', concepto: '', monto: '', proveedor: '', comprobante: '', observaciones: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/expenses', { preserveScroll: true, onSuccess: () => form.reset('categoria', 'concepto', 'monto', 'proveedor', 'comprobante', 'observaciones') });
    }

    return (
        <>
            <Head title="Gastos" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex items-center gap-3"><ReceiptText className="size-7 text-primary" /><div><h1 className="text-2xl font-semibold tracking-tight">Gastos</h1><p className="text-sm text-muted-foreground">Cada gasto reduce la cuenta financiera seleccionada y se registra en su cuenta de resultado.</p></div></header>
                {canManage && <Card><CardHeader><CardTitle>Registrar gasto</CardTitle></CardHeader><CardContent><form className="grid gap-4 md:grid-cols-2" onSubmit={submit}>
                    <div><Label>Fecha</Label><Input type="date" value={form.data.fecha_gasto} onChange={(event) => form.setData('fecha_gasto', event.target.value)} /></div>
                    <div><Label>Cuenta financiera</Label><select className="h-9 w-full rounded-md border bg-background px-3" value={form.data.cuenta_financiera_id} onChange={(event) => form.setData('cuenta_financiera_id', event.target.value)}><option value="">Seleccione...</option>{financialAccounts.map((account) => <option key={account.id} value={account.id}>{account.nombre}</option>)}</select><InputError message={form.errors.cuenta_financiera_id} /></div>
                    <div><Label>Cuenta de gasto</Label><select className="h-9 w-full rounded-md border bg-background px-3" value={form.data.cuenta_gasto_id} onChange={(event) => form.setData('cuenta_gasto_id', event.target.value)}><option value="">Seleccione...</option>{expenseAccounts.map((account) => <option key={account.id} value={account.id}>{account.codigo} · {account.nombre}</option>)}</select><InputError message={form.errors.cuenta_gasto_id} /></div>
                    <div><Label>Categoría</Label><Input value={form.data.categoria} onChange={(event) => form.setData('categoria', event.target.value)} /></div>
                    <div><Label>Concepto</Label><Input value={form.data.concepto} onChange={(event) => form.setData('concepto', event.target.value)} /></div>
                    <div><Label>Monto</Label><Input type="number" min="0.01" step="0.01" value={form.data.monto} onChange={(event) => form.setData('monto', event.target.value)} /><InputError message={form.errors.monto} /></div>
                    <div><Label>Proveedor</Label><Input value={form.data.proveedor} onChange={(event) => form.setData('proveedor', event.target.value)} /></div>
                    <div><Label>Comprobante</Label><Input value={form.data.comprobante} onChange={(event) => form.setData('comprobante', event.target.value)} /></div>
                    <div className="md:col-span-2"><Button type="submit" disabled={form.processing}>Registrar y contabilizar</Button></div>
                </form></CardContent></Card>}
                <Card><CardHeader><CardTitle>Gastos recientes</CardTitle></CardHeader><CardContent className="overflow-x-auto"><table className="w-full text-sm"><thead><tr className="border-b text-left"><th className="p-2">Número</th><th>Fecha</th><th>Categoría</th><th>Concepto</th><th>Cuenta</th><th className="text-right">Monto</th></tr></thead><tbody>{expenses.map((expense) => <tr key={expense.id} className="border-b"><td className="p-2 font-mono text-xs">{expense.numero_gasto}</td><td>{expense.fecha_gasto}</td><td>{expense.categoria}</td><td>{expense.concepto}</td><td>{expense.cuenta_financiera}</td><td className="text-right">{money(expense.monto)}</td></tr>)}</tbody></table></CardContent></Card>
            </div>
        </>
    );
}
