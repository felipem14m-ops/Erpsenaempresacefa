<?php

declare(strict_types=1);

namespace Modules\SGC\Reportes;

use Illuminate\Support\Facades\App;
use Modules\SGC\Contracts\GeneradorReporte;
use Modules\SGC\DTOs\FiltrosReporte;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\TipoReporte;
use Modules\SGC\Exceptions\FalloGeneracionReporte;

/**
 * RegistroDeReportes
 * Resolver/Factory que, dado un TipoReporte, instancia el generador correcto
 * usando el contenedor de Laravel (DI). Sin switch ni if/else gigantes.
 * Agregar un reporte nuevo: registrarlo en TipoReporte::claseGeneradora().
 */
final class RegistroDeReportes
{
    /**
     * Resuelve el generador correspondiente al tipo de reporte.
     *
     * @throws FalloGeneracionReporte Si la clase generadora no existe.
     */
    public function resolver(TipoReporte $tipo): GeneradorReporte
    {
        $clase = $tipo->claseGeneradora();

        if (! class_exists($clase)) {
            throw FalloGeneracionReporte::porCausa("La clase generadora '{$clase}' no existe.");
        }

        /** @var GeneradorReporte */
        return App::make($clase);
    }

    /**
     * Genera el resultado usando el generador correcto para el tipo.
     */
    public function generar(FiltrosReporte $filtros): ResultadoReporte
    {
        $generador = $this->resolver($filtros->tipo);

        return $generador->generar($filtros);
    }
}
