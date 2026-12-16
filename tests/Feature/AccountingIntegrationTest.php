<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\BankInstitution;
use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\FinancialCategory;
use App\Models\Income;
use App\Models\Role;
use App\Models\StationeryProduct;
use App\Models\User;
use App\Services\AccountingService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_receivable_includes_only_unpaid_invoices_after_five_grace_days(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $today = today();

        $dueOnGraceDay = $this->createClient();
        $this->createInvoiceReceivable(
            $dueOnGraceDay,
            $today->copy()->subDays(5)->toDateString(),
            300,
            300,
        );

        $notPastGrace = $this->createClient();
        $this->createInvoiceReceivable(
            $notPastGrace,
            $today->copy()->subDays(4)->toDateString(),
            500,
            500,
        );

        $alreadyPaid = $this->createClient();
        $this->createInvoiceReceivable(
            $alreadyPaid,
            $today->copy()->subDays(5)->toDateString(),
            700,
            0,
        );

        $withoutDueDate = $this->createClient();
        $this->createInvoiceReceivable($withoutDueDate, null, 900, 900);

        $this->actingAs($administrator)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('billing/invoices')
                ->has('pastDueReceivables.data', 1)
                ->where('pastDueReceivables.data.0.cliente_id', $dueOnGraceDay->id)
                ->where('pastDueReceivables.data.0.dias_vencido', 5)
                ->where('pastDueMetrics.clients', 1)
                ->where('pastDueMetrics.invoices', 1)
                ->where('pastDueMetrics.balance', 300));
    }

    public function test_manual_income_category_updates_bank_and_can_be_reversed_for_edits_and_deletion(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $bankAccount = $this->createFinancialAccount('Cuenta operativa', 'ahorro', 'Banco de prueba');
        $incomeAccount = AccountingAccount::query()->where('codigo', '4101')->firstOrFail();

        $this->actingAs($administrator)
            ->post(route('expenses.categories.store'), [
                'nombre' => 'Otros ingresos',
                'tipo' => 'ingreso',
            ])
            ->assertRedirect(route('expenses.index'));
        $category = FinancialCategory::query()
            ->where('nombre', 'Otros ingresos')
            ->where('tipo', 'ingreso')
            ->firstOrFail();

        $payload = [
            'fecha_ingreso' => today()->toDateString(),
            'cuenta_financiera_id' => $bankAccount->id,
            'cuenta_ingreso_id' => $incomeAccount->id,
            'categoria_id' => $category->id,
            'concepto' => 'Servicio de instalación',
            'monto' => '1200.00',
            'cliente' => 'Cliente de prueba',
        ];

        $this->actingAs($administrator)
            ->post(route('expenses.incomes.store'), $payload)
            ->assertRedirect(route('expenses.index'));

        $original = Income::query()->firstOrFail();
        $this->assertEquals(1200, $this->financialBalance($bankAccount));
        $this->assertEntryBalanced($original->asiento_contable_id);
        $this->assertDatabaseHas('transacciones_financieras', [
            'origen_tipo' => 'manual_income',
            'origen_id' => $original->id,
            'tipo' => 'ingreso',
            'estado' => 'confirmado',
            'monto' => 1200,
        ]);

        $this->actingAs($administrator)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('expenses/index')
                ->has('transactions', 1)
                ->where('transactions.0.tipo', 'ingreso')
                ->where('transactions.0.cuenta_financiera', 'Banco de prueba · Cuenta operativa'));

        $this->actingAs($administrator)
            ->patch(route('expenses.incomes.update', $original), [
                ...$payload,
                'concepto' => 'Servicio de instalación corregido',
                'monto' => '850.00',
            ])
            ->assertRedirect(route('expenses.index'));

        $replacement = Income::query()->where('estado', 'confirmado')->firstOrFail();
        $this->assertDatabaseHas('ingresos', [
            'id' => $original->id,
            'estado' => 'anulado',
            'monto' => 1200,
        ]);
        $this->assertEquals(850, $this->financialBalance($bankAccount));
        $this->assertEntryBalanced($replacement->asiento_contable_id);

        $this->actingAs($administrator)
            ->delete(route('expenses.incomes.destroy', $replacement))
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseHas('ingresos', [
            'id' => $replacement->id,
            'estado' => 'anulado',
        ]);
        $this->assertEquals(0, $this->financialBalance($bankAccount));
        $this->assertDatabaseHas('transacciones_financieras', [
            'origen_tipo' => 'manual_income',
            'origen_id' => $replacement->id,
            'estado' => 'anulado',
        ]);
        $this->assertSame(4, DB::table('asientos_contables')->count());
    }

    public function test_deleting_a_posted_expense_reverses_the_ledger_and_keeps_the_record(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $cash = $this->createFinancialAccount('Caja operativa', 'caja');
        $this->fundFinancialAccount($administrator, $cash, 275);
        $expenseAccount = AccountingAccount::query()->where('codigo', '5201')->firstOrFail();

        $this->actingAs($administrator)->post(route('expenses.store'), [
            'fecha_gasto' => today()->toDateString(),
            'cuenta_financiera_id' => $cash->id,
            'cuenta_gasto_id' => $expenseAccount->id,
            'categoria' => 'Servicios',
            'concepto' => 'Conexión de prueba',
            'monto' => '275.00',
        ])->assertRedirect(route('expenses.index'));

        $expense = Expense::query()->firstOrFail();
        $this->assertEquals(0, $this->financialBalance($cash));

        $this->actingAs($administrator)
            ->delete(route('expenses.destroy', $expense))
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseHas('gastos', [
            'id' => $expense->id,
            'estado' => 'anulado',
        ]);
        $this->assertEquals(275, $this->financialBalance($cash));
        $this->assertDatabaseHas('transacciones_financieras', [
            'origen_tipo' => 'expense',
            'origen_id' => $expense->id,
            'estado' => 'anulado',
        ]);
        $this->assertSame(3, DB::table('asientos_contables')->count());
    }

    public function test_split_expense_posts_each_part_to_its_own_cash_or_bank_account(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $bank = $this->createFinancialAccount('Cuenta bancaria', 'ahorro', 'Banco de prueba');
        $cash = $this->createFinancialAccount('Caja chica', 'caja');
        $this->fundFinancialAccount($administrator, $bank, 750);
        $this->fundFinancialAccount($administrator, $cash, 400);
        $expenseAccount = AccountingAccount::query()->where('codigo', '5201')->firstOrFail();

        $this->actingAs($administrator)->post(route('expenses.store'), [
            'fecha_gasto' => today()->toDateString(),
            'cuenta_financiera_id' => $bank->id,
            'cuenta_financiera_secundaria_id' => $cash->id,
            'monto_principal' => '600.00',
            'monto_secundario' => '400.00',
            'cuenta_gasto_id' => $expenseAccount->id,
            'categoria' => 'Servicios',
            'concepto' => 'Compra dividida',
            'monto' => '1000.00',
        ])->assertRedirect(route('expenses.index'));

        $expense = Expense::query()->firstOrFail();
        $transactions = DB::table('transacciones_financieras')
            ->where('origen_tipo', 'expense')
            ->where('origen_id', $expense->id)
            ->orderBy('monto')
            ->get();

        $this->assertCount(2, $transactions);
        $this->assertEquals(400, $transactions[0]->monto);
        $this->assertEquals(600, $transactions[1]->monto);
        $this->assertEquals(150, $this->financialBalance($bank));
        $this->assertEquals(0, $this->financialBalance($cash));
        $this->assertEntryBalanced($expense->asiento_contable_id);

        $this->actingAs($administrator)
            ->patch(route('expenses.update', $expense), [
                'fecha_gasto' => today()->toDateString(),
                'cuenta_financiera_id' => $bank->id,
                'cuenta_financiera_secundaria_id' => $cash->id,
                'monto_principal' => '750.00',
                'monto_secundario' => '250.00',
                'cuenta_gasto_id' => $expenseAccount->id,
                'categoria' => 'Servicios',
                'concepto' => 'Compra dividida corregida',
                'monto' => '1000.00',
            ])
            ->assertRedirect(route('expenses.index'));

        $replacement = Expense::query()->where('estado', 'confirmado')->firstOrFail();
        $this->assertEquals(0, $this->financialBalance($bank));
        $this->assertEquals(150, $this->financialBalance($cash));
        $this->assertEntryBalanced($replacement->asiento_contable_id);

        $this->actingAs($administrator)
            ->delete(route('expenses.destroy', $replacement))
            ->assertRedirect(route('expenses.index'));

        $this->assertEquals(750, $this->financialBalance($bank));
        $this->assertEquals(400, $this->financialBalance($cash));
    }

    public function test_expense_requires_account_amounts_to_match_the_total(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $account = $this->createFinancialAccount('Cuenta principal', 'ahorro', 'Banco de prueba');
        $expenseAccount = AccountingAccount::query()->where('codigo', '5201')->firstOrFail();

        $this->actingAs($administrator)
            ->post(route('expenses.store'), [
                'fecha_gasto' => today()->toDateString(),
                'cuenta_financiera_id' => $account->id,
                'monto_principal' => '90.00',
                'cuenta_gasto_id' => $expenseAccount->id,
                'categoria' => 'Servicios',
                'concepto' => 'Monto no coincide',
                'monto' => '100.00',
            ])
            ->assertSessionHasErrors('monto_principal');

        $this->assertDatabaseCount('gastos', 0);
    }

    public function test_expenses_are_rejected_when_any_selected_account_lacks_funds(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $primary = $this->createFinancialAccount('Cuenta principal', 'ahorro', 'Banco principal');
        $secondary = $this->createFinancialAccount('Caja secundaria', 'caja');
        $this->fundFinancialAccount($administrator, $primary, 100);
        $expenseAccount = AccountingAccount::query()->where('codigo', '5201')->firstOrFail();

        $this->actingAs($administrator)
            ->post(route('expenses.store'), [
                'fecha_gasto' => today()->toDateString(),
                'cuenta_financiera_id' => $primary->id,
                'cuenta_financiera_secundaria_id' => $secondary->id,
                'monto_principal' => '80.00',
                'monto_secundario' => '20.00',
                'cuenta_gasto_id' => $expenseAccount->id,
                'categoria' => 'Servicios',
                'concepto' => 'Parte secundaria sin fondos',
                'monto' => '100.00',
            ])
            ->assertSessionHasErrors('monto_secundario');

        $this->actingAs($administrator)
            ->post(route('expenses.store'), [
                'fecha_gasto' => today()->toDateString(),
                'cuenta_financiera_id' => $primary->id,
                'monto_principal' => '101.00',
                'cuenta_gasto_id' => $expenseAccount->id,
                'categoria' => 'Servicios',
                'concepto' => 'Gasto superior al saldo',
                'monto' => '101.00',
            ])
            ->assertSessionHasErrors('monto_principal');

        $this->assertDatabaseCount('gastos', 0);
    }

    public function test_selected_bank_account_view_only_shows_its_own_financial_activity(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $selectedAccount = $this->createFinancialAccount('Cuenta seleccionada', 'ahorro', 'Banco de prueba');
        $otherAccount = $this->createFinancialAccount('Otra cuenta', 'ahorro', 'Otro banco');
        $this->fundFinancialAccount($administrator, $selectedAccount, 100);
        $this->fundFinancialAccount($administrator, $otherAccount, 500);
        $expenseAccount = AccountingAccount::query()->where('codigo', '5201')->firstOrFail();

        foreach ([[$selectedAccount, '100.00'], [$otherAccount, '500.00']] as [$account, $amount]) {
            $this->actingAs($administrator)->post(route('expenses.store'), [
                'fecha_gasto' => today()->toDateString(),
                'cuenta_financiera_id' => $account->id,
                'monto_principal' => $amount,
                'cuenta_gasto_id' => $expenseAccount->id,
                'categoria' => 'Servicios',
                'concepto' => "Gasto de {$account->nombre}",
                'monto' => $amount,
            ])->assertRedirect(route('expenses.index'));
        }

        $this->actingAs($administrator)
            ->post(route('expenses.categories.store'), [
                'nombre' => 'Ingreso de prueba',
                'tipo' => 'ingreso',
            ])
            ->assertRedirect(route('expenses.index'));
        $category = FinancialCategory::query()
            ->where('nombre', 'Ingreso de prueba')
            ->where('tipo', 'ingreso')
            ->firstOrFail();
        $this->actingAs($administrator)
            ->post(route('expenses.incomes.store'), [
                'fecha_ingreso' => today()->toDateString(),
                'cuenta_financiera_id' => $selectedAccount->id,
                'cuenta_ingreso_id' => AccountingAccount::query()->where('codigo', '4101')->firstOrFail()->id,
                'categoria_id' => $category->id,
                'concepto' => 'Ingreso de esta cuenta',
                'monto' => '75.00',
            ])
            ->assertRedirect(route('expenses.index'));

        $this->actingAs($administrator)
            ->get(route('accounting.index', [
                'account' => $selectedAccount->id,
                'section' => 'banks',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('accounting/index')
                ->has('financialAccounts', 1)
                ->where('financialAccounts.0.id', $selectedAccount->id)
                ->where('metrics.income', 75)
                ->where('metrics.expenses', 100)
                ->has('activityTransactions', 2)
                ->has('activityChart', 12)
                ->where('activityChart.11.month', today()->format('Y-m'))
                ->where('activityChart.11.income', '75.00')
                ->where('activityChart.11.expenses', '100.00')
                ->has('entries', 3));
    }

    public function test_invoice_and_payment_update_receivables_and_the_selected_financial_account(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $client = $this->createClient();
        $cash = $this->createFinancialAccount('Caja principal', 'caja');

        $this->actingAs($administrator)->post(route('invoices.store'), [
            'cliente_id' => $client->id,
            'fecha_factura' => '2026-12-11',
            'fecha_vencimiento' => '2026-12-25',
            'tipo_factura' => 'servicio',
            'forma_pago' => 'efectivo',
            'items' => [
                [
                    'concepto' => 'Servicio mensual',
                    'cantidad' => '1',
                    'precio_unitario' => '1000.00',
                    'descuento' => '0',
                    'itbis_porcentaje' => '18',
                ],
            ],
        ])->assertRedirect(route('invoices.index'));

        $invoice = ClientInvoice::query()->where('cliente_id', $client->id)->firstOrFail();

        $this->assertDatabaseHas('facturas_clientes', [
            'id' => $invoice->id,
            'subtotal' => 1000,
            'itbis' => 180,
            'total' => 1180,
            'estado' => 'pendiente',
        ]);
        $this->assertDatabaseHas('cuentas_por_cobrar', [
            'factura_id' => $invoice->id,
            'monto_original' => 1180,
            'monto_pendiente' => 1180,
            'estado' => 'pendiente',
        ]);
        $this->assertEntryBalanced($invoice->asiento_contable_id);

        $this->actingAs($administrator)->post(route('invoices.payments.store'), [
            'factura_id' => $invoice->id,
            'cuenta_financiera_id' => $cash->id,
            'fecha_pago' => '2026-12-11',
            'monto' => '1180.00',
            'descuento' => '0',
            'metodo_pago' => 'efectivo',
        ])->assertRedirect(route('invoices.index'));

        $this->assertDatabaseHas('facturas_clientes', [
            'id' => $invoice->id,
            'estado' => 'pagada',
        ]);
        $this->assertDatabaseHas('cuentas_por_cobrar', [
            'factura_id' => $invoice->id,
            'monto_pendiente' => 0,
            'estado' => 'pagada',
        ]);
        $this->assertDatabaseHas('transacciones_financieras', [
            'tipo' => 'ingreso',
            'cuenta_financiera_id' => $cash->id,
            'monto' => 1180,
        ]);
        $this->assertEquals(1180, $this->financialBalance($cash));

        $payment = DB::table('pagos_clientes')->where('factura_id', $invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertEntryBalanced($payment->asiento_contable_id);
    }

    public function test_stationery_sale_reduces_stock_and_posts_revenue_tax_and_cost_of_sales(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $cash = $this->createFinancialAccount('Caja papelería', 'caja');
        $product = StationeryProduct::query()->create([
            'codigo' => 'PAP-001',
            'nombre' => 'Resma carta',
            'costo' => 400,
            'precio' => 1000,
            'itbis_porcentaje' => 18,
            'stock' => 10,
            'activo' => true,
        ]);

        $this->actingAs($administrator)->post(route('stationery.sales.store'), [
            'fecha_venta' => '2026-12-11',
            'cuenta_financiera_id' => $cash->id,
            'descuento' => '200',
            'items' => [
                ['producto_id' => $product->id, 'cantidad' => '2'],
            ],
        ])->assertRedirect(route('stationery.index'));

        $this->assertDatabaseHas('productos_papeleria', [
            'id' => $product->id,
            'stock' => 8,
        ]);
        $this->assertDatabaseHas('ventas_papeleria', [
            'subtotal' => 2000,
            'descuento' => 200,
            'itbis' => 324,
            'total' => 2124,
            'costo_total' => 800,
        ]);
        $this->assertEquals(2124, $this->financialBalance($cash));
        $this->assertEquals(-800, $this->accountBalance('1103'));
        $this->assertEquals(800, $this->accountBalance('5101'));

        $sale = DB::table('ventas_papeleria')->where('numero_venta', 'like', 'VEN-%')->first();
        $this->assertNotNull($sale);
        $this->assertEntryBalanced($sale->asiento_contable_id);
    }

    public function test_financial_account_opening_balance_is_posted_to_the_ledger(): void
    {
        $administrator = $this->createUserWithRole('administrator');

        $this->actingAs($administrator)->post(route('accounting.financial-accounts.store'), [
            'nombre' => 'Banco apertura',
            'tipo' => 'ahorro',
            'moneda' => 'DOP',
            'institucion_bancaria' => 'Banco Nacional',
            'numero_cuenta' => '123456',
            'saldo_inicial' => '1000',
        ])->assertRedirect(route('accounting.index'));

        $account = FinancialAccount::query()->where('nombre', 'Banco apertura')->firstOrFail();

        $this->assertEquals(1000, $this->financialBalance($account));
        $this->assertEquals(-1000, $this->accountBalance('3101'));

        $entry = DB::table('asientos_contables')
            ->where('origen_tipo', 'financial_account')
            ->where('origen_id', $account->id)
            ->first();
        $this->assertNotNull($entry);
        $this->assertEntryBalanced($entry->id);
    }

    public function test_unused_financial_account_can_be_deleted_but_accounts_with_transactions_cannot(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $unused = $this->createFinancialAccount('Caja sin movimientos', 'caja');

        $this->actingAs($administrator)->post(route('accounting.financial-accounts.store'), [
            'nombre' => 'Banco con movimientos',
            'tipo' => 'ahorro',
            'moneda' => 'DOP',
            'institucion_bancaria' => 'Banco Nacional',
            'numero_cuenta' => '999',
            'saldo_inicial' => '100',
        ])->assertRedirect(route('accounting.index'));

        $used = FinancialAccount::query()->where('nombre', 'Banco con movimientos')->firstOrFail();

        $this->actingAs($administrator)
            ->delete(route('accounting.financial-accounts.destroy', $used))
            ->assertSessionHasErrors('account');

        $this->assertDatabaseHas('cuentas_financieras', ['id' => $used->id]);

        $this->actingAs($administrator)
            ->delete(route('accounting.financial-accounts.destroy', $unused))
            ->assertRedirect(route('accounting.index'));

        $this->assertDatabaseMissing('cuentas_financieras', ['id' => $unused->id]);
        $this->assertDatabaseMissing('cuentas_contables', ['id' => $unused->cuenta_contable_id]);
        $this->assertDatabaseHas('cuentas_financieras', ['id' => $used->id]);
    }

    public function test_financial_account_can_be_edited_when_it_has_no_operational_transactions(): void
    {
        $administrator = $this->createUserWithRole('administrator');

        $this->actingAs($administrator)->post(route('accounting.financial-accounts.store'), [
            'nombre' => 'Cuenta original',
            'tipo' => 'ahorro',
            'moneda' => 'DOP',
            'institucion_bancaria' => 'Banco Nacional',
            'numero_cuenta' => '123',
            'saldo_inicial' => '100',
        ])->assertRedirect(route('accounting.index'));

        $account = FinancialAccount::query()->where('nombre', 'Cuenta original')->firstOrFail();

        $this->actingAs($administrator)
            ->patch(route('accounting.financial-accounts.update', $account), [
                'nombre' => 'Cuenta corregida',
                'tipo' => 'digital',
                'moneda' => 'USD',
                'institucion_bancaria' => 'Banco Popular',
                'numero_cuenta' => '456',
                'saldo_inicial' => '250',
            ])
            ->assertRedirect(route('accounting.index', ['account' => $account->id]));

        $this->assertDatabaseHas('cuentas_financieras', [
            'id' => $account->id,
            'nombre' => 'Cuenta corregida',
            'tipo' => 'digital',
            'moneda' => 'USD',
            'numero_cuenta' => '456',
            'saldo_inicial' => 250,
        ]);
        $this->assertDatabaseHas('cuentas_contables', [
            'id' => $account->cuenta_contable_id,
            'nombre' => 'Cuenta corregida',
        ]);
        $this->assertEquals(250, $this->financialBalance($account->refresh()));
        $this->assertEquals(-250, $this->accountBalance('3101'));
    }

    public function test_financial_account_name_can_be_edited_without_changing_its_accounting_code(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $account = $this->createFinancialAccount('Cuenta original', 'ahorro', 'Banco Nacional');
        $originalCode = $account->accountingAccount()->value('codigo');

        $this->actingAs($administrator)
            ->patch(route('accounting.financial-accounts.update', $account), [
                'nombre' => 'Cuenta renombrada',
                'tipo' => 'ahorro',
                'moneda' => 'DOP',
                'institucion_bancaria' => 'Banco Nacional',
                'numero_cuenta' => '123',
                'saldo_inicial' => '750',
            ])
            ->assertRedirect(route('accounting.index', ['account' => $account->id]));

        $this->assertDatabaseHas('cuentas_financieras', [
            'id' => $account->id,
            'nombre' => 'Cuenta renombrada',
        ]);
        $this->assertDatabaseHas('cuentas_contables', [
            'id' => $account->cuenta_contable_id,
            'nombre' => 'Cuenta renombrada',
            'codigo' => $originalCode,
        ]);
    }

    public function test_opening_balance_cannot_be_changed_after_an_operational_transaction(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $account = $this->createFinancialAccount('Cuenta operativa', 'ahorro', 'Banco Nacional');
        $this->fundFinancialAccount($administrator, $account, 50);

        $this->actingAs($administrator)->post(route('expenses.store'), [
            'fecha_gasto' => '2026-12-11',
            'cuenta_financiera_id' => $account->id,
            'cuenta_gasto_id' => AccountingAccount::query()->where('codigo', '5201')->firstOrFail()->id,
            'categoria' => 'Servicios',
            'concepto' => 'Gasto de prueba',
            'monto' => '50',
        ])->assertRedirect(route('expenses.index'));

        $this->actingAs($administrator)
            ->patch(route('accounting.financial-accounts.update', $account), [
                'nombre' => 'Cuenta operativa',
                'tipo' => 'ahorro',
                'moneda' => 'DOP',
                'institucion_bancaria' => 'Banco Nacional',
                'numero_cuenta' => '789',
                'saldo_inicial' => '500',
            ])
            ->assertSessionHasErrors('saldo_inicial');

        $this->assertDatabaseHas('cuentas_financieras', [
            'id' => $account->id,
            'saldo_inicial' => 50,
            'numero_cuenta' => null,
        ]);
    }

    public function test_bank_accounts_are_shared_in_alphabetical_order_for_the_sidebar(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $this->createFinancialAccount('Zeta Banco', 'banco', 'Banco Z');
        $this->createFinancialAccount('Alpha Banco', 'banco', 'Banco A');
        $this->createFinancialAccount('Caja Alpha', 'caja');

        $this->actingAs($administrator)
            ->get(route('accounting.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('accounting/index')
                ->has('bankGroups', 2)
                ->where('bankGroups.0.nombre', 'Banco A')
                ->where('bankGroups.1.nombre', 'Banco Z'));
    }

    public function test_selected_bank_account_is_shared_for_sidebar_active_state(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $account = $this->createFinancialAccount('Cuenta activa', 'ahorro', 'Banco Nacional');

        $this->actingAs($administrator)
            ->get(route('accounting.index', [
                'account' => $account->id,
                'section' => 'banks',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('accounting/index')
                ->where('activeBankId', $account->institucion_bancaria_id)
                ->where('activeBankAccountId', $account->id));
    }

    public function test_expense_reduces_the_selected_account_and_posts_to_the_expense_account(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $bank = $this->createFinancialAccount('Banco operativo', 'ahorro', 'Banco Nacional');
        $this->fundFinancialAccount($administrator, $bank, 500);

        $this->actingAs($administrator)->post(route('expenses.store'), [
            'fecha_gasto' => '2026-12-11',
            'cuenta_financiera_id' => $bank->id,
            'cuenta_gasto_id' => AccountingAccount::query()->where('codigo', '5201')->firstOrFail()->id,
            'categoria' => 'Servicios',
            'concepto' => 'Internet empresarial',
            'monto' => '500.00',
            'proveedor' => 'Proveedor de Internet',
        ])->assertRedirect(route('expenses.index'));

        $this->assertDatabaseHas('gastos', [
            'categoria' => 'Servicios',
            'concepto' => 'Internet empresarial',
            'monto' => 500,
            'cuenta_financiera_id' => $bank->id,
        ]);
        $this->assertEquals(0, $this->financialBalance($bank));
        $this->assertEquals(500, $this->accountBalance('5201'));

        $expense = DB::table('gastos')->where('concepto', 'Internet empresarial')->first();
        $this->assertNotNull($expense);
        $this->assertEntryBalanced($expense->asiento_contable_id);
    }

    public function test_users_without_management_permissions_cannot_create_financial_records(): void
    {
        $reader = $this->createUserWithRole('read-only');

        $this->actingAs($reader)
            ->post(route('invoices.store'), [])
            ->assertForbidden();

        $this->actingAs($reader)
            ->post(route('stationery.sales.store'), [])
            ->assertForbidden();

        $this->actingAs($reader)
            ->post(route('expenses.store'), [])
            ->assertForbidden();
    }

    public function test_credit_card_expense_increases_credit_used_without_increasing_cash_or_income(): void
    {
        $administrator = $this->createUserWithRole('administrator');

        $this->actingAs($administrator)->post(route('accounting.financial-accounts.store'), [
            'nombre' => 'Visa Empresarial',
            'tipo' => 'tarjeta',
            'moneda' => 'DOP',
            'institucion_bancaria' => 'Banco Nacional',
            'numero_cuenta' => '**** 1234',
            'saldo_inicial' => '750',
            'limite_credito' => '1000',
            'fecha_cierre' => '2026-12-20',
            'fecha_pago' => '2026-12-30',
        ])->assertRedirect(route('accounting.index'));

        $card = FinancialAccount::query()->where('nombre', 'Visa Empresarial')->firstOrFail();

        $this->actingAs($administrator)->post(route('expenses.store'), [
            'fecha_gasto' => '2026-12-11',
            'cuenta_financiera_id' => $card->id,
            'cuenta_gasto_id' => AccountingAccount::query()->where('codigo', '5201')->firstOrFail()->id,
            'categoria' => 'Combustible',
            'concepto' => 'Combustible empresarial',
            'monto' => '250.00',
        ])->assertRedirect(route('expenses.index'));

        $this->assertEquals(500, $this->financialBalance($card));
        $this->assertEquals(-500, $this->accountBalance($card->cuenta_contable_id, 'id'));
        $this->assertEquals(500, (float) $card->limite_credito - $this->financialBalance($card));
        $this->assertDatabaseHas('transacciones_financieras', [
            'tipo' => 'gasto',
            'cuenta_financiera_id' => $card->id,
            'monto' => 250,
        ]);

        $expense = DB::table('gastos')->where('concepto', 'Combustible empresarial')->first();
        $this->assertNotNull($expense);
        $this->assertEntryBalanced($expense->asiento_contable_id);
    }

    public function test_account_type_can_be_changed_only_when_it_has_no_operational_transactions(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $account = $this->createFinancialAccount('Cuenta por clasificar', 'caja');

        $this->actingAs($administrator)
            ->patch(route('accounting.financial-accounts.update', $account), [
                'nombre' => 'Tarjeta por clasificar',
                'tipo' => 'tarjeta',
                'moneda' => 'DOP',
                'institucion_bancaria' => 'Banco Nacional',
                'numero_cuenta' => '**** 9999',
                'saldo_inicial' => '4900',
                'limite_credito' => '5000',
                'fecha_cierre' => '2026-12-20',
                'fecha_pago' => '2026-12-30',
            ])
            ->assertRedirect(route('accounting.index', ['account' => $account->id]));

        $this->assertDatabaseHas('cuentas_financieras', [
            'id' => $account->id,
            'nombre' => 'Tarjeta por clasificar',
            'tipo' => 'tarjeta',
            'limite_credito' => 5000,
        ]);
        $this->assertDatabaseHas('cuentas_contables', [
            'id' => $account->cuenta_contable_id,
            'tipo' => 'pasivo',
            'naturaleza' => 'credito',
        ]);

        $this->actingAs($administrator)->post(route('expenses.store'), [
            'fecha_gasto' => '2026-12-11',
            'cuenta_financiera_id' => $account->id,
            'cuenta_gasto_id' => AccountingAccount::query()->where('codigo', '5201')->firstOrFail()->id,
            'categoria' => 'Servicios',
            'concepto' => 'Primer movimiento',
            'monto' => '100',
        ])->assertRedirect(route('expenses.index'));

        $this->actingAs($administrator)
            ->patch(route('accounting.financial-accounts.update', $account), [
                'nombre' => 'Tarjeta por clasificar',
                'tipo' => 'digital',
                'moneda' => 'DOP',
                'institucion_bancaria' => 'Banco Nacional',
                'numero_cuenta' => '**** 9999',
                'saldo_inicial' => '0',
            ])
            ->assertSessionHasErrors('tipo');
    }

    private function createUserWithRole(string $slug): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());

        return $user;
    }

    private function createClient(): Client
    {
        return Client::query()->create([
            'codigo_cliente' => 'CLI-'.fake()->unique()->numerify('######'),
            'nombre' => 'Cliente',
            'apellidos' => 'Prueba',
            'estado' => 'activo',
        ]);
    }

    private function createInvoiceReceivable(
        Client $client,
        ?string $dueDate,
        int $total,
        int $pending,
    ): ClientInvoice {
        $invoice = ClientInvoice::query()->create([
            'numero_factura' => 'FAC-'.fake()->unique()->numerify('##########'),
            'cliente_id' => $client->id,
            'tipo_factura' => 'servicio',
            'fecha_factura' => today()->subDays(20)->toDateString(),
            'fecha_vencimiento' => $dueDate,
            'subtotal' => $total,
            'descuento' => 0,
            'itbis' => 0,
            'total' => $total,
            'estado' => $pending > 0 ? 'pendiente' : 'pagada',
        ]);

        DB::table('cuentas_por_cobrar')->insert([
            'id' => (string) Str::uuid(),
            'factura_id' => $invoice->id,
            'cliente_id' => $client->id,
            'numero_documento' => $invoice->numero_factura,
            'fecha_emision' => today()->subDays(20)->toDateString(),
            'fecha_vencimiento' => $dueDate,
            'monto_original' => $total,
            'monto_pendiente' => $pending,
            'moneda' => 'DOP',
            'estado' => $pending > 0 ? 'pendiente' : 'pagada',
            'dias_vencido' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $invoice;
    }

    private function createFinancialAccount(string $name, string $type, ?string $bank = null): FinancialAccount
    {
        $type = $type === 'banco' ? 'ahorro' : $type;
        $institution = $bank !== null
            ? BankInstitution::query()->firstOrCreate(['nombre' => $bank], ['activa' => true])
            : null;
        $parentCode = match ($type) {
            'tarjeta' => '2102',
            'caja' => '1101',
            default => '1102',
        };
        $parent = AccountingAccount::query()->where('codigo', $parentCode)->firstOrFail();
        $account = AccountingAccount::query()->create([
            'codigo' => $parentCode.'-TEST-'.fake()->unique()->numerify('###'),
            'nombre' => $name,
            'tipo' => $type === 'tarjeta' ? 'pasivo' : 'activo',
            'naturaleza' => $type === 'tarjeta' ? 'credito' : 'debito',
            'cuenta_padre_id' => $parent->id,
            'activa' => true,
        ]);

        return FinancialAccount::query()->create([
            'nombre' => $name,
            'tipo' => $type,
            'moneda' => 'DOP',
            'banco' => $bank,
            'institucion_bancaria_id' => $institution?->id,
            'saldo_inicial' => 0,
            'cuenta_contable_id' => $account->id,
            'activa' => true,
        ]);
    }

    private function fundFinancialAccount(User $user, FinancialAccount $account, float $amount): void
    {
        $account->update(['saldo_inicial' => $amount]);
        $account->refresh();
        app(AccountingService::class)->recordOpeningBalance($user, $account);
    }

    private function assertEntryBalanced(string $entryId): void
    {
        $totals = DB::table('movimientos_contables')
            ->where('asiento_id', $entryId)
            ->selectRaw('COALESCE(SUM(debe), 0) as debe, COALESCE(SUM(haber), 0) as haber')
            ->first();

        $this->assertNotNull($totals);
        $this->assertEqualsWithDelta((float) $totals->debe, (float) $totals->haber, 0.009);
    }

    private function financialBalance(FinancialAccount $account): float
    {
        $balance = $this->accountBalance($account->cuenta_contable_id, 'id');

        return $account->tipo === 'tarjeta' ? -$balance : $balance;
    }

    private function accountBalance(string $account, string $column = 'codigo'): float
    {
        $accountId = DB::table('cuentas_contables')->where($column, $account)->value('id');

        return (float) DB::table('movimientos_contables')
            ->where('cuenta_id', $accountId)
            ->selectRaw('COALESCE(SUM(debe), 0) - COALESCE(SUM(haber), 0) as saldo')
            ->value('saldo');
    }
}
