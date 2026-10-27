<?php

declare(strict_types=1);

namespace Modules\SGC\Enums;

/**
 * FormatoExportacion
 * Formatos de exportación admitidos en el módulo de reportes.
 * CSV se usa como alternativa a XLSX cuando la extensión zip no está disponible.
 */
enum FormatoExportacion: string
{
    case PDF = 'pdf';
    case CSV = 'csv';

    /** Etiqueta para la UI */
    public function etiqueta(): string
    {
        return match ($this) {
            self::PDF => 'PDF',
            self::CSV => 'Excel (CSV)',
        };
    }

    /** MIME type HTTP */
    public function mimeType(): string
    {
        return match ($this) {
            self::PDF => 'application/pdf',
            self::CSV => 'text/csv; charset=UTF-8',
        };
    }

    /** Extensión del archivo descargado */
    public function extension(): string
    {
        return match ($this) {
            self::PDF => 'pdf',
            self::CSV => 'csv',
        };
    }

    /** Ícono Bootstrap */
    public function icono(): string
    {
        return match ($this) {
            self::PDF => 'fas fa-file-pdf',
            self::CSV => 'fas fa-file-csv',
        };
    }
}
