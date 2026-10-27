<?php

declare(strict_types=1);

namespace Modules\SGC\Exceptions;

use RuntimeException;

/**
 * FormatoNoPermitidoParaReporte
 * Se lanza cuando se solicita un formato no autorizado para el tipo de reporte.
 * Ejemplo: Excel para el reporte de Auditoría Documental (solo PDF).
 */
final class FormatoNoPermitidoParaReporte extends RuntimeException
{
    public static function crear(string $formato, string $tipoReporte): self
    {
        return new self(
            "El formato '{$formato}' no está permitido para el reporte '{$tipoReporte}'."
        );
    }

    /**
     * Devuelve el mensaje exacto definido en la HU para el caso de auditoría.
     */
    public static function soloAuditoriaPdf(): self
    {
        return new self('El reporte de auditoría solo puede exportarse en formato PDF.');
    }
}
