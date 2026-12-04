<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos_clientes', function (Blueprint $table) {
            $table->uuid('cuenta_bancaria_id')->nullable();
            $table->uuid('caja_id')->nullable();
            $table->uuid('recibido_por')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pagos_clientes', function (Blueprint $table) {
            $table->dropColumn(['cuenta_bancaria_id', 'caja_id', 'recibido_por']);
        });
    }
};
