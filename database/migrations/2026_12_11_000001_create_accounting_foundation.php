<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_contables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 150);
            $table->string('tipo', 20);
            $table->string('naturaleza', 10);
            $table->uuid('cuenta_padre_id')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestampsTz();

            $table->index(['tipo', 'activa']);
        });

        Schema::table('cuentas_contables', function (Blueprint $table) {
            $table->foreign('cuenta_padre_id')->references('id')->on('cuentas_contables')->nullOnDelete();
        });

        Schema::create('cuentas_financieras', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre', 150);
            $table->string('tipo', 10);
            $table->string('moneda', 3)->default('DOP');
            $table->string('banco', 150)->nullable();
            $table->string('numero_cuenta', 50)->nullable();
            $table->decimal('saldo_inicial', 14, 2)->default(0);
            $table->foreignUuid('cuenta_contable_id')->constrained('cuentas_contables')->restrictOnDelete();
            $table->boolean('activa')->default(true);
            $table->timestampsTz();

            $table->index(['tipo', 'activa']);
        });

        Schema::create('asientos_contables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero', 30)->unique();
            $table->date('fecha');
            $table->string('concepto', 255);
            $table->string('origen_tipo', 50);
            $table->uuid('origen_id')->nullable();
            $table->string('estado', 20)->default('confirmado');
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['fecha', 'estado']);
            $table->index(['origen_tipo', 'origen_id']);
        });

        Schema::create('movimientos_contables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('asiento_id')->constrained('asientos_contables')->cascadeOnDelete();
            $table->foreignUuid('cuenta_id')->constrained('cuentas_contables')->restrictOnDelete();
            $table->string('descripcion', 255);
            $table->decimal('debe', 14, 2)->default(0);
            $table->decimal('haber', 14, 2)->default(0);
            $table->timestampsTz();

            $table->index(['asiento_id', 'cuenta_id']);
        });

        Schema::create('transacciones_financieras', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero', 30)->unique();
            $table->string('tipo', 20);
            $table->date('fecha');
            $table->decimal('monto', 14, 2);
            $table->string('moneda', 3)->default('DOP');
            $table->foreignUuid('cuenta_financiera_id')->constrained('cuentas_financieras')->restrictOnDelete();
            $table->foreignUuid('cuenta_contraparte_id')->nullable()->constrained('cuentas_financieras')->restrictOnDelete();
            $table->string('concepto', 255);
            $table->string('origen_tipo', 50);
            $table->uuid('origen_id')->nullable();
            $table->foreignUuid('asiento_contable_id')->nullable()->constrained('asientos_contables')->restrictOnDelete();
            $table->string('estado', 20)->default('confirmado');
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['fecha', 'tipo', 'estado']);
            $table->index(['origen_tipo', 'origen_id']);
        });

        Schema::create('productos_papeleria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->decimal('costo', 14, 2)->default(0);
            $table->decimal('precio', 14, 2);
            $table->decimal('itbis_porcentaje', 5, 2)->default(18);
            $table->decimal('stock', 12, 3)->default(0);
            $table->boolean('activo')->default(true);
            $table->timestampsTz();

            $table->index(['activo', 'nombre']);
        });

        Schema::create('ventas_papeleria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero_venta', 30)->unique();
            $table->date('fecha_venta');
            $table->foreignUuid('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignUuid('cuenta_financiera_id')->constrained('cuentas_financieras')->restrictOnDelete();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('descuento', 14, 2)->default(0);
            $table->decimal('itbis', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->decimal('costo_total', 14, 2)->default(0);
            $table->string('estado', 20)->default('confirmada');
            $table->text('observaciones')->nullable();
            $table->foreignUuid('asiento_contable_id')->nullable()->constrained('asientos_contables')->restrictOnDelete();
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['fecha_venta', 'estado']);
        });

        Schema::create('detalle_ventas_papeleria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('venta_id')->constrained('ventas_papeleria')->cascadeOnDelete();
            $table->foreignUuid('producto_id')->constrained('productos_papeleria')->restrictOnDelete();
            $table->decimal('cantidad', 12, 3);
            $table->decimal('precio_unitario', 14, 2);
            $table->decimal('costo_unitario', 14, 2);
            $table->decimal('subtotal', 14, 2);
            $table->decimal('itbis', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->timestampsTz();

            $table->index('venta_id');
        });

        Schema::create('gastos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero_gasto', 30)->unique();
            $table->date('fecha_gasto');
            $table->foreignUuid('cuenta_financiera_id')->constrained('cuentas_financieras')->restrictOnDelete();
            $table->foreignUuid('cuenta_gasto_id')->constrained('cuentas_contables')->restrictOnDelete();
            $table->string('categoria', 100);
            $table->string('concepto', 255);
            $table->decimal('monto', 14, 2);
            $table->string('proveedor', 150)->nullable();
            $table->string('comprobante', 255)->nullable();
            $table->string('estado', 20)->default('confirmado');
            $table->text('observaciones')->nullable();
            $table->foreignUuid('asiento_contable_id')->nullable()->constrained('asientos_contables')->restrictOnDelete();
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['fecha_gasto', 'estado']);
            $table->index('categoria');
        });

        Schema::table('facturas_clientes', function (Blueprint $table) {
            $table->uuid('asiento_contable_id')->nullable();
        });

        Schema::table('pagos_clientes', function (Blueprint $table) {
            $table->uuid('asiento_contable_id')->nullable();
        });

        $this->seedAccounts();
    }

    public function down(): void
    {
        Schema::table('pagos_clientes', function (Blueprint $table) {
            $table->dropColumn('asiento_contable_id');
        });

        Schema::table('facturas_clientes', function (Blueprint $table) {
            $table->dropColumn('asiento_contable_id');
        });

        Schema::dropIfExists('gastos');
        Schema::dropIfExists('detalle_ventas_papeleria');
        Schema::dropIfExists('ventas_papeleria');
        Schema::dropIfExists('productos_papeleria');
        Schema::dropIfExists('transacciones_financieras');
        Schema::dropIfExists('movimientos_contables');
        Schema::dropIfExists('asientos_contables');
        Schema::dropIfExists('cuentas_financieras');
        Schema::dropIfExists('cuentas_contables');
    }

    private function seedAccounts(): void
    {
        $accounts = [
            ['1101', 'Caja General', 'activo', 'debito'],
            ['1102', 'Bancos', 'activo', 'debito'],
            ['1103', 'Inventario de Papelería', 'activo', 'debito'],
            ['1301', 'Cuentas por Cobrar', 'activo', 'debito'],
            ['2101', 'Cuentas por Pagar', 'pasivo', 'credito'],
            ['2201', 'ITBIS por Pagar', 'pasivo', 'credito'],
            ['3101', 'Capital Inicial', 'patrimonio', 'credito'],
            ['4101', 'Ingresos por Servicios', 'ingreso', 'credito'],
            ['4102', 'Ingresos por Papelería', 'ingreso', 'credito'],
            ['5101', 'Costo de Ventas de Papelería', 'gasto', 'debito'],
            ['5201', 'Gastos Operativos', 'gasto', 'debito'],
        ];

        foreach ($accounts as [$code, $name, $type, $nature]) {
            DB::table('cuentas_contables')->insert([
                'id' => (string) Str::uuid(),
                'codigo' => $code,
                'nombre' => $name,
                'tipo' => $type,
                'naturaleza' => $nature,
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
