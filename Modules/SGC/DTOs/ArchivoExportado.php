<?php

declare(strict_types=1);

namespace Modules\SGC\DTOs;

/**
 * ArchivoExportado — DTO de solo lectura
 * Resultado de un exportador: contenido en memoria o ruta al archivo.
 */
final readonly class ArchivoExportado
{
    public function __construct(
        /** Contenido binario del archivo */
        public string $contenido,
        /** MIME type para el header HTTP */
        public string $mimeType,
        /** Nombre de archivo sugerido para la descarga */
        public string $nombreArchivo,
        /** Extensión del archivo */
        public string $extension,
    ) {}
}
