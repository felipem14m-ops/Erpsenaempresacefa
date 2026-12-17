<?php

declare(strict_types=1);

namespace Modules\SGC\Enums;

use Modules\SGC\Services\Excel\ExcelInstitucionalService;

/**
 * FormatoExportacion
 * Formatos de exportación admitidos en el módulo de reportes.
 */
enum FormatoExportacion: string
{
    case PDF = 'pdf';
    case XLSX = 'xlsx';

    /** Etiqueta para la UI */
    public function etiqueta(): string
    {
        return match ($this) {
            self::PDF => 'PDF',
            self::XLSX => 'Excel',
        };
    }

    /** MIME type HTTP */
    public function mimeType(): string
    {
        return match ($this) {
            self::PDF => 'application/pdf',
            self::XLSX => ExcelInstitucionalService::MIME,
        };
    }

    /** Extensión del archivo descargado */
    public function extension(): string
    {
        return match ($this) {
            self::PDF => 'pdf',
            self::XLSX => 'xlsx',
        };
    }

    /** Ícono Bootstrap */
    public function icono(): string
    {
        return match ($this) {
            self::PDF => 'fas fa-file-pdf',
            self::XLSX => 'fas fa-file-excel',
        };
    }
}
