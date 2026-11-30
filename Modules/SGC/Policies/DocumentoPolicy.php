<?php

declare(strict_types=1);

namespace Modules\SGC\Policies;

use App\Models\User;
use Modules\SGC\Models\Documento;

final class DocumentoPolicy
{
    /** Permisos de gestión que requieren trabajar con borradores y documentos en revisión. */
    private const PERMISOS_GESTION = [
        'crear_documento',
        'editar_documento',
        'gestionar_versiones',
        'aprobar_solicitud',
        'rechazar_solicitud',
        'gestionar_roles_permisos',
    ];

    /**
     * Quien solo consulta (por ejemplo, un Líder de Área) accede únicamente a documentos vigentes.
     */
    public function view(User $user, Documento $documento): bool
    {
        return $documento->esVigente() || $this->verNoPublicados($user);
    }

    /**
     * Determina si el usuario puede ver documentos no vigentes y versiones sin publicar.
     */
    public function verNoPublicados(User $user): bool
    {
        foreach (self::PERMISOS_GESTION as $permiso) {
            if ($user->tieneAccesoModulo('SGC', $permiso)) {
                return true;
            }
        }

        return false;
    }
}
