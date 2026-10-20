<?php

declare(strict_types=1);

namespace Modules\SGC\Listeners;

use Modules\SGC\Contracts\Notificador;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Enums\TipoNotificacionSgc;
use Modules\SGC\Events\SolicitudRespondida;

final class NotificarSolicitanteDeResolucion
{
    public function __construct(
        private readonly Notificador $notificador
    ) {}

    public function handle(SolicitudRespondida $event): void
    {
        $solicitud = $event->solicitud;
        $estado = $solicitud->estado instanceof EstadoSolicitud
            ? $solicitud->estado
            : EstadoSolicitud::from((string) $solicitud->estado);

        if ($estado === EstadoSolicitud::APROBADA) {
            $titulo = "Solicitud {$solicitud->numero} Aprobada";
            $mensaje = "Tu solicitud {$solicitud->numero} fue aprobada y el documento fue publicado";
            $tipoNotif = TipoNotificacionSgc::SOLICITUD_APROBADA;
        } else {
            $titulo = "Solicitud {$solicitud->numero} Rechazada";
            $observaciones = $solicitud->observaciones_resp ? " Observaciones: {$solicitud->observaciones_resp}" : '';
            $mensaje = "Tu solicitud {$solicitud->numero} fue rechazada.".$observaciones;
            $tipoNotif = TipoNotificacionSgc::SOLICITUD_RECHAZADA;
        }

        $this->notificador->notificarUsuario(
            (int) $solicitud->solicitado_por,
            $tipoNotif,
            $titulo,
            $mensaje,
            'solicitudes',
            $solicitud->id
        );
    }
}
