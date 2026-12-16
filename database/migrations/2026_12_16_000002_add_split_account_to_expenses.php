<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->foreignUuid('cuenta_financiera_secundaria_id')
                ->nullable()
                ->constrained('cuentas_financieras')
                ->restrictOnDelete();
            $table->decimal('monto_secundario', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->dropForeign(['cuenta_financiera_secundaria_id']);
            $table->dropColumn([
                'cuenta_financiera_secundaria_id',
                'monto_secundario',
            ]);
        });
    }
};
