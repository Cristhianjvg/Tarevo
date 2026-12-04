<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['tareas', 'rutinas'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->string('prioridad', 10)->default('media'); // alta, media, baja
                $table->unsignedSmallInteger('duracion_minutos')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['tareas', 'rutinas'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropColumn(['prioridad', 'duracion_minutos']);
            });
        }
    }
};
