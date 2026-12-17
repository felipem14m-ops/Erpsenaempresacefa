<?php

declare(strict_types=1);

namespace Modules\SGC\Services\Notificaciones;

use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\SGC\Contracts\Notificador;
use Modules\SGC\Enums\TipoNotificacionSgc;

final class NotificadorBD implements Notificador
{
    private const MODULO = 'SGC';

    public function notificarUsuario(
        int $usuarioId,
        TipoNotificacionSgc $tipo,
        string $titulo,
        string $mensaje,
        ?string $entidad = null,
        ?int $entidadId = null
    ): void {
        try {
            DB::table('notificaciones')->insert([
                'usuario_id' => $usuarioId,
                'modulo' => self::MODULO,
                'tipo' => $tipo->value,
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'entidad' => $entidad,
                'entidad_id' => $entidadId,
                'leida' => 0,
                'creado_en' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error("[SGC NotificadorBD] Error al guardar notificación para usuario {$usuarioId}: {$e->getMessage()}");
        }
    }

    public function notificarUsuarios(
        array $usuarioIds,
        TipoNotificacionSgc $tipo,
        string $titulo,
        string $mensaje,
        ?string $entidad = null,
        ?int $entidadId = null
    ): void {
        $usuarioIdsUnicos = array_unique(array_filter($usuarioIds));
        if (empty($usuarioIdsUnicos)) {
            return;
        }

        $now = now();
        $records = [];
        foreach ($usuarioIdsUnicos as $usuarioId) {
            $records[] = [
                'usuario_id' => $usuarioId,
                'modulo' => self::MODULO,
                'tipo' => $tipo->value,
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'entidad' => $entidad,
                'entidad_id' => $entidadId,
                'leida' => 0,
                'creado_en' => $now,
            ];
        }

        try {
            DB::table('notificaciones')->insert($records);
        } catch (\Throwable $e) {
            Log::error("[SGC NotificadorBD] Error al guardar notificaciones masivas: {$e->getMessage()}");
        }
    }

    public function enviar(
        User|int $usuario,
        TipoNotificacionSgc $tipo,
        string $titulo,
        string $mensaje,
        ?string $entidad = null,
        ?int $entidadId = null,
        ?string $url = null
    ): Notificacion {
        $usuarioId = $usuario instanceof User ? $usuario->id : $usuario;

        return Notificacion::create([
            'usuario_id' => $usuarioId,
            'modulo' => self::MODULO,
            'tipo' => $tipo->value,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'leida' => 0,
            'creado_en' => now(),
        ]);
    }
}
