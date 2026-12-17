<?php

declare(strict_types=1);

namespace Modules\SGC\Actions\Solicitudes;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\SGC\DTOs\RadicarSolicitudDTO;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Enums\TipoSolicitud;
use Modules\SGC\Events\SolicitudRadicada;
use Modules\SGC\Exceptions\DocumentoConSolicitudActiva;
use Modules\SGC\Jobs\AnalizarVersionConIA;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\SolicitudHistorial;
use Modules\SGC\Models\VersionDoc;
use Modules\SGC\Services\Documentos\DocumentoCodigoService;
use Modules\SGC\Services\Solicitudes\GeneradorNumeroSolicitud;

final class RadicarSolicitud
{
    public function __construct(
        private readonly GeneradorNumeroSolicitud $generadorNumero,
        private readonly DocumentoCodigoService $codigoService
    ) {}

    /**
     * Radica formalmente una solicitud documental dentro de una transacción atómica.
     */
    public function execute(RadicarSolicitudDTO $dto, User $solicitante): Solicitud
    {
        $versionParaIaId = null;

        $solicitud = DB::transaction(function () use ($dto, $solicitante, &$versionParaIaId) {
            $documentoId = $dto->documentoId;
            $documento = null;

            // 1. Verificación y bloqueo pesimista si es modificación o eliminación
            if (in_array($dto->tipo, [TipoSolicitud::MODIFICACION, TipoSolicitud::ELIMINACION], true)) {
                if (! $documentoId) {
                    throw new \InvalidArgumentException('Debe especificar un documento vigente para modificación o eliminación.');
                }

                $documento = Documento::where('id', $documentoId)->lockForUpdate()->firstOrFail();

                // Verificar que no exista otra solicitud activa
                $solicitudActiva = Solicitud::where('documento_id', $documento->id)
                    ->activas()
                    ->lockForUpdate()
                    ->first();

                if ($solicitudActiva !== null) {
                    throw DocumentoConSolicitudActiva::crear($documento->codigo, $solicitudActiva->numero);
                }
            }

            // 2. Procesar adjunto (cálculo SHA-256 y guardado en disco privado)
            $adjuntoRuta = null;
            $adjuntoHash = null;
            $archivoNombre = null;
            $archivoTamanoKb = null;
            $archivoFormato = null;

            if ($dto->archivo !== null) {
                $adjuntoHash = hash_file('sha256', $dto->archivo->getRealPath());
                $disk = config('sgc.disk', 'local');
                $adjuntoRuta = $dto->archivo->store('sgc/solicitudes', $disk);
                $archivoNombre = $dto->archivo->getClientOriginalName();
                $archivoTamanoKb = (int) round($dto->archivo->getSize() / 1024);
                $archivoFormato = strtolower($dto->archivo->getClientOriginalExtension());
            }

            // 3. Generar número consecutivo único
            $numeroSolicitud = $this->generadorNumero->generar();

            // 4. Lógica según el tipo de solicitud
            if ($dto->tipo === TipoSolicitud::CREACION) {
                // Generar código provisional o siguiente para el documento
                $procesoId = (int) $dto->procesoId;
                $areaId = (int) $dto->areaId;
                $tipoDocId = (int) $dto->tipoDocId;

                $codigoDoc = $this->codigoService->generar($procesoId, $areaId, $tipoDocId);

                // Crear Documento en borrador
                $documento = Documento::create([
                    'codigo' => $codigoDoc,
                    'nombre' => $dto->nombrePropuesto ?? "Documento {$codigoDoc}",
                    'descripcion' => $dto->justificacion,
                    'proceso_id' => $procesoId,
                    'area_id' => $areaId,
                    'tipo_doc_id' => $tipoDocId,
                    'responsable_id' => $solicitante->id,
                    'estado' => EstadoDocumento::BORRADOR,
                    'fecha_elaboracion' => now()->toDateString(),
                    'fecha_proxima_revision' => now()->addYear()->toDateString(),
                    'creado_por' => $solicitante->id,
                    'creado_en' => now(),
                    'actualizado_en' => now(),
                ]);

                $documentoId = $documento->id;

                // Crear versión inicial 1.0 en borrador
                if ($adjuntoRuta !== null) {
                    $versionInicial = VersionDoc::create([
                        'documento_id' => $documento->id,
                        'numero_version' => '1.0',
                        'descripcion_cambio' => $dto->justificacion,
                        'archivo_ruta' => $adjuntoRuta,
                        'archivo_nombre' => $archivoNombre ?? 'borrador_v1_0.pdf',
                        'archivo_tamano_kb' => $archivoTamanoKb ?? 0,
                        'archivo_formato' => $archivoFormato ?? 'pdf',
                        'estado' => EstadoDocumento::BORRADOR,
                        'creado_por' => $solicitante->id,
                        'creado_en' => now(),
                    ]);

                    $versionParaIaId = $versionInicial->id;
                }
            } elseif ($dto->tipo === TipoSolicitud::MODIFICACION && $documento !== null) {
                // En modificación, se crea la nueva versión en borrador ligada al documento (la vigente no se toca)
                $versionVigente = $documento->getVersionVigente();
                $siguienteVersion = $this->calcularSiguienteVersion($versionVigente?->numero_version);

                if ($adjuntoRuta !== null) {
                    $nuevaVersion = VersionDoc::create([
                        'documento_id' => $documento->id,
                        'numero_version' => $siguienteVersion,
                        'descripcion_cambio' => $dto->descripcionCambio ?? $dto->justificacion,
                        'archivo_ruta' => $adjuntoRuta,
                        'archivo_nombre' => $archivoNombre ?? "modificacion_v{$siguienteVersion}.pdf",
                        'archivo_tamano_kb' => $archivoTamanoKb ?? 0,
                        'archivo_formato' => $archivoFormato ?? 'pdf',
                        'estado' => EstadoDocumento::BORRADOR,
                        'creado_por' => $solicitante->id,
                        'creado_en' => now(),
                    ]);

                    $versionParaIaId = $nuevaVersion->id;
                }
            }

            // 5. Crear la solicitud formal
            $solicitudCreada = Solicitud::create([
                'numero' => $numeroSolicitud,
                'tipo' => $dto->tipo,
                'estado' => EstadoSolicitud::RADICADA,
                'documento_id' => $documentoId,
                'nombre_propuesto' => $dto->nombrePropuesto ?? $documento?->nombre,
                'proceso_id' => $dto->procesoId ?? $documento?->proceso_id,
                'area_id' => $dto->areaId ?? $documento?->area_id,
                'tipo_doc_id' => $dto->tipoDocId ?? $documento?->tipo_doc_id,
                'justificacion' => $dto->justificacion,
                'descripcion_cambio' => $dto->descripcionCambio,
                'adjunto_ruta' => $adjuntoRuta,
                'adjunto_hash' => $adjuntoHash,
                'adjunto_nombre' => $archivoNombre,
                'solicitado_por' => $solicitante->id,
                'fecha_radicacion' => now(),
                'creado_en' => now(),
                'actualizado_en' => now(),
            ]);

            // 6. Historial de estados de la solicitud
            SolicitudHistorial::create([
                'solicitud_id' => $solicitudCreada->id,
                'estado_anterior' => null,
                'estado_nuevo' => EstadoSolicitud::RADICADA->value,
                'cambiado_por' => $solicitante->id,
                'observaciones' => 'Radicación formal de la solicitud.',
                'creado_en' => now(),
            ]);

            // 7. Registro en Bitácora de Auditoría
            Bitacora::registrar(
                'radicar_solicitud_'.$dto->tipo->value,
                "Solicitud N° {$solicitudCreada->numero} radicada por {$solicitante->full_name}.",
                'solicitudes',
                $solicitudCreada->id,
                null,
                [
                    'numero' => $solicitudCreada->numero,
                    'tipo' => $dto->tipo->value,
                    'estado' => EstadoSolicitud::RADICADA->value,
                ],
                'exitoso',
                'SGC',
                $solicitante->id
            );

            return $solicitudCreada;
        });

        // 8. Evento post-commit y despacho de Job IA si hubo archivo adjunto
        event(new SolicitudRadicada($solicitud));

        if ($versionParaIaId !== null) {
            AnalizarVersionConIA::dispatch($versionParaIaId)->afterCommit();
        }

        return $solicitud;
    }

    private function calcularSiguienteVersion(?string $versionActual): string
    {
        if (! $versionActual) {
            return '1.0';
        }

        if (preg_match('/^(\d+)(\.\d+)?$/', trim($versionActual), $matches)) {
            $major = ((int) $matches[1]) + 1;

            return "{$major}.0";
        }

        return '2.0';
    }
}
