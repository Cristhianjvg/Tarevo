<?php

namespace App\Services;

use App\Models\Instalacion;
use App\Models\Personal;
use App\Models\Tarea;
use App\Models\TipoTarea;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class TareaService
{
    public function __construct(private TareaBitacoraService $bitacora) {}

    /** @return array<string, mixed> */
    public function getAll(?CarbonInterface $fecha): array
    {
        $consulta = Tarea::with(['responsable', 'instalacion', 'tipoTarea']);

        if ($fecha === null) {
            $consulta->whereNull('programada_para');
        } else {
            $inicio = $fecha->copy()->startOfDay();
            $consulta->where('programada_para', '>=', $inicio)
                ->where('programada_para', '<', $inicio->copy()->addDay());
        }

        $tareas = $consulta
            ->orderBy('programada_para')
            ->orderBy('titulo')
            ->orderBy('id')
            ->paginate(15)
            ->appends($fecha === null ? ['sin_fecha' => 1] : ['fecha' => $fecha->toDateString()]);

        return [
            'tareas' => $tareas,
            'fecha' => $fecha?->toDateString(),
            'instalaciones' => Instalacion::orderBy('nombre')->get(['id', 'nombre']),
            'tiposTarea' => TipoTarea::orderBy('nombre')->get(['id', 'nombre']),
            'responsables' => Personal::activo()->orderBy('nombre')->get(['id', 'nombre']),
        ];
    }

    /** @param array<string, mixed> $datos */
    public function create(array $datos, User $autor): Tarea
    {
        return DB::transaction(function () use ($datos, $autor): Tarea {
            $tarea = Tarea::create([
                ...$datos,
                'creada_por_user_id' => $autor->id,
            ]);

            $this->bitacora->registrarCambioDeEstado($tarea, $autor, null, 'pendiente');

            return $tarea;
        });
    }

    /** @param array<string, mixed> $datos */
    public function update(Tarea $tarea, array $datos, User $autor): void
    {
        DB::transaction(function () use ($tarea, $datos, $autor): void {
            $actual = Tarea::query()->lockForUpdate()->findOrFail($tarea->id);
            $estadoAnterior = $actual->estado;
            $estado = $datos['estado'];
            $datos['realizada_en'] = $estado === 'completada' ? ($actual->realizada_en ?? now()) : null;

            $actual->update($datos);
            $this->bitacora->registrarCambioDeEstado($actual, $autor, $estadoAnterior, $estado);
        });
    }

    public function cambiarEstado(Tarea $tarea, string $estado, User $autor): void
    {
        $this->update($tarea, ['estado' => $estado], $autor);
    }

    public function delete(Tarea $tarea): void
    {
        DB::transaction(function () use ($tarea): void {
            $actual = Tarea::query()->lockForUpdate()->findOrFail($tarea->id);
            $fotos = $actual->bitacoras()->whereNotNull('foto_evidencia')->pluck('foto_evidencia')->all();

            if ($actual->delete()) {
                DB::afterCommit(fn () => $this->bitacora->eliminarFotos($fotos));
            }
        }, 3);
    }
}
