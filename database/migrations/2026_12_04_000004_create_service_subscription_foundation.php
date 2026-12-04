<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre', 255)->unique();
            $table->text('descripcion')->nullable();
            $table->string('icono', 100)->nullable();
            $table->string('color', 50)->nullable();
            $table->boolean('activo')->default(true);
            $table->integer('orden')->default(0);
            $table->timestampsTz();

            $table->index('activo');
        });

        Schema::create('servicios', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre', 200);
            $table->text('descripcion')->nullable();
            $table->text('descripcion_corta')->nullable();
            $table->foreignUuid('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->string('tipo', 50);
            $table->boolean('es_recurrente')->default(false);
            $table->boolean('requiere_plan')->default(false);
            $table->decimal('precio_base', 10, 2)->nullable();
            $table->string('moneda', 3)->default('DOP');
            $table->string('unidad_tiempo', 50)->nullable();
            $table->text('imagen')->nullable();
            $table->jsonb('caracteristicas')->nullable();
            $table->boolean('activo')->default(true);
            $table->boolean('destacado')->default(false);
            $table->integer('orden')->default(0);
            $table->timestampsTz();

            $table->index('categoria_id');
            $table->index('tipo');
            $table->index('activo');
            $table->index('destacado');
        });

        Schema::create('planes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->foreignUuid('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->decimal('precio', 10, 2);
            $table->string('moneda', 3)->default('DOP');
            $table->integer('subida_kbps');
            $table->integer('bajada_mbps');
            $table->jsonb('detalles')->nullable();
            $table->boolean('activo')->default(true);
            $table->integer('orden')->default(0);
            $table->timestampsTz();

            $table->index('categoria_id');
            $table->index('activo');
        });

        Schema::create('suscripciones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignUuid('servicio_id')->nullable()->constrained('servicios')->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('planes')->nullOnDelete();
            $table->string('numero_contrato', 50)->unique();
            $table->date('fecha_inicio');
            $table->date('fecha_vencimiento')->nullable();
            $table->date('fecha_instalacion')->nullable();
            $table->string('estado', 20)->default('activo');
            $table->decimal('precio_mensual', 10, 2);
            $table->decimal('descuento_aplicado', 5, 2)->default(0);
            $table->date('fecha_proximo_pago')->nullable();
            $table->integer('dia_facturacion')->default(1);
            $table->text('notas_instalacion')->nullable();
            $table->text('notas_servicio')->nullable();
            $table->string('mikrotik_router_id', 30)->nullable();
            $table->string('tipo_conexion', 20)->nullable();
            $table->string('mikrotik_identificador', 150)->nullable();
            $table->string('mikrotik_queue', 150)->nullable();
            $table->string('mikrotik_estado', 30)->nullable();
            $table->timestampTz('mikrotik_ultima_sincronizacion')->nullable();
            $table->text('motivo_corte')->nullable();
            $table->jsonb('velocidad_temporal')->nullable();
            $table->timestampsTz();

            $table->index('cliente_id');
            $table->index('servicio_id');
            $table->index('estado');
            $table->index('fecha_inicio');
            $table->index('fecha_proximo_pago');
        });

        Schema::create('contratos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero_contrato', 30)->unique();
            $table->foreignUuid('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignUuid('servicio_id')->constrained('servicios')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->string('estado', 20)->default('activo');
            $table->decimal('precio_mensual', 10, 2);
            $table->text('direccion_instalacion')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestampsTz();

            $table->index('cliente_id');
            $table->index('servicio_id');
            $table->index('estado');
            $table->index('fecha_inicio');
        });

        Schema::table('facturas_clientes', function (Blueprint $table) {
            $table->foreign('contrato_id')->references('id')->on('contratos')->nullOnDelete();
            $table->index('contrato_id');
        });
    }

    public function down(): void
    {
        Schema::table('facturas_clientes', function (Blueprint $table) {
            $table->dropForeign(['contrato_id']);
            $table->dropIndex(['contrato_id']);
        });

        Schema::dropIfExists('contratos');
        Schema::dropIfExists('suscripciones');
        Schema::dropIfExists('planes');
        Schema::dropIfExists('servicios');
        Schema::dropIfExists('categorias');
    }
};
