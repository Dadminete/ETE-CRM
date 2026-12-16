<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Income;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.view'), 403);

        $expenseCategories = FinancialCategory::query()
            ->where('tipo', 'gasto')
            ->pluck('id', 'nombre');

        $expenses = Expense::query()
            ->with([
                'financialAccount.institution',
                'secondaryFinancialAccount.institution',
                'expenseAccount:id,codigo,nombre',
            ])
            ->orderByDesc('fecha_gasto')
            ->limit(100)
            ->get()
            ->map(fn (Expense $expense): array => [
                'id' => $expense->id,
                'tipo' => 'gasto',
                'numero' => $expense->numero_gasto,
                'fecha' => $expense->fecha_gasto->toDateString(),
                'categoria' => $expense->categoria,
                'categoria_id' => $expenseCategories->get($expense->categoria),
                'concepto' => $expense->concepto,
                'monto' => $expense->monto,
                'moneda' => $expense->financialAccount->moneda,
                'tercero' => $expense->proveedor,
                'comprobante' => $expense->comprobante,
                'observaciones' => $expense->observaciones,
                'cuenta_financiera_id' => $expense->cuenta_financiera_id,
                'cuenta_financiera' => $this->financialAccountLabel($expense->financialAccount),
                'cuenta_financiera_secundaria_id' => $expense->cuenta_financiera_secundaria_id,
                'cuenta_financiera_secundaria' => $expense->secondaryFinancialAccount instanceof FinancialAccount
                    ? $this->financialAccountLabel($expense->secondaryFinancialAccount)
                    : null,
                'monto_secundario' => $expense->monto_secundario,
                'cuenta_contable_id' => $expense->cuenta_gasto_id,
                'cuenta_contable' => $expense->expenseAccount?->codigo.' · '.$expense->expenseAccount?->nombre,
                'estado' => $expense->estado,
            ]);

        $incomes = Income::query()
            ->with([
                'financialAccount.institution',
                'incomeAccount:id,codigo,nombre',
                'category:id,nombre',
            ])
            ->orderByDesc('fecha_ingreso')
            ->limit(100)
            ->get()
            ->map(fn (Income $income): array => [
                'id' => $income->id,
                'tipo' => 'ingreso',
                'numero' => $income->numero_ingreso,
                'fecha' => $income->fecha_ingreso->toDateString(),
                'categoria' => $income->category->nombre,
                'categoria_id' => $income->categoria_id,
                'concepto' => $income->concepto,
                'monto' => $income->monto,
                'moneda' => $income->financialAccount->moneda,
                'tercero' => $income->cliente,
                'comprobante' => $income->comprobante,
                'observaciones' => $income->observaciones,
                'cuenta_financiera_id' => $income->cuenta_financiera_id,
                'cuenta_financiera' => $this->financialAccountLabel($income->financialAccount),
                'cuenta_financiera_secundaria_id' => null,
                'cuenta_financiera_secundaria' => null,
                'monto_secundario' => null,
                'cuenta_contable_id' => $income->cuenta_ingreso_id,
                'cuenta_contable' => $income->incomeAccount?->codigo.' · '.$income->incomeAccount?->nombre,
                'estado' => $income->estado,
            ]);

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        return Inertia::render('expenses/index', [
            'transactions' => $expenses->concat($incomes)
                ->sortByDesc('fecha')
                ->values(),
            'financialAccounts' => FinancialAccount::query()
                ->with('institution:id,nombre')
                ->where('activa', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'tipo', 'moneda', 'banco', 'numero_cuenta', 'institucion_bancaria_id'])
                ->map(fn (FinancialAccount $account): array => [
                    'id' => $account->id,
                    'nombre' => $account->nombre,
                    'tipo' => $account->tipo,
                    'moneda' => $account->moneda,
                    'banco' => $account->institution?->nombre ?: $account->banco,
                    'numero_cuenta' => $account->numero_cuenta,
                ]),
            'incomeAccounts' => AccountingAccount::query()
                ->where('tipo', 'ingreso')
                ->where('activa', true)
                ->orderBy('codigo')
                ->get(['id', 'codigo', 'nombre']),
            'expenseAccounts' => AccountingAccount::query()
                ->where('tipo', 'gasto')
                ->where('activa', true)
                ->orderBy('codigo')
                ->get(['id', 'codigo', 'nombre']),
            'categories' => FinancialCategory::query()
                ->where('activa', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'tipo']),
            'metrics' => [
                'income' => $this->monthlyTotals('ingreso', $monthStart, $monthEnd),
                'expenses' => $this->monthlyTotals('gasto', $monthStart, $monthEnd),
            ],
            'canManage' => $user->hasPermissionTo('expenses.manage'),
        ]);
    }

    public function store(Request $request, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.manage'), 403);

        $validated = $this->validateExpense($request);
        $financialAccount = FinancialAccount::query()
            ->whereKey($validated['cuenta_financiera_id'])
            ->where('activa', true)
            ->first();
        $expenseAccount = AccountingAccount::query()
            ->whereKey($validated['cuenta_gasto_id'])
            ->where('tipo', 'gasto')
            ->where('activa', true)
            ->first();
        $category = $this->findCategory($validated['categoria_id'] ?? null, 'gasto', $validated['categoria'] ?? null);

        if (! $financialAccount instanceof FinancialAccount || ! $expenseAccount instanceof AccountingAccount) {
            throw ValidationException::withMessages([
                'cuenta_gasto_id' => 'La cuenta financiera o contable no está activa.',
            ]);
        }

        $split = $this->resolveExpenseSplit($validated, $financialAccount);
        $categoryName = $category instanceof FinancialCategory ? $category->nombre : $category;
        $accountIds = array_values(array_unique(array_filter([
            $financialAccount->id,
            $split['secondaryAccount']?->id,
        ])));
        sort($accountIds, SORT_STRING);

        DB::transaction(function () use ($user, $validated, $financialAccount, $expenseAccount, $categoryName, $split, $accounting, $accountIds): void {
            FinancialAccount::query()
                ->whereIn('id', $accountIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $this->ensureAvailableAmount($financialAccount, $split['primaryAmount'], 0, 'monto_principal');
            if ($split['secondaryAccount'] instanceof FinancialAccount) {
                $this->ensureAvailableAmount(
                    $split['secondaryAccount'],
                    $split['secondaryAmount'],
                    0,
                    'monto_secundario',
                );
            }

            $expense = Expense::query()->create([
                'numero_gasto' => 'GAS-'.Str::upper(Str::random(10)),
                'fecha_gasto' => $validated['fecha_gasto'],
                'cuenta_financiera_id' => $financialAccount->id,
                'cuenta_financiera_secundaria_id' => $split['secondaryAccount']?->id,
                'monto_secundario' => $split['secondaryAmount'] > 0 ? $split['secondaryAmount'] : null,
                'cuenta_gasto_id' => $expenseAccount->id,
                'categoria' => $categoryName,
                'concepto' => $validated['concepto'],
                'monto' => $validated['monto'],
                'proveedor' => $validated['proveedor'] ?? null,
                'comprobante' => $validated['comprobante'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
                'registrado_por' => $user->id,
            ]);

            $accounting->recordExpense($user, $expense->load([
                'financialAccount',
                'secondaryFinancialAccount',
            ]));
        });

        return $this->success('El gasto fue registrado y contabilizado.');
    }

    public function storeIncome(Request $request, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.manage'), 403);

        $validated = $this->validateIncome($request);
        $financialAccount = FinancialAccount::query()
            ->whereKey($validated['cuenta_financiera_id'])
            ->where('activa', true)
            ->where('tipo', '<>', 'tarjeta')
            ->first();
        $incomeAccount = AccountingAccount::query()
            ->whereKey($validated['cuenta_ingreso_id'])
            ->where('tipo', 'ingreso')
            ->where('activa', true)
            ->first();
        $category = $this->findCategory($validated['categoria_id'], 'ingreso', null);

        if (! $financialAccount instanceof FinancialAccount || ! $incomeAccount instanceof AccountingAccount || ! $category instanceof FinancialCategory) {
            throw ValidationException::withMessages([
                'cuenta_financiera_id' => 'Selecciona una cuenta de caja o banco activa para registrar el ingreso.',
            ]);
        }

        DB::transaction(function () use ($user, $validated, $financialAccount, $category, $accounting): void {
            $income = Income::query()->create([
                'numero_ingreso' => 'ING-'.Str::upper(Str::random(10)),
                'fecha_ingreso' => $validated['fecha_ingreso'],
                'cuenta_financiera_id' => $financialAccount->id,
                'cuenta_ingreso_id' => $validated['cuenta_ingreso_id'],
                'categoria_id' => $category->id,
                'concepto' => $validated['concepto'],
                'monto' => $validated['monto'],
                'cliente' => $validated['cliente'] ?? null,
                'comprobante' => $validated['comprobante'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
                'registrado_por' => $user->id,
            ]);

            $accounting->recordIncome($user, $income->load('financialAccount'));
        });

        return $this->success('El ingreso fue registrado y contabilizado.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.manage'), 403);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'tipo' => ['required', Rule::in(['ingreso', 'gasto'])],
        ]);
        $name = trim($validated['nombre']);
        validator(
            ['nombre' => $name],
            [
                'nombre' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('categorias_financieras', 'nombre')->where('tipo', $validated['tipo']),
                ],
            ],
        )->validate();

        FinancialCategory::query()->create([
            'nombre' => $name,
            'tipo' => $validated['tipo'],
            'activa' => true,
            'creada_por' => $user->id,
        ]);

        return $this->success('La categoría fue creada.');
    }

    public function update(Request $request, Expense $expense, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.manage'), 403);
        $this->ensureConfirmed($expense->estado);

        $validated = $this->validateExpense($request);
        $financialAccount = FinancialAccount::query()
            ->whereKey($validated['cuenta_financiera_id'])
            ->where('activa', true)
            ->first();
        $expenseAccount = AccountingAccount::query()
            ->whereKey($validated['cuenta_gasto_id'])
            ->where('tipo', 'gasto')
            ->where('activa', true)
            ->first();
        $category = $this->findCategory($validated['categoria_id'] ?? null, 'gasto', $validated['categoria'] ?? null);

        if (! $financialAccount instanceof FinancialAccount || ! $expenseAccount instanceof AccountingAccount) {
            throw ValidationException::withMessages([
                'cuenta_gasto_id' => 'La cuenta financiera o contable no está activa.',
            ]);
        }

        $split = $this->resolveExpenseSplit($validated, $financialAccount);
        $categoryName = $category instanceof FinancialCategory ? $category->nombre : $category;
        $accountIds = array_values(array_unique(array_filter([
            $financialAccount->id,
            $split['secondaryAccount']?->id,
            $expense->cuenta_financiera_id,
            $expense->cuenta_financiera_secundaria_id,
        ])));
        sort($accountIds, SORT_STRING);

        DB::transaction(function () use ($user, $expense, $validated, $financialAccount, $expenseAccount, $categoryName, $split, $accounting, $accountIds): void {
            FinancialAccount::query()
                ->whereIn('id', $accountIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $this->ensureAvailableAmount(
                $financialAccount,
                $split['primaryAmount'],
                $this->existingExpenseAllocation($expense, $financialAccount->id),
                'monto_principal',
            );
            if ($split['secondaryAccount'] instanceof FinancialAccount) {
                $this->ensureAvailableAmount(
                    $split['secondaryAccount'],
                    $split['secondaryAmount'],
                    $this->existingExpenseAllocation($expense, $split['secondaryAccount']->id),
                    'monto_secundario',
                );
            }

            $entry = $expense->entry()->with('lines')->first();
            if (! $entry instanceof JournalEntry) {
                throw ValidationException::withMessages(['expense' => 'No se encontró el asiento contable original; no se modificó el registro.']);
            }

            $accounting->reverseEntry(
                $user,
                $entry,
                now()->toDateString(),
                "Corrección de {$expense->numero_gasto}",
            );
            $this->markFinancialTransactionReversed('expense', $expense->id);
            $expense->update(['estado' => 'anulado']);

            $replacement = Expense::query()->create([
                'numero_gasto' => 'GAS-'.Str::upper(Str::random(10)),
                'fecha_gasto' => $validated['fecha_gasto'],
                'cuenta_financiera_id' => $financialAccount->id,
                'cuenta_financiera_secundaria_id' => $split['secondaryAccount']?->id,
                'monto_secundario' => $split['secondaryAmount'] > 0 ? $split['secondaryAmount'] : null,
                'cuenta_gasto_id' => $expenseAccount->id,
                'categoria' => $categoryName,
                'concepto' => $validated['concepto'],
                'monto' => $validated['monto'],
                'proveedor' => $validated['proveedor'] ?? null,
                'comprobante' => $validated['comprobante'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
                'registrado_por' => $user->id,
            ]);
            $accounting->recordExpense($user, $replacement->load([
                'financialAccount',
                'secondaryFinancialAccount',
            ]));
        });

        return $this->success('El gasto fue corregido. El asiento anterior quedó revertido en el historial.');
    }

    public function updateIncome(Request $request, Income $income, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.manage'), 403);
        $this->ensureConfirmed($income->estado);

        $validated = $this->validateIncome($request);
        $financialAccount = FinancialAccount::query()
            ->whereKey($validated['cuenta_financiera_id'])
            ->where('activa', true)
            ->where('tipo', '<>', 'tarjeta')
            ->first();
        $incomeAccount = AccountingAccount::query()
            ->whereKey($validated['cuenta_ingreso_id'])
            ->where('tipo', 'ingreso')
            ->where('activa', true)
            ->first();
        $category = $this->findCategory($validated['categoria_id'], 'ingreso', null);

        if (! $financialAccount instanceof FinancialAccount || ! $incomeAccount instanceof AccountingAccount || ! $category instanceof FinancialCategory) {
            throw ValidationException::withMessages([
                'cuenta_financiera_id' => 'Selecciona una cuenta de caja o banco activa para registrar el ingreso.',
            ]);
        }

        DB::transaction(function () use ($user, $income, $validated, $financialAccount, $category, $accounting): void {
            $entry = $income->entry()->with('lines')->first();
            if (! $entry instanceof JournalEntry) {
                throw ValidationException::withMessages(['income' => 'No se encontró el asiento contable original; no se modificó el registro.']);
            }

            $accounting->reverseEntry(
                $user,
                $entry,
                now()->toDateString(),
                "Corrección de {$income->numero_ingreso}",
            );
            $this->markFinancialTransactionReversed('manual_income', $income->id);
            $income->update(['estado' => 'anulado']);

            $replacement = Income::query()->create([
                'numero_ingreso' => 'ING-'.Str::upper(Str::random(10)),
                'fecha_ingreso' => $validated['fecha_ingreso'],
                'cuenta_financiera_id' => $financialAccount->id,
                'cuenta_ingreso_id' => $validated['cuenta_ingreso_id'],
                'categoria_id' => $category->id,
                'concepto' => $validated['concepto'],
                'monto' => $validated['monto'],
                'cliente' => $validated['cliente'] ?? null,
                'comprobante' => $validated['comprobante'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
                'registrado_por' => $user->id,
            ]);
            $accounting->recordIncome($user, $replacement->load('financialAccount'));
        });

        return $this->success('El ingreso fue corregido. El asiento anterior quedó revertido en el historial.');
    }

    public function destroy(Request $request, Expense $expense, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.manage'), 403);
        $this->ensureConfirmed($expense->estado);

        DB::transaction(function () use ($user, $expense, $accounting): void {
            $entry = $expense->entry()->with('lines')->first();
            if (! $entry instanceof JournalEntry) {
                throw ValidationException::withMessages(['expense' => 'No se encontró el asiento contable original; no se eliminó el registro.']);
            }

            $accounting->reverseEntry(
                $user,
                $entry,
                now()->toDateString(),
                "Anulación de {$expense->numero_gasto}",
            );
            $this->markFinancialTransactionReversed('expense', $expense->id);
            $expense->update(['estado' => 'anulado']);
        });

        return $this->success('El gasto fue anulado y su asiento revertido; el historial se conservó.');
    }

    public function destroyIncome(Request $request, Income $income, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.manage'), 403);
        $this->ensureConfirmed($income->estado);

        DB::transaction(function () use ($user, $income, $accounting): void {
            $entry = $income->entry()->with('lines')->first();
            if (! $entry instanceof JournalEntry) {
                throw ValidationException::withMessages(['income' => 'No se encontró el asiento contable original; no se eliminó el registro.']);
            }

            $accounting->reverseEntry(
                $user,
                $entry,
                now()->toDateString(),
                "Anulación de {$income->numero_ingreso}",
            );
            $this->markFinancialTransactionReversed('manual_income', $income->id);
            $income->update(['estado' => 'anulado']);
        });

        return $this->success('El ingreso fue anulado y su asiento revertido; el historial se conservó.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'fecha_gasto' => ['required', 'date'],
            'cuenta_financiera_id' => ['required', 'uuid', 'exists:cuentas_financieras,id'],
            'cuenta_financiera_secundaria_id' => ['nullable', 'uuid', 'exists:cuentas_financieras,id'],
            'monto_principal' => ['nullable', 'numeric', 'gt:0'],
            'monto_secundario' => ['nullable', 'numeric', 'gt:0'],
            'cuenta_gasto_id' => ['required', 'uuid', 'exists:cuentas_contables,id'],
            'categoria_id' => ['nullable', 'uuid', 'exists:categorias_financieras,id'],
            'categoria' => ['nullable', 'required_without:categoria_id', 'string', 'max:100'],
            'concepto' => ['required', 'string', 'max:255'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'proveedor' => ['nullable', 'string', 'max:150'],
            'comprobante' => ['nullable', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateIncome(Request $request): array
    {
        return $request->validate([
            'fecha_ingreso' => ['required', 'date'],
            'cuenta_financiera_id' => ['required', 'uuid', 'exists:cuentas_financieras,id'],
            'cuenta_ingreso_id' => ['required', 'uuid', 'exists:cuentas_contables,id'],
            'categoria_id' => ['required', 'uuid', 'exists:categorias_financieras,id'],
            'concepto' => ['required', 'string', 'max:255'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'cliente' => ['nullable', 'string', 'max:150'],
            'comprobante' => ['nullable', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function findCategory(?string $categoryId, string $type, ?string $legacyName): FinancialCategory|string
    {
        if ($categoryId === null) {
            if ($legacyName !== null && trim($legacyName) !== '') {
                return trim($legacyName);
            }

            throw ValidationException::withMessages([
                'categoria_id' => 'Selecciona una categoría financiera activa.',
            ]);
        }

        $category = FinancialCategory::query()
            ->whereKey($categoryId)
            ->where('tipo', $type)
            ->where('activa', true)
            ->first();

        if (! $category instanceof FinancialCategory) {
            throw ValidationException::withMessages([
                'categoria_id' => 'La categoría no está activa o no corresponde al tipo de movimiento.',
            ]);
        }

        return $category;
    }

    private function ensureAvailableAmount(
        FinancialAccount $financialAccount,
        float $amount,
        float $balanceAdjustment,
        string $errorField,
    ): void {
        $amount = round($amount, 2);
        $balanceAdjustment = round($balanceAdjustment, 2);

        if ($financialAccount->tipo === 'tarjeta') {
            $used = DB::table('movimientos_contables')
                ->where('cuenta_id', $financialAccount->cuenta_contable_id)
                ->selectRaw('COALESCE(SUM(haber), 0) - COALESCE(SUM(debe), 0) as utilizado')
                ->value('utilizado');
            $available = round((float) $financialAccount->limite_credito - (float) $used + $balanceAdjustment, 2);
            $label = 'Crédito insuficiente';
        } else {
            $balance = DB::table('movimientos_contables')
                ->where('cuenta_id', $financialAccount->cuenta_contable_id)
                ->selectRaw('COALESCE(SUM(debe), 0) - COALESCE(SUM(haber), 0) as saldo')
                ->value('saldo');
            $available = round((float) $balance + $balanceAdjustment, 2);
            $label = 'Fondos insuficientes';
        }

        if ($amount > $available) {
            throw ValidationException::withMessages([
                $errorField => sprintf(
                    '%s en %s: disponible %s %s y el gasto requiere %s %s.',
                    $label,
                    $financialAccount->nombre,
                    number_format(max(0, $available), 2, '.', ','),
                    $financialAccount->moneda,
                    number_format($amount, 2, '.', ','),
                    $financialAccount->moneda,
                ),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{secondaryAccount: FinancialAccount|null, primaryAmount: float, secondaryAmount: float}
     */
    private function resolveExpenseSplit(array $validated, FinancialAccount $primaryAccount): array
    {
        $secondaryId = $validated['cuenta_financiera_secundaria_id'] ?? null;
        $secondaryAmount = $validated['monto_secundario'] ?? null;
        $total = round((float) $validated['monto'], 2);

        if (($secondaryId === null) !== ($secondaryAmount === null)) {
            throw ValidationException::withMessages([
                'cuenta_financiera_secundaria_id' => 'Selecciona la segunda cuenta y el monto que se pagará desde ella.',
                'monto_secundario' => 'Indica el monto que se pagará desde la segunda cuenta.',
            ]);
        }

        if ($secondaryId === null) {
            $primaryAmount = $total;
            if (
                isset($validated['monto_principal'])
                && abs(round((float) $validated['monto_principal'], 2) - $primaryAmount) > 0.009
            ) {
                throw ValidationException::withMessages([
                    'monto_principal' => 'El monto pagado desde la cuenta debe coincidir con el monto total.',
                ]);
            }

            return [
                'secondaryAccount' => null,
                'primaryAmount' => $primaryAmount,
                'secondaryAmount' => 0,
            ];
        }

        $secondaryAccount = FinancialAccount::query()
            ->whereKey($secondaryId)
            ->where('activa', true)
            ->first();

        if (! $secondaryAccount instanceof FinancialAccount) {
            throw ValidationException::withMessages([
                'cuenta_financiera_secundaria_id' => 'La segunda cuenta financiera no está activa.',
            ]);
        }

        if ($secondaryAccount->id === $primaryAccount->id) {
            throw ValidationException::withMessages([
                'cuenta_financiera_secundaria_id' => 'Elige una cuenta distinta para dividir el gasto.',
            ]);
        }

        if ($secondaryAccount->moneda !== $primaryAccount->moneda) {
            throw ValidationException::withMessages([
                'cuenta_financiera_secundaria_id' => 'Las dos cuentas deben usar la misma moneda.',
            ]);
        }

        $secondaryAmount = round((float) $secondaryAmount, 2);
        if ($secondaryAmount >= $total) {
            throw ValidationException::withMessages([
                'monto_secundario' => 'La parte de la segunda cuenta debe ser menor que el monto total.',
            ]);
        }

        $primaryAmount = round($total - $secondaryAmount, 2);
        if (
            isset($validated['monto_principal'])
            && abs(round((float) $validated['monto_principal'], 2) - $primaryAmount) > 0.009
        ) {
            throw ValidationException::withMessages([
                'monto_principal' => 'Los montos de ambas cuentas deben sumar el monto total.',
            ]);
        }

        return [
            'secondaryAccount' => $secondaryAccount,
            'primaryAmount' => $primaryAmount,
            'secondaryAmount' => $secondaryAmount,
        ];
    }

    private function existingExpenseAllocation(Expense $expense, string $accountId): float
    {
        $secondaryAmount = (float) ($expense->monto_secundario ?? 0);
        $allocation = 0;

        if ($expense->cuenta_financiera_id === $accountId) {
            $allocation += (float) $expense->monto - $secondaryAmount;
        }

        if ($expense->cuenta_financiera_secundaria_id === $accountId) {
            $allocation += $secondaryAmount;
        }

        return round($allocation, 2);
    }

    private function ensureConfirmed(string $status): void
    {
        if ($status !== 'confirmado') {
            throw ValidationException::withMessages([
                'transaction' => 'Este movimiento ya fue anulado y no puede modificarse nuevamente.',
            ]);
        }
    }

    private function markFinancialTransactionReversed(string $sourceType, string $sourceId): void
    {
        FinancialTransaction::query()
            ->where('origen_tipo', $sourceType)
            ->where('origen_id', $sourceId)
            ->where('estado', 'confirmado')
            ->update(['estado' => 'anulado']);
    }

    private function financialAccountLabel(?FinancialAccount $account): string
    {
        if (! $account instanceof FinancialAccount) {
            return 'Cuenta no disponible';
        }

        $parts = array_filter([
            $account->institution?->nombre ?: $account->banco,
            $account->nombre,
            $account->numero_cuenta === null
                ? null
                : '···· '.$this->lastFour($account->numero_cuenta),
        ]);

        return implode(' · ', $parts);
    }

    /**
     * @return array<int, array{moneda: string, monto: string}>
     */
    private function monthlyTotals(string $type, string $start, string $end): array
    {
        $totals = [];
        $transactions = FinancialTransaction::query()
            ->where('tipo', $type)
            ->where('estado', 'confirmado')
            ->whereBetween('fecha', [$start, $end])
            ->get(['moneda', 'monto']);

        foreach ($transactions as $transaction) {
            $totals[$transaction->moneda] = ($totals[$transaction->moneda] ?? 0)
                + (float) $transaction->monto;
        }

        ksort($totals);

        $result = [];
        foreach ($totals as $currency => $amount) {
            $result[] = [
                'moneda' => (string) $currency,
                'monto' => number_format($amount, 2, '.', ''),
            ];
        }

        return $result;
    }

    private function lastFour(string $number): string
    {
        return substr($number, -4);
    }

    private function success(string $message): RedirectResponse
    {
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $message,
        ]);

        return to_route('expenses.index');
    }
}
