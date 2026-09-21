<?php

namespace Modules\SGC\Http\ViewComposers;

use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use App\Models\Notificacion;

/**
 * Class NotificacionesComposer
 * 
 * NotificacionesComposer
 * Esto sirve para compartir automáticamente las notificaciones sin leer del usuario autenticado a todas las vistas del SGC.
 */
class NotificacionesComposer
{
    /**
     * compose
     * Esto sirve para inyectar la colección de notificaciones no leídas en la vista que se está renderizando.
     *
     * @param  View  $view
     * @return void
     */
    public function compose(View $view)
    {
        $notificacionesSinLeer = collect();

        if (Auth::check()) {
            $notificacionesSinLeer = Notificacion::where('usuario_id', Auth::id())
                ->where('leida', false)
                ->orderBy('creado_en', 'desc')
                ->get();
        }

        $view->with('notificacionesSinLeer', $notificacionesSinLeer);
    }
}
