<?php

declare(strict_types=1);

namespace Modules\SGC\Enums;

use Modules\SGC\Reportes\Definiciones\ActividadPorProcesoReporte;
use Modules\SGC\Reportes\Definiciones\AuditoriaDocumentalReporte;
use Modules\SGC\Reportes\Definiciones\DocumentosProximosVencerReporte;
use Modules\SGC\Reportes\Definiciones\DocumentosVigentesReporte;

/**
 * TipoReporte
 * Contrato de dominio para todos los reportes disponibles en el SGC.
 * Agregar un reporte nuevo: crear la clase generadora e incluirla aquí.
 * El resto del sistema se adapta automáticamente (Abierto/Cerrado).
 */
enum TipoReporte: string
{
    case DOCUMENTOS_VIGENTES = 'documentos_vigentes';
    case DOCUMENTOS_PROXIMOS_VENCER = 'documentos_proximos_vencer';
    case ACTIVIDAD_POR_PROCESO = 'actividad_por_proceso';
    case AUDITORIA_DOCUMENTAL = 'auditoria_documental';

    /** Etiqueta legible para la UI */
    public function etiqueta(): string
    {
        return match ($this) {
            self::DOCUMENTOS_VIGENTES => 'Documentos Vigentes',
            self::DOCUMENTOS_PROXIMOS_VENCER => 'Documentos Próximos a Vencer',
            self::ACTIVIDAD_POR_PROCESO => 'Actividad por Proceso',
            self::AUDITORIA_DOCUMENTAL => 'Exportación para Auditoría',
        };
    }

    /** Descripción corta para formulario */
    public function descripcion(): string
    {
        return match ($this) {
            self::DOCUMENTOS_VIGENTES => 'Inventario completo de documentos en estado vigente.',
            self::DOCUMENTOS_PROXIMOS_VENCER => 'Documentos cuya fecha de revisión vence en los próximos 30 días.',
            self::ACTIVIDAD_POR_PROCESO => 'Resumen estadístico de actividad documental por proceso.',
            self::AUDITORIA_DOCUMENTAL => 'Reporte completo con trazabilidad de bitácora para auditorías.',
        };
    }

    /** Permiso SGC requerido para acceder a este reporte */
    public function permisoRequerido(): string
    {
        return 'ver_reportes';
    }

    /**
     * Formatos de exportación permitidos para este reporte.
     * Auditoría es solo PDF; los demás admiten pdf y xlsx.
     *
     * @return FormatoExportacion[]
     */
    public function formatosPermitidos(): array
    {
        return match ($this) {
            self::AUDITORIA_DOCUMENTAL => [FormatoExportacion::PDF],
            default => [FormatoExportacion::PDF, FormatoExportacion::XLSX],
        };
    }

    /** Indica si el formato dado está permitido para este tipo de reporte */
    public function permiteFormato(FormatoExportacion $formato): bool
    {
        return in_array($formato, $this->formatosPermitidos(), true);
    }

    /** ¿Requiere período obligatorio? */
    public function requierePeriodo(): bool
    {
        return in_array($this, [
            self::ACTIVIDAD_POR_PROCESO,
            self::AUDITORIA_DOCUMENTAL,
        ], true);
    }

    /** FQCN de la clase generadora (para el registro/resolver) */
    public function claseGeneradora(): string
    {
        return match ($this) {
            self::DOCUMENTOS_VIGENTES => DocumentosVigentesReporte::class,
            self::DOCUMENTOS_PROXIMOS_VENCER => DocumentosProximosVencerReporte::class,
            self::ACTIVIDAD_POR_PROCESO => ActividadPorProcesoReporte::class,
            self::AUDITORIA_DOCUMENTAL => AuditoriaDocumentalReporte::class,
        };
    }

    /** Ícono FontAwesome para la UI */
    public function icono(): string
    {
        return match ($this) {
            self::DOCUMENTOS_VIGENTES => 'fas fa-circle-check',
            self::DOCUMENTOS_PROXIMOS_VENCER => 'fas fa-triangle-exclamation',
            self::ACTIVIDAD_POR_PROCESO => 'fas fa-chart-bar',
            self::AUDITORIA_DOCUMENTAL => 'fas fa-shield-halved',
        };
    }
}
