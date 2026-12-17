<?php

declare(strict_types=1);

namespace Modules\SGC\Actions\Solicitudes;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\SGC\Actions\Versiones\PublicarVersion;
use Modules\SGC\DTOs\AprobarSolicitudDTO;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Enums\TipoSolicitud;
use Modules\SGC\Events\PublicacionFallida;
use Modules\SGC\Events\SolicitudRespondida;
use Modules\SGC\Exceptions\FalloPublicacion as FalloPublicacionException;
use Modules\SGC\Exceptions\SolicitudYaResuelta;
use Modules\SGC\Exceptions\TransicionNoPermitida;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\VersionDoc;
use Throwable;

final class AprobarSolicitud
{
    public function __construct(
        private readonly PublicarVersion $publicarVersion
    ) {}

    /**
     * Aprueba formalmente una solicitud documental de forma atómica y publica el cambio de inmediato.
     * En caso de fallo, realiza rollback total, notifica a administradores y lanza FalloPublicacionException.
     */
    public function execute(Solicitud $solicitud, AprobarSolicitudDTO $dto, User $aprobador): Solicitud
    {
        try {
            $solicitudAprobada = DB::transaction(function () use ($solicitud, $dto, $aprobador) {
                // 1. Lock pesimista sobre solicitud
                $solicitudBloqueada = Solicitud::where('id', $solicitud->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $estadoActual = $solicitudBloqueada->estado instanceof EstadoSolicitud
                    ? $solicitudBloqueada->estado
                    : EstadoSolicitud::from((string) $solicitudBloqueada->estado);

                if ($estadoActual->esTerminal()) {
                    throw SolicitudYaResuelta::crear($solicitudBloqueada->numero, $estadoActual->value);
                }

                if (! $estadoActual->puedeTransicionarA(EstadoSolicitud::APROBADA)) {
                    throw TransicionNoPermitida::deEstado($estadoActual->value, EstadoSolicitud::APROBADA->value);
                }

                $tipo = $solicitudBloqueada->tipo instanceof TipoSolicitud
                    ? $solicitudBloqueada->tipo
                    : TipoSolicitud::tryFromLenient((string) $solicitudBloqueada->tipo);

                // 2. Procesamiento según el tipo de solicitud
                if ($tipo === TipoSolicitud::CREACION) {
                    $doc = Documento::where('id', $solicitudBloqueada->documento_id)->lockForUpdate()->firstOrFail();

                    // Buscar la versión inicial en borrador/en_revision
                    $versionInicial = VersionDoc::where('documento_id', $doc->id)->latest('id')->first();
                    if ($versionInicial) {
                        $this->publicarVersion->execute($doc, $versionInicial, $aprobador, 'Aprobación inicial de creación.');
                    } else {
                        // Si no hubiera versión, asegurar al menos que el documento pase a vigente
                        $doc->update([
                            'estado' => EstadoDocumento::VIGENTE,
                            'fecha_publicacion' => now(),
                        ]);
                    }
                } elseif ($tipo === TipoSolicitud::MODIFICACION) {
                    $doc = Documento::where('id', $solicitudBloqueada->documento_id)->lockForUpdate()->firstOrFail();

                    // La nueva versión creada durante la radicación (en borrador o en_revision)
                    $nuevaVersion = VersionDoc::where('documento_id', $doc->id)
                        ->whereIn('estado', [EstadoDocumento::BORRADOR->value, EstadoDocumento::EN_REVISION->value])
                        ->latest('id')
                        ->first();

                    if (! $nuevaVersion) {
                        // Fallback: última versión registrada no obsoleta
                        $nuevaVersion = VersionDoc::where('documento_id', $doc->id)->latest('id')->firstOrFail();
                    }

                    $this->publicarVersion->execute(
                        $doc,
                        $nuevaVersion,
                        $aprobador,
                        $dto->observaciones ?? "Modificación aprobada mediante solicitud N° {$solicitudBloqueada->numero}."
                    );
                } elseif ($tipo === TipoSolicitud::ELIMINACION) {
                    $doc = Documento::where('id', $solicitudBloqueada->documento_id)->lockForUpdate()->firstOrFail();
                    $doc->marcarObsoleto($aprobador, $dto->observaciones ?? "Eliminación aprobada mediante solicitud N° {$solicitudBloqueada->numero}.");
                }

                // 3. Marcar formalmente la solicitud como aprobada
                $solicitudBloqueada->transicionarA(
                    EstadoSolicitud::APROBADA,
                    $aprobador,
                    $dto->observaciones ?? 'Solicitud aprobada y cambio publicado formalmente.'
                );

                // 4. Registro en Bitácora
                Bitacora::registrar(
                    'aprobar_solicitud_'.($tipo?->value ?? 'general'),
                    "Solicitud N° {$solicitudBloqueada->numero} aprobada por {$aprobador->full_name}.",
                    'solicitudes',
                    $solicitudBloqueada->id,
                    ['estado' => $estadoActual->value],
                    [
                        'estado' => EstadoSolicitud::APROBADA->value,
                        'observaciones_resp' => $solicitudBloqueada->observaciones_resp,
                        'resuelta_por' => $aprobador->id,
                    ],
                    'exitoso',
                    'SGC',
                    $aprobador->id
                );

                return $solicitudBloqueada;
            });

            // 5. Evento post-commit
            event(new SolicitudRespondida($solicitudAprobada, $aprobador));

            return $solicitudAprobada;
        } catch (Throwable $e) {
            Log::error("[SGC AprobarSolicitud] Fallo en la aprobación de solicitud ID {$solicitud->id}: {$e->getMessage()}", [
                'trace' => $e->getTraceAsString(),
            ]);

            // Disparar evento de notificación de fallo a los administradores
            event(new PublicacionFallida($solicitud, $e));

            if ($e instanceof SolicitudYaResuelta || $e instanceof TransicionNoPermitida) {
                throw $e;
            }

            throw FalloPublicacionException::conCausa(
                "Ocurrió un error al procesar y publicar la versión del documento para la solicitud N° {$solicitud->numero}. La transacción fue revertida en su totalidad.",
                $e
            );
        }
    }
}
