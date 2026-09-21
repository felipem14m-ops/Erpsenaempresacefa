<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notificacion;
use Illuminate\Http\JsonResponse;

/**
 * NotificacionController
 * Esto sirve para gestionar el sistema de notificaciones internas en tiempo real del módulo SGC.
 * Proporciona el feed de alertas recientes (radicación de solicitudes, revisiones, aprobaciones, rechazos),
 * el contador de notificaciones no leídas y las acciones para marcarlas como leídas.
 */
class NotificacionController extends Controller
{
    private const MODULO = 'SGC';
    /**
     * index
     * Esto sirve para consultar las 10 notificaciones más recientes dirigidas al usuario en sesión activa,
     * calculando el contador total de elementos no leídos y formateando la respuesta en formato JSON para el dropdown del navbar.
     */
    public function index(): JsonResponse
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json([
                'unread_count' => 0,
                'notificaciones' => []
            ]);
        }

        $unreadCount = Notificacion::where('usuario_id', $userId)
            ->where('leida', false)
            ->count();

        $notificaciones = Notificacion::where('usuario_id', $userId)
            ->orderBy('id', 'desc')
            ->take(10)
            ->get()
            ->map(function ($notif) {
                return [
                    'id' => $notif->id,
                    'tipo' => $notif->tipo,
                    'titulo' => $notif->titulo,
                    'mensaje' => $notif->mensaje,
                    'tiempo' => $notif->tiempo_relativo,
                    'leida' => (bool)$notif->leida,
                    'icon_class' => $notif->icon_class,
                    'icon_color' => $notif->icon_color,
                    'url' => $notif->url_destino,
                ];
            });

        return response()->json([
            'unread_count' => $unreadCount,
            'notificaciones' => $notificaciones,
        ]);
    }

    /**
     * marcarLeida
     * Esto sirve para marcar una notificación individual como leída por su identificador único (ID),
     * validando que pertenezca al usuario autenticado y estampando la fecha y hora exacta de lectura.
     */
    public function marcarLeida($id): JsonResponse
    {
        $userId = auth()->id();
        $notif = Notificacion::where('id', $id)
            ->where('usuario_id', $userId)
            ->first();

        if ($notif) {
            $notif->update([
                'leida' => true,
                'leida_en' => now()
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * marcarTodasLeidas
     * Esto sirve para actualizar masivamente el estado de todas las notificaciones pendientes del usuario autenticado a 'leídas',
     * reduciendo a cero el contador de alertas pendientes en la interfaz.
     */
    public function marcarTodasLeidas(): JsonResponse
    {
        $userId = auth()->id();
        if ($userId) {
            Notificacion::where('usuario_id', $userId)
                ->where('leida', false)
                ->update([
                    'leida' => true,
                    'leida_en' => now()
                ]);
        }

        return response()->json(['success' => true]);
    }
}
