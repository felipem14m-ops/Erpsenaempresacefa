<?php

declare(strict_types=1);

namespace Modules\SGC\Contracts;

use App\Models\Notificacion;
use App\Models\User;
use Modules\SGC\Enums\TipoNotificacionSgc;

interface Notificador
{
    /**
     * Envía una notificación interna a un usuario específico en el módulo SGC.
     */
    public function notificarUsuario(
        int $usuarioId,
        TipoNotificacionSgc $tipo,
        string $titulo,
        string $mensaje,
        ?string $entidad = null,
        ?int $entidadId = null
    ): void;

    /**
     * Envía una notificación interna a múltiples usuarios.
     *
     * @param  int[]  $usuarioIds
     */
    public function notificarUsuarios(
        array $usuarioIds,
        TipoNotificacionSgc $tipo,
        string $titulo,
        string $mensaje,
        ?string $entidad = null,
        ?int $entidadId = null
    ): void;

    /**
     * Envía y retorna el modelo de notificación creado.
     */
    public function enviar(
        User|int $usuario,
        TipoNotificacionSgc $tipo,
        string $titulo,
        string $mensaje,
        ?string $entidad = null,
        ?int $entidadId = null,
        ?string $url = null
    ): Notificacion;
}
