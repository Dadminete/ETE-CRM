<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('codigo_cliente', 20)->unique();
            $table->string('cedula', 20)->nullable()->unique();
            $table->string('nombre', 100);
            $table->string('apellidos', 100);
            $table->string('telefono', 20)->nullable();
            $table->string('telefono_secundario', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->text('direccion')->nullable();
            $table->string('sector_barrio', 100)->nullable();
            $table->string('ciudad', 50)->nullable();
            $table->string('provincia', 50)->nullable();
            $table->string('codigo_postal', 10)->nullable();
            $table->decimal('coordenadas_lat', 10, 8)->nullable();
            $table->decimal('coordenadas_lng', 11, 8)->nullable();
            $table->date('fecha_suscripcion')->nullable();
            $table->string('sexo', 1)->nullable();
            $table->text('foto_url')->nullable();
            $table->string('contacto', 100)->nullable();
            $table->string('contacto_emergencia', 100)->nullable();
            $table->string('telefono_emergencia', 20)->nullable();
            $table->text('referencia_direccion')->nullable();
            $table->string('tipo_cliente', 20)->default('residencial');
            $table->string('categoria_cliente', 30)->default('NUEVO');
            $table->string('estado', 20)->default('activo');
            $table->decimal('limite_crediticio', 10, 2)->default(0);
            $table->decimal('credito_disponible', 10, 2)->default(0);
            $table->unsignedInteger('dias_credito')->default(0);
            $table->decimal('descuento_porcentaje', 5, 2)->default(0);
            $table->text('notas')->nullable();
            $table->uuid('referido_por')->nullable();
            $table->timestampTz('fecha_ingreso')->useCurrent();
            $table->timestampsTz();

            $table->index('tipo_cliente');
            $table->index('estado');
            $table->index('fecha_ingreso');
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->foreign('referido_por')->references('id')->on('clientes')->nullOnDelete();
        });

        Schema::create('facturas_clientes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero_factura', 30)->unique();
            $table->foreignUuid('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->string('tipo_factura', 20)->default('servicio');
            $table->date('fecha_factura');
            $table->date('fecha_vencimiento')->nullable();
            $table->date('periodo_facturado_inicio')->nullable();
            $table->date('periodo_facturado_fin')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('itbis', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('estado', 20)->default('pendiente');
            $table->string('forma_pago', 20)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestampsTz();

            $table->index('estado');
            $table->index('fecha_factura');
        });

        Schema::create('pagos_clientes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('factura_id')->nullable()->constrained('facturas_clientes')->nullOnDelete();
            $table->foreignUuid('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->string('numero_pago', 30)->unique();
            $table->date('fecha_pago');
            $table->decimal('monto', 12, 2);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->string('moneda', 3)->default('DOP');
            $table->string('metodo_pago', 30);
            $table->string('numero_referencia', 50)->nullable();
            $table->string('estado', 20)->default('confirmado');
            $table->text('observaciones')->nullable();
            $table->timestampsTz();

            $table->index('estado');
            $table->index('fecha_pago');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_clientes');
        Schema::dropIfExists('facturas_clientes');
        Schema::dropIfExists('clientes');
    }
};
