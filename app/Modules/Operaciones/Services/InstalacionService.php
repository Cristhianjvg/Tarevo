<?php

namespace App\Modules\Operaciones\Services;

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;

class InstalacionService
{
    /** @return array<string, mixed> */
    public function getAll(): array
    {
        $instalaciones = Instalacion::with('responsable.personal')
            ->orderBy('nombre')
            ->paginate(15);

        $responsables = User::with('personal')->get()->sortBy('nombre')->values();

        return compact('instalaciones', 'responsables');
    }

    /** @param array<string, mixed> $datos */
    public function create(array $datos): Instalacion
    {
        return Instalacion::create($datos);
    }

    /** @param array<string, mixed> $datos */
    public function update(Instalacion $instalacion, array $datos): void
    {
        $instalacion->update($datos);
    }

    public function delete(Instalacion $instalacion): void
    {
        $instalacion->delete();
    }
}
