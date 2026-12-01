<?php

declare(strict_types=1);

namespace Modules\SGC\Contracts;

use Modules\SGC\DTOs\ArchivoExportado;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Exceptions\FalloGeneracionReporte;

/**
 * Exportador
 * Contrato para los exportadores de formato (PDF, Excel).
 * Recibe un ResultadoReporte y devuelve un ArchivoExportado listo para descarga.
 */
interface Exportador
{
    /**
     * @throws FalloGeneracionReporte
     */
    public function exportar(ResultadoReporte $resultado): ArchivoExportado;
}
