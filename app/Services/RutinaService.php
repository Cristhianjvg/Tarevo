<?php

namespace App\Services;

use App\Models\Instalacion;
use App\Models\Personal;
use App\Models\Rutina;
use App\Models\Tarea;
use App\Models\TipoTarea;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RutinaService
{
    public function __construct(private TareaService $tareaService) {}

    /** @return array<string, mixed> */
    public function getAll(): array
    {
        $rutinas = Rutina::with(['responsable', 'instalacion', 'tipoTarea'])
            ->orderByDesc('activa')
            ->orderByRaw('hora_programada is null')
            ->orderBy('hora_programada')
            ->orderBy('nombre')
            ->paginate(15);

        return [
            'rutinas' => $rutinas,
            'instalaciones' => Instalacion::orderBy('nombre')->get(['id', 'nombre']),
            'tiposTarea' => TipoTarea::orderBy('nombre')->get(['id', 'nombre']),
            'responsables' => Personal::activo()->orderBy('nombre')->get(['id', 'nombre']),
        ];
    }

    /** @param array<string, mixed> $datos */
    public function create(array $datos, User $autor): Rutina
    {
        return Rutina::create([
            ...$datos,
            'creada_por_user_id' => $autor->id,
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

            return $this->guardarTarea($actual, $fecha, $actual->hora_programada, $actual->creador);
        }, 3);
    }

    public function crearTarea(Rutina $rutina, CarbonInterface $fecha, ?string $hora, User $autor): Tarea
    {
        return DB::transaction(function () use ($rutina, $fecha, $hora, $autor): Tarea {
            $actual = Rutina::query()->lockForUpdate()->findOrFail($rutina->id);

            if ($actual->responsable && ! $actual->responsable->activo) {
                throw ValidationException::withMessages([
                    'fecha' => 'El responsable de la rutina está inactivo. Edita la rutina y asigna a otra persona.',
                ]);
            }

            if ($this->tieneTareaPara($actual, $fecha)) {
                throw ValidationException::withMessages([
                    'fecha' => 'Esta rutina ya tiene una tarea para ese día.',
                ]);
            }

            return $this->guardarTarea($actual, $fecha, $hora, $autor);
        }, 3);
    }

    private function tieneTareaPara(Rutina $rutina, CarbonInterface $fecha): bool
    {
        return $rutina->tareas()->whereDate('programada_para', $fecha->toDateString())->exists();
    }

    private function guardarTarea(Rutina $rutina, CarbonInterface $fecha, ?string $hora, User $autor): Tarea
    {
        $programadaPara = $fecha->copy()->startOfDay();

        if ($hora) {
            $programadaPara = $programadaPara->setTimeFromTimeString($hora);
        }

        $tarea = $this->tareaService->create([
            'rutina_id' => $rutina->id,
            'asignada_a_personal_id' => $rutina->asignada_a_personal_id,
            'instalacion_id' => $rutina->instalacion_id,
            'tipo_tarea_id' => $rutina->tipo_tarea_id,
            'titulo' => $rutina->nombre,
            'descripcion' => $rutina->descripcion,
            'programada_para' => $programadaPara,
            'prioridad' => $rutina->prioridad,
            'duracion_minutos' => $rutina->duracion_minutos,
            'estado' => 'pendiente',
        ], $autor);

        $rutina->update(['ultima_ejecucion' => now()]);

        return $tarea;
    }
}
