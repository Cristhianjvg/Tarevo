<?php

namespace App\Modules\Configuracion\PublicApi;

use App\Modules\Configuracion\Models\User;
use App\Modules\Personal\PublicApi\PersonalApi;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class UsuariosApi
{
    public static function reglaExiste(): Exists
    {
        $regla = Rule::exists('users', 'id');

        return $regla;
    }

    /** @param list<int> $ids
     * @return array<int, UsuarioData>
     */
    public static function porIds(array $ids): array
    {
        $usuarios = User::whereIn('id', $ids)->get(['id', 'personal_id']);
        $personas = PersonalApi::porIds($usuarios->pluck('personal_id')->unique()->values()->all());

        return $usuarios->mapWithKeys(fn (User $usuario): array => [$usuario->id => new UsuarioData($usuario->id, $personas[$usuario->personal_id]->nombre ?? null, $usuario->personal_id)])->all();
    }

    /** @return list<UsuarioData> */
    public static function listado(): array
    {
        $ids = User::pluck('id')->all();
        $usuarios = array_values(self::porIds($ids));
        usort($usuarios, fn (UsuarioData $a, UsuarioData $b): int => [$a->nombre, $a->id] <=> [$b->nombre, $b->id]);

        return $usuarios;
    }
}
