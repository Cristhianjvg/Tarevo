<?php

namespace App\Modules\Operaciones\Http\Resources;

use App\Modules\Operaciones\Models\Tarea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tarea */
class TareaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'estado' => $this->estado,
            'prioridad' => $this->prioridad,
            'duracion_minutos' => $this->duracion_minutos,
            'programada_para' => $this->programada_para?->toIso8601String(),
            'realizada_en' => $this->realizada_en?->toIso8601String(),
            'instalacion' => ['id' => $this->instalacion->id, 'nombre' => $this->instalacion->nombre],
            'tipo_tarea' => ['id' => $this->tipoTarea->id, 'nombre' => $this->tipoTarea->nombre],
        ];
    }
}
