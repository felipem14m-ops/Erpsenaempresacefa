<?php

declare(strict_types=1);

namespace Modules\SGC\Contracts;

use Modules\SGC\DTOs\ArchivoExportado;
use Modules\SGC\DTOs\ResultadoReporte;

/**
 * Exportador
 * Contrato para los exportadores de formato (PDF, CSV).
 * Recibe un ResultadoReporte y devuelve un ArchivoExportado listo para descarga.
 */
interface Exportador
{
    /**
     * @throws \Modules\SGC\Exceptions\FalloGeneracionReporte
     */
    public function exportar(ResultadoReporte $resultado): ArchivoExportado;
}
