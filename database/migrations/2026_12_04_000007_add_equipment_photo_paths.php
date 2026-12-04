<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipos_clientes', function (Blueprint $table) {
            $table->string('foto_wifi_path')->nullable();
            $table->string('foto_cpe_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('equipos_clientes', function (Blueprint $table) {
            $table->dropColumn(['foto_wifi_path', 'foto_cpe_path']);
        });
    }
};
