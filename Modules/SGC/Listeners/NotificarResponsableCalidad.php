<?php

namespace Modules\SGC\Listeners;

use Modules\SGC\Events\SolicitudRadicada;
use Modules\SGC\Traits\RegistraBitacora;
use App\Models\User;
use App\Models\Notificacion;
use Illuminate\Support\Facades\Log;

class NotificarResponsableCalidad
{
    use RegistraBitacora;

    /**
     * Handle the event.
     *
     * @param  \Modules\SGC\Events\SolicitudRadicada  $event
     * @return void
     */
    public function handle(SolicitudRadicada $event): void
    {
        try {
            $solicitud = $event->solicitud;

            if (!$solicitud) {
                Log::warning("Listener NotificarResponsableCalidad invocado sin instancia de Solicitud.");
                return;
            }

            // Validación defensiva: verificar si tiene un responsable asignado
            if (empty($solicitud->asignado_a)) {
                Log::warning("No se pudo notificar la radicación: la solicitud ID {$solicitud->id} (N° {$solicitud->numero}) no tiene usuario asignado (asignado_a es null).");

                $this->registrar(
                    accion: 'notificar_radicacion',
                    entidad: 'solicitudes',
                    entidadId: $solicitud->id,
                    datosAnteriores: null,
                    datosNuevos: ['asignado_a' => null],
                    resultado: 'fallido',
                    descripcion: "Intento fallido de notificación de radicación para la solicitud N° {$solicitud->numero}: no se asignó un responsable.",
                    modulo: 'SGC',
                    usuarioId: $solicitud->solicitado_por
                );

                return;
            }

            $asignado = User::find($solicitud->asignado_a);
            $nombreAsignado = $asignado ? $asignado->full_name : "Usuario ID {$solicitud->asignado_a}";

            // Asegurar relaciones necesarias para descripción enriquecida
            $solicitud->loadMissing(['documento', 'area']);
            $nombreDoc = $solicitud->documento
                ? ($solicitud->documento->codigo . ' - ' . $solicitud->documento->nombre)
                : ($solicitud->nombre_propuesto ?: 'Documento SGC');

            // 1. Crear registro en notificaciones para el usuario asignado
            Notificacion::create([
                'usuario_id' => $solicitud->asignado_a,
                'tipo'       => 'solicitud_radicada',
                'titulo'     => "Nueva Solicitud Radicada ({$solicitud->numero})",
                'mensaje'    => "Se ha radicado la solicitud {$solicitud->numero} ({$solicitud->tipo}) para el documento '{$nombreDoc}'. Asignada a su gestión.",
                'entidad'    => 'solicitudes',
                'entidad_id' => $solicitud->id,
                'leida'      => false,
            ]);

            // 2. Registrar en la bitácora de auditoría
            $this->registrar(
                accion: 'notificar_radicacion',
                entidad: 'solicitudes',
                entidadId: $solicitud->id,
                datosAnteriores: null,
                datosNuevos: [
                    'numero'     => $solicitud->numero,
                    'tipo'       => $solicitud->tipo,
                    'asignado_a' => $solicitud->asignado_a,
                ],
                resultado: 'exitoso',
                descripcion: "Notificación de radicación enviada exitosamente al usuario asignado {$nombreAsignado} (ID: {$solicitud->asignado_a}) para la solicitud N° {$solicitud->numero}.",
                modulo: 'SGC',
                usuarioId: $solicitud->solicitado_por
            );

        } catch (\Throwable $e) {
            Log::error("Error en listener NotificarResponsableCalidad para solicitud ID " . ($event->solicitud->id ?? 'desconocido') . ": " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}

