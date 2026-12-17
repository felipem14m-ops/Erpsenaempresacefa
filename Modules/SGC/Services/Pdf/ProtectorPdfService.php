<?php

declare(strict_types=1);

namespace Modules\SGC\Services\Pdf;

use Barryvdh\DomPDF\PDF;
use Dompdf\Adapter\CPDF;
use RuntimeException;

/**
 * Centraliza la protección de los PDF generados con DomPDF:
 * se pueden abrir e imprimir, pero no modificar ni copiar.
 */
final class ProtectorPdfService
{
    /**
     * Protege un PDF ya renderizado. Falla de forma explícita para no
     * entregar sin protección un documento que debe estar controlado.
     */
    public function proteger(PDF $pdf, ?string $clavePropietario = null): void
    {
        $canvas = $pdf->getDomPDF()->getCanvas();

        if (! $canvas instanceof CPDF) {
            throw new RuntimeException('La protección del PDF requiere el motor CPDF de DomPDF.');
        }

        $clave = $clavePropietario ?: hash('sha256', 'sgc_pdf_owner_'.config('app.key'));
        $canvas->get_cpdf()->setEncryption('', $clave, ['print']);
    }
}
