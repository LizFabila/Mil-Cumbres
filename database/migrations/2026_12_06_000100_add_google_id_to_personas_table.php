<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Iniciar sesión con Google.
 * google_id guarda el identificador que Google da a cada cuenta (el "sub").
 * Con él se reconoce a la persona aunque cambie su nombre en Google.
 * No se guarda la contraseña de Google, ni la foto, ni el token de acceso.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personas') || Schema::hasColumn('personas', 'google_id')) {
            return;
        }

        Schema::table('personas', function (Blueprint $table) {
            $table->string('google_id', 64)->nullable()->unique()->after('email');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('personas', 'google_id')) {
            Schema::table('personas', function (Blueprint $table) {
                $table->dropUnique(['google_id']);
                $table->dropColumn('google_id');
            });
        }
    }
};
