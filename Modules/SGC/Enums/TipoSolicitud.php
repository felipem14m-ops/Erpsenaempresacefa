<?php

declare(strict_types=1);

namespace Modules\SGC\Enums;

enum TipoSolicitud: string
{
    case CREACION = 'creacion';
    case MODIFICACION = 'modificacion';
    case ELIMINACION = 'eliminacion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::CREACION => 'Creación',
            self::MODIFICACION => 'Modificación',
            self::ELIMINACION => 'Eliminación',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::CREACION => 'fas fa-plus-circle',
            self::MODIFICACION => 'fas fa-pen-to-square',
            self::ELIMINACION => 'fas fa-trash-can',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::CREACION => 'text-primary bg-primary-subtle',
            self::MODIFICACION => 'text-warning-emphasis bg-warning-subtle',
            self::ELIMINACION => 'text-danger bg-danger-subtle',
        };
    }

    public function badgeStyle(): string
    {
        return match ($this) {
            self::CREACION => 'background-color: #EDF1F7; color: #1A2B4C; border: 1px solid #BCC8DC;',
            self::MODIFICACION => 'background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a;',
            self::ELIMINACION => 'background-color: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::CREACION => '#1A2B4C',
            self::MODIFICACION => '#d97706',
            self::ELIMINACION => '#dc2626',
        };
    }

    public static function tryFromLenient(?string $value): ?self
    {
        if (! $value) {
            return null;
        }

        $clean = strtolower(trim($value));
        $clean = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ñ'],
            ['a', 'e', 'i', 'o', 'u', 'n'],
            $clean
        );

        return self::tryFrom($clean);
    }
}
