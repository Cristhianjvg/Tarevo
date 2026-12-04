<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'creada_por_user_id',
    'asignada_a_personal_id',
    'instalacion_id',
    'tipo_tarea_id',
    'rutina_id',
    'titulo',
    'descripcion',
    'observaciones',
    'programada_para',
    'realizada_en',
    'estado',
    'prioridad',
    'duracion_minutos',
])]
class Tarea extends Model
{
    /**
     * @var array<string, string>
     */
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'en_progreso' => 'En progreso',
        'completada' => 'Completada',
        'cancelada' => 'Cancelada',
    ];

    /**
     * @var array<string, string>
     */
    public const PRIORIDADES = [
        'alta' => 'Alta',
        'media' => 'Media',
        'baja' => 'Baja',
    ];

    protected $table = 'tareas';

    protected function casts(): array
    {
        return [
            'programada_para' => 'datetime',
            'realizada_en' => 'datetime',
            'duracion_minutos' => 'integer',
        ];
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creada_por_user_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'asignada_a_personal_id');
    }

    public function instalacion(): BelongsTo
    {
        return $this->belongsTo(Instalacion::class);
    }

    public function tipoTarea(): BelongsTo
    {
        return $this->belongsTo(TipoTarea::class);
    }

    public function rutina(): BelongsTo
    {
        return $this->belongsTo(Rutina::class);
    }

    public function bitacoras(): HasMany
    {
        return $this->hasMany(TareaBitacora::class);
    }

    /**
     * Agrega a la bitácora el paso de la tarea a $estadoNuevo, si cambió.
     */
    public function registrarCambioDeEstado(User $usuario, ?string $estadoAnterior, string $estadoNuevo): void
    {
        if ($estadoAnterior === $estadoNuevo) {
            return;
        }

        $this->bitacoras()->create([
            'user_id' => $usuario->id,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
        ]);
    }
}
