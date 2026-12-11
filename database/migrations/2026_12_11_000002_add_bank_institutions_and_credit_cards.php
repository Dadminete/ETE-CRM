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
        Schema::create('instituciones_bancarias', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre', 150)->unique();
            $table->boolean('activa')->default(true);
            $table->timestampsTz();
        });

        Schema::table('cuentas_financieras', function (Blueprint $table) {
            $table->uuid('institucion_bancaria_id')->nullable();
            $table->decimal('limite_credito', 14, 2)->nullable();
            $table->date('fecha_cierre')->nullable();
            $table->date('fecha_pago')->nullable();
            $table->index(['institucion_bancaria_id', 'tipo']);
        });

        Schema::table('cuentas_financieras', function (Blueprint $table) {
            $table->foreign('institucion_bancaria_id')
                ->references('id')
                ->on('instituciones_bancarias')
                ->restrictOnDelete();
        });

        $institutions = DB::table('cuentas_financieras')
            ->whereNotNull('banco')
            ->where('banco', '<>', '')
            ->distinct()
            ->orderBy('banco')
            ->pluck('banco');

        foreach ($institutions as $name) {
            $institutionId = (string) Str::uuid();
            DB::table('instituciones_bancarias')->insert([
                'id' => $institutionId,
                'nombre' => $name,
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('cuentas_financieras')
                ->where('banco', $name)
                ->update(['institucion_bancaria_id' => $institutionId]);
        }

        DB::table('cuentas_financieras')
            ->where('tipo', 'banco')
            ->update(['tipo' => 'ahorro']);

        DB::table('cuentas_contables')->insert([
            'id' => (string) Str::uuid(),
            'codigo' => '2102',
            'nombre' => 'Tarjetas de Crédito',
            'tipo' => 'pasivo',
            'naturaleza' => 'credito',
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('cuentas_financieras')
            ->where('tipo', 'ahorro')
            ->update(['tipo' => 'banco']);

        DB::table('cuentas_contables')->where('codigo', '2102')->delete();

        Schema::table('cuentas_financieras', function (Blueprint $table) {
            $table->dropForeign(['institucion_bancaria_id']);
            $table->dropIndex(['institucion_bancaria_id', 'tipo']);
            $table->dropColumn([
                'institucion_bancaria_id',
                'limite_credito',
                'fecha_cierre',
                'fecha_pago',
            ]);
        });

        Schema::dropIfExists('instituciones_bancarias');
    }
};
