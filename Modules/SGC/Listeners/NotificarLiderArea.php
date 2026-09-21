<?php

namespace Modules\SGC\Listeners;

use Modules\SGC\Events\SolicitudRespondida;
use Modules\SGC\Traits\RegistraBitacora;
use App\Models\Notificacion;
use Illuminate\Support\Facades\Log;

class NotificarLiderArea
{
    use RegistraBitacora;

    /**
     * Handle the event.
     *
     * @param  \Modules\SGC\Events\SolicitudRespondida  $event
     * @return void
     */
    public function handle(SolicitudRespondida $event): void
    {
        try {
            $solicitud = $event->solicitud;
            $resolutor = $event->resolutor;

            if (!$solicitud) {
                Log::warning("Listener NotificarLiderArea invocado sin instancia de Solicitud.");
                return;
            }

            // Validación defensiva: verificar si existe el solicitante
            if (empty($solicitud->solicitado_por)) {
                Log::warning("No se pudo notificar la resolución: la solicitud ID {$solicitud->id} (N° {$solicitud->numero}) no tiene usuario solicitante (solicitado_por es null).");

                $this->registrar(
                    accion: 'notificar_resolucion',
                    entidad: 'solicitudes',
                    entidadId: $solicitud->id,
                    datosAnteriores: null,
                    datosNuevos: ['solicitado_por' => null, 'estado' => $solicitud->estado],
                    resultado: 'fallido',
                    descripcion: "Intento fallido de notificación de resolución para la solicitud N° {$solicitud->numero}: no se encontró usuario solicitante.",
                    modulo: 'SGC',
                    usuarioId: $resolutor?->id
                );

                return;
            }

            $solicitud->loadMissing(['documento']);
            $codigoDoc = $solicitud->documento?->codigo ?? $solicitud->nombre_propuesto ?? 'documento institucional';

            // Mensajes y tipos diferenciados según el estado de la resolución
            if ($solicitud->estado === 'aprobada') {
                $tipo = 'solicitud_aprobada';
                $titulo = "¡Solicitud Aprobada y Publicada! ({$solicitud->numero})";
                $mensaje = "Su solicitud {$solicitud->numero} ({$solicitud->tipo}) ha sido APROBADA. El documento '{$codigoDoc}' ha sido publicado/actualizado exitosamente en el Listado Maestro vigente.";
            } elseif ($solicitud->estado === 'rechazada') {
                $tipo = 'solicitud_rechazada';
                $titulo = "Solicitud Rechazada ({$solicitud->numero})";
                $observaciones = !empty($solicitud->observaciones_resp)
                    ? $solicitud->observaciones_resp
                    : 'Favor consultar las observaciones técnicas en el detalle de la solicitud.';
                $mensaje = "Su solicitud {$solicitud->numero} ({$solicitud->tipo}) ha sido RECHAZADA. Observaciones del evaluador: {$observaciones}";
            } else {
                $tipo = 'solicitud_respondida';
                $titulo = "Solicitud {$solicitud->estado} ({$solicitud->numero})";
                $mensaje = "Su solicitud {$solicitud->numero} ha sido procesada con estado: '{$solicitud->estado}'.";
            }

            // 1. Crear notificación en BD para el Líder de Área que radicó la solicitud
            Notificacion::create([
                'usuario_id' => $solicitud->solicitado_por,
                'tipo'       => $tipo,
                'titulo'     => $titulo,
                'mensaje'    => $mensaje,
                'entidad'    => 'solicitudes',
                'entidad_id' => $solicitud->id,
                'leida'      => false,
            ]);

            // 2. Registrar en la bitácora de auditoría
            $nombreResolutor = $resolutor ? $resolutor->full_name : 'Evaluador Calidad/Admin';
            $this->registrar(
                accion: 'notificar_resolucion',
                entidad: 'solicitudes',
                entidadId: $solicitud->id,
                datosAnteriores: null,
                datosNuevos: [
                    'solicitado_por' => $solicitud->solicitado_por,
                    'estado'         => $solicitud->estado,
                    'resolutor_id'   => $resolutor?->id,
                ],
                resultado: 'exitoso',
                descripcion: "Notificación de resolución ('{$solicitud->estado}') enviada exitosamente al Líder de Área solicitante (ID: {$solicitud->solicitado_por}) por {$nombreResolutor} para la solicitud N° {$solicitud->numero}.",
                modulo: 'SGC',
                usuarioId: $resolutor?->id
            );

        } catch (\Throwable $e) {
            Log::error("Error en listener NotificarLiderArea para solicitud ID " . ($event->solicitud->id ?? 'desconocido') . ": " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}

