<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cada usuario pasa a ser una persona del personal, y las tareas y rutinas
 * se asignan a personas del personal en lugar de a usuarios.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('personal_id')->nullable()->after('id')->constrained('personal')->restrictOnDelete();
            $table->unique('personal_id');
        });

        DB::table('users')->orderBy('id')->each(function (object $usuario): void {
            $personalId = DB::table('personal')->insertGetId([
                'nombre' => $usuario->nombre,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('users')->where('id', $usuario->id)->update(['personal_id' => $personalId]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('personal_id')->nullable(false)->change();
            $table->dropColumn('nombre');
        });

        foreach (['tareas' => 'nullOnDelete', 'rutinas' => 'restrictOnDelete'] as $tabla => $alEliminar) {
            Schema::table($tabla, function (Blueprint $table) use ($alEliminar) {
                $table->foreignId('asignada_a_personal_id')->nullable()->after('asignada_a_user_id')
                    ->constrained('personal')->{$alEliminar}();
            });

            DB::table($tabla)->update([
                'asignada_a_personal_id' => DB::table('users')
                    ->select('personal_id')
                    ->whereColumn('users.id', "{$tabla}.asignada_a_user_id"),
            ]);

            Schema::table($tabla, function (Blueprint $table) {
                $table->dropConstrainedForeignId('asignada_a_user_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['tareas' => 'nullOnDelete', 'rutinas' => 'restrictOnDelete'] as $tabla => $alEliminar) {
            Schema::table($tabla, function (Blueprint $table) use ($alEliminar) {
                $table->foreignId('asignada_a_user_id')->nullable()->after('asignada_a_personal_id')
                    ->constrained('users')->{$alEliminar}();
            });

            DB::table($tabla)->update([
                'asignada_a_user_id' => DB::table('users')
                    ->select('id')
                    ->whereColumn('users.personal_id', "{$tabla}.asignada_a_personal_id"),
            ]);

            Schema::table($tabla, function (Blueprint $table) {
                $table->dropConstrainedForeignId('asignada_a_personal_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('nombre')->nullable()->after('id');
        });

        DB::table('users')->update([
            'nombre' => DB::table('personal')->select('nombre')->whereColumn('personal.id', 'users.personal_id'),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('nombre')->nullable(false)->change();
            $table->dropUnique(['personal_id']);
            $table->dropConstrainedForeignId('personal_id');
        });
    }
};
