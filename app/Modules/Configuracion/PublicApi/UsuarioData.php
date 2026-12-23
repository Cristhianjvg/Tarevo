<?php

namespace App\Modules\Configuracion\PublicApi;

final readonly class UsuarioData
{
    public function __construct(public int $id, public ?string $nombre, public int $personalId) {}
}
