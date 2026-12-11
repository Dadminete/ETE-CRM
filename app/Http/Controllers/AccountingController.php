<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        if (is_string($selectedAccountId) && $selectedAccountId !== '') {
            $selectedAccount = FinancialAccount::query()
                ->with('accountingAccount:id,codigo,nombre')
                ->whereKey($selectedAccountId)
                ->firstOrFail();
        }

        $financialAccounts = FinancialAccount::query()
            ->with('accountingAccount:id,codigo,nombre')
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get()
            ->map(fn (FinancialAccount $account): array => [
                'id' => $account->id,
                'nombre' => $account->nombre,
                'tipo' => $account->tipo,
                'moneda' => $account->moneda,
                'banco' => $account->banco,
                'numero_cuenta' => $account->numero_cuenta,
                'saldo_inicial' => $account->saldo_inicial,
                'saldo_actual' => $this->balance($account),
                'activa' => $account->activa,
                'cuenta_contable' => $account->accountingAccount?->codigo.' · '.$account->accountingAccount?->nombre,
                'has_transactions' => $this->hasTransactions($account),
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
        }

        return Inertia::render('accounting/index', [
            'financialAccounts' => $financialAccounts,
            'selectedAccount' => $selectedAccount instanceof FinancialAccount
                ? [
                    'id' => $selectedAccount->id,
                    'nombre' => $selectedAccount->nombre,
                    'tipo' => $selectedAccount->tipo,
                    'moneda' => $selectedAccount->moneda,
                    'banco' => $selectedAccount->banco,
                    'numero_cuenta' => $selectedAccount->numero_cuenta,
                    'saldo_actual' => $this->balance($selectedAccount),
                    'cuenta_contable' => $selectedAccount->accountingAccount?->codigo.' · '.$selectedAccount->accountingAccount?->nombre,
                ]
                : null,
            'accounts' => AccountingAccount::query()
                ->where('activa', true)
                ->whereIn('tipo', ['gasto', 'activo'])
                ->orderBy('codigo')
                ->get(['id', 'codigo', 'nombre', 'tipo']),
            'entries' => $entriesQuery
                ->orderByDesc('fecha')
                ->orderByDesc('created_at')
                ->limit(25)
                ->get()
                ->map(fn (JournalEntry $entry): array => [
                    'id' => $entry->id,
                    'numero' => $entry->numero,
                    'fecha' => $entry->fecha->toDateString(),
                    'concepto' => $entry->concepto,
                    'origen_tipo' => $entry->origen_tipo,
                    'debe' => (string) $entry->lines->sum('debe'),
                    'haber' => (string) $entry->lines->sum('haber'),
                ]),
            'metrics' => [
                'cash' => $financialAccounts->where('tipo', 'caja')->sum('saldo_actual'),
                'banks' => $financialAccounts->where('tipo', 'banco')->sum('saldo_actual'),
                'income' => FinancialTransaction::query()
                    ->where('tipo', 'ingreso')
                    ->whereBetween('fecha', [$monthStart, $monthEnd])
                    ->where('estado', 'confirmado')
                    ->sum('monto'),
                'expenses' => FinancialTransaction::query()
                    ->where('tipo', 'gasto')
                    ->whereBetween('fecha', [$monthStart, $monthEnd])
                    ->where('estado', 'confirmado')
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
            'tipo' => ['required', Rule::in(['caja', 'banco'])],
            'moneda' => ['required', 'string', 'size:3'],
            'banco' => ['nullable', 'string', 'max:150', Rule::requiredIf(fn (): bool => $request->input('tipo') === 'banco')],
            'numero_cuenta' => ['nullable', 'string', 'max:50'],
            'saldo_inicial' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($user, $validated, $accounting): void {
            $parentCode = $validated['tipo'] === 'banco' ? '1102' : '1101';
            $parent = AccountingAccount::query()->where('codigo', $parentCode)->firstOrFail();
            $suffix = AccountingAccount::query()
                ->where('cuenta_padre_id', $parent->id)
                ->count() + 1;
            $account = AccountingAccount::query()->create([
                'codigo' => $parentCode.'-'.str_pad((string) $suffix, 3, '0', STR_PAD_LEFT),
                'nombre' => $validated['nombre'],
                'tipo' => 'activo',
                'naturaleza' => 'debito',
                'cuenta_padre_id' => $parent->id,
                'activa' => true,
            ]);

            $financialAccount = FinancialAccount::query()->create([
                ...$validated,
                'saldo_inicial' => round((float) $validated['saldo_inicial'], 2),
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
                ->exists();
    }

    private function balance(FinancialAccount $account): string
    {
        $movement = DB::table('movimientos_contables')
            ->where('cuenta_id', $account->cuenta_contable_id)
            ->selectRaw('COALESCE(SUM(debe), 0) - COALESCE(SUM(haber), 0) as saldo')
            ->first();

        return (string) round((float) ($movement->saldo ?? 0), 2);
    }
}
