<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Posición de popularidad que pone el administrador (1 = la más popular).
 * Vacío = sin destacar; el catálogo las muestra después de las marcadas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('experiencias', function (Blueprint $table) {
            $table->unsignedSmallInteger('popularidad')->nullable()->after('temporada');
        });
    }

    public function down(): void
    {
        Schema::table('experiencias', function (Blueprint $table) {
            $table->dropColumn('popularidad');
        });
    }
};
