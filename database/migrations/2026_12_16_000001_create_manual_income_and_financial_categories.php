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
        Schema::create('categorias_financieras', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre', 100);
            $table->string('tipo', 10);
            $table->boolean('activa')->default(true);
            $table->foreignId('creada_por')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->unique(['tipo', 'nombre']);
            $table->index(['tipo', 'activa']);
        });

        $existingExpenseCategories = DB::table('gastos')
            ->whereNotNull('categoria')
            ->distinct()
            ->pluck('categoria');

        foreach ($existingExpenseCategories as $name) {
            DB::table('categorias_financieras')->insert([
                'id' => (string) Str::uuid(),
                'nombre' => $name,
                'tipo' => 'gasto',
                'activa' => true,
                'creada_por' => DB::table('gastos')->where('categoria', $name)->value('registrado_por'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::create('ingresos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero_ingreso', 30)->unique();
            $table->date('fecha_ingreso');
            $table->foreignUuid('cuenta_financiera_id')->constrained('cuentas_financieras')->restrictOnDelete();
            $table->foreignUuid('cuenta_ingreso_id')->constrained('cuentas_contables')->restrictOnDelete();
            $table->foreignUuid('categoria_id')->constrained('categorias_financieras')->restrictOnDelete();
            $table->string('concepto', 255);
            $table->decimal('monto', 14, 2);
            $table->string('cliente', 150)->nullable();
            $table->string('comprobante', 255)->nullable();
            $table->string('estado', 20)->default('confirmado');
            $table->text('observaciones')->nullable();
            $table->foreignUuid('asiento_contable_id')->nullable()->constrained('asientos_contables')->restrictOnDelete();
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['fecha_ingreso', 'estado']);
            $table->index('categoria_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingresos');
        Schema::dropIfExists('categorias_financieras');
    }
};
