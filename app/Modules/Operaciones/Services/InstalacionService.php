<?php

namespace App\Modules\Operaciones\Services;

use App\Modules\Configuracion\PublicApi\UsuariosApi;
use App\Modules\Operaciones\Models\Instalacion;

class InstalacionService
{
    /** @return array<string, mixed> */
    public function getAll(): array
    {
        $instalaciones = Instalacion::query()
            ->orderBy('nombre')
            ->paginate(15);

        $usuarios = UsuariosApi::porIds($instalaciones->getCollection()->pluck('user_id')->unique()->values()->all());
        $instalaciones->getCollection()->each(fn ($instalacion) => $instalacion->setRelation('responsable', $usuarios[$instalacion->user_id] ?? null));
        $responsables = UsuariosApi::listado();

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
