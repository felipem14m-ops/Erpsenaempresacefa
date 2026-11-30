<?php

declare(strict_types=1);

namespace Modules\SGC\Contracts;

use Modules\SGC\DTOs\FiltrosReporte;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Exceptions\FalloGeneracionReporte;
use Modules\SGC\Exceptions\ReporteSinDatos;

/**
 * GeneradorReporte
 * Contrato (Strategy) que toda clase generadora de reportes debe implementar.
 * Garantiza que el sistema sea Abierto/Cerrado: agregar un reporte nuevo
 * solo requiere crear una clase nueva que implemente esta interfaz.
 */
interface GeneradorReporte
{
    /**
     * Genera el reporte con los filtros dados y devuelve un ResultadoReporte.
     * Nunca lanza excepciones de infraestructura; las traduce a excepciones de dominio.
     *
     * @throws ReporteSinDatos
     * @throws FalloGeneracionReporte
     */
    public function generar(FiltrosReporte $filtros): ResultadoReporte;
}
