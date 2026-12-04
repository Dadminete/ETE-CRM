<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facturas_clientes', function (Blueprint $table) {
            $table->uuid('contrato_id')->nullable();
            $table->uuid('facturada_por')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('facturas_clientes', function (Blueprint $table) {
            $table->dropColumn(['contrato_id', 'facturada_por']);
        });
    }
};
