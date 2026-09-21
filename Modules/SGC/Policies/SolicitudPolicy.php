<?php

namespace Modules\SGC\Policies;

use App\Models\User;
use Modules\SGC\Models\Solicitud;
use Illuminate\Auth\Access\HandlesAuthorization;

class SolicitudPolicy
{
    use HandlesAuthorization;

    /**
     * Determina si el usuario tiene autorización para resolver (aprobar o rechazar) la solicitud.
     *
     * Valida que:
     * 1. El usuario tenga permiso en el módulo SGC para aprobar solicitudes ('aprobar_solicitud').
     * 2. La solicitud esté asignada a este usuario específico (solicitudes.asignado_a === user.id).
     * 3. La solicitud esté en estado pendiente ('radicada' o 'en_revision').
     *
     * @param User $user
     * @param Solicitud $solicitud
     * @return bool
     */
    public function resolver(User $user, Solicitud $solicitud): bool
    {
        return $user->tieneAccesoModulo('SGC', 'aprobar_solicitud')
            && (int)$solicitud->asignado_a === (int)$user->id
            && $solicitud->estaPendiente();
    }
}
