<?php

declare(strict_types=1);

namespace Modules\SGC\DTOs;

final readonly class RechazarSolicitudDTO
{
    public function __construct(
        public int $rechazadorId,
        public string $observaciones,
    ) {}
}
