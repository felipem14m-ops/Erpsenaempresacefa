<?php

declare(strict_types=1);

namespace Modules\SGC\Services\Pdf;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\VersionDoc;
use Symfony\Component\HttpFoundation\Response;

class DocumentoPdfGeneratorService
{
    public function __construct(
        protected WordToPdfConverterService $wordToPdfConverter,
        protected SelladorPdfService $sellador,
        protected ProtectorPdfService $protector
    ) {}

    /**
     * Resuelve la descarga o visualización en línea de un documento institucional de forma protegida.
     * Siempre entrega un PDF controlado: convierte Word y Excel, y nunca entrega el archivo original.
     * Si no existe archivo físico cargado, genera la ficha técnica oficial con DomPDF.
     */
    public function descargarOVisualizar(
        Documento $documento,
        ?VersionDoc $version = null,
        bool $forzarDescarga = false
    ): Response {
        $documento->loadMissing(['proceso', 'area', 'tipoDoc', 'responsable', 'versiones.publicador', 'versiones.creador']);

        $version = $version ?? ($documento->versionVigente ?? $documento->versionActual);
        $rawVer = trim((string) $version?->numero_version);
        $cleanVer = ltrim($rawVer, 'vV.');
        $formattedVer = $cleanVer !== '' ? 'V.'.$cleanVer : 'Sin versión';

        $cleanCodigo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $documento->codigo ?? 'DOC');
        $cleanNombre = preg_replace('/[^a-zA-Z0-9_-]/', '_', $documento->nombre ?? 'Documento');
        $fileName = "{$cleanCodigo}_{$cleanNombre}".($cleanVer !== '' ? "_v{$cleanVer}" : '').'.pdf';

        // 1. Si existe el archivo físico oficial cargado (PDF, DOCX, XLSX, etc.)
        $rutaArchivo = $version?->archivo_ruta;
        if (! empty($rutaArchivo)) {
            foreach (['public', 'local'] as $diskName) {
                if (Storage::disk($diskName)->exists($rutaArchivo)) {
                    $fullPath = Storage::disk($diskName)->path($rutaArchivo);
                    $ext = strtolower(pathinfo($rutaArchivo, PATHINFO_EXTENSION));

                    $rutaPdf = $ext === 'pdf' ? $fullPath : $this->wordToPdfConverter->convertWordToPdf($fullPath);
                    abort_unless($rutaPdf && is_file($rutaPdf), 503, 'No fue posible generar el PDF controlado del documento.');

                    try {
                        $contenido = $this->sellador->sellar($rutaPdf, $documento, $version);
                    } catch (\Throwable $e) {
                        // Sin controles no se entrega: el original no es una copia controlada.
                        Log::error("[SGC] No se pudo sellar el documento {$documento->codigo}: {$e->getMessage()}");
                        abort(503, 'No fue posible generar el PDF controlado del documento.');
                    }

                    return $this->responderPdf($contenido, $fileName, $forzarDescarga);
                }
            }
        }

        // 2. Generar el documento formal oficial protegido con DomPDF
        $rawHashData = "{$documento->codigo}|{$documento->nombre}|{$cleanVer}|".($version?->id ?? $documento->id);
        $hash = hash('sha256', $rawHashData);
        $codigoVerif = 'SGC-VERIF-'.strtoupper(substr($hash, 0, 8));
        $fechaHoraEmision = now()->timezone('America/Bogota')->format('d/m/Y h:i A');

        $pdf = Pdf::loadView('sgc::pdf.documento', [
            'documento' => $documento,
            'versionActual' => $version,
            'formattedVer' => $formattedVer,
            'hash' => $hash,
            'codigoVerif' => $codigoVerif,
            'fechaHoraEmision' => $fechaHoraEmision,
        ])->setPaper('letter', 'portrait');

        $dompdf = $pdf->getDomPDF();
        $dompdf->getOptions()->setIsRemoteEnabled(true);
        $dompdf->getOptions()->setDefaultFont('Helvetica');
        $pdf->render();

        // Aplicar protección criptográfica de permisos (permite lectura e impresión, bloquea modificación y copiado)
        $this->protector->proteger($pdf);

        // Numeración dinámica de páginas institucional
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->get_font('Helvetica', 'normal');
        $canvas->page_text(500, 755, 'Página {PAGE_NUM} de {PAGE_COUNT}', $font, 8, [0.4, 0.45, 0.5]);

        $contenido = $pdf->output();

        return $this->responderPdf($contenido, $fileName, $forzarDescarga);
    }

    private function responderPdf(string $contenido, string $fileName, bool $forzarDescarga): Response
    {
        $disposition = $forzarDescarga ? 'attachment' : 'inline';

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$fileName}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }
}
