<?php

namespace App\Modules\Operaciones\Models;

use Database\Factories\TipoTareaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(TipoTareaFactory::class)]
#[Fillable(['nombre', 'descripcion'])]
class TipoTarea extends Model
{
    /** @use HasFactory<TipoTareaFactory> */
    use HasFactory;

    protected $table = 'tipos_tarea';

    public function tareas(): HasMany
    {
        return $this->hasMany(Tarea::class);
    }

    public function rutinas(): HasMany
    {
        return $this->hasMany(Rutina::class);
    }
}
