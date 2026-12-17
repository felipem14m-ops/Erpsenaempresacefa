<?php

declare(strict_types=1);

namespace Modules\SGC\Listeners;

use Modules\SGC\Contracts\Notificador;
use Modules\SGC\Contracts\ResolvedorRevisores;
use Modules\SGC\Enums\TipoNotificacionSgc;
use Modules\SGC\Events\PublicacionFallida;
use Modules\SGC\Services\Solicitudes\ResolvedorRevisoresPorPermiso;

final class NotificarFalloPublicacion
{
    public function __construct(
        private readonly Notificador $notificador,
        private readonly ResolvedorRevisores $resolvedor
    ) {}

    public function handle(PublicacionFallida $event): void
    {
        $solicitud = $event->solicitud;

        $titulo = "Error al publicar solicitud {$solicitud->numero}";
        $mensaje = "Error al publicar la solicitud {$solicitud->numero}; sigue en revisión";

        // Notificar a usuarios administradores con gestionar_roles_permisos
        $administradores = $this->resolvedor instanceof ResolvedorRevisoresPorPermiso
            ? $this->resolvedor->obtenerUsuariosPorPermiso('gestionar_roles_permisos')
            : collect();

        $adminIds = $administradores->pluck('id')->all();

        $this->notificador->notificarUsuarios(
            $adminIds,
            TipoNotificacionSgc::FALLO_PUBLICACION,
            $titulo,
            $mensaje,
            'solicitudes',
            $solicitud->id
        );
    }
}
