<?php

namespace App\Modules\Operaciones\Services;

use App\Modules\Operaciones\DTOs\CrearTareaData;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Models\TipoTarea;
use App\Modules\Personal\PublicApi\PersonalApi;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TareaService
{
    public function __construct(private TareaBitacoraService $bitacora) {}

    /** @return array<string, mixed> */
    public function getAll(?CarbonInterface $fecha): array
    {
        $tareas = $this->listar($fecha);

        $personas = PersonalApi::porIds($tareas->getCollection()->pluck('asignada_a_personal_id')->filter()->unique()->values()->all());
        $tareas->getCollection()->each(fn ($registro) => $registro->setRelation('responsable', $personas[$registro->asignada_a_personal_id] ?? null));

        return [
            'tareas' => $tareas,
            'fecha' => $fecha?->toDateString(),
            'instalaciones' => Instalacion::orderBy('nombre')->get(['id', 'nombre']),
            'tiposTarea' => TipoTarea::orderBy('nombre')->get(['id', 'nombre']),
            'responsables' => PersonalApi::listado(true),
        ];
    }

    /** @return LengthAwarePaginator<int, Tarea> */
    public function listar(?CarbonInterface $fecha, ?int $responsableId = null): LengthAwarePaginator
    {
        $consulta = Tarea::with(['instalacion', 'tipoTarea']);

        if ($responsableId !== null) {
            $consulta->where('asignada_a_personal_id', $responsableId);
        }

        if ($fecha === null) {
            $consulta->whereNull('programada_para');
        } else {
            $inicio = $fecha->copy()->startOfDay();
            $consulta->where('programada_para', '>=', $inicio)
                ->where('programada_para', '<', $inicio->copy()->addDay());
        }

        return $consulta
            ->orderBy('programada_para')
            ->orderBy('titulo')
            ->orderBy('id')
            ->paginate(15)
            ->appends($fecha === null ? ['sin_fecha' => 1] : ['fecha' => $fecha->toDateString()]);

    }

    public function buscarAsignada(int $tareaId, int $responsableId): Tarea
    {
        return Tarea::with(['instalacion', 'tipoTarea'])
            ->where('asignada_a_personal_id', $responsableId)
            ->findOrFail($tareaId);
    }

    public function create(CrearTareaData $datos, int $autorId): Tarea
    {
        return DB::transaction(function () use ($datos, $autorId): Tarea {
            $tarea = Tarea::create([
                'titulo' => $datos->titulo,
                'instalacion_id' => $datos->instalacionId,
                'tipo_tarea_id' => $datos->tipoTareaId,
                'prioridad' => $datos->prioridad,
                'asignada_a_personal_id' => $datos->responsableId,
                'descripcion' => $datos->descripcion,
                'programada_para' => $datos->programadaPara,
                'duracion_minutos' => $datos->duracionMinutos,
                'rutina_id' => $datos->rutinaId,
                'estado' => 'pendiente',
                'creada_por_user_id' => $autorId,
            ]);

            $this->bitacora->registrarCambioDeEstado($tarea, $autorId, null, 'pendiente');

            return $tarea;
        });
    }

    /** @param array<string, mixed> $datos */
    public function update(Tarea $tarea, array $datos, int $autorId): void
    {
        DB::transaction(function () use ($tarea, $datos, $autorId): void {
            $actual = Tarea::query()->lockForUpdate()->findOrFail($tarea->id);
            $estadoAnterior = $actual->estado;
            $estado = $datos['estado'];
            $datos['realizada_en'] = $estado === 'completada' ? ($actual->realizada_en ?? now()) : null;

            $actual->update($datos);
            $this->bitacora->registrarCambioDeEstado($actual, $autorId, $estadoAnterior, $estado);
        });
    }

    public function cambiarEstado(Tarea $tarea, string $estado, int $autorId): void
    {
        $this->update($tarea, ['estado' => $estado], $autorId);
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
