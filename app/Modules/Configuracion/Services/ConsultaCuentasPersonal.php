<?php

namespace App\Modules\Configuracion\Services;

use App\Modules\Configuracion\Models\User;
use App\Modules\Personal\Contracts\CuentasPersonal;

class ConsultaCuentasPersonal implements CuentasPersonal
{
    public function nombresPorPersona(array $personalIds): array
    {
        return User::whereIn('personal_id', $personalIds)->pluck('username', 'personal_id')->all();
    }

    public function existeParaPersona(int $personalId): bool
    {
        return User::where('personal_id', $personalId)->exists();
    }
}
