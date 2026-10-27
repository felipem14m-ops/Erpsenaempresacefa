<?php

declare(strict_types=1);

namespace Modules\SGC\Exceptions;

use RuntimeException;

/**
 * FalloGeneracionReporte
 * Se lanza ante errores internos al generar o exportar un reporte.
 * El controlador la captura, muestra el mensaje genérico al usuario
 * y registra el detalle en Log::error + bitácora (sin exponer trazas).
 */
final class FalloGeneracionReporte extends RuntimeException
{
    public static function porCausa(string $causa, ?\Throwable $anterior = null): self
    {
        return new self(
            "Fallo al generar el reporte: {$causa}",
            0,
            $anterior,
        );
    }
}
