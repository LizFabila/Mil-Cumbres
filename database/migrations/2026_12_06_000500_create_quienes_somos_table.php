<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Texto de las tarjetas «¿Quiénes somos?» del inicio. Los títulos están fijos en la vista. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quienes_somos', function (Blueprint $table) {
            $table->id('id_quienes_somos');
            $table->string('clave', 20)->unique();
            $table->string('texto', 600);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quienes_somos');
    }
};
