<?php

namespace App\Modules\Operaciones\Tareas\DTOs;

use DateTimeImmutable;

final readonly class CrearTareaData
{
    public function __construct(
        public string $titulo,
        public int $instalacionId,
        public int $tipoTareaId,
        public string $prioridad,
        public ?int $responsableId = null,
        public ?string $descripcion = null,
        public ?DateTimeImmutable $programadaPara = null,
        public ?int $duracionMinutos = null,
        public ?int $rutinaId = null,
    ) {}
}
