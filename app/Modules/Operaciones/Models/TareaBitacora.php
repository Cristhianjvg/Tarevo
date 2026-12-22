<?php

namespace App\Modules\Operaciones\Models;

use App\Modules\Configuracion\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tarea_id',
    'user_id',
    'estado_anterior',
    'estado_nuevo',
    'nota',
    'foto_evidencia',
])]
class TareaBitacora extends Model
{
    protected $table = 'tarea_bitacoras';

    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function esCambioDeEstado(): bool
    {
        return $this->estado_nuevo !== null;
    }
}
