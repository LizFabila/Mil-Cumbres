<?php

use App\Models\ContenidoInicio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contenido editable del inicio: galería, guías, equipo, clientes y aliados.
 * Copia el contenido que estaba fijo en la vista para que el inicio se vea igual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contenido_inicio', function (Blueprint $table) {
            $table->id('id_contenido_inicio');
            $table->string('seccion', 20)->index();
            $table->string('titulo', 120);
            $table->string('texto', 500)->nullable();
            $table->string('imagen')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        $ahora = now();

        foreach (ContenidoInicio::predeterminados() as $seccion => $filas) {
            foreach ($filas as $i => [$titulo, $texto, $imagen]) {
                DB::table('contenido_inicio')->insert([
                    'seccion' => $seccion,
                    'titulo' => $titulo,
                    'texto' => $texto,
                    'imagen' => $imagen,
                    'orden' => $i + 1,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contenido_inicio');
    }
};
