<?php

declare(strict_types=1);

namespace Modules\SGC\Policies;

use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

final class NotificacionPolicy
{
    use HandlesAuthorization;

    /**
     * Un usuario solo puede visualizar o marcar como leída sus propias notificaciones.
     */
    public function update(User $user, Notificacion $notificacion): bool
    {
        return (int) $notificacion->usuario_id === (int) $user->id;
    }
}
