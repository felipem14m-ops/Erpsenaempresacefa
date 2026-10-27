<?php

declare(strict_types=1);

namespace Modules\SGC\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\VersionDoc;
use Symfony\Component\HttpFoundation\Response;

class DocumentoPdfGeneratorService
{
    public function __construct(
        protected WordToPdfConverterService $wordToPdfConverter
    ) {}

    /**
     * Resuelve la descarga o visualización en línea de un documento institucional de forma protegida.
     * Si el documento oficial es un archivo Word (.docx, .doc), lo convierte a PDF de alta fidelidad.
     * Si no existe archivo físico cargado, genera la ficha técnica oficial con DomPDF.
     */
    public function descargarOVisualizar(
        Documento $documento,
        ?VersionDoc $version = null,
        bool $forzarDescarga = false,
        bool $descargarOriginal = false
    ): Response {
        $documento->loadMissing(['proceso', 'area', 'tipoDoc', 'responsable', 'versiones.publicador', 'versiones.creador']);
        
        $version = $version ?? ($documento->versionVigente ?? $documento->versionActual);
        $rawVer = trim((string) ($version?->numero_version ?? '1.0'));
        $cleanVer = ltrim($rawVer, 'vV.');
        $formattedVer = 'V.' . $cleanVer;

        $cleanCodigo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $documento->codigo ?? 'DOC');
        $cleanNombre = preg_replace('/[^a-zA-Z0-9_-]/', '_', $documento->nombre ?? 'Documento');
        $fileName = "{$cleanCodigo}_{$cleanNombre}_v{$cleanVer}.pdf";

        // 1. Si existe el archivo físico oficial cargado (PDF, DOCX, XLSX, etc.)
        $rutaArchivo = $version?->archivo_ruta;
        if (!empty($rutaArchivo)) {
            foreach (['public', 'local'] as $diskName) {
                if (Storage::disk($diskName)->exists($rutaArchivo)) {
                    $fullPath = Storage::disk($diskName)->path($rutaArchivo);
                    $ext = strtolower(pathinfo($rutaArchivo, PATHINFO_EXTENSION));

                    // Caso A: Si es Word (.docx o .doc) y no se forzó explícitamente el original sin convertir
                    if (in_array($ext, ['docx', 'doc']) && !$descargarOriginal) {
                        $pdfConvertido = $this->wordToPdfConverter->convertWordToPdf($fullPath);
                        if ($pdfConvertido && file_exists($pdfConvertido) && filesize($pdfConvertido) > 0) {
                            $disposition = $forzarDescarga ? 'attachment' : 'inline';
                            return response()->file($pdfConvertido, [
                                'Content-Type' => 'application/pdf',
                                'Content-Disposition' => "{$disposition}; filename=\"{$fileName}\"",
                                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                                'Pragma' => 'no-cache',
                            ]);
                        }
                    }

                    // Caso B: Si ya es PDF nativo oficial
                    if ($ext === 'pdf') {
                        $disposition = $forzarDescarga ? 'attachment' : 'inline';
                        return response()->file($fullPath, [
                            'Content-Type' => 'application/pdf',
                            'Content-Disposition' => "{$disposition}; filename=\"{$fileName}\"",
                            'Cache-Control' => 'no-store, no-cache, must-revalidate',
                            'Pragma' => 'no-cache',
                        ]);
                    }

                    // Caso C: Otros formatos o si se forzó la descarga del original (Excel, etc.)
                    $mimeType = match ($ext) {
                        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'doc' => 'application/msword',
                        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'xls' => 'application/vnd.ms-excel',
                        default => 'application/octet-stream',
                    };

                    $nombreFinal = "{$cleanCodigo}_{$cleanNombre}_v{$cleanVer}.{$ext}";
                    return Storage::disk($diskName)->download($rutaArchivo, $nombreFinal);
                }
            }
        }

        // 2. Generar el documento formal oficial protegido con DomPDF
        $rawHashData = "{$documento->codigo}|{$documento->nombre}|{$cleanVer}|" . ($version?->id ?? $documento->id);
        $hash = hash('sha256', $rawHashData);
        $codigoVerif = 'SGC-VERIF-' . strtoupper(substr($hash, 0, 8));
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
        $this->aplicarProteccion($pdf);

        // Numeración dinámica de páginas institucional
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->get_font("Helvetica", "normal");
        $canvas->page_text(500, 755, "Página {PAGE_NUM} de {PAGE_COUNT}", $font, 8, [0.4, 0.45, 0.5]);

        $contenido = $pdf->output();
        $disposition = $forzarDescarga ? 'attachment' : 'inline';

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$fileName}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Aplica protección criptográfica al PDF: permite visualizar e imprimir, bloqueando modificaciones.
     */
    private function aplicarProteccion(\Barryvdh\DomPDF\PDF $pdf): void
    {
        try {
            $canvas = $pdf->getDomPDF()->getCanvas();
            if (method_exists($canvas, 'get_cpdf')) {
                $cpdf = $canvas->get_cpdf();
                if ($cpdf && method_exists($cpdf, 'setEncryption')) {
                    $key = config('app.key', 'sicefa_sgc_secure_key');
                    $ownerPassword = hash('sha256', "sgc_pdf_owner_{$key}");
                    // Primer parámetro '' permite abrir sin contraseña
                    // Segundo parámetro es contraseña de propietario para editar
                    // Tercer parámetro restringe permisos a solo imprimir
                    $cpdf->setEncryption('', $ownerPassword, ['print']);
                }
            }
        } catch (\Throwable) {
            // Protección opcional en caso de que el driver no soporte CPDF
        }
    }
}
