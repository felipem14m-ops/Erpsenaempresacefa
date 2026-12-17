<?php

declare(strict_types=1);

namespace Modules\SGC\Services\Pdf;

use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;
use Barryvdh\DomPDF\PDF;
use Dompdf\Canvas;

/**
 * Genera los PDF que usan la plantilla institucional (sgc::pdf.layout)
 * y numera sus páginas.
 */
final class PdfInstitucionalService
{
    /**
     * Devuelve el PDF renderizado, listo para protegerlo o descargarlo.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crear(string $vista, array $datos): PDF
    {
        $pdf = PdfFacade::loadView($vista, $datos)->setPaper('letter', 'landscape');
        $dompdf = $pdf->getDomPDF();
        $dompdf->getOptions()->setIsRemoteEnabled(false);
        $dompdf->getOptions()->setDefaultFont('DejaVu Sans');
        $pdf->render();

        // El total de páginas solo se conoce después de renderizar.
        $canvas = $dompdf->getCanvas();
        $fuente = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'bold');
        $canvas->page_script(function (int $pagina, int $total, Canvas $canvas) use ($fuente): void {
            // Evita que el número herede la transparencia de la marca de agua.
            $canvas->set_opacity(1.0);
            $canvas->text(
                $canvas->get_width() - 103,
                $canvas->get_height() - 35,
                "Página {$pagina} de {$total}",
                $fuente,
                7,
                [0, 48 / 255, 77 / 255],
            );
        });

        return $pdf;
    }
}
