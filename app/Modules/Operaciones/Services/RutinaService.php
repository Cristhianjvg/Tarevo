<?php

namespace App\Modules\Operaciones\Services;

use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Rutina;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Models\TipoTarea;
use App\Modules\Operaciones\Tareas\DTOs\CrearTareaData;
use App\Modules\Personal\PublicApi\PersonalApi;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RutinaService
{
    public function __construct(private TareaService $tareaService) {}

    /** @return array<string, mixed> */
    public function getAll(): array
    {
        $rutinas = Rutina::with(['instalacion', 'tipoTarea'])
            ->orderByDesc('activa')
            ->orderByRaw('hora_programada is null')
            ->orderBy('hora_programada')
            ->orderBy('nombre')
            ->paginate(15);

        $personas = PersonalApi::porIds($rutinas->getCollection()->pluck('asignada_a_personal_id')->filter()->unique()->values()->all());
        $rutinas->getCollection()->each(fn ($registro) => $registro->setRelation('responsable', $personas[$registro->asignada_a_personal_id] ?? null));

        return [
            'rutinas' => $rutinas,
            'instalaciones' => Instalacion::orderBy('nombre')->get(['id', 'nombre']),
            'tiposTarea' => TipoTarea::orderBy('nombre')->get(['id', 'nombre']),
            'responsables' => PersonalApi::listado(true),
        ];
    }

    /** @param array<string, mixed> $datos */
    public function create(array $datos, int $autorId): Rutina
    {
        return Rutina::create([
            ...$datos,
            'creada_por_user_id' => $autorId,
        ]);
    }

    /** @param array<string, mixed> $datos */
    public function update(Rutina $rutina, array $datos): void
    {
        $rutina->update($datos);
    }

    public function delete(Rutina $rutina): void
    {
        $rutina->delete();
    }

    public function generarTareasPara(CarbonInterface $fecha): int
    {
        $creadas = 0;

        Rutina::query()->where('activa', true)->each(function (Rutina $rutina) use ($fecha, &$creadas): void {
            if ($rutina->correspondeA($fecha) && $this->generarTareaPara($rutina, $fecha)) {
                $creadas++;
            }
        });

        return $creadas;
    }

    public function generarTareaPara(Rutina $rutina, CarbonInterface $fecha): ?Tarea
    {
        return DB::transaction(function () use ($rutina, $fecha): ?Tarea {
            $actual = Rutina::query()->lockForUpdate()->find($rutina->id);

            if (! $actual || ! $actual->correspondeA($fecha) || $this->tieneTareaPara($actual, $fecha)) {
                return null;
            }

            return $this->guardarTarea($actual, $fecha, $actual->hora_programada, $actual->creada_por_user_id);
        }, 3);
    }

    public function crearTarea(Rutina $rutina, CarbonInterface $fecha, ?string $hora, int $autorId): Tarea
    {
        return DB::transaction(function () use ($rutina, $fecha, $hora, $autorId): Tarea {
            $actual = Rutina::query()->lockForUpdate()->findOrFail($rutina->id);

            if ($actual->asignada_a_personal_id !== null && PersonalApi::buscar($actual->asignada_a_personal_id)?->activo === false) {
                throw ValidationException::withMessages([
                    'fecha' => 'El responsable de la rutina está inactivo. Edita la rutina y asigna a otra persona.',
                ]);
            }

            if ($this->tieneTareaPara($actual, $fecha)) {
                throw ValidationException::withMessages([
                    'fecha' => 'Esta rutina ya tiene una tarea para ese día.',
                ]);
            }

            return $this->guardarTarea($actual, $fecha, $hora, $autorId);
        }, 3);
    }

    private function tieneTareaPara(Rutina $rutina, CarbonInterface $fecha): bool
    {
        return $rutina->tareas()->whereDate('programada_para', $fecha->toDateString())->exists();
    }

    private function guardarTarea(Rutina $rutina, CarbonInterface $fecha, ?string $hora, int $autorId): Tarea
    {
        $programadaPara = $fecha->copy()->startOfDay();

        if ($hora) {
            $programadaPara = $programadaPara->setTimeFromTimeString($hora);
        }

        $tarea = $this->tareaService->create(new CrearTareaData(
            titulo: $rutina->nombre,
            instalacionId: $rutina->instalacion_id,
            tipoTareaId: $rutina->tipo_tarea_id,
            prioridad: $rutina->prioridad,
            responsableId: $rutina->asignada_a_personal_id,
            descripcion: $rutina->descripcion,
            programadaPara: DateTimeImmutable::createFromInterface($programadaPara),
            duracionMinutos: $rutina->duracion_minutos,
            rutinaId: $rutina->id,
        ), $autorId);

        $rutina->update(['ultima_ejecucion' => now()]);

        return $tarea;
    }
}
