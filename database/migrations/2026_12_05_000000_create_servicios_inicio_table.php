<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tarjetas de «Servicios» del inicio: una fila por servicio. Se edita la imagen desde el panel. */
    public function up(): void
    {
        Schema::create('servicios_inicio', function (Blueprint $table) {
            $table->id('id_servicio_inicio');
            $table->string('clave', 40)->unique();
            $table->unsignedTinyInteger('orden')->default(0);
            $table->string('nombre', 80);
            $table->string('texto', 400);
            $table->string('detalle', 600);
            $table->string('imagen')->nullable();
            $table->timestamps();
        });

        $ahora = now();
        $orden = 1;

        foreach (config('servicios_inicio') as $clave => $servicio) {
            DB::table('servicios_inicio')->insert([
                'clave' => $clave,
                'orden' => $orden++,
                'nombre' => $servicio['nombre'],
                'texto' => $servicio['texto'],
                'detalle' => $servicio['detalle'],
                'imagen' => null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('servicios_inicio');
    }
};
