<?php

declare(strict_types=1);

namespace Modules\SGC\DTOs;

final readonly class AprobarSolicitudDTO
{
    public function __construct(
        public int $aprobadorId,
        public ?string $observaciones = null,
    ) {}
}
