<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\BankInstitution;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccountingController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('accounting.view'), 403);

        $selectedAccount = null;
        $selectedAccountId = $request->query('account');
        $selectedBank = null;
        $selectedBankId = $request->query('bank');

        if (is_string($selectedAccountId) && $selectedAccountId !== '') {
            $selectedAccount = FinancialAccount::query()
                ->with('accountingAccount:id,codigo,nombre')
                ->whereKey($selectedAccountId)
                ->firstOrFail();
        }

        if (is_string($selectedBankId) && $selectedBankId !== '') {
            $selectedBank = BankInstitution::query()
                ->with(['accounts' => fn ($query) => $query
                    ->where('activa', true)
                    ->orderBy('tipo')
                    ->orderBy('nombre')])
                ->whereKey($selectedBankId)
                ->firstOrFail();
        }

        $accountIds = $selectedAccount instanceof FinancialAccount
            ? [$selectedAccount->id]
            : ($selectedBank instanceof BankInstitution
                ? $selectedBank->accounts->pluck('id')->all()
                : null);

        $financialAccountsQuery = FinancialAccount::query()
            ->with('accountingAccount:id,codigo,nombre');

        if ($selectedAccount instanceof FinancialAccount) {
            $financialAccountsQuery->whereKey($selectedAccount->id);
        } elseif ($accountIds !== null) {
            $financialAccountsQuery->whereIn('id', $accountIds);
        }

        $financialAccounts = $financialAccountsQuery
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get()
            ->map(fn (FinancialAccount $account): array => [
                'id' => $account->id,
                'nombre' => $account->nombre,
                'tipo' => $account->tipo,
                'moneda' => $account->moneda,
                'banco' => $account->banco,
                'institucion_bancaria_id' => $account->institucion_bancaria_id,
                'numero_cuenta' => $account->numero_cuenta,
                'saldo_inicial' => $account->saldo_inicial,
                'limite_credito' => $account->limite_credito,
                'fecha_cierre' => $account->fecha_cierre?->toDateString(),
                'fecha_pago' => $account->fecha_pago?->toDateString(),
                'saldo_actual' => $this->balance($account),
                'credito_disponible' => $account->tipo === 'tarjeta'
                    ? max(0, (float) $account->limite_credito - (float) $this->balance($account))
                    : null,
                'activa' => $account->activa,
                'cuenta_contable' => $account->accountingAccount?->codigo.' · '.$account->accountingAccount?->nombre,
                'has_transactions' => $this->hasTransactions($account),
                'has_operational_transactions' => $this->hasOperationalTransactions($account),
            ]);

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $entriesQuery = JournalEntry::query()
            ->with('lines');

        if ($selectedAccount instanceof FinancialAccount) {
            $entriesQuery->whereHas(
                'lines',
                fn ($query) => $query->where('cuenta_id', $selectedAccount->cuenta_contable_id),
            );
        } elseif ($selectedBank instanceof BankInstitution) {
            $entriesQuery->whereHas(
                'lines',
                fn ($query) => $query->whereIn(
                    'cuenta_id',
                    $selectedBank->accounts->pluck('cuenta_contable_id'),
                ),
            );
        }

        $bankInstitutions = $selectedAccount instanceof FinancialAccount
            ? array_filter([$selectedAccount->banco])
            : BankInstitution::query()
                ->where('activa', true)
                ->orderBy('nombre')
                ->pluck('nombre')
                ->all();

        $ledgerAccounts = $selectedAccount instanceof FinancialAccount
            ? collect()
            : AccountingAccount::query()
                ->where('activa', true)
                ->whereIn('tipo', ['gasto', 'activo'])
                ->orderBy('codigo')
                ->get(['id', 'codigo', 'nombre', 'tipo']);

        $activityRows = $selectedAccount instanceof FinancialAccount
            ? FinancialTransaction::query()
                ->where(function ($query) use ($selectedAccount): void {
                    $query->where('cuenta_financiera_id', $selectedAccount->id)
                        ->orWhere('cuenta_contraparte_id', $selectedAccount->id);
                })
                ->orderByDesc('fecha')
                ->orderByDesc('created_at')
                ->limit(50)
                ->get()
            : collect();

        $relatedAccountIds = $activityRows
            ->pluck('cuenta_financiera_id')
            ->merge($activityRows->pluck('cuenta_contraparte_id'))
            ->filter()
            ->unique();
        $relatedAccountNames = FinancialAccount::query()
            ->whereIn('id', $relatedAccountIds)
            ->pluck('nombre', 'id');

        $activityTransactions = $selectedAccount instanceof FinancialAccount
            ? $activityRows
                ->map(fn (FinancialTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'numero' => $transaction->numero,
                    'fecha' => Carbon::parse($transaction->fecha)->toDateString(),
                    'tipo' => $transaction->tipo,
                    'concepto' => $transaction->concepto,
                    'monto' => (string) $transaction->monto,
                    'moneda' => $transaction->moneda,
                    'estado' => $transaction->estado,
                    'cuenta_relacionada' => $transaction->cuenta_financiera_id === $selectedAccount->id
                        ? $relatedAccountNames->get($transaction->cuenta_contraparte_id)
                        : $relatedAccountNames->get($transaction->cuenta_financiera_id),
                ])
                ->all()
            : [];

        $activityChart = [];
        if ($selectedAccount instanceof FinancialAccount) {
            $chartStart = now()->startOfMonth()->subMonths(11);
            $chartRows = FinancialTransaction::query()
                ->where('cuenta_financiera_id', $selectedAccount->id)
                ->where('estado', 'confirmado')
                ->whereIn('tipo', ['ingreso', 'gasto'])
                ->whereBetween('fecha', [$chartStart->toDateString(), now()->endOfMonth()->toDateString()])
                ->get(['fecha', 'tipo', 'monto']);

            /** @var array<string, array{ingreso: float, gasto: float}> $chartTotals */
            $chartTotals = [];
            foreach ($chartRows as $chartRow) {
                $type = match ($chartRow->tipo) {
                    'ingreso' => 'ingreso',
                    'gasto' => 'gasto',
                    default => null,
                };
                if ($type === null) {
                    continue;
                }

                $month = Carbon::parse($chartRow->fecha)->format('Y-m');
                $chartTotals[$month] ??= ['ingreso' => 0.0, 'gasto' => 0.0];
                $chartTotals[$month][$type] += (float) $chartRow->monto;
            }

            for ($offset = 0; $offset < 12; $offset++) {
                $monthDate = $chartStart->copy()->addMonths($offset);
                $month = $monthDate->format('Y-m');
                $activityChart[] = [
                    'month' => $month,
                    'income' => number_format($chartTotals[$month]['ingreso'] ?? 0, 2, '.', ''),
                    'expenses' => number_format($chartTotals[$month]['gasto'] ?? 0, 2, '.', ''),
                ];
            }
        }

        return Inertia::render('accounting/index', [
            'financialAccounts' => $financialAccounts,
            'bankInstitutions' => $bankInstitutions,
            'selectedAccount' => $selectedAccount instanceof FinancialAccount
                ? [
                    'id' => $selectedAccount->id,
                    'nombre' => $selectedAccount->nombre,
                    'tipo' => $selectedAccount->tipo,
                    'moneda' => $selectedAccount->moneda,
                    'banco' => $selectedAccount->banco,
                    'institucion_bancaria_id' => $selectedAccount->institucion_bancaria_id,
                    'numero_cuenta' => $selectedAccount->numero_cuenta,
                    'limite_credito' => $selectedAccount->limite_credito,
                    'fecha_cierre' => $selectedAccount->fecha_cierre?->toDateString(),
                    'fecha_pago' => $selectedAccount->fecha_pago?->toDateString(),
                    'saldo_actual' => $this->balance($selectedAccount),
                    'saldo_inicial' => $selectedAccount->saldo_inicial,
                    'credito_disponible' => $selectedAccount->tipo === 'tarjeta'
                        ? max(0, (float) $selectedAccount->limite_credito - (float) $this->balance($selectedAccount))
                        : null,
                    'has_transactions' => $this->hasTransactions($selectedAccount),
                    'has_operational_transactions' => $this->hasOperationalTransactions($selectedAccount),
                    'cuenta_contable' => $selectedAccount->accountingAccount?->codigo.' · '.$selectedAccount->accountingAccount?->nombre,
                ]
                : null,
            'selectedBank' => $selectedBank instanceof BankInstitution
                ? [
                    'id' => $selectedBank->id,
                    'nombre' => $selectedBank->nombre,
                    'accounts' => $selectedBank->accounts->map(fn (FinancialAccount $account): array => [
                        'id' => $account->id,
                        'nombre' => $account->nombre,
                        'tipo' => $account->tipo,
                        'numero_cuenta' => $account->numero_cuenta,
                        'saldo_actual' => $this->balance($account),
                        'limite_credito' => $account->limite_credito,
                        'credito_disponible' => $account->tipo === 'tarjeta'
                            ? max(0, (float) $account->limite_credito - (float) $this->balance($account))
                            : null,
                        'moneda' => $account->moneda,
                    ])->all(),
                ]
                : null,
            'accounts' => $ledgerAccounts,
            'entries' => $entriesQuery
                ->orderByDesc('fecha')
                ->orderByDesc('created_at')
                ->limit(25)
                ->get()
                ->map(function (JournalEntry $entry) use ($selectedAccount): array {
                    $lines = $selectedAccount instanceof FinancialAccount
                        ? $entry->lines->where('cuenta_id', $selectedAccount->cuenta_contable_id)
                        : $entry->lines;

                    return [
                        'id' => $entry->id,
                        'numero' => $entry->numero,
                        'fecha' => $entry->fecha->toDateString(),
                        'concepto' => $entry->concepto,
                        'origen_tipo' => $entry->origen_tipo,
                        'debe' => (string) $lines->sum('debe'),
                        'haber' => (string) $lines->sum('haber'),
                    ];
                }),
            'activityTransactions' => $activityTransactions,
            'activityChart' => $activityChart,
            'metrics' => [
                'cash' => $financialAccounts->where('tipo', 'caja')->sum('saldo_actual'),
                'banks' => $financialAccounts
                    ->whereIn('tipo', ['ahorro', 'digital'])
                    ->sum('saldo_actual'),
                'creditUsed' => $financialAccounts
                    ->where('tipo', 'tarjeta')
                    ->sum('saldo_actual'),
                'income' => FinancialTransaction::query()
                    ->where('tipo', 'ingreso')
                    ->whereBetween('fecha', [$monthStart, $monthEnd])
                    ->where('estado', 'confirmado')
                    ->when($accountIds !== null, fn ($query) => $query->whereIn('cuenta_financiera_id', $accountIds))
                    ->sum('monto'),
                'expenses' => FinancialTransaction::query()
                    ->where('tipo', 'gasto')
                    ->whereBetween('fecha', [$monthStart, $monthEnd])
                    ->where('estado', 'confirmado')
                    ->when($accountIds !== null, fn ($query) => $query->whereIn('cuenta_financiera_id', $accountIds))
                    ->sum('monto'),
            ],
            'canManage' => $user->hasPermissionTo('accounting.manage'),
        ]);
    }

    public function storeFinancialAccount(Request $request, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('accounting.manage'), 403);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'tipo' => ['required', Rule::in(['caja', 'ahorro', 'digital', 'tarjeta'])],
            'moneda' => ['required', 'string', 'size:3'],
            'institucion_bancaria' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(fn (): bool => in_array($request->input('tipo'), ['ahorro', 'digital', 'tarjeta'], true)),
            ],
            'numero_cuenta' => ['nullable', 'string', 'max:50'],
            'saldo_inicial' => ['required', 'numeric', 'min:0'],
            'limite_credito' => [
                'nullable',
                'numeric',
                'gt:0',
                Rule::requiredIf(fn (): bool => $request->input('tipo') === 'tarjeta'),
            ],
            'fecha_cierre' => ['nullable', 'date', Rule::requiredIf(fn (): bool => $request->input('tipo') === 'tarjeta')],
            'fecha_pago' => ['nullable', 'date', Rule::requiredIf(fn (): bool => $request->input('tipo') === 'tarjeta')],
        ]);

        if ($validated['tipo'] === 'tarjeta'
            && (float) $validated['saldo_inicial'] > (float) $validated['limite_credito']) {
            throw ValidationException::withMessages([
                'saldo_inicial' => 'El crédito disponible inicial no puede superar el límite de crédito.',
            ]);
        }

        DB::transaction(function () use ($user, $validated, $accounting): void {
            $institution = null;
            if (($validated['institucion_bancaria'] ?? null) !== null) {
                $institution = BankInstitution::query()->firstOrCreate([
                    'nombre' => trim($validated['institucion_bancaria']),
                ], [
                    'activa' => true,
                ]);
            }

            $parentCode = match ($validated['tipo']) {
                'tarjeta' => '2102',
                'caja' => '1101',
                default => '1102',
            };
            $parent = AccountingAccount::query()->where('codigo', $parentCode)->firstOrFail();
            $suffix = AccountingAccount::query()
                ->where('cuenta_padre_id', $parent->id)
                ->count() + 1;
            $account = AccountingAccount::query()->create([
                'codigo' => $parentCode.'-'.str_pad((string) $suffix, 3, '0', STR_PAD_LEFT),
                'nombre' => $validated['nombre'],
                'tipo' => $validated['tipo'] === 'tarjeta' ? 'pasivo' : 'activo',
                'naturaleza' => $validated['tipo'] === 'tarjeta' ? 'credito' : 'debito',
                'cuenta_padre_id' => $parent->id,
                'activa' => true,
            ]);

            $financialAccount = FinancialAccount::query()->create([
                ...$validated,
                'saldo_inicial' => round((float) $validated['saldo_inicial'], 2),
                'limite_credito' => isset($validated['limite_credito'])
                    ? round((float) $validated['limite_credito'], 2)
                    : null,
                'institucion_bancaria_id' => $institution?->id,
                'banco' => $institution?->nombre,
                'cuenta_contable_id' => $account->id,
                'activa' => true,
            ]);
            $accounting->recordOpeningBalance($user, $financialAccount);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'La cuenta financiera fue creada.',
        ]);

        return to_route('accounting.index');
    }

    public function storeTransfer(Request $request, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('accounting.manage'), 403);

        $validated = $request->validate([
            'fecha' => ['required', 'date'],
            'concepto' => ['required', 'string', 'max:255'],
            'cuenta_origen_id' => ['required', 'uuid', 'exists:cuentas_financieras,id'],
            'cuenta_destino_id' => ['required', 'uuid', 'different:cuenta_origen_id', 'exists:cuentas_financieras,id'],
            'monto' => ['required', 'numeric', 'gt:0'],
        ]);

        $source = FinancialAccount::query()->whereKey($validated['cuenta_origen_id'])->where('activa', true)->first();
        $destination = FinancialAccount::query()->whereKey($validated['cuenta_destino_id'])->where('activa', true)->first();

        if (! $source instanceof FinancialAccount || ! $destination instanceof FinancialAccount) {
            throw ValidationException::withMessages(['cuenta_origen_id' => 'Las cuentas financieras deben estar activas.']);
        }

        try {
            $accounting->recordTransfer(
                $user,
                $validated['fecha'],
                $validated['concepto'],
                $source,
                $destination,
                (float) $validated['monto'],
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['monto' => $exception->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'El traspaso fue registrado.',
        ]);

        return to_route('accounting.index');
    }

    public function updateFinancialAccount(
        Request $request,
        FinancialAccount $financialAccount,
        AccountingService $accounting,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('accounting.manage'), 403);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'tipo' => ['required', Rule::in(['caja', 'ahorro', 'digital', 'tarjeta'])],
            'moneda' => ['required', 'string', 'size:3'],
            'institucion_bancaria' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(fn (): bool => in_array($request->input('tipo'), ['ahorro', 'digital', 'tarjeta'], true)),
            ],
            'numero_cuenta' => ['nullable', 'string', 'max:50'],
            'saldo_inicial' => ['required', 'numeric', 'min:0'],
            'limite_credito' => [
                'nullable',
                'numeric',
                'gt:0',
                Rule::requiredIf(fn (): bool => $request->input('tipo') === 'tarjeta'),
            ],
            'fecha_cierre' => ['nullable', 'date', Rule::requiredIf(fn (): bool => $request->input('tipo') === 'tarjeta')],
            'fecha_pago' => ['nullable', 'date', Rule::requiredIf(fn (): bool => $request->input('tipo') === 'tarjeta')],
        ]);

        $hasOperationalTransactions = $this->hasOperationalTransactions($financialAccount);

        if ($hasOperationalTransactions && $validated['tipo'] !== $financialAccount->tipo) {
            throw ValidationException::withMessages([
                'tipo' => 'El tipo no se puede cambiar después de registrar movimientos.',
            ]);
        }

        if ($hasOperationalTransactions && (float) $validated['saldo_inicial'] !== (float) $financialAccount->saldo_inicial) {
            throw ValidationException::withMessages([
                'saldo_inicial' => 'El saldo inicial no se puede editar después de registrar movimientos.',
            ]);
        }

        if ($validated['tipo'] === 'tarjeta'
            && (float) $validated['saldo_inicial'] > (float) $validated['limite_credito']) {
            throw ValidationException::withMessages([
                'saldo_inicial' => 'El crédito disponible inicial no puede superar el límite de crédito.',
            ]);
        }

        DB::transaction(function () use ($user, $validated, $financialAccount, $accounting): void {
            $institution = null;
            if (($validated['institucion_bancaria'] ?? null) !== null) {
                $institution = BankInstitution::query()->firstOrCreate([
                    'nombre' => trim($validated['institucion_bancaria']),
                ], [
                    'activa' => true,
                ]);
            }

            $financialAccount->update([
                'nombre' => $validated['nombre'],
                'tipo' => $validated['tipo'],
                'moneda' => $validated['moneda'],
                'institucion_bancaria_id' => $institution?->id,
                'banco' => $institution?->nombre,
                'numero_cuenta' => $validated['numero_cuenta'] ?? null,
                'saldo_inicial' => round((float) $validated['saldo_inicial'], 2),
                'limite_credito' => $validated['tipo'] === 'tarjeta' && isset($validated['limite_credito'])
                    ? round((float) $validated['limite_credito'], 2)
                    : null,
                'fecha_cierre' => $validated['tipo'] === 'tarjeta' ? ($validated['fecha_cierre'] ?? null) : null,
                'fecha_pago' => $validated['tipo'] === 'tarjeta' ? ($validated['fecha_pago'] ?? null) : null,
            ]);

            $parentCode = match ($validated['tipo']) {
                'tarjeta' => '2102',
                'caja' => '1101',
                default => '1102',
            };
            $parent = AccountingAccount::query()->where('codigo', $parentCode)->firstOrFail();
            $accountingAccount = $financialAccount->accountingAccount()->firstOrFail();
            $accountingUpdates = [
                'nombre' => $validated['nombre'],
                'tipo' => $validated['tipo'] === 'tarjeta' ? 'pasivo' : 'activo',
                'naturaleza' => $validated['tipo'] === 'tarjeta' ? 'credito' : 'debito',
                'cuenta_padre_id' => $parent->id,
            ];

            if ($accountingAccount->cuenta_padre_id !== $parent->id) {
                $suffix = 1;
                do {
                    $code = $parentCode.'-'.str_pad((string) $suffix, 3, '0', STR_PAD_LEFT);
                    $suffix++;
                } while (AccountingAccount::query()->where('codigo', $code)->exists());

                $accountingUpdates['codigo'] = $code;
            }

            $accountingAccount->update($accountingUpdates);
            $accounting->syncOpeningBalance($user, $financialAccount);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'La cuenta financiera fue actualizada.',
        ]);

        return to_route('accounting.index', ['account' => $financialAccount->id]);
    }

    public function destroyFinancialAccount(Request $request, FinancialAccount $financialAccount): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('accounting.manage'), 403);

        if ($this->hasTransactions($financialAccount)) {
            throw ValidationException::withMessages([
                'account' => 'La cuenta no se puede eliminar porque tiene transacciones registradas.',
            ]);
        }

        DB::transaction(function () use ($financialAccount): void {
            JournalEntry::query()
                ->where('origen_tipo', 'financial_account')
                ->where('origen_id', $financialAccount->id)
                ->delete();
            $accountingAccountId = $financialAccount->cuenta_contable_id;
            $financialAccount->delete();
            AccountingAccount::query()->whereKey($accountingAccountId)->delete();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "La cuenta {$financialAccount->nombre} fue eliminada.",
        ]);

        return to_route('accounting.index');
    }

    private function hasTransactions(FinancialAccount $account): bool
    {
        return DB::table('movimientos_contables')
            ->where('cuenta_id', $account->cuenta_contable_id)
            ->exists()
            || DB::table('transacciones_financieras')
                ->where(function ($query) use ($account): void {
                    $query->where('cuenta_financiera_id', $account->id)
                        ->orWhere('cuenta_contraparte_id', $account->id);
                })
                ->exists()
            || DB::table('pagos_clientes')
                ->where(function ($query) use ($account): void {
                    $query->where('cuenta_bancaria_id', $account->id)
                        ->orWhere('caja_id', $account->id);
                })
                ->exists()
            || DB::table('ventas_papeleria')
                ->where('cuenta_financiera_id', $account->id)
                ->exists()
            || DB::table('gastos')
                ->where('cuenta_financiera_id', $account->id)
                ->exists()
            || DB::table('ingresos')
                ->where('cuenta_financiera_id', $account->id)
                ->exists();
    }

    private function hasOperationalTransactions(FinancialAccount $account): bool
    {
        return DB::table('transacciones_financieras')
            ->where('origen_tipo', '<>', 'financial_account')
            ->where(function ($query) use ($account): void {
                $query->where('cuenta_financiera_id', $account->id)
                    ->orWhere('cuenta_contraparte_id', $account->id);
            })
            ->exists()
                || DB::table('pagos_clientes')
                    ->where(function ($query) use ($account): void {
                        $query->where('cuenta_bancaria_id', $account->id)
                            ->orWhere('caja_id', $account->id);
                    })
                    ->exists()
                || DB::table('ventas_papeleria')
                    ->where('cuenta_financiera_id', $account->id)
                    ->exists()
                || DB::table('gastos')
                    ->where('cuenta_financiera_id', $account->id)
                    ->exists();
    }

    private function balance(FinancialAccount $account): string
    {
        $movement = DB::table('movimientos_contables')
            ->where('cuenta_id', $account->cuenta_contable_id)
            ->selectRaw('COALESCE(SUM(debe), 0) - COALESCE(SUM(haber), 0) as saldo')
            ->first();

        $balance = (float) ($movement->saldo ?? 0);

        return (string) round(
            $account->tipo === 'tarjeta' ? -$balance : $balance,
            2,
        );
    }
}
