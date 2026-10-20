<?php

declare(strict_types=1);

namespace Modules\SGC\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Models\Solicitud;

final class SolicitudPolicy
{
    use HandlesAuthorization;

    /**
     * Determina si el usuario puede ver la solicitud.
     * Un Líder de Área solo puede ver las solicitudes radicadas por él.
     * Los revisores con permiso verán toda la cola.
     */
    public function view(User $user, Solicitud $solicitud): bool
    {
        // Revisor o administrador con permisos
        if (
            $user->tieneAccesoModulo('SGC', 'aprobar_solicitud') ||
            $user->tieneAccesoModulo('SGC', 'rechazar_solicitud') ||
            $user->tieneAccesoModulo('SGC', 'gestionar_roles_permisos')
        ) {
            return true;
        }

        // Líder de Área: solo las propias
        return (int) $solicitud->solicitado_por === (int) $user->id;
    }

    public function before(User $user, string $ability): ?bool
    {
        if ($user->rol_id === 1 || $user->hasSuperAdmin()) {
            if (in_array($ability, ['resolver', 'evaluar'])) {
                return null;
            }

            return true;
        }

        return null;
    }

    /**
     * Determina si el usuario tiene autorización para resolver (aprobar o rechazar) la solicitud.
     * Solo se puede resolver si la solicitud se encuentra activa (no resuelta / no aprobada).
     */
    public function resolver(User $user, Solicitud $solicitud): bool
    {
        if (! $solicitud->estaActiva()) {
            return false;
        }

        return $user->rol_id === 1
            || $user->hasSuperAdmin()
            || $user->tieneAccesoModulo('SGC', 'aprobar_solicitud')
            || $user->tieneAccesoModulo('SGC', 'rechazar_solicitud');
    }

    /**
     * Alias para evaluar/revisar la solicitud.
     */
    public function evaluar(User $user, Solicitud $solicitud): bool
    {
        return $this->resolver($user, $solicitud);
    }
}
