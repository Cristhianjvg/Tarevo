<?php

namespace App\Modules\Personal\Services;

use App\Modules\Personal\Contracts\CuentasPersonal;
use App\Modules\Personal\Models\Personal;

class PersonalService
{
    public function __construct(private CuentasPersonal $cuentas) {}

    /** @return array<string, mixed> */
    public function getAll(): array
    {
        $personal = Personal::query()
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->paginate(15);

        $cuentasPorPersona = $this->cuentas->nombresPorPersona($personal->getCollection()->modelKeys());

        return compact('personal', 'cuentasPorPersona');
    }

    /** @param array<string, mixed> $datos */
    public function create(array $datos): Personal
    {
        return Personal::create($datos);
    }

    /** @param array<string, mixed> $datos */
    public function update(Personal $personal, array $datos, int $personalActorId): bool
    {
        if (! $datos['activo'] && $personal->id === $personalActorId) {
            return false;
        }

        $personal->update($datos);

        return true;
    }

    public function delete(Personal $personal): bool
    {
        if ($this->cuentas->existeParaPersona($personal->id)) {
            return false;
        }

        $personal->delete();

        return true;
    }
}
