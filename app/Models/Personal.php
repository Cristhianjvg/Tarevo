<?php

namespace App\Models;

use Database\Factories\PersonalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Una persona que trabaja en las instalaciones. Puede tener o no una cuenta
 * para entrar al sistema (usuario); las tareas y rutinas se le asignan a ella.
 */
#[Fillable(['nombre', 'cargo', 'telefono', 'activo'])]
class Personal extends Model
{
    /** @use HasFactory<PersonalFactory> */
    use HasFactory;

    protected $table = 'personal';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function usuario(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function tareasAsignadas(): HasMany
    {
        return $this->hasMany(Tarea::class, 'asignada_a_personal_id');
    }

    public function rutinasAsignadas(): HasMany
    {
        return $this->hasMany(Rutina::class, 'asignada_a_personal_id');
    }

    /**
     * @param  Builder<Personal>  $query
     */
    public function scopeActivo(Builder $query): void
    {
        $query->where('activo', true);
    }
}
