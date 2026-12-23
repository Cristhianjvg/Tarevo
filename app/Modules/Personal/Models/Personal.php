<?php

namespace App\Modules\Personal\Models;

use Database\Factories\PersonalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Una persona que trabaja en las instalaciones. Puede tener o no una cuenta
 * para entrar al sistema (usuario); las tareas y rutinas se le asignan a ella.
 */
#[UseFactory(PersonalFactory::class)]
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

    /**
     * @param  Builder<Personal>  $query
     */
    public function scopeActivo(Builder $query): void
    {
        $query->where('activo', true);
    }
}
