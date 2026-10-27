<?php

declare(strict_types=1);

namespace Modules\SGC\Exceptions;

use RuntimeException;

/**
 * ReporteSinDatos
 * Se lanza cuando los filtros aplicados no producen ningún registro.
 * El servicio la captura y devuelve el mensaje exacto definido en la HU.
 */
final class ReporteSinDatos extends RuntimeException
{
    public static function crear(): self
    {
        return new self('No se encontraron registros para los filtros aplicados.');
    }
}
