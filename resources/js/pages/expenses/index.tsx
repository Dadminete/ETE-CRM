import { Head, router, useForm } from '@inertiajs/react';
import {
    ArrowDownLeft,
    ArrowUpRight,
    CircleDollarSign,
    Landmark,
    Pencil,
    Plus,
    ReceiptText,
    Trash2,
    type LucideIcon,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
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

type MovementType = 'ingreso' | 'gasto';
type FilterType = 'todos' | MovementType;
type FinancialAccount = {
    id: string;
    nombre: string;
    tipo: string;
    moneda: string;
    banco: string | null;
    numero_cuenta: string | null;
};
type LedgerAccount = { id: string; codigo: string; nombre: string };
type Category = { id: string; nombre: string; tipo: MovementType };
type Transaction = {
    id: string;
    tipo: MovementType;
    numero: string;
    fecha: string;
    categoria: string;
    categoria_id: string | null;
    concepto: string;
    monto: string;
    moneda: string;
    tercero: string | null;
    comprobante: string | null;
    observaciones: string | null;
    cuenta_financiera_id: string;
    cuenta_financiera: string;
    cuenta_financiera_secundaria_id?: string | null;
    cuenta_financiera_secundaria?: string | null;
    monto_secundario?: string | null;
    cuenta_contable_id: string;
    cuenta_contable: string;
    estado: string;
};
type CurrencyTotal = { moneda: string; monto: string };
type Props = {
    transactions: Transaction[];
    financialAccounts: FinancialAccount[];
    incomeAccounts: LedgerAccount[];
    expenseAccounts: LedgerAccount[];
    categories: Category[];
    metrics: { income: CurrencyTotal[]; expenses: CurrencyTotal[] };
    canManage: boolean;
};
type EditingTransaction = { id: string; tipo: MovementType };

const money = (value: number | string, currency = 'DOP') =>
    new Intl.NumberFormat('es-DO', {
        style: 'currency',
        currency,
        maximumFractionDigits: 2,
    }).format(Number(value));

const moneyTotals = (totals: CurrencyTotal[]) =>
    totals.length > 0
        ? totals.map((total) => money(total.monto, total.moneda)).join(' · ')
        : money(0);

function formatDate(value: string): string {
    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    return new Intl.DateTimeFormat('es-DO', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(year, month - 1, day));
}

function accountTypeLabel(type: string): string {
    switch (type) {
        case 'tarjeta':
            return 'Tarjeta de crédito';
        case 'ahorro':
            return 'Cuenta bancaria';
        case 'digital':
            return 'Cuenta digital';
        default:
            return 'Caja';
    }
}

function accountOption(account: FinancialAccount): string {
    return [
        account.banco,
        account.nombre,
        account.numero_cuenta
            ? `···· ${account.numero_cuenta.slice(-4)}`
            : null,
        accountTypeLabel(account.tipo),
        account.moneda,
    ]
        .filter(Boolean)
        .join(' · ');
}

export default function ExpensesIndex({
    transactions,
    financialAccounts,
    incomeAccounts,
    expenseAccounts,
    categories,
    metrics,
    canManage,
}: Props) {
    const [filter, setFilter] = useState<FilterType>('todos');
    const [editing, setEditing] = useState<EditingTransaction | null>(null);
    const [creatingCategory, setCreatingCategory] = useState(false);
    const [splitPayment, setSplitPayment] = useState(false);
    const form = useForm({
        tipo: 'gasto' as MovementType,
        fecha_gasto: new Date().toISOString().slice(0, 10),
        fecha_ingreso: new Date().toISOString().slice(0, 10),
        cuenta_financiera_id: '',
        cuenta_financiera_secundaria_id: '',
        monto_principal: '',
        monto_secundario: '',
        cuenta_gasto_id: '',
        cuenta_ingreso_id: '',
        categoria_id: '',
        categoria: '',
        concepto: '',
        monto: '',
        proveedor: '',
        cliente: '',
        comprobante: '',
        observaciones: '',
    });
    const categoryForm = useForm({
        nombre: '',
        tipo: 'gasto' as MovementType,
    });

    const displayedTransactions = transactions.filter(
        (transaction) => filter === 'todos' || transaction.tipo === filter,
    );
    const visibleCategories = categories.filter(
        (category) => category.tipo === form.data.tipo,
    );
    const visibleFinancialAccounts = financialAccounts.filter(
        (account) => form.data.tipo === 'gasto' || account.tipo !== 'tarjeta',
    );
    const splitAccounts = visibleFinancialAccounts.filter(
        (account) =>
            account.id !== form.data.cuenta_financiera_id &&
            (!form.data.cuenta_financiera_id ||
                financialAccounts.find(
                    (primary) => primary.id === form.data.cuenta_financiera_id,
                )?.moneda === account.moneda),
    );
    const visibleLedgerAccounts =
        form.data.tipo === 'ingreso' ? incomeAccounts : expenseAccounts;
    const primaryAccount = financialAccounts.find(
        (account) => account.id === form.data.cuenta_financiera_id,
    );

    function changeTotalAmount(value: string) {
        const secondaryAmount = splitPayment
            ? Number(form.data.monto_secundario) || 0
            : 0;
        const primaryAmount = Math.max(
            0,
            (Number(value) || 0) - secondaryAmount,
        );

        form.setData((current) => ({
            ...current,
            monto: value,
            monto_principal: value ? primaryAmount.toFixed(2) : '',
        }));
    }

    function changePrimaryAmount(value: string) {
        const secondaryAmount = splitPayment
            ? Number(form.data.monto_secundario) || 0
            : 0;
        const primaryAmount = Number(value) || 0;
        const total = primaryAmount + secondaryAmount;

        form.setData((current) => ({
            ...current,
            monto_principal: value,
            monto: total > 0 ? total.toFixed(2) : value,
        }));
    }

    function changeSecondaryAmount(value: string) {
        const total = Number(form.data.monto) || 0;
        const primaryAmount = Math.max(0, total - (Number(value) || 0));

        form.setData((current) => ({
            ...current,
            monto_secundario: value,
            monto_principal: total > 0 ? primaryAmount.toFixed(2) : '',
        }));
    }

    function resetMovement() {
        form.reset();
        setSplitPayment(false);
    }

    function selectPrimaryAccount(accountId: string) {
        form.setData((current) => ({
            ...current,
            cuenta_financiera_id: accountId,
            cuenta_financiera_secundaria_id: '',
            monto_principal: current.monto,
            monto_secundario: '',
        }));
        setSplitPayment(false);
    }

    function submitMovement(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (editing?.tipo === 'gasto') {
            form.patch(`/expenses/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setEditing(null);
                    resetMovement();
                },
            });
            return;
        }

        if (editing?.tipo === 'ingreso') {
            form.patch(`/expenses/incomes/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setEditing(null);
                    resetMovement();
                },
            });
            return;
        }

        if (form.data.tipo === 'ingreso') {
            form.post('/expenses/incomes', {
                preserveScroll: true,
                onSuccess: resetMovement,
            });
            return;
        }

        form.post('/expenses', {
            preserveScroll: true,
            onSuccess: resetMovement,
        });
    }

    function startEditing(transaction: Transaction) {
        setEditing({ id: transaction.id, tipo: transaction.tipo });
        form.setData({
            tipo: transaction.tipo,
            fecha_gasto: transaction.fecha,
            fecha_ingreso: transaction.fecha,
            cuenta_financiera_id: transaction.cuenta_financiera_id,
            cuenta_financiera_secundaria_id:
                transaction.cuenta_financiera_secundaria_id ?? '',
            monto_principal: (
                Number(transaction.monto) -
                (Number(transaction.monto_secundario) || 0)
            ).toFixed(2),
            monto_secundario: transaction.monto_secundario ?? '',
            cuenta_gasto_id:
                transaction.tipo === 'gasto'
                    ? transaction.cuenta_contable_id
                    : '',
            cuenta_ingreso_id:
                transaction.tipo === 'ingreso'
                    ? transaction.cuenta_contable_id
                    : '',
            categoria_id: transaction.categoria_id ?? '',
            categoria: transaction.categoria,
            concepto: transaction.concepto,
            monto: transaction.monto,
            proveedor:
                transaction.tipo === 'gasto' ? (transaction.tercero ?? '') : '',
            cliente:
                transaction.tipo === 'ingreso'
                    ? (transaction.tercero ?? '')
                    : '',
            comprobante: transaction.comprobante ?? '',
            observaciones: transaction.observaciones ?? '',
        });
        setSplitPayment(
            transaction.tipo === 'gasto' &&
                !!transaction.cuenta_financiera_secundaria_id,
        );
        document
            .getElementById('movement-form')
            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function cancelEditing() {
        setEditing(null);
        resetMovement();
    }

    function changeType(type: MovementType) {
        form.setData((current) => ({
            ...current,
            tipo: type,
            categoria_id: '',
            cuenta_financiera_id: '',
            cuenta_financiera_secundaria_id: '',
            monto_principal: type === 'gasto' ? current.monto : '',
            monto_secundario: '',
            cuenta_gasto_id: '',
            cuenta_ingreso_id: '',
        }));
        setSplitPayment(false);
        categoryForm.setData('tipo', type);
        setEditing(null);
    }

    function openCategoryForm() {
        categoryForm.setData('tipo', form.data.tipo);
        setCreatingCategory((current) => !current);
    }

    function submitCategory(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        categoryForm.post('/expenses/categories', {
            preserveScroll: true,
            onSuccess: () => {
                categoryForm.reset('nombre');
                setCreatingCategory(false);
            },
        });
    }

    function deleteTransaction(transaction: Transaction) {
        const typeLabel = transaction.tipo === 'ingreso' ? 'ingreso' : 'gasto';
        if (
            !window.confirm(
                `¿Anular este ${typeLabel}? Se revertirá el asiento contable y el registro se conservará en el historial.`,
            )
        ) {
            return;
        }

        router.delete(
            transaction.tipo === 'ingreso'
                ? `/expenses/incomes/${transaction.id}`
                : `/expenses/${transaction.id}`,
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Ingresos y gastos" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="relative overflow-hidden rounded-3xl border bg-card p-6 shadow-sm md:p-8">
                    <div className="pointer-events-none absolute -top-20 -right-12 size-64 rounded-full bg-primary/10 blur-3xl" />
                    <div className="relative flex flex-col gap-4 sm:flex-row sm:items-center">
                        <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-sm">
                            <Landmark className="size-6" />
                        </span>
                        <div>
                            <p className="text-sm font-medium text-primary">
                                Control financiero
                            </p>
                            <h1 className="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                                Ingresos y gastos
                            </h1>
                            <p className="mt-2 max-w-2xl text-sm text-muted-foreground">
                                Registra movimientos en tus cajas y cuentas
                                bancarias. Cada operación queda contabilizada y
                                actualiza los saldos.
                            </p>
                        </div>
                    </div>
                </header>

                <section
                    aria-label="Resumen del mes"
                    className="grid gap-4 md:grid-cols-2"
                >
                    <MetricCard
                        title="Ingresos del mes"
                        value={moneyTotals(metrics.income)}
                        caption="Movimientos confirmados, agrupados por moneda"
                        icon={ArrowDownLeft}
                        tone="bg-blue-500/10 text-blue-600 dark:text-blue-400"
                    />
                    <MetricCard
                        title="Gastos del mes"
                        value={moneyTotals(metrics.expenses)}
                        caption="Movimientos confirmados, agrupados por moneda"
                        icon={ArrowUpRight}
                        tone="bg-red-500/10 text-red-600 dark:text-red-400"
                    />
                </section>

                {canManage && (
                    <Card
                        id="movement-form"
                        className={`scroll-mt-6 border-l-4 ${
                            form.data.tipo === 'ingreso'
                                ? 'border-l-blue-500'
                                : 'border-l-red-500'
                        }`}
                    >
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ReceiptText
                                    className={`size-5 ${
                                        form.data.tipo === 'ingreso'
                                            ? 'text-blue-600 dark:text-blue-400'
                                            : 'text-red-600 dark:text-red-400'
                                    }`}
                                />
                                {editing
                                    ? 'Editar movimiento'
                                    : `Nuevo ${form.data.tipo}`}
                            </CardTitle>
                            <CardDescription>
                                {editing
                                    ? 'Al guardar, el asiento previo se revertirá y se registrará la versión corregida.'
                                    : 'Elige el tipo, la categoría y la cuenta donde se recibió o pagó el dinero.'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                className="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
                                onSubmit={submitMovement}
                            >
                                <div>
                                    <Label htmlFor="movement-type">
                                        Tipo de movimiento
                                    </Label>
                                    <select
                                        id="movement-type"
                                        className="h-9 w-full rounded-md border bg-background px-3"
                                        value={form.data.tipo}
                                        disabled={!!editing}
                                        onChange={(event) =>
                                            changeType(
                                                event.target.value === 'ingreso'
                                                    ? 'ingreso'
                                                    : 'gasto',
                                            )
                                        }
                                    >
                                        <option value="gasto">Gasto</option>
                                        <option value="ingreso">Ingreso</option>
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="movement-date">Fecha</Label>
                                    <Input
                                        id="movement-date"
                                        type="date"
                                        value={
                                            form.data.tipo === 'ingreso'
                                                ? form.data.fecha_ingreso
                                                : form.data.fecha_gasto
                                        }
                                        onChange={(event) =>
                                            form.setData(
                                                form.data.tipo === 'ingreso'
                                                    ? 'fecha_ingreso'
                                                    : 'fecha_gasto',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={
                                            form.errors.fecha_gasto ??
                                            form.errors.fecha_ingreso
                                        }
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="financial-account">
                                        Caja o banco
                                    </Label>
                                    <select
                                        id="financial-account"
                                        className="h-9 w-full rounded-md border bg-background px-3"
                                        value={form.data.cuenta_financiera_id}
                                        onChange={(event) =>
                                            selectPrimaryAccount(
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">
                                            Selecciona una cuenta...
                                        </option>
                                        {visibleFinancialAccounts.map(
                                            (account) => (
                                                <option
                                                    key={account.id}
                                                    value={account.id}
                                                >
                                                    {accountOption(account)}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                    <InputError
                                        message={
                                            form.errors.cuenta_financiera_id
                                        }
                                    />
                                </div>
                                <div>
                                    <div className="flex items-center justify-between gap-2">
                                        <Label htmlFor="financial-category">
                                            Categoría
                                        </Label>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className={`h-7 px-2 ${
                                                form.data.tipo === 'ingreso'
                                                    ? 'text-blue-600 dark:text-blue-400'
                                                    : 'text-red-600 dark:text-red-400'
                                            }`}
                                            onClick={openCategoryForm}
                                        >
                                            <Plus className="size-3.5" />
                                            Crear categoría
                                        </Button>
                                    </div>
                                    <select
                                        id="financial-category"
                                        className="h-9 w-full rounded-md border bg-background px-3"
                                        value={form.data.categoria_id}
                                        onChange={(event) =>
                                            form.setData(
                                                'categoria_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">
                                            Selecciona una categoría...
                                        </option>
                                        {visibleCategories.map((category) => (
                                            <option
                                                key={category.id}
                                                value={category.id}
                                            >
                                                {category.nombre}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={form.errors.categoria_id}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="ledger-account">
                                        Cuenta contable
                                    </Label>
                                    <select
                                        id="ledger-account"
                                        className="h-9 w-full rounded-md border bg-background px-3"
                                        value={
                                            form.data.tipo === 'ingreso'
                                                ? form.data.cuenta_ingreso_id
                                                : form.data.cuenta_gasto_id
                                        }
                                        onChange={(event) =>
                                            form.setData(
                                                form.data.tipo === 'ingreso'
                                                    ? 'cuenta_ingreso_id'
                                                    : 'cuenta_gasto_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">
                                            Selecciona una cuenta...
                                        </option>
                                        {visibleLedgerAccounts.map(
                                            (account) => (
                                                <option
                                                    key={account.id}
                                                    value={account.id}
                                                >
                                                    {account.codigo} ·{' '}
                                                    {account.nombre}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                    <InputError
                                        message={
                                            form.errors.cuenta_gasto_id ??
                                            form.errors.cuenta_ingreso_id
                                        }
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="movement-amount">
                                        Monto total
                                    </Label>
                                    <Input
                                        id="movement-amount"
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        value={form.data.monto}
                                        onChange={(event) =>
                                            changeTotalAmount(
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError message={form.errors.monto} />
                                </div>
                                {form.data.tipo === 'gasto' && (
                                    <div className="rounded-xl border border-dashed p-3 md:col-span-2 xl:col-span-3">
                                        <div
                                            className={`grid gap-4 ${
                                                splitPayment
                                                    ? 'md:grid-cols-3'
                                                    : 'md:grid-cols-[minmax(0,1fr)_auto]'
                                            }`}
                                        >
                                            <div>
                                                <Label htmlFor="primary-account-amount">
                                                    Monto pagado desde{' '}
                                                    {primaryAccount?.nombre ??
                                                        'la cuenta principal'}
                                                </Label>
                                                <Input
                                                    id="primary-account-amount"
                                                    type="number"
                                                    min="0.01"
                                                    step="0.01"
                                                    value={
                                                        form.data
                                                            .monto_principal
                                                    }
                                                    onChange={(event) =>
                                                        changePrimaryAmount(
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        form.errors
                                                            .monto_principal
                                                    }
                                                />
                                            </div>
                                            {splitPayment ? (
                                                <>
                                                    <div>
                                                        <Label htmlFor="second-financial-account">
                                                            Segunda cuenta
                                                        </Label>
                                                        <select
                                                            id="second-financial-account"
                                                            className="h-9 w-full rounded-md border bg-background px-3"
                                                            value={
                                                                form.data
                                                                    .cuenta_financiera_secundaria_id
                                                            }
                                                            onChange={(event) =>
                                                                form.setData(
                                                                    'cuenta_financiera_secundaria_id',
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        >
                                                            <option value="">
                                                                Selecciona la
                                                                otra cuenta...
                                                            </option>
                                                            {splitAccounts.map(
                                                                (account) => (
                                                                    <option
                                                                        key={
                                                                            account.id
                                                                        }
                                                                        value={
                                                                            account.id
                                                                        }
                                                                    >
                                                                        {accountOption(
                                                                            account,
                                                                        )}
                                                                    </option>
                                                                ),
                                                            )}
                                                        </select>
                                                        <InputError
                                                            message={
                                                                form.errors
                                                                    .cuenta_financiera_secundaria_id
                                                            }
                                                        />
                                                    </div>
                                                    <div>
                                                        <Label htmlFor="second-account-amount">
                                                            Monto pagado desde{' '}
                                                            {financialAccounts.find(
                                                                (account) =>
                                                                    account.id ===
                                                                    form.data
                                                                        .cuenta_financiera_secundaria_id,
                                                            )?.nombre ??
                                                                'la segunda cuenta'}
                                                        </Label>
                                                        <Input
                                                            id="second-account-amount"
                                                            type="number"
                                                            min="0.01"
                                                            step="0.01"
                                                            value={
                                                                form.data
                                                                    .monto_secundario
                                                            }
                                                            onChange={(event) =>
                                                                changeSecondaryAmount(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                        <InputError
                                                            message={
                                                                form.errors
                                                                    .monto_secundario
                                                            }
                                                        />
                                                    </div>
                                                    <p className="text-xs text-muted-foreground md:col-span-3">
                                                        El monto total se divide
                                                        entre ambas cuentas. Las
                                                        dos deben tener la misma
                                                        moneda.
                                                    </p>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        className="w-fit text-muted-foreground md:col-span-3"
                                                        onClick={() => {
                                                            setSplitPayment(
                                                                false,
                                                            );
                                                            form.setData(
                                                                (current) => ({
                                                                    ...current,
                                                                    cuenta_financiera_secundaria_id:
                                                                        '',
                                                                    monto_principal:
                                                                        current.monto,
                                                                    monto_secundario:
                                                                        '',
                                                                }),
                                                            );
                                                        }}
                                                    >
                                                        Quitar división
                                                    </Button>
                                                </>
                                            ) : (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    className="self-end border-red-500/30 text-red-700 hover:bg-red-500/5 dark:text-red-300"
                                                    onClick={() =>
                                                        setSplitPayment(true)
                                                    }
                                                >
                                                    <Plus className="size-4" />
                                                    Dividir entre dos cuentas
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                )}
                                <div>
                                    <Label htmlFor="movement-concept">
                                        Concepto
                                    </Label>
                                    <Input
                                        id="movement-concept"
                                        value={form.data.concepto}
                                        onChange={(event) =>
                                            form.setData(
                                                'concepto',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.concepto}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="movement-third-party">
                                        {form.data.tipo === 'ingreso'
                                            ? 'Recibido de'
                                            : 'Proveedor'}
                                    </Label>
                                    <Input
                                        id="movement-third-party"
                                        value={
                                            form.data.tipo === 'ingreso'
                                                ? form.data.cliente
                                                : form.data.proveedor
                                        }
                                        onChange={(event) =>
                                            form.setData(
                                                form.data.tipo === 'ingreso'
                                                    ? 'cliente'
                                                    : 'proveedor',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="movement-receipt">
                                        Comprobante
                                    </Label>
                                    <Input
                                        id="movement-receipt"
                                        value={form.data.comprobante}
                                        onChange={(event) =>
                                            form.setData(
                                                'comprobante',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="flex flex-wrap gap-2 md:col-span-2 xl:col-span-3">
                                    <Button
                                        type="submit"
                                        disabled={form.processing}
                                        className={
                                            form.data.tipo === 'ingreso'
                                                ? 'bg-blue-600 text-white hover:bg-blue-700'
                                                : 'bg-red-600 text-white hover:bg-red-700'
                                        }
                                    >
                                        <Plus className="size-4" />
                                        {editing
                                            ? 'Guardar corrección'
                                            : `Registrar ${form.data.tipo}`}
                                    </Button>
                                    {editing && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={cancelEditing}
                                        >
                                            Cancelar edición
                                        </Button>
                                    )}
                                </div>
                            </form>
                            {creatingCategory && (
                                <form
                                    className="mt-4 flex flex-col gap-3 rounded-xl border bg-muted/20 p-4 sm:flex-row sm:items-end"
                                    onSubmit={submitCategory}
                                >
                                    <div className="flex-1">
                                        <Label htmlFor="new-category">
                                            Nueva categoría de {form.data.tipo}
                                        </Label>
                                        <Input
                                            id="new-category"
                                            value={categoryForm.data.nombre}
                                            onChange={(event) =>
                                                categoryForm.setData(
                                                    'nombre',
                                                    event.target.value,
                                                )
                                            }
                                            maxLength={100}
                                            autoFocus
                                        />
                                        <InputError
                                            message={categoryForm.errors.nombre}
                                        />
                                    </div>
                                    <div className="flex gap-2">
                                        <Button
                                            type="submit"
                                            variant="secondary"
                                            disabled={categoryForm.processing}
                                        >
                                            Guardar categoría
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            onClick={() =>
                                                setCreatingCategory(false)
                                            }
                                        >
                                            Cancelar
                                        </Button>
                                    </div>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                )}

                <Card className="overflow-hidden">
                    <CardHeader className="border-b bg-muted/20">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <CardTitle>Movimientos registrados</CardTitle>
                                <CardDescription className="mt-1">
                                    Ingresos y gastos asociados a su institución
                                    bancaria, cuenta y asiento contable.
                                </CardDescription>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {(
                                    [
                                        ['todos', 'Todos'],
                                        ['ingreso', 'Ingresos'],
                                        ['gasto', 'Gastos'],
                                    ] as const
                                ).map(([value, label]) => (
                                    <Button
                                        key={value}
                                        type="button"
                                        size="sm"
                                        variant={
                                            filter === value
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={() => setFilter(value)}
                                    >
                                        {label}
                                    </Button>
                                ))}
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[1050px] text-sm">
                                <thead>
                                    <tr className="border-b bg-muted/30 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <th className="px-5 py-3 font-medium">
                                            Movimiento
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Fecha / categoría
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Concepto
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Banco y cuenta
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Estado
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Monto
                                        </th>
                                        {canManage && (
                                            <th className="px-5 py-3 text-right font-medium">
                                                Acciones
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {displayedTransactions.map(
                                        (transaction) => {
                                            const isIncome =
                                                transaction.tipo === 'ingreso';
                                            const isConfirmed =
                                                transaction.estado ===
                                                'confirmado';

                                            return (
                                                <tr
                                                    key={`${transaction.tipo}-${transaction.id}`}
                                                    className="border-b transition-colors last:border-0 hover:bg-muted/20"
                                                >
                                                    <td className="px-5 py-4">
                                                        <div className="flex items-center gap-3">
                                                            <span
                                                                className={`flex size-9 shrink-0 items-center justify-center rounded-xl ${
                                                                    isIncome
                                                                        ? 'bg-blue-500/10 text-blue-600 dark:text-blue-400'
                                                                        : 'bg-red-500/10 text-red-600 dark:text-red-400'
                                                                }`}
                                                            >
                                                                {isIncome ? (
                                                                    <ArrowDownLeft className="size-4" />
                                                                ) : (
                                                                    <ArrowUpRight className="size-4" />
                                                                )}
                                                            </span>
                                                            <div>
                                                                <p className="font-medium">
                                                                    {isIncome
                                                                        ? 'Ingreso'
                                                                        : 'Gasto'}
                                                                </p>
                                                                <p className="font-mono text-xs text-muted-foreground">
                                                                    {
                                                                        transaction.numero
                                                                    }
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td className="px-4 py-4">
                                                        <p>
                                                            {formatDate(
                                                                transaction.fecha,
                                                            )}
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            {
                                                                transaction.categoria
                                                            }
                                                        </p>
                                                    </td>
                                                    <td className="px-4 py-4">
                                                        <p className="font-medium">
                                                            {
                                                                transaction.concepto
                                                            }
                                                        </p>
                                                        {transaction.tercero && (
                                                            <p className="text-xs text-muted-foreground">
                                                                {
                                                                    transaction.tercero
                                                                }
                                                            </p>
                                                        )}
                                                        <p className="max-w-56 truncate text-xs text-muted-foreground">
                                                            {
                                                                transaction.cuenta_contable
                                                            }
                                                        </p>
                                                    </td>
                                                    <td className="px-4 py-4">
                                                        <p className="flex items-center gap-1.5 font-medium">
                                                            <Landmark className="size-3.5 text-primary" />
                                                            {
                                                                transaction.cuenta_financiera
                                                            }
                                                        </p>
                                                        {transaction.cuenta_financiera_secundaria && (
                                                            <p className="mt-1 text-xs text-muted-foreground">
                                                                +{' '}
                                                                {
                                                                    transaction.cuenta_financiera_secundaria
                                                                }{' '}
                                                                ·{' '}
                                                                {money(
                                                                    transaction.monto_secundario ??
                                                                        0,
                                                                    transaction.moneda,
                                                                )}
                                                            </p>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-4">
                                                        <Badge
                                                            variant={
                                                                isConfirmed
                                                                    ? 'secondary'
                                                                    : 'outline'
                                                            }
                                                            className={
                                                                isConfirmed
                                                                    ? isIncome
                                                                        ? 'bg-blue-500/10 text-blue-700 dark:text-blue-400'
                                                                        : 'bg-red-500/10 text-red-700 dark:text-red-400'
                                                                    : 'text-muted-foreground'
                                                            }
                                                        >
                                                            {isConfirmed
                                                                ? 'Confirmado'
                                                                : 'Anulado'}
                                                        </Badge>
                                                    </td>
                                                    <td
                                                        className={`px-4 py-4 text-right font-semibold tabular-nums ${
                                                            isIncome
                                                                ? 'text-blue-600 dark:text-blue-400'
                                                                : 'text-red-600 dark:text-red-400'
                                                        }`}
                                                    >
                                                        {isIncome ? '+' : '−'}
                                                        {money(
                                                            transaction.monto,
                                                            transaction.moneda,
                                                        )}
                                                    </td>
                                                    {canManage && (
                                                        <td className="px-5 py-4">
                                                            <div className="flex justify-end gap-1">
                                                                {isConfirmed && (
                                                                    <>
                                                                        <Button
                                                                            type="button"
                                                                            variant="ghost"
                                                                            size="icon"
                                                                            aria-label={`Editar ${isIncome ? 'ingreso' : 'gasto'} ${transaction.numero}`}
                                                                            onClick={() =>
                                                                                startEditing(
                                                                                    transaction,
                                                                                )
                                                                            }
                                                                        >
                                                                            <Pencil className="size-4" />
                                                                        </Button>
                                                                        <Button
                                                                            type="button"
                                                                            variant="ghost"
                                                                            size="icon"
                                                                            className="text-destructive hover:text-destructive"
                                                                            aria-label={`Anular ${isIncome ? 'ingreso' : 'gasto'} ${transaction.numero}`}
                                                                            onClick={() =>
                                                                                deleteTransaction(
                                                                                    transaction,
                                                                                )
                                                                            }
                                                                        >
                                                                            <Trash2 className="size-4" />
                                                                        </Button>
                                                                    </>
                                                                )}
                                                            </div>
                                                        </td>
                                                    )}
                                                </tr>
                                            );
                                        },
                                    )}
                                    {displayedTransactions.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={canManage ? 7 : 6}
                                                className="px-6 py-16 text-center"
                                            >
                                                <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                                                    <CircleDollarSign className="size-6" />
                                                </span>
                                                <p className="font-medium">
                                                    No hay movimientos
                                                    registrados
                                                </p>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    Los ingresos y gastos que
                                                    registres aparecerán aquí.
                                                </p>
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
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
