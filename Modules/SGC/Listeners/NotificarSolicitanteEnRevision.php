<?php

declare(strict_types=1);

namespace Modules\SGC\Listeners;

use Modules\SGC\Contracts\Notificador;
use Modules\SGC\Enums\TipoNotificacionSgc;
use Modules\SGC\Events\SolicitudEnRevision;

final class NotificarSolicitanteEnRevision
{
    public function __construct(
        private readonly Notificador $notificador
    ) {}

    public function handle(SolicitudEnRevision $event): void
    {
        $solicitud = $event->solicitud;

        $titulo = "Solicitud {$solicitud->numero} en revisión";
        $mensaje = "Tu solicitud {$solicitud->numero} está en revisión";

        $this->notificador->notificarUsuario(
            (int) $solicitud->solicitado_por,
            TipoNotificacionSgc::SOLICITUD_EN_REVISION,
            $titulo,
            $mensaje,
            'solicitudes',
            $solicitud->id
        );
    }
}
