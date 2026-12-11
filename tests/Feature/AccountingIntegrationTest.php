<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\BankInstitution;
use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\FinancialAccount;
use App\Models\Role;
use App\Models\StationeryProduct;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountingIntegrationTest extends TestCase
{
    use RefreshDatabase;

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
            'saldo_inicial' => 0,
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
        $this->assertEquals(-500, $this->financialBalance($bank));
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
