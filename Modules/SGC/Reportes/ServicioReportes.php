<?php

declare(strict_types=1);

namespace Modules\SGC\Reportes;

use Illuminate\Support\Facades\Log;
use Modules\SGC\DTOs\ArchivoExportado;
use Modules\SGC\DTOs\FiltrosReporte;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\FormatoExportacion;
use Modules\SGC\Enums\TipoReporte;
use Modules\SGC\Exceptions\FalloGeneracionReporte;
use Modules\SGC\Exceptions\FormatoNoPermitidoParaReporte;
use Modules\SGC\Exceptions\ReporteSinDatos;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\ReporteGenerado;
use Modules\SGC\Reportes\Exportadores\ExportadorExcel;
use Modules\SGC\Reportes\Exportadores\ExportadorPdf;
use Modules\SGC\Services\Pdf\FirmaDelSistema;

/**
 * ServicioReportes
 * Orquestador principal del módulo de reportes.
 * Responsabilidades:
 *  1. Valida que el formato sea permitido para el tipo de reporte.
 *  2. Delega la generación al RegistroDeReportes (Strategy).
 *  3. Delega la exportación al exportador correspondiente.
 *  4. Registra la auditoría en la bitácora SGC.
 *  5. Persiste el registro inmutable en reportes_generados.
 */
final class ServicioReportes
{
    public function __construct(
        private readonly RegistroDeReportes $registro,
        private readonly FirmaDelSistema $firma,
        private readonly ExportadorPdf $exportadorPdf,
        private readonly ExportadorExcel $exportadorExcel,
    ) {}

    /**
     * Genera el resultado del reporte (para vista previa en pantalla).
     * NO registra en reportes_generados (solo exportación lo hace).
     *
     * @throws ReporteSinDatos
     * @throws FalloGeneracionReporte
     */
    public function generarVistaPrev(FiltrosReporte $filtros): ResultadoReporte
    {
        $resultado = $this->registro->generar($filtros);

        // Si no hay datos lo indicamos aquí para que el controlador devuelva el mensaje correcto
        if (! $resultado->tieneDatos()) {
            throw ReporteSinDatos::crear();
        }

        $this->registrarBitacora('generar_reporte', $filtros, 'exitoso');

        return $resultado;
    }

    /**
     * Exporta el reporte al formato pedido y devuelve el archivo.
     * Registra en reportes_generados y bitácora.
     *
     * @throws FormatoNoPermitidoParaReporte
     * @throws ReporteSinDatos
     * @throws FalloGeneracionReporte
     */
    public function exportar(FiltrosReporte $filtros): ArchivoExportado
    {
        // 1. Validar que el formato sea permitido para este tipo de reporte
        if (! $filtros->tipo->permiteFormato($filtros->formato)) {
            throw $filtros->tipo === TipoReporte::AUDITORIA_DOCUMENTAL
                ? FormatoNoPermitidoParaReporte::soloAuditoriaPdf()
                : FormatoNoPermitidoParaReporte::crear($filtros->formato->value, $filtros->tipo->value);
        }

        // 2. Generar datos
        $resultado = $this->registro->generar($filtros);

        if (! $resultado->tieneDatos()) {
            throw ReporteSinDatos::crear();
        }

        // 3. Exportar
        $archivo = match ($filtros->formato) {
            FormatoExportacion::PDF => $this->exportadorPdf->exportar($resultado),
            FormatoExportacion::XLSX => $this->exportadorExcel->exportar($resultado),
        };

        // 4. Calcular hash y código de verificación para el registro
        $hash = $resultado->calcularHash();
        $codigo = $this->firma->calcularCodigoVerificacion($hash);

        // 5. Persistir registro inmutable
        $this->persistirRegistro($filtros, $hash, $codigo, 'exitoso');

        // 6. Bitácora
        $this->registrarBitacora('exportar_reporte', $filtros, 'exitoso', ['codigo_verificacion' => $codigo]);

        return $archivo;
    }

    /**
     * Exporta con manejo de error: registra el fallo en bitácora y
     * reportes_generados antes de re-lanzar la excepción.
     */
    public function exportarConManejodeError(FiltrosReporte $filtros): ArchivoExportado
    {
        try {
            return $this->exportar($filtros);
        } catch (ReporteSinDatos|FormatoNoPermitidoParaReporte $e) {
            // Estas excepciones son de dominio/validación; no son fallos internos
            throw $e;
        } catch (\Throwable $e) {
            Log::error('[SGC] Error al exportar reporte', [
                'tipo' => $filtros->tipo->value,
                'formato' => $filtros->formato->value,
                'usuario' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->persistirRegistro($filtros, '', '', 'fallido');
            $this->registrarBitacora('exportar_reporte', $filtros, 'fallido');

            throw FalloGeneracionReporte::porCausa('Ver log del sistema.', $e);
        }
    }

    /**
     * Persiste el registro inmutable en reportes_generados.
     */
    private function persistirRegistro(
        FiltrosReporte $filtros,
        string $hash,
        string $codigo,
        string $resultado,
    ): void {
        try {
            // Si código está vacío (fallo), generamos uno temporal no colisionable
            $codigoFinal = $codigo ?: ('FAIL-'.substr(uniqid('', true), -8));

            ReporteGenerado::crear(
                tipo: $filtros->tipo->value,
                formato: $filtros->formato->value,
                filtros: $filtros->toArray(),
                hash: $hash,
                codigo: $codigoFinal,
                generadoPor: auth()->id() ?? 0,
                resultado: $resultado,
            );
        } catch (\Throwable $e) {
            Log::error('[SGC] No se pudo persistir ReporteGenerado: '.$e->getMessage());
        }
    }

    /**
     * Registra el evento en la bitácora SGC usando el mecanismo existente.
     *
     * @param  array<string, mixed>  $extras
     */
    private function registrarBitacora(
        string $accion,
        FiltrosReporte $filtros,
        string $resultado,
        array $extras = [],
    ): void {
        try {
            Bitacora::registrar(
                accion: $accion,
                descripcion: sprintf(
                    'Reporte "%s" en formato %s. Período: %s.',
                    $filtros->tipo->etiqueta(),
                    strtoupper($filtros->formato->value),
                    $filtros->periodoDescripcion(),
                ),
                entidad: 'reporte',
                entidadId: null,
                anteriores: null,
                nuevos: array_merge($filtros->toArray(), $extras),
                resultado: $resultado,
                modulo: 'SGC',
            );
        } catch (\Throwable $e) {
            Log::error('[SGC] Error registrando bitácora de reporte: '.$e->getMessage());
        }
    }
}
