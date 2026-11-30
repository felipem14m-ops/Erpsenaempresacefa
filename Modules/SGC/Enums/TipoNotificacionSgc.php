<?php

declare(strict_types=1);

namespace Modules\SGC\Enums;

enum TipoNotificacionSgc: string
{
    case SOLICITUD_RADICADA = 'solicitud_radicada';
    case SOLICITUD_EN_REVISION = 'solicitud_en_revision';
    case SOLICITUD_APROBADA = 'solicitud_aprobada';
    case SOLICITUD_RECHAZADA = 'solicitud_rechazada';
    case FALLO_PUBLICACION = 'fallo_publicacion';
    case ALERTA_REVISION = 'alerta_revision';
    case DOCUMENTO_PUBLICADO = 'documento_publicado';

    public function icono(): string
    {
        return match ($this) {
            self::SOLICITUD_RADICADA => 'fas fa-file-circle-plus',
            self::SOLICITUD_EN_REVISION => 'fas fa-clock-rotate-left',
            self::SOLICITUD_APROBADA => 'fas fa-circle-check',
            self::SOLICITUD_RECHAZADA => 'fas fa-circle-xmark',
            self::FALLO_PUBLICACION => 'fas fa-triangle-exclamation',
            self::ALERTA_REVISION => 'fas fa-calendar-exclamation',
            self::DOCUMENTO_PUBLICADO => 'fas fa-file-circle-check',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SOLICITUD_RADICADA => '#1A2B4C', // Azul
            self::SOLICITUD_EN_REVISION => '#d97706', // Ámbar
            self::SOLICITUD_APROBADA => '#2E6F40', // Verde
            self::SOLICITUD_RECHAZADA => '#b91c1c', // Rojo
            self::FALLO_PUBLICACION => '#dc2626', // Rojo alerta
            self::ALERTA_REVISION => '#ea580c', // Naranja
            self::DOCUMENTO_PUBLICADO => '#2E6F40', // Verde SENA
        };
    }
}
