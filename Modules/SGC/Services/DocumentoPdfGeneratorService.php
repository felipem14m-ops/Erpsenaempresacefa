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
    /**
     * Resuelve la descarga o visualización en línea de un documento institucional.
     * Si existe el archivo binario cargado, lo transmite. Si no, genera el PDF oficial vía DomPDF.
     */
    public function descargarOVisualizar(
        Documento $documento,
        ?VersionDoc $version = null,
        bool $forzarDescarga = false
    ): Response {
        $documento->loadMissing(['proceso', 'area', 'tipoDoc', 'responsable', 'versiones.publicador', 'versiones.creador']);
        
        $version = $version ?? ($documento->versionVigente ?? $documento->versionActual);
        $verNum = $version?->numero_version ?? '1.0';

        $cleanCodigo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $documento->codigo ?? 'DOC');
        $cleanNombre = preg_replace('/[^a-zA-Z0-9_-]/', '_', $documento->nombre ?? 'Documento');
        $cleanVer = preg_replace('/[^a-zA-Z0-9._-]/', '_', $verNum);
        $fileName = "{$cleanCodigo}_{$cleanNombre}_v{$cleanVer}.pdf";

        // 1. Verificar si existe archivo físico en disco public o local
        $rutaArchivo = $version?->archivo_ruta;
        if (!empty($rutaArchivo)) {
            foreach (['public', 'local'] as $diskName) {
                if (Storage::disk($diskName)->exists($rutaArchivo)) {
                    $ext = strtolower(pathinfo($rutaArchivo, PATHINFO_EXTENSION));
                    $mimeType = match ($ext) {
                        'pdf' => 'application/pdf',
                        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'doc' => 'application/msword',
                        default => 'application/octet-stream',
                    };

                    $nombreFinal = ($ext === 'pdf') ? $fileName : "{$cleanCodigo}_{$cleanNombre}_v{$cleanVer}.{$ext}";

                    if ($forzarDescarga || $ext !== 'pdf') {
                        return Storage::disk($diskName)->download($rutaArchivo, $nombreFinal);
                    }

                    // Visualización en navegador (inline stream)
                    return response()->file(
                        Storage::disk($diskName)->path($rutaArchivo),
                        [
                            'Content-Type' => $mimeType,
                            'Content-Disposition' => 'inline; filename="'.$nombreFinal.'"',
                        ]
                    );
                }
            }
        }

        // 2. Si no hay archivo binario físico en disco, renderizar el documento formal oficial con DomPDF
        $pdf = Pdf::loadView('sgc::pdf.documento', [
            'documento' => $documento,
            'versionActual' => $version,
        ])->setPaper('letter', 'portrait');

        if ($forzarDescarga) {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }
}
