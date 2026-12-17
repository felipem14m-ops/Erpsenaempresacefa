<?php

declare(strict_types=1);

namespace Modules\SGC\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\SGC\Events\PublicacionFallida;
use Modules\SGC\Events\SolicitudEnRevision;
use Modules\SGC\Events\SolicitudRadicada;
use Modules\SGC\Events\SolicitudRespondida;
use Modules\SGC\Listeners\NotificarFalloPublicacion;
use Modules\SGC\Listeners\NotificarRevisoresDeSolicitudRadicada;
use Modules\SGC\Listeners\NotificarSolicitanteDeResolucion;
use Modules\SGC\Listeners\NotificarSolicitanteEnRevision;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Mapeo de eventos a listeners para el módulo SGC.
     * Cada listener cumple el Principio de Responsabilidad Única (SRP).
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        SolicitudRadicada::class => [
            NotificarRevisoresDeSolicitudRadicada::class,
        ],
        SolicitudEnRevision::class => [
            NotificarSolicitanteEnRevision::class,
        ],
        SolicitudRespondida::class => [
            NotificarSolicitanteDeResolucion::class,
        ],
        PublicacionFallida::class => [
            NotificarFalloPublicacion::class,
        ],
    ];

    /**
     * Indicates if events should be discovered.
     *
     * @var bool
     */
    protected static $shouldDiscoverEvents = false;
}
