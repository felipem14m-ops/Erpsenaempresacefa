<?php

declare(strict_types=1);

namespace Modules\SGC\Exceptions;

use DomainException;

final class TransicionNoPermitida extends DomainException
{
    public static function deEstado(string $desde, string $hacia): self
    {
        return new self("No se puede saltar estados del flujo documental. Transición no permitida de '{$desde}' a '{$hacia}'.");
    }
}
