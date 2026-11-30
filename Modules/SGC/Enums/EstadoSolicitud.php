<?php

declare(strict_types=1);

namespace Modules\SGC\Enums;

enum EstadoSolicitud: string
{
    case RADICADA = 'radicada';
    case EN_REVISION = 'en_revision';
    case APROBADA = 'aprobada';
    case RECHAZADA = 'rechazada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::RADICADA => 'Radicada',
            self::EN_REVISION => 'En Revisión',
            self::APROBADA => 'Aprobada',
            self::RECHAZADA => 'Rechazada',
        };
    }

    public function etiquetaLider(): string
    {
        return match ($this) {
            self::RADICADA => 'Radicada',
            self::EN_REVISION => 'En Revisión',
            self::APROBADA => 'Aprobada',
            self::RECHAZADA => 'Con Observaciones',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::RADICADA => 'fas fa-clock',
            self::EN_REVISION => 'fas fa-spinner fa-spin',
            self::APROBADA => 'fas fa-circle-check',
            self::RECHAZADA => 'fas fa-circle-xmark',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::RADICADA => 'text-secondary bg-light border',
            self::EN_REVISION => 'text-warning-emphasis bg-warning-subtle',
            self::APROBADA => 'text-success bg-success-subtle',
            self::RECHAZADA => 'text-danger bg-danger-subtle',
        };
    }

    public function badgeStyle(): string
    {
        return match ($this) {
            self::RADICADA => 'background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;',
            self::EN_REVISION => 'background-color: #fef9e7; color: #a16207; border: 1px solid rgba(234, 179, 8, 0.35);',
            self::APROBADA => 'background-color: #EAF2EC; color: #2E6F40; border: 1px solid rgba(46, 111, 64, 0.25);',
            self::RECHAZADA => 'background-color: #fff1f2; color: #b91c1c; border: 1px solid rgba(239, 68, 68, 0.35);',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::RADICADA => '#1A2B4C',
            self::EN_REVISION => '#d97706',
            self::APROBADA => '#2E6F40',
            self::RECHAZADA => '#dc2626',
        };
    }

    public function esTerminal(): bool
    {
        return in_array($this, [self::APROBADA, self::RECHAZADA], true);
    }

    public function esActiva(): bool
    {
        return in_array($this, [self::RADICADA, self::EN_REVISION], true);
    }

    public function puedeTransicionarA(self $nuevo): bool
    {
        if ($this->esTerminal()) {
            return false;
        }

        return match ($this) {
            self::RADICADA => in_array($nuevo, [self::EN_REVISION, self::APROBADA, self::RECHAZADA], true),
            self::EN_REVISION => in_array($nuevo, [self::APROBADA, self::RECHAZADA], true),
            default => false,
        };
    }

    public static function tryFromLenient(?string $value): ?self
    {
        if (! $value) {
            return null;
        }

        $clean = strtolower(trim($value));
        $clean = str_replace([' ', '-', 'ó'], ['_', '_', 'o'], $clean);

        if ($clean === 'pendiente') {
            return self::RADICADA;
        }

        return self::tryFrom($clean);
    }
}
