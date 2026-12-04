<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipos_clientes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignUuid('suscripcion_id')->nullable()->constrained('suscripciones')->nullOnDelete();
            $table->string('tipo', 50);
            $table->string('marca', 100)->nullable();
            $table->string('modelo', 100)->nullable();
            $table->string('numero_serie', 100)->nullable();
            $table->string('mac_address', 17)->nullable();
            $table->date('fecha_instalacion')->nullable();
            $table->string('estado', 20)->default('activo');
            $table->text('notas')->nullable();
            $table->timestampsTz();

            $table->index('cliente_id');
            $table->index('suscripcion_id');
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipos_clientes');
    }
};
