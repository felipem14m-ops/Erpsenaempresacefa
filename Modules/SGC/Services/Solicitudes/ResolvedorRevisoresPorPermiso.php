<?php

declare(strict_types=1);

namespace Modules\SGC\Services\Solicitudes;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\SGC\Contracts\ResolvedorRevisores;

final class ResolvedorRevisoresPorPermiso implements ResolvedorRevisores
{
    private const MODULO = 'SGC';

    private const ACCION_APROBAR = 'aprobar_solicitud';

    private const ACCION_ADMIN = 'gestionar_roles_permisos';

    /**
     * Devuelve los usuarios activos con el permiso 'aprobar_solicitud' en el módulo SGC.
     * Si no encuentra ninguno, registra un warning y busca usuarios con 'gestionar_roles_permisos'.
     *
     * @return Collection<int, User>
     */
    public function obtenerRevisores(): Collection
    {
        $revisores = $this->obtenerUsuariosPorPermiso(self::ACCION_APROBAR);

        if ($revisores->isEmpty()) {
            Log::warning(
                '[SGC] No se encontraron usuarios activos con el permiso "'.self::ACCION_APROBAR.
                '" en el módulo SGC. Se recurre a administradores con "'.self::ACCION_ADMIN.'" como contingencia.'
            );

            $administradores = $this->obtenerUsuariosPorPermiso(self::ACCION_ADMIN);

            return $administradores;
        }

        return $revisores;
    }

    /**
     * Consulta usuarios activos asignados a roles que posean la acción indicada en el módulo SGC.
     *
     * @return Collection<int, User>
     */
    public function obtenerUsuariosPorPermiso(string $accion): Collection
    {
        // 1. Obtener los IDs de roles con el permiso en 'rol_permisos'
        $rolesIds = DB::table('rol_permisos')
            ->join('permisos', 'rol_permisos.permiso_id', '=', 'permisos.id')
            ->where('permisos.modulo', self::MODULO)
            ->where('permisos.accion', $accion)
            ->pluck('rol_permisos.rol_id')
            ->unique()
            ->all();

        if (empty($rolesIds)) {
            return collect();
        }

        return User::where('activo', 1)
            ->whereIn('rol_id', $rolesIds)
            ->get();
    }
}
