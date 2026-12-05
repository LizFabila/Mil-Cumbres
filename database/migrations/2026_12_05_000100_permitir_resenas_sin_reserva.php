<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Reseñas sin reservación: cualquier cuenta verificada puede reseñar una experiencia.
 * Esas filas quedan con id_asigna_exp NULL. Los UNIQUE permiten varios NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE calificaciones
            MODIFY id_asigna_exp INT UNSIGNED NULL
            COMMENT 'Relación lógica -> asigna_experiencia.id_asigna_exp. NULL = reseña sin reservación'
        ");
    }

    public function down(): void
    {
        // Falla si ya hay reseñas sin reservación: no se borran datos al revertir.
        DB::statement('ALTER TABLE calificaciones MODIFY id_asigna_exp INT UNSIGNED NOT NULL');
    }
};
