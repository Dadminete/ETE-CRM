import { Head, Link, router, useForm } from '@inertiajs/react';
import { Landmark, Pencil, Plus, RefreshCw, Trash2 } from 'lucide-react';
import { useEffect, type FormEvent } from 'react';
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

type FinancialAccount = {
    id: string;
    nombre: string;
    tipo: 'caja' | 'ahorro' | 'digital' | 'tarjeta';
    moneda: string;
    banco: string | null;
    institucion_bancaria_id: string | null;
    numero_cuenta: string | null;
    limite_credito: string | null;
    fecha_cierre: string | null;
    fecha_pago: string | null;
    saldo_inicial: string;
    saldo_actual: string;
    activa: boolean;
    cuenta_contable: string;
    has_transactions: boolean;
    has_operational_transactions: boolean;
};

type SelectedAccount = Omit<FinancialAccount, 'activa' | 'has_transactions'> & {
    credito_disponible: string | null;
};

type SelectedBank = {
    id: string;
    nombre: string;
    accounts: Array<{
        id: string;
        nombre: string;
        tipo: 'caja' | 'ahorro' | 'digital' | 'tarjeta';
        numero_cuenta: string | null;
        saldo_actual: string;
        limite_credito: string | null;
        credito_disponible: string | null;
        moneda: string;
    }>;
};

type Entry = {
    id: string;
    numero: string;
    fecha: string;
    concepto: string;
    origen_tipo: string;
    debe: string;
    haber: string;
};

type ActivityTransaction = {
    id: string;
    numero: string;
    fecha: string;
    tipo: string;
    concepto: string;
    monto: string;
    moneda: string;
    estado: string;
    cuenta_relacionada: string | null;
};

type MonthlyActivity = {
    month: string;
    income: string;
    expenses: string;
};

type Props = {
    financialAccounts: FinancialAccount[];
    bankInstitutions: string[];
    selectedAccount: SelectedAccount | null;
    selectedBank: SelectedBank | null;
    entries: Entry[];
    activityTransactions: ActivityTransaction[];
    activityChart: MonthlyActivity[];
    metrics: {
        cash: number;
        banks: number;
        creditUsed: number;
        income: number;
        expenses: number;
    };
    canManage: boolean;
};

function money(value: number | string, currency = 'DOP') {
    return new Intl.NumberFormat('es-DO', {
        style: 'currency',
        currency,
        minimumFractionDigits: 2,
    }).format(Number(value));
}

function transactionTypeLabel(type: string): string {
    switch (type) {
        case 'ingreso':
            return 'Ingreso';
        case 'gasto':
            return 'Gasto';
        case 'traspaso':
            return 'Traspaso';
        case 'pago_tarjeta':
            return 'Pago a tarjeta';
        default:
            return 'Movimiento';
    }
}

function formatMonth(month: string): string {
    const [year, value] = month.split('-').map(Number);

    return new Intl.DateTimeFormat('es-DO', { month: 'short' }).format(
        new Date(year, value - 1, 1),
    );
}

function MonthlyActivityChart({
    data,
    currency,
}: {
    data: MonthlyActivity[];
    currency: string;
}) {
    const chartHeight = 130;
    const baseline = 165;
    const maximum = Math.max(
        1,
        ...data.flatMap((month) => [
            Number(month.income),
            Number(month.expenses),
        ]),
    );
    const hasActivity = data.some(
        (month) => Number(month.income) > 0 || Number(month.expenses) > 0,
    );

    return (
        <div>
            <div className="mb-3 flex flex-wrap gap-4 text-xs text-muted-foreground">
                <span className="inline-flex items-center gap-2">
                    <span className="size-2.5 rounded-sm bg-blue-600" />
                    Ingresos
                </span>
                <span className="inline-flex items-center gap-2">
                    <span className="size-2.5 rounded-sm bg-red-600" />
                    Gastos
                </span>
            </div>
            <div className="overflow-x-auto">
                <svg
                    className="h-auto w-full min-w-[500px] text-muted-foreground"
                    viewBox="0 0 600 210"
                    role="img"
                    aria-label="Ingresos y gastos mensuales de esta cuenta durante los últimos 12 meses"
                >
                    {[35, 100, baseline].map((y) => (
                        <line
                            key={y}
                            x1="0"
                            x2="600"
                            y1={y}
                            y2={y}
                            stroke="currentColor"
                            strokeOpacity="0.15"
                        />
                    ))}
                    {data.map((month, index) => {
                        const x = index * 50 + 7;
                        const incomeHeight =
                            (Number(month.income) / maximum) * chartHeight;
                        const expenseHeight =
                            (Number(month.expenses) / maximum) * chartHeight;

                        return (
                            <g key={month.month}>
                                <rect
                                    x={x}
                                    y={baseline - incomeHeight}
                                    width="14"
                                    height={incomeHeight}
                                    rx="3"
                                    fill="#2563eb"
                                >
                                    <title>
                                        {`Ingresos ${formatMonth(month.month)}: ${money(month.income, currency)}`}
                                    </title>
                                </rect>
                                <rect
                                    x={x + 17}
                                    y={baseline - expenseHeight}
                                    width="14"
                                    height={expenseHeight}
                                    rx="3"
                                    fill="#dc2626"
                                >
                                    <title>
                                        {`Gastos ${formatMonth(month.month)}: ${money(month.expenses, currency)}`}
                                    </title>
                                </rect>
                                <text
                                    x={x + 15.5}
                                    y="194"
                                    textAnchor="middle"
                                    fill="currentColor"
                                    fontSize="10"
                                >
                                    {formatMonth(month.month)}
                                </text>
                            </g>
                        );
                    })}
                </svg>
            </div>
            {!hasActivity && (
                <p className="mt-2 text-center text-xs text-muted-foreground">
                    Sin ingresos ni gastos en los últimos 12 meses.
                </p>
            )}
        </div>
    );
}

function accountTypeLabel(type: FinancialAccount['tipo']): string {
    if (type === 'tarjeta') {
        return 'Tarjeta de crédito';
    }

    if (type === 'ahorro') {
        return 'Cuenta de ahorro';
    }

    if (type === 'digital') {
        return 'Cuenta digital';
    }

    return 'Caja';
}

export default function AccountingIndex({
    financialAccounts,
    bankInstitutions,
    selectedAccount,
    selectedBank,
    entries,
    activityTransactions,
    activityChart,
    metrics,
    canManage,
}: Props) {
    const accountForm = useForm({
        nombre: '',
        tipo: 'caja',
        moneda: 'DOP',
        institucion_bancaria: '',
        numero_cuenta: '',
        saldo_inicial: '0',
        limite_credito: '',
        fecha_cierre: '',
        fecha_pago: '',
    });
    const transferForm = useForm({
        fecha: new Date().toISOString().slice(0, 10),
        concepto: '',
        cuenta_origen_id: '',
        cuenta_destino_id: '',
        monto: '',
    });
    const editForm = useForm({
        nombre: '',
        tipo: 'caja',
        moneda: 'DOP',
        institucion_bancaria: '',
        numero_cuenta: '',
        saldo_inicial: '0',
        limite_credito: '',
        fecha_cierre: '',
        fecha_pago: '',
    });

    useEffect(() => {
        if (!selectedAccount) {
            return;
        }

        editForm.setData({
            nombre: selectedAccount.nombre,
            tipo: selectedAccount.tipo,
            moneda: selectedAccount.moneda,
            institucion_bancaria: selectedAccount.banco ?? '',
            numero_cuenta: selectedAccount.numero_cuenta ?? '',
            saldo_inicial: selectedAccount.saldo_inicial,
            limite_credito: selectedAccount.limite_credito ?? '',
            fecha_cierre: selectedAccount.fecha_cierre ?? '',
            fecha_pago: selectedAccount.fecha_pago ?? '',
        });
    }, [selectedAccount]);

    function createAccount(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        accountForm.post('/accounting/financial-accounts', {
            preserveScroll: true,
            onSuccess: () => accountForm.reset(),
        });
    }

    function createTransfer(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        transferForm.post('/accounting/transfers', {
            preserveScroll: true,
            onSuccess: () => transferForm.reset('concepto', 'monto'),
        });
    }

    function updateAccount(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!selectedAccount) {
            return;
        }

        editForm.patch(`/accounting/financial-accounts/${selectedAccount.id}`, {
            preserveScroll: true,
        });
    }

    function deleteAccount(account: FinancialAccount) {
        if (
            !window.confirm(
                `¿Eliminar la cuenta "${account.nombre}"? Esta acción no se puede deshacer.`,
            )
        ) {
            return;
        }

        router.delete(`/accounting/financial-accounts/${account.id}`, {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title="Contabilidad" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex items-center gap-3">
                    <Landmark className="size-7 text-primary" />
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {selectedAccount
                                ? `Cuenta: ${selectedAccount.nombre}`
                                : 'Contabilidad y tesorería'}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {selectedAccount
                                ? 'Información y movimientos registrados en esta cuenta.'
                                : 'Los saldos provienen de los asientos confirmados, no de registros manuales.'}
                        </p>
                    </div>
                </header>

                {selectedAccount && (
                    <Link
                        href="/accounting?section=banks"
                        className="w-fit text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Volver a cuentas bancarias
                    </Link>
                )}

                {selectedAccount && (
                    <div className="grid gap-6 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]">
                        <Card className="border-primary/40">
                            <CardHeader>
                                <CardTitle>{selectedAccount.nombre}</CardTitle>
                                <CardDescription>
                                    {accountTypeLabel(selectedAccount.tipo)} ·{' '}
                                    {selectedAccount.cuenta_contable}
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-6">
                                <div className="grid gap-2 text-sm sm:grid-cols-2">
                                    <div>
                                        <span className="text-muted-foreground">
                                            Banco:
                                        </span>{' '}
                                        {selectedAccount.banco ?? 'No aplica'}
                                    </div>
                                    <div>
                                        <span className="text-muted-foreground">
                                            Número:
                                        </span>{' '}
                                        {selectedAccount.numero_cuenta ??
                                            'Sin número'}
                                    </div>
                                    <div>
                                        <span className="text-muted-foreground">
                                            {selectedAccount.tipo === 'tarjeta'
                                                ? 'Crédito utilizado:'
                                                : 'Saldo:'}
                                        </span>{' '}
                                        <strong>
                                            {money(
                                                selectedAccount.saldo_actual,
                                                selectedAccount.moneda,
                                            )}
                                        </strong>
                                    </div>
                                    {selectedAccount.tipo === 'tarjeta' && (
                                        <>
                                            <div>
                                                <span className="text-muted-foreground">
                                                    Límite:
                                                </span>{' '}
                                                {money(
                                                    selectedAccount.limite_credito ??
                                                        0,
                                                    selectedAccount.moneda,
                                                )}
                                            </div>
                                            <div>
                                                <span className="text-muted-foreground">
                                                    Disponible:
                                                </span>{' '}
                                                {money(
                                                    selectedAccount.credito_disponible ??
                                                        0,
                                                    selectedAccount.moneda,
                                                )}
                                            </div>
                                            <div>
                                                <span className="text-muted-foreground">
                                                    Cierre / pago:
                                                </span>{' '}
                                                {selectedAccount.fecha_cierre ??
                                                    '-'}{' '}
                                                /{' '}
                                                {selectedAccount.fecha_pago ??
                                                    '-'}
                                            </div>
                                        </>
                                    )}
                                </div>
                                <div className="border-t pt-5">
                                    <h3 className="font-medium">
                                        Ingresos y gastos por mes
                                    </h3>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Comparativa de los últimos 12 meses.
                                    </p>
                                    <div className="mt-4">
                                        <MonthlyActivityChart
                                            data={activityChart}
                                            currency={selectedAccount.moneda}
                                        />
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        {canManage && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>Editar cuenta</CardTitle>
                                    <CardDescription>
                                        {selectedAccount.has_operational_transactions
                                            ? 'El saldo inicial y la moneda están bloqueados porque ya existen movimientos.'
                                            : 'Puedes editar todos los datos porque esta cuenta aún no tiene movimientos.'}
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <form
                                        className="grid gap-4"
                                        onSubmit={updateAccount}
                                    >
                                        <div>
                                            <Label htmlFor="edit-account-name">
                                                Nombre
                                            </Label>
                                            <Input
                                                id="edit-account-name"
                                                value={editForm.data.nombre}
                                                onChange={(event) =>
                                                    editForm.setData(
                                                        'nombre',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={editForm.errors.nombre}
                                            />
                                        </div>
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <div>
                                                <Label htmlFor="edit-account-type">
                                                    Tipo
                                                </Label>
                                                <select
                                                    id="edit-account-type"
                                                    className="h-9 w-full rounded-md border bg-background px-3"
                                                    disabled={
                                                        selectedAccount.has_operational_transactions
                                                    }
                                                    value={editForm.data.tipo}
                                                    onChange={(event) =>
                                                        editForm.setData(
                                                            'tipo',
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="caja">
                                                        Caja
                                                    </option>
                                                    <option value="ahorro">
                                                        Cuenta de ahorro
                                                    </option>
                                                    <option value="digital">
                                                        Cuenta digital
                                                    </option>
                                                    <option value="tarjeta">
                                                        Tarjeta de crédito
                                                    </option>
                                                </select>
                                                <InputError
                                                    message={
                                                        editForm.errors.tipo
                                                    }
                                                />
                                            </div>
                                            <div>
                                                <Label htmlFor="edit-account-currency">
                                                    Moneda
                                                </Label>
                                                <Input
                                                    id="edit-account-currency"
                                                    maxLength={3}
                                                    disabled={
                                                        selectedAccount.has_operational_transactions
                                                    }
                                                    value={editForm.data.moneda}
                                                    onChange={(event) =>
                                                        editForm.setData(
                                                            'moneda',
                                                            event.target.value.toUpperCase(),
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        editForm.errors.moneda
                                                    }
                                                />
                                            </div>
                                            <div>
                                                <Label htmlFor="edit-account-number">
                                                    Número
                                                </Label>
                                                <Input
                                                    id="edit-account-number"
                                                    value={
                                                        editForm.data
                                                            .numero_cuenta
                                                    }
                                                    onChange={(event) =>
                                                        editForm.setData(
                                                            'numero_cuenta',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        editForm.errors
                                                            .numero_cuenta
                                                    }
                                                />
                                            </div>
                                        </div>
                                        {editForm.data.tipo !== 'caja' && (
                                            <div>
                                                <Label htmlFor="edit-bank-name">
                                                    Banco
                                                </Label>
                                                <Input
                                                    id="edit-bank-name"
                                                    list="edit-bank-institutions"
                                                    value={
                                                        editForm.data
                                                            .institucion_bancaria
                                                    }
                                                    onChange={(event) =>
                                                        editForm.setData(
                                                            'institucion_bancaria',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <datalist id="edit-bank-institutions">
                                                    {bankInstitutions.map(
                                                        (institution) => (
                                                            <option
                                                                key={
                                                                    institution
                                                                }
                                                                value={
                                                                    institution
                                                                }
                                                            />
                                                        ),
                                                    )}
                                                </datalist>
                                                <InputError
                                                    message={
                                                        editForm.errors
                                                            .institucion_bancaria
                                                    }
                                                />
                                            </div>
                                        )}
                                        <div>
                                            <Label htmlFor="edit-opening-balance">
                                                {selectedAccount.tipo ===
                                                'tarjeta'
                                                    ? 'Crédito disponible inicial'
                                                    : 'Saldo inicial'}
                                            </Label>
                                            <Input
                                                id="edit-opening-balance"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                disabled={
                                                    selectedAccount.has_operational_transactions
                                                }
                                                value={
                                                    editForm.data.saldo_inicial
                                                }
                                                onChange={(event) =>
                                                    editForm.setData(
                                                        'saldo_inicial',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={
                                                    editForm.errors
                                                        .saldo_inicial
                                                }
                                            />
                                        </div>
                                        {editForm.data.tipo === 'tarjeta' && (
                                            <>
                                                <div>
                                                    <Label htmlFor="edit-credit-limit">
                                                        Límite de crédito
                                                    </Label>
                                                    <Input
                                                        id="edit-credit-limit"
                                                        type="number"
                                                        min="0.01"
                                                        step="0.01"
                                                        value={
                                                            editForm.data
                                                                .limite_credito
                                                        }
                                                        onChange={(event) =>
                                                            editForm.setData(
                                                                'limite_credito',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    />
                                                    <InputError
                                                        message={
                                                            editForm.errors
                                                                .limite_credito
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-4 sm:grid-cols-2">
                                                    <div>
                                                        <Label htmlFor="edit-closing-date">
                                                            Fecha de cierre
                                                        </Label>
                                                        <Input
                                                            id="edit-closing-date"
                                                            type="date"
                                                            value={
                                                                editForm.data
                                                                    .fecha_cierre
                                                            }
                                                            onChange={(event) =>
                                                                editForm.setData(
                                                                    'fecha_cierre',
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                    </div>
                                                    <div>
                                                        <Label htmlFor="edit-payment-date">
                                                            Fecha de pago
                                                        </Label>
                                                        <Input
                                                            id="edit-payment-date"
                                                            type="date"
                                                            value={
                                                                editForm.data
                                                                    .fecha_pago
                                                            }
                                                            onChange={(event) =>
                                                                editForm.setData(
                                                                    'fecha_pago',
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                    </div>
                                                </div>
                                            </>
                                        )}
                                        <Button
                                            type="submit"
                                            disabled={editForm.processing}
                                        >
                                            <Pencil className="size-4" />
                                            Guardar cambios
                                        </Button>
                                    </form>
                                </CardContent>
                            </Card>
                        )}
                    </div>
                )}

                {!selectedAccount && selectedBank && (
                    <Card className="border-primary/40">
                        <CardHeader>
                            <CardTitle>{selectedBank.nombre}</CardTitle>
                            <CardDescription>
                                Cuentas agrupadas en esta institución bancaria.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                            {selectedBank.accounts.map((account) => (
                                <div
                                    key={account.id}
                                    className="rounded-lg border p-4"
                                >
                                    <p className="font-medium">
                                        {account.nombre}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {account.tipo === 'tarjeta'
                                            ? 'Tarjeta de crédito'
                                            : account.tipo}{' '}
                                        ·{' '}
                                        {account.numero_cuenta ?? 'Sin número'}
                                    </p>
                                    {account.tipo === 'tarjeta' ? (
                                        <div className="mt-3 space-y-1 text-sm">
                                            <p>
                                                Crédito utilizado:{' '}
                                                <strong>
                                                    {money(
                                                        account.saldo_actual,
                                                    )}
                                                </strong>
                                            </p>
                                            <p>
                                                Límite:{' '}
                                                {money(
                                                    account.limite_credito ?? 0,
                                                )}
                                            </p>
                                            <p>
                                                Disponible:{' '}
                                                <strong>
                                                    {money(
                                                        account.credito_disponible ??
                                                            0,
                                                    )}
                                                </strong>
                                            </p>
                                        </div>
                                    ) : (
                                        <p className="mt-3 text-sm">
                                            Saldo:{' '}
                                            <strong>
                                                {money(account.saldo_actual)}{' '}
                                                {account.moneda}
                                            </strong>
                                        </p>
                                    )}
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}

                <div
                    className={`grid gap-4 ${selectedAccount ? 'md:grid-cols-2' : 'md:grid-cols-5'}`}
                >
                    {(selectedAccount
                        ? [
                              ['Ingresos del mes', metrics.income],
                              ['Gastos del mes', metrics.expenses],
                          ]
                        : [
                              ['Caja', metrics.cash],
                              ['Ahorro y digitales', metrics.banks],
                              ['Crédito utilizado', metrics.creditUsed],
                              ['Ingresos del mes', metrics.income],
                              ['Gastos del mes', metrics.expenses],
                          ]
                    ).map(([label, value]) => (
                        <Card key={String(label)}>
                            <CardHeader className="pb-2">
                                <CardDescription>{label}</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <p className="text-2xl font-semibold">
                                    {money(
                                        Number(value),
                                        selectedAccount?.moneda ?? 'DOP',
                                    )}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                {selectedAccount && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Movimientos de esta cuenta</CardTitle>
                            <CardDescription>
                                Ingresos, gastos, traspasos y otros movimientos
                                asociados únicamente a {selectedAccount.nombre}.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left">
                                        <th className="p-2">Fecha</th>
                                        <th>Tipo</th>
                                        <th>Concepto</th>
                                        <th>Cuenta relacionada</th>
                                        <th>Estado</th>
                                        <th className="text-right">Monto</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {activityTransactions.map((transaction) => (
                                        <tr
                                            key={transaction.id}
                                            className="border-b"
                                        >
                                            <td className="p-2">
                                                {transaction.fecha}
                                            </td>
                                            <td>
                                                {transactionTypeLabel(
                                                    transaction.tipo,
                                                )}
                                            </td>
                                            <td>{transaction.concepto}</td>
                                            <td>
                                                {transaction.cuenta_relacionada ??
                                                    '—'}
                                            </td>
                                            <td>
                                                {transaction.estado ===
                                                'anulado'
                                                    ? 'Anulado'
                                                    : 'Confirmado'}
                                            </td>
                                            <td className="text-right font-medium">
                                                {money(
                                                    transaction.monto,
                                                    transaction.moneda,
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                    {activityTransactions.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="p-6 text-center text-muted-foreground"
                                            >
                                                Esta cuenta todavía no tiene
                                                movimientos registrados.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>
                )}

                {!selectedAccount && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Cajas y cuentas bancarias</CardTitle>
                            <CardDescription>
                                Saldo inicial más movimientos contables
                                confirmados.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left">
                                        <th className="p-2">Cuenta</th>
                                        <th>Tipo</th>
                                        <th>Cuenta contable</th>
                                        <th className="text-right">Saldo</th>
                                        {canManage && (
                                            <th className="w-28 text-right">
                                                Acciones
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {financialAccounts.map((account) => (
                                        <tr
                                            key={account.id}
                                            className="border-b"
                                        >
                                            <td className="p-2">
                                                <strong>
                                                    {account.nombre}
                                                </strong>
                                                {account.banco && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        {account.banco} ·{' '}
                                                        {account.numero_cuenta}
                                                    </span>
                                                )}
                                            </td>
                                            <td>
                                                {account.tipo === 'tarjeta'
                                                    ? 'Tarjeta de crédito'
                                                    : account.tipo}
                                            </td>
                                            <td>{account.cuenta_contable}</td>
                                            <td className="text-right font-medium">
                                                {account.tipo === 'tarjeta'
                                                    ? 'Utilizado '
                                                    : ''}
                                                {money(account.saldo_actual)}{' '}
                                                {account.moneda}
                                            </td>
                                            {canManage && (
                                                <td className="text-right">
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="ghost"
                                                        disabled={
                                                            account.has_transactions
                                                        }
                                                        title={
                                                            account.has_transactions
                                                                ? 'La cuenta tiene transacciones registradas'
                                                                : 'Eliminar cuenta'
                                                        }
                                                        onClick={() =>
                                                            deleteAccount(
                                                                account,
                                                            )
                                                        }
                                                    >
                                                        <Trash2 className="size-4" />
                                                        Eliminar
                                                    </Button>
                                                </td>
                                            )}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>
                )}

                {canManage && !selectedAccount && (
                    <div className="grid gap-6 xl:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>Nueva cuenta financiera</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <form
                                    className="grid gap-4"
                                    onSubmit={createAccount}
                                >
                                    <div>
                                        <Label htmlFor="account-name">
                                            Nombre
                                        </Label>
                                        <Input
                                            id="account-name"
                                            value={accountForm.data.nombre}
                                            onChange={(event) =>
                                                accountForm.setData(
                                                    'nombre',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={accountForm.errors.nombre}
                                        />
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <Label htmlFor="account-type">
                                                Tipo
                                            </Label>
                                            <select
                                                id="account-type"
                                                className="h-9 w-full rounded-md border bg-background px-3"
                                                value={accountForm.data.tipo}
                                                onChange={(event) =>
                                                    accountForm.setData(
                                                        'tipo',
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="caja">
                                                    Caja
                                                </option>
                                                <option value="ahorro">
                                                    Cuenta de ahorro
                                                </option>
                                                <option value="digital">
                                                    Cuenta digital
                                                </option>
                                                <option value="tarjeta">
                                                    Tarjeta de crédito
                                                </option>
                                            </select>
                                        </div>
                                        <div>
                                            <Label htmlFor="account-currency">
                                                Moneda
                                            </Label>
                                            <Input
                                                id="account-currency"
                                                maxLength={3}
                                                value={accountForm.data.moneda}
                                                onChange={(event) =>
                                                    accountForm.setData(
                                                        'moneda',
                                                        event.target.value.toUpperCase(),
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={
                                                    accountForm.errors.moneda
                                                }
                                            />
                                        </div>
                                    </div>
                                    {accountForm.data.tipo !== 'caja' && (
                                        <div>
                                            <Label htmlFor="bank-name">
                                                Banco
                                            </Label>
                                            <Input
                                                id="bank-name"
                                                list="bank-institutions"
                                                value={
                                                    accountForm.data
                                                        .institucion_bancaria
                                                }
                                                onChange={(event) =>
                                                    accountForm.setData(
                                                        'institucion_bancaria',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <datalist id="bank-institutions">
                                                {bankInstitutions.map(
                                                    (institution) => (
                                                        <option
                                                            key={institution}
                                                            value={institution}
                                                        />
                                                    ),
                                                )}
                                            </datalist>
                                            <InputError
                                                message={
                                                    accountForm.errors
                                                        .institucion_bancaria
                                                }
                                            />
                                        </div>
                                    )}
                                    <div>
                                        <Label htmlFor="account-number">
                                            Número de cuenta
                                        </Label>
                                        <Input
                                            id="account-number"
                                            value={
                                                accountForm.data.numero_cuenta
                                            }
                                            onChange={(event) =>
                                                accountForm.setData(
                                                    'numero_cuenta',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div>
                                        {' '}
                                        <Label htmlFor="opening-balance">
                                            {accountForm.data.tipo === 'tarjeta'
                                                ? 'Crédito disponible inicial'
                                                : 'Saldo inicial'}
                                        </Label>
                                        <Input
                                            id="opening-balance"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={
                                                accountForm.data.saldo_inicial
                                            }
                                            onChange={(event) =>
                                                accountForm.setData(
                                                    'saldo_inicial',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                accountForm.errors.saldo_inicial
                                            }
                                        />
                                    </div>
                                    {accountForm.data.tipo === 'tarjeta' && (
                                        <>
                                            <div>
                                                <Label htmlFor="credit-limit">
                                                    Límite de crédito
                                                </Label>
                                                <Input
                                                    id="credit-limit"
                                                    type="number"
                                                    min="0.01"
                                                    step="0.01"
                                                    value={
                                                        accountForm.data
                                                            .limite_credito
                                                    }
                                                    onChange={(event) =>
                                                        accountForm.setData(
                                                            'limite_credito',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        accountForm.errors
                                                            .limite_credito
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <Label htmlFor="closing-date">
                                                        Fecha de cierre
                                                    </Label>
                                                    <Input
                                                        id="closing-date"
                                                        type="date"
                                                        value={
                                                            accountForm.data
                                                                .fecha_cierre
                                                        }
                                                        onChange={(event) =>
                                                            accountForm.setData(
                                                                'fecha_cierre',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    />
                                                    <InputError
                                                        message={
                                                            accountForm.errors
                                                                .fecha_cierre
                                                        }
                                                    />
                                                </div>
                                                <div>
                                                    <Label htmlFor="payment-date">
                                                        Fecha de pago
                                                    </Label>
                                                    <Input
                                                        id="payment-date"
                                                        type="date"
                                                        value={
                                                            accountForm.data
                                                                .fecha_pago
                                                        }
                                                        onChange={(event) =>
                                                            accountForm.setData(
                                                                'fecha_pago',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    />
                                                    <InputError
                                                        message={
                                                            accountForm.errors
                                                                .fecha_pago
                                                        }
                                                    />
                                                </div>
                                            </div>
                                        </>
                                    )}
                                    <Button
                                        type="submit"
                                        disabled={accountForm.processing}
                                    >
                                        <Plus className="size-4" />
                                        Crear cuenta
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader>
                                <CardTitle>Traspaso entre cuentas</CardTitle>
                                <CardDescription>
                                    Genera un asiento balanceado sin afectar
                                    ingresos ni gastos.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form
                                    className="grid gap-4"
                                    onSubmit={createTransfer}
                                >
                                    <div>
                                        <Label htmlFor="transfer-date">
                                            Fecha
                                        </Label>
                                        <Input
                                            id="transfer-date"
                                            type="date"
                                            value={transferForm.data.fecha}
                                            onChange={(event) =>
                                                transferForm.setData(
                                                    'fecha',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label htmlFor="transfer-concept">
                                            Concepto
                                        </Label>
                                        <Input
                                            id="transfer-concept"
                                            value={transferForm.data.concepto}
                                            onChange={(event) =>
                                                transferForm.setData(
                                                    'concepto',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                transferForm.errors.concepto
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label htmlFor="transfer-source">
                                            Origen
                                        </Label>
                                        <select
                                            id="transfer-source"
                                            className="h-9 w-full rounded-md border bg-background px-3"
                                            value={
                                                transferForm.data
                                                    .cuenta_origen_id
                                            }
                                            onChange={(event) =>
                                                transferForm.setData(
                                                    'cuenta_origen_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Seleccione...
                                            </option>
                                            {financialAccounts.map(
                                                (account) => (
                                                    <option
                                                        key={account.id}
                                                        value={account.id}
                                                    >
                                                        {account.nombre}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                        <InputError
                                            message={
                                                transferForm.errors
                                                    .cuenta_origen_id
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label htmlFor="transfer-destination">
                                            Destino
                                        </Label>
                                        <select
                                            id="transfer-destination"
                                            className="h-9 w-full rounded-md border bg-background px-3"
                                            value={
                                                transferForm.data
                                                    .cuenta_destino_id
                                            }
                                            onChange={(event) =>
                                                transferForm.setData(
                                                    'cuenta_destino_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Seleccione...
                                            </option>
                                            {financialAccounts.map(
                                                (account) => (
                                                    <option
                                                        key={account.id}
                                                        value={account.id}
                                                    >
                                                        {account.nombre}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                        <InputError
                                            message={
                                                transferForm.errors
                                                    .cuenta_destino_id
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label htmlFor="transfer-amount">
                                            Monto
                                        </Label>
                                        <Input
                                            id="transfer-amount"
                                            type="number"
                                            min="0.01"
                                            step="0.01"
                                            value={transferForm.data.monto}
                                            onChange={(event) =>
                                                transferForm.setData(
                                                    'monto',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={transferForm.errors.monto}
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={transferForm.processing}
                                    >
                                        <RefreshCw className="size-4" />
                                        Registrar traspaso
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    </div>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {selectedAccount
                                ? 'Asientos contables de esta cuenta'
                                : 'Últimos asientos contables'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-left">
                                    <th className="p-2">Número</th>
                                    <th>Fecha</th>
                                    <th>Concepto</th>
                                    <th>Origen</th>
                                    <th className="text-right">Débito</th>
                                    <th className="text-right">Crédito</th>
                                </tr>
                            </thead>
                            <tbody>
                                {entries.map((entry) => (
                                    <tr key={entry.id} className="border-b">
                                        <td className="p-2 font-mono text-xs">
                                            {entry.numero}
                                        </td>
                                        <td>{entry.fecha}</td>
                                        <td>{entry.concepto}</td>
                                        <td>{entry.origen_tipo}</td>
                                        <td className="text-right">
                                            {money(
                                                entry.debe,
                                                selectedAccount?.moneda ??
                                                    'DOP',
                                            )}
                                        </td>
                                        <td className="text-right">
                                            {money(
                                                entry.haber,
                                                selectedAccount?.moneda ??
                                                    'DOP',
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
