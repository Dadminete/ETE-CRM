<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.view'), 403);

        return Inertia::render('expenses/index', [
            'expenses' => Expense::query()
                ->with(['financialAccount:id,nombre', 'expenseAccount:id,codigo,nombre'])
                ->orderByDesc('fecha_gasto')
                ->limit(50)
                ->get()
                ->map(fn (Expense $expense): array => [
                    'id' => $expense->id,
                    'numero_gasto' => $expense->numero_gasto,
                    'fecha_gasto' => $expense->fecha_gasto->toDateString(),
                    'categoria' => $expense->categoria,
                    'concepto' => $expense->concepto,
                    'monto' => $expense->monto,
                    'proveedor' => $expense->proveedor,
                    'cuenta_financiera' => $expense->financialAccount?->nombre,
                    'cuenta_gasto' => $expense->expenseAccount?->codigo.' · '.$expense->expenseAccount?->nombre,
                    'estado' => $expense->estado,
                ]),
            'financialAccounts' => FinancialAccount::query()->where('activa', true)->orderBy('nombre')->get(['id', 'nombre', 'tipo', 'moneda']),
            'expenseAccounts' => AccountingAccount::query()->where('tipo', 'gasto')->where('activa', true)->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
            'canManage' => $user->hasPermissionTo('expenses.manage'),
        ]);
    }

    public function store(Request $request, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('expenses.manage'), 403);

        $validated = $request->validate([
            'fecha_gasto' => ['required', 'date'],
            'cuenta_financiera_id' => ['required', 'uuid', 'exists:cuentas_financieras,id'],
            'cuenta_gasto_id' => ['required', 'uuid', 'exists:cuentas_contables,id'],
            'categoria' => ['required', 'string', 'max:100'],
            'concepto' => ['required', 'string', 'max:255'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'proveedor' => ['nullable', 'string', 'max:150'],
            'comprobante' => ['nullable', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);

        $financialAccount = FinancialAccount::query()->whereKey($validated['cuenta_financiera_id'])->where('activa', true)->first();
        $expenseAccount = AccountingAccount::query()->whereKey($validated['cuenta_gasto_id'])->where('tipo', 'gasto')->where('activa', true)->first();

        if (! $financialAccount instanceof FinancialAccount || ! $expenseAccount instanceof AccountingAccount) {
            throw ValidationException::withMessages(['cuenta_gasto_id' => 'La cuenta financiera o contable no está activa.']);
        }

        if ($financialAccount->tipo === 'tarjeta') {
            $used = DB::table('movimientos_contables')
                ->where('cuenta_id', $financialAccount->cuenta_contable_id)
                ->selectRaw('COALESCE(SUM(haber), 0) - COALESCE(SUM(debe), 0) as utilizado')
                ->value('utilizado');
            $available = (float) $financialAccount->limite_credito - (float) $used;

            if ((float) $validated['monto'] > $available + 0.009) {
                throw ValidationException::withMessages([
                    'monto' => 'El gasto excede el crédito disponible de la tarjeta.',
                ]);
            }
        }

        DB::transaction(function () use ($user, $validated, $financialAccount, $expenseAccount, $accounting): void {
            $expense = Expense::query()->create([
                'numero_gasto' => 'GAS-'.Str::upper(Str::random(10)),
                'fecha_gasto' => $validated['fecha_gasto'],
                'cuenta_financiera_id' => $financialAccount->id,
                'cuenta_gasto_id' => $expenseAccount->id,
                'categoria' => $validated['categoria'],
                'concepto' => $validated['concepto'],
                'monto' => $validated['monto'],
                'proveedor' => $validated['proveedor'] ?? null,
                'comprobante' => $validated['comprobante'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
                'registrado_por' => $user->id,
            ]);
            $accounting->recordExpense($user, $expense->load('financialAccount'));
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'El gasto fue registrado y contabilizado.',
        ]);

        return to_route('expenses.index');
    }
}
