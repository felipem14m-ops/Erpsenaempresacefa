<?php

declare(strict_types=1);

namespace Modules\SGC\Actions\Solicitudes;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\SGC\DTOs\RechazarSolicitudDTO;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Enums\TipoSolicitud;
use Modules\SGC\Events\SolicitudRespondida;
use Modules\SGC\Exceptions\SolicitudYaResuelta;
use Modules\SGC\Exceptions\TransicionNoPermitida;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\VersionDoc;

final class RechazarSolicitud
{
    /**
     * Rechaza formalmente una solicitud documental con observaciones obligatorias.
     */
    public function execute(Solicitud $solicitud, RechazarSolicitudDTO $dto, User $rechazador): Solicitud
    {
        if (mb_strlen(trim($dto->observaciones)) < 10) {
            throw new \InvalidArgumentException('Las observaciones de rechazo deben contener al menos 10 caracteres.');
        }

        $solicitudRechazada = DB::transaction(function () use ($solicitud, $dto, $rechazador) {
            $solicitudBloqueada = Solicitud::where('id', $solicitud->id)
                ->lockForUpdate()
                ->firstOrFail();

            $estadoActual = $solicitudBloqueada->estado instanceof EstadoSolicitud
                ? $solicitudBloqueada->estado
                : EstadoSolicitud::from((string) $solicitudBloqueada->estado);

            if ($estadoActual->esTerminal()) {
                throw SolicitudYaResuelta::crear($solicitudBloqueada->numero, $estadoActual->value);
            }

            if (! $estadoActual->puedeTransicionarA(EstadoSolicitud::RECHAZADA)) {
                throw TransicionNoPermitida::deEstado($estadoActual->value, EstadoSolicitud::RECHAZADA->value);
            }

            $tipo = $solicitudBloqueada->tipo instanceof TipoSolicitud
                ? $solicitudBloqueada->tipo
                : TipoSolicitud::tryFromLenient((string) $solicitudBloqueada->tipo);

            // Revertir estados según el tipo
            if ($tipo === TipoSolicitud::CREACION && $solicitudBloqueada->documento_id) {
                // Creación: documento y versión vuelven a borrador
                $doc = Documento::where('id', $solicitudBloqueada->documento_id)->lockForUpdate()->first();
                if ($doc && $doc->estado !== EstadoDocumento::VIGENTE) {
                    $doc->update(['estado' => EstadoDocumento::BORRADOR]);
                }

                VersionDoc::where('documento_id', $solicitudBloqueada->documento_id)
                    ->where('estado', '!=', EstadoDocumento::OBSOLETO->value)
                    ->update(['estado' => EstadoDocumento::BORRADOR->value]);
            } elseif ($tipo === TipoSolicitud::MODIFICACION && $solicitudBloqueada->documento_id) {
                // Modificación: la nueva versión vuelve a borrador y la versión vigente permanece intacta y pública
                VersionDoc::where('documento_id', $solicitudBloqueada->documento_id)
                    ->where('estado', EstadoDocumento::EN_REVISION->value)
                    ->update(['estado' => EstadoDocumento::BORRADOR->value]);
            }
            // En eliminación: el documento sigue vigente sin cambios

            // Transicionar formalmente la solicitud
            $solicitudBloqueada->transicionarA(
                EstadoSolicitud::RECHAZADA,
                $rechazador,
                trim($dto->observaciones)
            );

            // Bitácora
            Bitacora::registrar(
                'rechazar_solicitud_'.($tipo?->value ?? 'general'),
                "Solicitud N° {$solicitudBloqueada->numero} rechazada por {$rechazador->full_name}.",
                'solicitudes',
                $solicitudBloqueada->id,
                ['estado' => $estadoActual->value],
                [
                    'estado' => EstadoSolicitud::RECHAZADA->value,
                    'observaciones_resp' => $solicitudBloqueada->observaciones_resp,
                    'rechazado_por' => $rechazador->id,
                ],
                'exitoso',
                'SGC',
                $rechazador->id
            );

            return $solicitudBloqueada;
        });

        // Evento post-commit: notifica al solicitante con las observaciones
        event(new SolicitudRespondida($solicitudRechazada, $rechazador));

        return $solicitudRechazada;
    }
}
