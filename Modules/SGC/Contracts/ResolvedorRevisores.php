<?php

declare(strict_types=1);

namespace Modules\SGC\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

interface ResolvedorRevisores
{
    /**
     * Resuelve y retorna la lista de usuarios activos con permisos para aprobar/revisar solicitudes.
     * En caso de no existir usuarios configurados, devuelve colección vacía y ejecuta fallback.
     *
     * @return Collection<int, User>
     */
    public function obtenerRevisores(): Collection;
}
