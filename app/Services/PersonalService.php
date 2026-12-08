<?php

namespace App\Services;

use App\Models\Personal;
use App\Models\User;

class PersonalService
{
    /** @return array<string, mixed> */
    public function getAll(): array
    {
        $personal = Personal::with('usuario')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->paginate(15);

        return compact('personal');
    }

    /** @param array<string, mixed> $datos */
    public function create(array $datos): Personal
    {
        return Personal::create($datos);
    }

    /** @param array<string, mixed> $datos */
    public function update(Personal $personal, array $datos, User $actor): bool
    {
        if (! $datos['activo'] && $personal->usuario?->is($actor)) {
            return false;
        }

        $personal->update($datos);

        return true;
    }

    public function delete(Personal $personal): bool
    {
        if ($personal->usuario()->exists()) {
            return false;
        }

        $personal->delete();

        return true;
    }
}
