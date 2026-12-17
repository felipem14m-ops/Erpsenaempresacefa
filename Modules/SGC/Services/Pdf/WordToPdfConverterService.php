<?php

declare(strict_types=1);

namespace Modules\SGC\Services\Pdf;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Throwable;

class WordToPdfConverterService
{
    /**
     * Directorio donde se almacenan los PDFs convertidos y cacheados.
     */
    protected string $cacheDir;

    public function __construct()
    {
        $this->cacheDir = storage_path('app/private/sgc/pdf_cache');
    }

    /**
     * Convierte un archivo Word o Excel (.docx, .doc, .xlsx, .xls) a formato PDF de forma fiel y oficial.
     * Retorna la ruta absoluta del archivo PDF resultante o null si no se pudo convertir.
     */
    public function convertWordToPdf(string $sourceAbsolutePath): ?string
    {
        if (! file_exists($sourceAbsolutePath) || ! is_readable($sourceAbsolutePath)) {
            Log::warning("[SGC WordToPdf] El archivo origen no existe o no es legible: {$sourceAbsolutePath}");

            return null;
        }

        $ext = strtolower(pathinfo($sourceAbsolutePath, PATHINFO_EXTENSION));
        $esExcel = in_array($ext, ['xlsx', 'xls'], true);
        if (! $esExcel && ! in_array($ext, ['docx', 'doc'], true)) {
            Log::info("[SGC WordToPdf] Formato no convertible a PDF: {$ext}.");

            return null;
        }

        // Asegurar que el directorio de caché exista
        if (! File::isDirectory($this->cacheDir)) {
            File::makeDirectory($this->cacheDir, 0755, true, true);
        }

        // Generar nombre determinista y único para el PDF cacheado
        $sourceMTime = filemtime($sourceAbsolutePath) ?: 0;
        $hash = sha1($sourceAbsolutePath.'|'.$sourceMTime);
        $cachedPdfPath = $this->cacheDir.DIRECTORY_SEPARATOR."doc_{$hash}.pdf";

        // Si ya está en caché y es válido, retornar inmediatamente
        if (file_exists($cachedPdfPath) && filesize($cachedPdfPath) > 0) {
            return $cachedPdfPath;
        }

        // Proceder con la conversión usando Word o Excel en Windows
        try {
            $psScriptPath = __DIR__.DIRECTORY_SEPARATOR.'Scripts'.DIRECTORY_SEPARATOR.($esExcel ? 'convert_excel_to_pdf.ps1' : 'convert_word_to_pdf.ps1');
            if (! file_exists($psScriptPath)) {
                Log::error("[SGC WordToPdf] El script de conversión PowerShell no existe: {$psScriptPath}");

                return null;
            }

            $process = new Process([
                'powershell.exe',
                '-NoProfile',
                '-NonInteractive',
                '-ExecutionPolicy',
                'Bypass',
                '-File',
                $psScriptPath,
                $esExcel ? '-inputFile' : '-inputDocx',
                $sourceAbsolutePath,
                '-outputPdf',
                $cachedPdfPath,
            ], null, [
                // "php artisan serve" puede quitar estas variables: PowerShell necesita SystemRoot y Office, TEMP.
                'SystemRoot' => getenv('SystemRoot') ?: 'C:\Windows',
                'TEMP' => getenv('TEMP') ?: $this->cacheDir,
                'TMP' => getenv('TMP') ?: $this->cacheDir,
            ]);

            $process->setTimeout(60); // 60 segundos de tiempo máximo
            $process->run();

            if (! $process->isSuccessful()) {
                Log::error('[SGC WordToPdf] Error en proceso de conversión: '.$process->getErrorOutput());
                if (file_exists($cachedPdfPath)) {
                    @unlink($cachedPdfPath);
                }

                return null;
            }

            if (file_exists($cachedPdfPath) && filesize($cachedPdfPath) > 0) {
                Log::info("[SGC WordToPdf] Conversión exitosa a PDF: {$cachedPdfPath} (".filesize($cachedPdfPath).' bytes)');

                return $cachedPdfPath;
            }

            Log::warning("[SGC WordToPdf] Proceso finalizó pero no generó el PDF esperado en {$cachedPdfPath}");

            return null;

        } catch (Throwable $e) {
            Log::error("[SGC WordToPdf] Excepción al convertir {$sourceAbsolutePath}: {$e->getMessage()}", [
                'trace' => $e->getTraceAsString(),
            ]);
            if (file_exists($cachedPdfPath)) {
                @unlink($cachedPdfPath);
            }

            return null;
        }
    }
}
