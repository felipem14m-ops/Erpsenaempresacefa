<?php

declare(strict_types=1);

namespace Modules\SGC\Services;

use App\Models\User;
use Modules\SGC\Actions\AprobarSolicitud;
use Modules\SGC\Actions\RechazarSolicitud;
use Modules\SGC\DTOs\AprobarSolicitudDTO;
use Modules\SGC\DTOs\RechazarSolicitudDTO;
use Modules\SGC\Models\Solicitud;

/**
 * ResolutorSolicitudService
 * Capa de compatibilidad que delega directamente a las Actions AprobarSolicitud y RechazarSolicitud.
 */
class ResolutorSolicitudService
{
    public function __construct(
        private readonly AprobarSolicitud $aprobarAction,
        private readonly RechazarSolicitud $rechazarAction
    ) {}

    public function aprobar(Solicitud $solicitud, User $aprobador, ?string $observaciones = null): void
    {
        $dto = new AprobarSolicitudDTO(
            aprobadorId: $aprobador->id,
            observaciones: $observaciones
        );

        $this->aprobarAction->execute($solicitud, $dto, $aprobador);
    }

    public function rechazar(Solicitud $solicitud, User $resolutor, string $observaciones): void
    {
        $dto = new RechazarSolicitudDTO(
            rechazadorId: $resolutor->id,
            observaciones: $observaciones
        );

        $this->rechazarAction->execute($solicitud, $dto, $resolutor);
    }
}
