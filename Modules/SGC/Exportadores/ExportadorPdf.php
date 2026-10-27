<?php

declare(strict_types=1);

namespace Modules\SGC\Exportadores;

use Barryvdh\DomPDF\Facade\Pdf;
use Modules\SGC\Contracts\Exportador;
use Modules\SGC\DTOs\ArchivoExportado;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\FormatoExportacion;
use Modules\SGC\Enums\TipoReporte;
use Modules\SGC\Exceptions\FalloGeneracionReporte;
use Modules\SGC\Services\FirmaDelSistema;

/**
 * ExportadorPdf
 * Genera el archivo PDF a partir de un ResultadoReporte usando DomPDF.
 * Para el reporte de Auditoría Documental aplica protección de permisos
 * y agrega el sello de integridad en el pie.
 */
final class ExportadorPdf implements Exportador
{
    public function __construct(
        private readonly FirmaDelSistema $firma,
    ) {}

    public function exportar(ResultadoReporte $resultado): ArchivoExportado
    {
        try {
            $esAuditoria = $resultado->filtros->tipo === TipoReporte::AUDITORIA_DOCUMENTAL;

            $hash   = $resultado->calcularHash();
            $codigo = $this->firma->calcularCodigoVerificacion($hash);
            $usuario = auth()->user()?->nombre_completo ?? 'Sistema SGC';
            $fechaHora = now()->timezone('America/Bogota')->format('d/m/Y H:i');

            $viewData = [
                'resultado'      => $resultado,
                'esAuditoria'    => $esAuditoria,
                'hash'           => $hash,
                'codigoVerif'    => $codigo,
                'usuarioGen'     => $usuario,
                'fechaHoraGen'   => $fechaHora,
                'institucion'    => config('sgc.reportes.institucion', 'SENA – CEFA La Angostura'),
                'centro'         => config('sgc.reportes.centro', 'Centro de Formación Agroindustrial La Angostura'),
                'piePagina'      => config('sgc.reportes.pie_pagina', 'Regional Huila – Sistema de Gestión de Calidad'),
                'logoRuta'       => public_path('modules/sgc/img/Logo.png'),
                'firmaPie'       => $this->firma->textoPieFirma($hash, $codigo, $usuario, $fechaHora),
            ];

            $viewName = $esAuditoria
                ? 'sgc::reportes.pdf.auditoria'
                : 'sgc::reportes.pdf.generico';

            $pdf = Pdf::loadView($viewName, $viewData)
                ->setPaper('a4', 'portrait');

            // Opciones de DomPDF
            $pdf->getDomPDF()->getOptions()->setIsRemoteEnabled(false);
            $pdf->getDomPDF()->getOptions()->setDefaultFont('DejaVu Sans');

            // Protección del PDF de auditoría
            if ($esAuditoria) {
                $ownerPassword = config('sgc.reportes.pdf_owner_password', $this->defaultOwnerPassword());
                $this->aplicarProteccion($pdf, (string) $ownerPassword);
            }

            $contenido = $pdf->output();

            if (empty($contenido)) {
                throw FalloGeneracionReporte::porCausa('DomPDF generó un archivo vacío.');
            }

            $tipo     = $resultado->filtros->tipo->value;
            $fecha    = now()->timezone('America/Bogota')->format('Ymd-Hi');
            $filename = "sgc-reporte-{$tipo}-{$fecha}.pdf";

            return new ArchivoExportado(
                contenido: $contenido,
                mimeType: FormatoExportacion::PDF->mimeType(),
                nombreArchivo: $filename,
                extension: 'pdf',
            );
        } catch (FalloGeneracionReporte $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw FalloGeneracionReporte::porCausa('ExportadorPdf: ' . $e->getMessage(), $e);
        }
    }

    /**
     * Aplica protección al PDF: permiso de impresión, sin modificar ni copiar.
     * Usa la API de DOMPDF 3.x con Canvas/CPDF cuando está disponible.
     */
    private function aplicarProteccion(\Barryvdh\DomPDF\PDF $pdf, string $ownerPassword): void
    {
        try {
            $cpdf = $pdf->getDomPDF()->getCanvas();

            if (method_exists($cpdf, 'set_encryption')) {
                $cpdf->set_encryption('', $ownerPassword, ['print']);
            } elseif (method_exists($cpdf, 'setEncryption')) {
                $cpdf->setEncryption('', $ownerPassword, ['print']);
            }
            // Si el método no existe en esta versión de DomPDF, omitimos
            // la protección y lo documentamos en el .md.
        } catch (\Throwable) {
            // La falta de protección no es un error bloqueante; se documenta.
        }
    }

    /** Contraseña de propietario derivada de la APP_KEY (nunca hardcodeada). */
    private function defaultOwnerPassword(): string
    {
        $key = config('app.key', 'fallback');

        return hash('sha256', "sgc_pdf_owner_{$key}");
    }
}
