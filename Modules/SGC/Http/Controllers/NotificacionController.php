<?php

declare(strict_types=1);

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Notificacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificacionController extends Controller
{
    private const MODULO = 'SGC';

    /**
     * Resumen en formato JSON para la campanita del navbar:
     * Contador de no leídas + últimas 10 notificaciones del usuario en el módulo SGC.
     */
    public function index(Request $request): JsonResponse
    {
        return $this->resumen($request);
    }

    public function resumen(Request $request): JsonResponse
    {
        $userId = auth()->id();
        if (! $userId) {
            return response()->json([
                'unread_count' => 0,
                'notificaciones' => [],
            ]);
        }

        $unreadCount = Notificacion::delModulo(self::MODULO)
            ->deUsuario($userId)
            ->noLeidas()
            ->count();

        $notificaciones = Notificacion::delModulo(self::MODULO)
            ->deUsuario($userId)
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
                    'leida' => (bool) $notif->leida,
                    'icon_class' => $notif->icon_class,
                    'icon_color' => $notif->icon_color,
                    'url' => $notif->url_destino,
                ];
            });

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
            'total_no_leidas' => $unreadCount,
            'notificaciones' => $notificaciones,
        ]);
    }

    /**
     * Marca una notificación individual como leída.
     */
    public function marcarLeida(Request $request, $id): JsonResponse
    {
        $notif = Notificacion::findOrFail($id);

        Gate::authorize('update', $notif);

        $notif->marcarLeida();

        return response()->json(['success' => true]);
    }

    /**
     * Marca todas las notificaciones pendientes del usuario como leídas en el módulo SGC.
     */
    public function marcarTodasLeidas(Request $request): JsonResponse
    {
        $userId = auth()->id();
        if ($userId) {
            Notificacion::delModulo(self::MODULO)
                ->deUsuario($userId)
                ->noLeidas()
                ->update([
                    'leida' => true,
                    'leida_en' => now(),
                ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Vista completa de todas las notificaciones del usuario paginadas.
     */
    public function todas(Request $request)
    {
        $userId = auth()->id();
        $notificaciones = Notificacion::delModulo(self::MODULO)
            ->deUsuario($userId)
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('sgc::public.notificaciones', compact('notificaciones'));
    }
}
