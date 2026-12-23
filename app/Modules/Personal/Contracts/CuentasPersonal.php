<?php

namespace App\Modules\Personal\Contracts;

interface CuentasPersonal
{
    /**
     * @param  list<int>  $personalIds
     * @return array<int, string>
     */
    public function nombresPorPersona(array $personalIds): array;

    public function existeParaPersona(int $personalId): bool;
}
