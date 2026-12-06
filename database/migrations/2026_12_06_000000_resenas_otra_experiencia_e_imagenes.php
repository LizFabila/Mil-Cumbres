<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reseñas: se puede escribir el nombre de una experiencia que no está en el catálogo,
 * y cada reseña puede llevar hasta 15 fotos.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('
            ALTER TABLE calificaciones
            MODIFY id_experiencia INT UNSIGNED NULL,
            ADD COLUMN otra_experiencia VARCHAR(120) NULL AFTER id_experiencia
        ');

        Schema::create('calificacion_imagenes', function (Blueprint $table) {
            $table->increments('id_calificacion_imagen');
            $table->unsignedInteger('id_calificacion')->comment('Relación lógica -> calificaciones.id_calificacion');
            $table->string('ruta', 255);
            $table->timestamps();
            $table->softDeletes();
            $table->index('id_calificacion', 'idx_calif_imagenes_calificacion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificacion_imagenes');

        // Falla si ya hay reseñas de experiencias fuera del catálogo: no se borran datos al revertir.
        DB::statement('ALTER TABLE calificaciones DROP COLUMN otra_experiencia');
        DB::statement('ALTER TABLE calificaciones MODIFY id_experiencia INT UNSIGNED NOT NULL');
    }
};
