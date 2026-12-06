<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El nombre de la marca es "Mil Cumbres" (sin "Valle"). Se corrige el valor guardado en la
 * configuración del sitio, que es el que se muestra en el encabezado, el panel y el pie.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('configuracion_sitio')) {
            DB::table('configuracion_sitio')->update(['nombre' => 'Mil Cumbres']);
        }
    }

    public function down(): void
    {
        // No se revierte: el nombre correcto es "Mil Cumbres".
    }
};
