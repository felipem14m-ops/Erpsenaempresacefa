<?php

declare(strict_types=1);

namespace Modules\SGC\Services\Pdf;

use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\VersionDoc;
use setasign\Fpdi\Tcpdf\Fpdi;

/**
 * Convierte un PDF en copia controlada: encabezado SENA, marca de agua,
 * hash SHA-256 del archivo fuente y protección contra edición y copia.
 */
class SelladorPdfService
{
    private const MARGEN = 8;

    private const ALTO_ENCABEZADO = 16;

    private const ALTO_PIE = 12;

    public function sellar(string $rutaPdf, Documento $documento, ?VersionDoc $version): string
    {
        $hash = hash_file('sha256', $rutaPdf);
        $estado = $version?->estado ?? $documento->estado;
        $fecha = $version?->fecha_publicacion ?? $documento->fecha_publicacion ?? $documento->fecha_elaboracion;
        $marca = $estado === EstadoDocumento::OBSOLETO ? 'DOCUMENTO OBSOLETO' : 'COPIA CONTROLADA';
        $ficha = sprintf(
            'Código: %s  |  Versión: %s  |  Fecha: %s  |  Estado: %s',
            $documento->codigo,
            $version?->numero_version ?? '1.0',
            $fecha?->format('d/m/Y') ?? 'Sin publicar',
            $estado?->etiqueta() ?? 'Sin estado'
        );

        $pdf = new Fpdi('P', 'mm');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false);
        $pdf->SetTitle("{$documento->codigo} - {$documento->nombre}");

        // TCPDF recibe los permisos que se bloquean; la impresión queda permitida. Modo 2 = AES de 128 bits.
        $pdf->SetProtection(
            ['modify', 'copy', 'annot-forms', 'fill-forms', 'extract', 'assemble'],
            '',
            hash('sha256', 'sgc_pdf_owner_'.config('app.key')),
            2
        );

        $paginas = $pdf->setSourceFile($rutaPdf);

        for ($n = 1; $n <= $paginas; $n++) {
            $plantilla = $pdf->importPage($n);
            $tamano = $pdf->getTemplateSize($plantilla);
            $ancho = $tamano['width'];
            $alto = $tamano['height'];
            $pdf->AddPage($tamano['orientation'], [$ancho, $alto]);

            // El contenido se reduce para que el encabezado y el pie no lo tapen.
            $escala = ($alto - self::ALTO_ENCABEZADO - self::ALTO_PIE) / $alto;
            $pdf->useTemplate($plantilla, $ancho * (1 - $escala) / 2, self::ALTO_ENCABEZADO, $ancho * $escala);

            $this->encabezado($pdf, $documento->nombre, $ficha, $ancho);
            $this->marcaDeAgua($pdf, $marca, $ancho, $alto);
            $this->pie($pdf, "SHA-256: {$hash}", "{$marca} - Página {$n} de {$paginas}", $ancho, $alto);
        }

        return $pdf->Output('', 'S');
    }

    private function encabezado(Fpdi $pdf, string $nombre, string $ficha, float $ancho): void
    {
        $util = $ancho - 2 * self::MARGEN;
        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('dejavusans', 'B', 8);
        $pdf->SetXY(self::MARGEN, 3);
        $pdf->Cell($util, 4, 'SENA - Sistema de Gestión de Calidad | '.$nombre, 0, 0, 'L', false, '', 1);
        $pdf->SetFont('dejavusans', '', 7);
        $pdf->SetXY(self::MARGEN, 8);
        $pdf->Cell($util, 4, $ficha, 0, 0, 'L', false, '', 1);
        $pdf->SetDrawColor(57, 169, 0);
        $pdf->Line(self::MARGEN, 14, $ancho - self::MARGEN, 14);
    }

    private function marcaDeAgua(Fpdi $pdf, string $marca, float $ancho, float $alto): void
    {
        $largo = min($ancho, $alto) * 0.95;
        $pdf->SetFont('dejavusans', 'B', 40);
        $pdf->SetFontSize(40 * $largo / $pdf->GetStringWidth($marca));
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetAlpha(0.18);
        $pdf->StartTransform();
        $pdf->Rotate(35, $ancho / 2, $alto / 2);
        $pdf->Text(($ancho - $largo) / 2, $alto / 2 - 8, $marca);
        $pdf->StopTransform();
        $pdf->SetAlpha(1);
    }

    private function pie(Fpdi $pdf, string $hash, string $pagina, float $ancho, float $alto): void
    {
        $util = $ancho - 2 * self::MARGEN;
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('dejavusans', '', 6);
        $pdf->SetXY(self::MARGEN, $alto - 10);
        $pdf->Cell($util, 3, $hash, 0, 0, 'C', false, '', 1);
        $pdf->SetXY(self::MARGEN, $alto - 6);
        $pdf->Cell($util, 3, $pagina, 0, 0, 'C', false, '', 1);
    }
}
