<?php

declare(strict_types=1);

namespace Modules\SGC\Exportadores;

use Modules\SGC\Contracts\Exportador;
use Modules\SGC\DTOs\ArchivoExportado;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\FormatoExportacion;
use Modules\SGC\Exceptions\FalloGeneracionReporte;

/**
 * ExportadorCsv
 * Genera el archivo CSV con BOM UTF-8 (compatible con Excel directo).
 * No requiere la extensión zip ni ningún paquete adicional.
 * Se usa como alternativa a .xlsx cuando zip no está habilitado.
 *
 * Nota: maatwebsite/excel requiere ext-zip. En el servidor actual zip no está
 * habilitado; por eso se usa CSV con BOM (documentado en SGC_REPORTES_CAMBIOS.md).
 */
final class ExportadorCsv implements Exportador
{
    public function exportar(ResultadoReporte $resultado): ArchivoExportado
    {
        try {
            $buffer = fopen('php://temp', 'r+');

            if ($buffer === false) {
                throw FalloGeneracionReporte::porCausa('No se pudo abrir buffer temporal para CSV.');
            }

            // BOM UTF-8 para que Excel reconozca la codificación
            fwrite($buffer, "\xEF\xBB\xBF");

            // Encabezado institucional
            $institucion = config('sgc.reportes.institucion', 'SENA – CEFA La Angostura');
            $centro      = config('sgc.reportes.centro', 'Centro de Formación Agroindustrial La Angostura');

            fputcsv($buffer, [$institucion]);
            fputcsv($buffer, [$centro]);
            fputcsv($buffer, ['SISTEMA DE GESTIÓN DE CALIDAD (SGC)']);
            fputcsv($buffer, [$resultado->titulo]);
            fputcsv($buffer, ['Período:', $resultado->filtros->periodoDescripcion()]);
            fputcsv($buffer, ['Fecha de generación:', now()->timezone('America/Bogota')->format('d/m/Y H:i')]);
            fputcsv($buffer, ['Generado por:', auth()->user()?->nombre_completo ?? 'Sistema SGC']);
            fputcsv($buffer, []);

            // Columnas
            fputcsv($buffer, $resultado->columnas);

            // Filas
            foreach ($resultado->filas as $fila) {
                fputcsv($buffer, array_map(fn ($v) => (string) $v, $fila));
            }

            // Indicadores al final
            fputcsv($buffer, []);
            fputcsv($buffer, ['--- INDICADORES RESUMEN ---']);
            foreach ($resultado->indicadores as $clave => $valor) {
                fputcsv($buffer, [str_replace('_', ' ', ucfirst($clave)), $valor]);
            }

            rewind($buffer);
            $contenido = stream_get_contents($buffer);
            fclose($buffer);

            if ($contenido === false) {
                throw FalloGeneracionReporte::porCausa('Error leyendo buffer CSV.');
            }

            $tipo     = $resultado->filtros->tipo->value;
            $fecha    = now()->timezone('America/Bogota')->format('Ymd-Hi');
            $filename = "sgc-reporte-{$tipo}-{$fecha}.csv";

            return new ArchivoExportado(
                contenido: $contenido,
                mimeType: FormatoExportacion::CSV->mimeType(),
                nombreArchivo: $filename,
                extension: 'csv',
            );
        } catch (FalloGeneracionReporte $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw FalloGeneracionReporte::porCausa('ExportadorCsv: ' . $e->getMessage(), $e);
        }
    }
}
