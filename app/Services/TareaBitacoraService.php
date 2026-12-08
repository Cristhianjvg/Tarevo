<?php

namespace App\Services;

use App\Models\Tarea;
use App\Models\TareaBitacora;
use App\Models\User;

class TareaBitacoraService
{
    /** @return array<string, mixed> */
    public function getAll(Tarea $tarea): array
    {
        $tarea->load(['instalacion', 'responsable']);

        return [
            'tarea' => $tarea,
            'bitacoras' => $tarea->bitacoras()
                ->with('usuario.personal:id,nombre')
                ->latest()
                ->latest('id')
                ->get(),
        ];
    }

    public function create(Tarea $tarea, User $usuario, string $nota): TareaBitacora
    {
        return $tarea->bitacoras()->create([
            'user_id' => $usuario->id,
            'nota' => $nota,
        ]);
    }
}
