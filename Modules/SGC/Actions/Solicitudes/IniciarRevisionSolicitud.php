<?php

declare(strict_types=1);

namespace Modules\SGC\Actions\Solicitudes;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Events\SolicitudEnRevision;
use Modules\SGC\Exceptions\TransicionNoPermitida;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\VersionDoc;

final class IniciarRevisionSolicitud
{
    /**
     * Pone una solicitud y sus borradores asociados en estado 'en_revision'.
     */
    public function execute(Solicitud $solicitud, User $revisor): Solicitud
    {
        $solicitudActualizada = DB::transaction(function () use ($solicitud, $revisor) {
            $solicitudBloqueada = Solicitud::where('id', $solicitud->id)->lockForUpdate()->firstOrFail();

            $estadoActual = $solicitudBloqueada->estado instanceof EstadoSolicitud
                ? $solicitudBloqueada->estado
                : EstadoSolicitud::from((string) $solicitudBloqueada->estado);

            if ($estadoActual !== EstadoSolicitud::RADICADA) {
                throw TransicionNoPermitida::deEstado($estadoActual->value, EstadoSolicitud::EN_REVISION->value);
            }

            // Transicionar solicitud a en_revision
            $solicitudBloqueada->transicionarA(EstadoSolicitud::EN_REVISION, $revisor, 'Solicitud tomada para revisión técnica.');

            // Si hay documento asociado en estado borrador, pasarlo a en_revision
            if ($solicitudBloqueada->documento_id) {
                $doc = $solicitudBloqueada->documento()->lockForUpdate()->first();
                if ($doc && $doc->estado === EstadoDocumento::BORRADOR) {
                    $doc->update(['estado' => EstadoDocumento::EN_REVISION]);
                }

                // Si hay versiones en borrador asociadas, pasarlas a en_revision
                VersionDoc::where('documento_id', $solicitudBloqueada->documento_id)
                    ->where('estado', EstadoDocumento::BORRADOR->value)
                    ->update(['estado' => EstadoDocumento::EN_REVISION->value]);
            }

            // Bitácora
            Bitacora::registrar(
                'iniciar_revision_solicitud',
                "Solicitud N° {$solicitudBloqueada->numero} puesta en revisión técnica por {$revisor->full_name}.",
                'solicitudes',
                $solicitudBloqueada->id,
                ['estado' => EstadoSolicitud::RADICADA->value],
                ['estado' => EstadoSolicitud::EN_REVISION->value],
                'exitoso',
                'SGC',
                $revisor->id
            );

            return $solicitudBloqueada;
        });

        event(new SolicitudEnRevision($solicitudActualizada, $revisor));

        return $solicitudActualizada;
    }
}
