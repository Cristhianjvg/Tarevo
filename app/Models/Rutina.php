<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\RutinaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Actividad que se repite. Es un molde: cada día que le toca se crea a partir
 * de ella una tarea nueva, que empieza como pendiente.
 */
#[Fillable([
    'instalacion_id',
    'tipo_tarea_id',
    'creada_por_user_id',
    'asignada_a_personal_id',
    'nombre',
    'descripcion',
    'frecuencia',
    'intervalo',
    'dias_semana',
    'dia_mes',
    'mes',
    'hora_programada',
    'fecha_inicio',
    'fecha_fin',
    'proxima_ejecucion',
    'ultima_ejecucion',
    'activa',
    'prioridad',
    'duracion_minutos',
])]
class Rutina extends Model
{
    /** @use HasFactory<RutinaFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const FRECUENCIAS = [
        'diaria' => 'Diaria',
        'semanal' => 'Semanal',
        'mensual' => 'Mensual',
        'anual' => 'Anual',
    ];

    /**
     * Días de la semana tal como se guardan en dias_semana (0 = lunes).
     *
     * @var array<int, string>
     */
    public const DIAS_SEMANA = [
        0 => 'Lunes',
        1 => 'Martes',
        2 => 'Miércoles',
        3 => 'Jueves',
        4 => 'Viernes',
        5 => 'Sábado',
        6 => 'Domingo',
    ];

    protected $table = 'rutinas';

    protected function casts(): array
    {
        return [
            'dias_semana' => 'array',
            'dia_mes' => 'integer',
            'mes' => 'integer',
            'intervalo' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'proxima_ejecucion' => 'datetime',
            'ultima_ejecucion' => 'datetime',
            'activa' => 'boolean',
            'duracion_minutos' => 'integer',
        ];
    }

    public function instalacion(): BelongsTo
    {
        return $this->belongsTo(Instalacion::class);
    }

    public function tipoTarea(): BelongsTo
    {
        return $this->belongsTo(TipoTarea::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creada_por_user_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'asignada_a_personal_id');
    }

    public function tareas(): HasMany
    {
        return $this->hasMany(Tarea::class);
    }

    /**
     * Indica si a la rutina le toca generar una tarea en $fecha.
     */
    public function correspondeA(CarbonInterface $fecha): bool
    {
        $fecha = $fecha->copy()->startOfDay();
        $inicio = $this->fecha_inicio->copy()->startOfDay();

        if (! $this->activa || $fecha->lt($inicio) || ($this->fecha_fin && $fecha->gt($this->fecha_fin))) {
            return false;
        }

        $intervalo = max(1, $this->intervalo ?? 1);
        $diaSemana = $fecha->dayOfWeekIso - 1;

        return match ($this->frecuencia) {
            'diaria' => (empty($this->dias_semana) || in_array($diaSemana, $this->dias_semana, true))
                && (int) $inicio->diffInDays($fecha) % $intervalo === 0,
            'semanal' => in_array($diaSemana, $this->dias_semana ?: [$inicio->dayOfWeekIso - 1], true)
                && (int) $inicio->copy()->startOfWeek()->diffInWeeks($fecha->copy()->startOfWeek()) % $intervalo === 0,
            'mensual' => $fecha->day === min($this->dia_mes ?? $inicio->day, $fecha->daysInMonth)
                && $this->mesesEntre($inicio, $fecha) % $intervalo === 0,
            'anual' => $fecha->month === ($this->mes ?? $inicio->month)
                && $fecha->day === min($this->dia_mes ?? $inicio->day, $fecha->daysInMonth)
                && ($fecha->year - $inicio->year) % $intervalo === 0,
            default => false,
        };
    }

    /**
     * Crea la tarea de $fecha si a la rutina le toca ese día y todavía no la tiene.
     */
    public function generarTareaPara(CarbonInterface $fecha): ?Tarea
    {
        if (! $this->correspondeA($fecha) || $this->tieneTareaPara($fecha)) {
            return null;
        }

        return $this->crearTarea($fecha, $this->hora_programada, $this->creador);
    }

    public function tieneTareaPara(CarbonInterface $fecha): bool
    {
        return $this->tareas()->whereDate('programada_para', $fecha->toDateString())->exists();
    }

    /**
     * Crea una tarea pendiente con los datos de la rutina, le toque o no ese día.
     */
    public function crearTarea(CarbonInterface $fecha, ?string $hora, User $autor): Tarea
    {
        return DB::transaction(function () use ($fecha, $hora, $autor): Tarea {
            $programadaPara = $fecha->copy()->startOfDay();

            if ($hora) {
                $programadaPara = $programadaPara->setTimeFromTimeString($hora);
            }

            $tarea = $this->tareas()->create([
                'creada_por_user_id' => $autor->id,
                'asignada_a_personal_id' => $this->asignada_a_personal_id,
                'instalacion_id' => $this->instalacion_id,
                'tipo_tarea_id' => $this->tipo_tarea_id,
                'titulo' => $this->nombre,
                'descripcion' => $this->descripcion,
                'programada_para' => $programadaPara,
                'prioridad' => $this->prioridad,
                'duracion_minutos' => $this->duracion_minutos,
                'estado' => 'pendiente',
            ]);

            $tarea->registrarCambioDeEstado($autor, null, 'pendiente');
            $this->update(['ultima_ejecucion' => now()]);

            return $tarea;
        });
    }

    /**
     * Resumen legible de cuándo se repite la rutina, por ejemplo «Lunes a viernes · 08:00».
     */
    public function resumenDeFrecuencia(): string
    {
        $dias = $this->dias_semana ?? [];
        sort($dias);

        $nombresDeDias = match (true) {
            $dias === [] || $dias === array_keys(self::DIAS_SEMANA) => 'Todos los días',
            $dias === [0, 1, 2, 3, 4] => 'Lunes a viernes',
            default => implode(', ', array_map(fn (int $dia): string => self::DIAS_SEMANA[$dia], $dias)),
        };

        $cada = fn (string $singular, string $plural): string => $this->intervalo > 1 ? "Cada {$this->intervalo} {$plural}" : "Cada {$singular}";

        $resumen = match ($this->frecuencia) {
            'diaria' => $this->intervalo > 1 ? $cada('día', 'días').' · '.$nombresDeDias : $nombresDeDias,
            'semanal' => $cada('semana', 'semanas').': '.$nombresDeDias,
            'mensual' => $cada('mes', 'meses').", día {$this->dia_mes}",
            'anual' => $cada('año', 'años').', '.sprintf('%02d/%02d', $this->dia_mes, $this->mes),
            default => self::FRECUENCIAS[$this->frecuencia] ?? $this->frecuencia,
        };

        return $this->hora_programada ? $resumen.' · '.substr($this->hora_programada, 0, 5) : $resumen;
    }

    private function mesesEntre(CarbonInterface $desde, CarbonInterface $hasta): int
    {
        return ($hasta->year - $desde->year) * 12 + $hasta->month - $desde->month;
    }
}
