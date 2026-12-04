<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_por_cobrar', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('factura_id')->constrained('facturas_clientes')->restrictOnDelete();
            $table->foreignUuid('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->string('numero_documento', 30);
            $table->date('fecha_emision');
            $table->date('fecha_vencimiento')->nullable();
            $table->decimal('monto_original', 12, 2);
            $table->decimal('monto_pendiente', 12, 2);
            $table->string('moneda', 3)->default('DOP');
            $table->string('estado', 20)->default('pendiente');
            $table->integer('dias_vencido')->default(0);
            $table->text('observaciones')->nullable();
            $table->timestampsTz();

            $table->index('factura_id');
            $table->index('cliente_id');
            $table->index('estado');
            $table->index('fecha_vencimiento');
        });

        Schema::create('detalle_facturas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('factura_id')->constrained('facturas_clientes')->cascadeOnDelete();
            $table->string('concepto', 255);
            $table->decimal('cantidad', 10, 3)->default(1);
            $table->decimal('precio_unitario', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('impuesto', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->uuid('servicio_id')->nullable();
            $table->unsignedBigInteger('producto_id')->nullable();
            $table->integer('orden')->default(0);
            $table->index('factura_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_facturas');
        Schema::dropIfExists('cuentas_por_cobrar');
    }
};
