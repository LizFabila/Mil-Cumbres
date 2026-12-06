<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Se quitan los precios por grupo: todas las experiencias cobran por persona
 * y los grupos que ya existían se dan de baja (borrado lógico). No se revierte.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('experiencias')->update(['tipo_precio' => 'persona']);
        DB::table('experiencia_grupos')->whereNull('deleted_at')->update(['deleted_at' => now()]);
    }

    public function down(): void
    {
        // No se revierte: los grupos dados de baja no se recuperan automáticamente.
    }
};
