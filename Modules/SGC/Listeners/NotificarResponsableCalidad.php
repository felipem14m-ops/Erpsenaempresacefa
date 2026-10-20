<?php

declare(strict_types=1);

namespace Modules\SGC\Listeners;

use Modules\SGC\Events\SolicitudRadicada;

/**
 * NotificarResponsableCalidad
 * Capa de compatibilidad que delega a NotificarRevisoresDeSolicitudRadicada.
 */
class NotificarResponsableCalidad
{
    public function __construct(
        private readonly NotificarRevisoresDeSolicitudRadicada $listener
    ) {}

    public function handle(SolicitudRadicada $event): void
    {
        $this->listener->handle($event);
    }
}
