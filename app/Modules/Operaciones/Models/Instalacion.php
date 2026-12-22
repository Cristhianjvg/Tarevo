<?php

namespace App\Modules\Operaciones\Models;

use App\Modules\Configuracion\Models\User;
use Database\Factories\InstalacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(InstalacionFactory::class)]
#[Fillable(['user_id', 'nombre', 'descripcion', 'direccion'])]
class Instalacion extends Model
{
    /** @use HasFactory<InstalacionFactory> */
    use HasFactory;

    protected $table = 'instalaciones';

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tareas(): HasMany
    {
        return $this->hasMany(Tarea::class);
    }

    public function rutinas(): HasMany
    {
        return $this->hasMany(Rutina::class);
    }
}
