<?php

declare(strict_types=1);

namespace Modules\SGC\Listeners;

use Modules\SGC\Contracts\Notificador;
use Modules\SGC\Contracts\ResolvedorRevisores;
use Modules\SGC\Enums\TipoNotificacionSgc;
use Modules\SGC\Events\SolicitudRadicada;

final class NotificarRevisoresDeSolicitudRadicada
{
    public function __construct(
        private readonly ResolvedorRevisores $resolvedorRevisores,
        private readonly Notificador $notificador
    ) {}

    public function handle(SolicitudRadicada $event): void
    {
        $solicitud = $event->solicitud;
        $solicitud->loadMissing(['solicitante', 'documento']);

        $nombreSolicitante = $solicitud->solicitante?->full_name ?? 'Líder de Área';
        $tipoEtiqueta = $solicitud->tipo?->etiqueta() ?? (string) $solicitud->tipo;
        $nombreDoc = $solicitud->nombre_propuesto ?? $solicitud->documento?->nombre ?? 'Documento';

        $titulo = "Nueva solicitud {$solicitud->numero}";
        $mensaje = "Nueva solicitud {$solicitud->numero} de {$nombreSolicitante} — {$tipoEtiqueta} — {$nombreDoc}";

        $revisores = $this->resolvedorRevisores->obtenerRevisores();
        $revisoresIds = $revisores->pluck('id')->all();

        $this->notificador->notificarUsuarios(
            $revisoresIds,
            TipoNotificacionSgc::SOLICITUD_RADICADA,
            $titulo,
            $mensaje,
            'solicitudes',
            $solicitud->id
        );
    }
}
