<?php

namespace App\Modules\Operaciones\Models;

use Database\Factories\InstalacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(InstalacionFactory::class)]
#[Fillable(['user_id', 'nombre', 'descripcion', 'direccion'])]
class Instalacion extends Model
{
    /** @use HasFactory<InstalacionFactory> */
    use HasFactory;

    protected $table = 'instalaciones';

    public function tareas(): HasMany
    {
        return $this->hasMany(Tarea::class);
    }

    public function rutinas(): HasMany
    {
        return $this->hasMany(Rutina::class);
    }
}
