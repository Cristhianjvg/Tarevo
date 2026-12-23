<?php

namespace App\Modules\Operaciones\Services;

use App\Modules\Operaciones\Models\TipoTarea;

class TipoTareaService
{
    /** @return array<string, mixed> */
    public function getAll(): array
    {
        $tiposTarea = TipoTarea::withCount('tareas')
            ->orderBy('nombre')
            ->paginate(15);

        return compact('tiposTarea');
    }

    /** @param array<string, mixed> $datos */
    public function create(array $datos): TipoTarea
    {
        return TipoTarea::create($datos);
    }

    /** @param array<string, mixed> $datos */
    public function update(TipoTarea $tipoTarea, array $datos): void
    {
        $tipoTarea->update($datos);
    }

    public function delete(TipoTarea $tipoTarea): void
    {
        $tipoTarea->delete();
    }
}
