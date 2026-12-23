<?php

namespace App\Modules\Personal\PublicApi;

final readonly class PersonaData
{
    public function __construct(public int $id, public string $nombre, public bool $activo) {}
}
