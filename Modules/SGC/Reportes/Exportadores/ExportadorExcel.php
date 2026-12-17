<?php

declare(strict_types=1);

namespace Modules\SGC\Reportes\Exportadores;

use Modules\SGC\Contracts\Exportador;
use Modules\SGC\DTOs\ArchivoExportado;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\FormatoExportacion;
use Modules\SGC\Exceptions\FalloGeneracionReporte;
use Modules\SGC\Services\Excel\ExcelInstitucionalService;

/**
 * Genera el archivo Excel (.xlsx) de un reporte con el diseño institucional.
 */
final class ExportadorExcel implements Exportador
{
    public function __construct(
        private readonly ExcelInstitucionalService $excel,
    ) {}

    public function exportar(ResultadoReporte $resultado): ArchivoExportado
    {
        try {
            $formato = FormatoExportacion::XLSX;
            $fecha = now()->timezone('America/Bogota')->format('Ymd-Hi');

            return new ArchivoExportado(
                contenido: $this->excel->generar(
                    titulo: $resultado->titulo,
                    columnas: $resultado->columnas,
                    filas: $resultado->filas,
                    datos: ['Período' => $resultado->filtros->periodoDescripcion()],
                    indicadores: $resultado->indicadoresVisibles(),
                    conTotales: $resultado->tieneFilaTotales(),
                ),
                mimeType: $formato->mimeType(),
                nombreArchivo: "sgc-reporte-{$resultado->filtros->tipo->value}-{$fecha}.{$formato->extension()}",
                extension: $formato->extension(),
            );
        } catch (\Throwable $e) {
            throw FalloGeneracionReporte::porCausa('ExportadorExcel: '.$e->getMessage(), $e);
        }
    }
}
