<?php

declare(strict_types=1);

namespace Modules\SGC\Exceptions;

use DomainException;

final class SolicitudYaResuelta extends DomainException
{
    public static function crear(string $numero, string $estadoActual): self
    {
        return new self("Esta solicitud ya fue resuelta y no puede modificarse. Solicitud N° {$numero} (Estado: {$estadoActual}).");
    }
}
