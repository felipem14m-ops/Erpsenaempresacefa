<?php

declare(strict_types=1);

namespace Modules\SGC\Enums;

enum EstadoDocumento: string
{
    case BORRADOR = 'borrador';
    case EN_REVISION = 'en_revision';
    case VIGENTE = 'vigente';
    case OBSOLETO = 'obsoleto';

    public const ETIQUETA_DEFAULT = 'Sin estado';

    public const BADGE_CLASS_DEFAULT = 'badge-sgc-sin-estado bg-light text-secondary border';

    public const ICONO_DEFAULT = 'fas fa-circle-question';

    public function etiqueta(): string
    {
        return match ($this) {
            self::BORRADOR => 'Borrador',
            self::EN_REVISION => 'En Revisión',
            self::VIGENTE => 'Vigente',
            self::OBSOLETO => 'Obsoleto',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::BORRADOR => 'badge-sgc-borrador bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::EN_REVISION => 'badge-sgc-en-revision bg-primary-subtle text-primary border border-primary-subtle',
            self::VIGENTE => 'badge-sgc-vigente bg-success-subtle text-success border border-success-subtle',
            self::OBSOLETO => 'badge-sgc-obsoleto bg-light text-secondary border',
        };
    }

    /**
     * @deprecated Utilizar badgeClass() para aplicar estilos mediante clases CSS desacopladas.
     */
    public function badgeStyle(): string
    {
        return match ($this) {
            self::BORRADOR => 'background-color: #fef3c7; color: #b45309; border: 1px solid rgba(245, 158, 11, 0.2);',
            self::EN_REVISION => 'background-color: #EDF1F7; color: #1A2B4C; border: 1px solid rgba(29, 78, 216, 0.2);',
            self::VIGENTE => 'background-color: #EAF2EC; color: #2E6F40; border: 1px solid rgba(46, 111, 64, 0.2);',
            self::OBSOLETO => 'background-color: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0;',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::BORRADOR => 'fas fa-pen-ruler',
            self::EN_REVISION => 'fas fa-clock',
            self::VIGENTE => 'fas fa-circle-check',
            self::OBSOLETO => 'fas fa-box-archive',
        };
    }

    public static function etiquetaDefault(): string
    {
        return self::ETIQUETA_DEFAULT;
    }

    public static function badgeClassDefault(): string
    {
        return self::BADGE_CLASS_DEFAULT;
    }

    public static function iconoDefault(): string
    {
        return self::ICONO_DEFAULT;
    }

    /**
     * Resuelve de forma segura la etiqueta legible de un estado, aplicando fallback neutro.
     */
    public static function resolverEtiqueta(self|string|null $estado): string
    {
        $enum = $estado instanceof self ? $estado : self::tryFromLenient($estado);

        return $enum?->etiqueta() ?? self::etiquetaDefault();
    }

    /**
     * Resuelve de forma segura la clase CSS del badge de un estado, aplicando fallback neutro.
     */
    public static function resolverBadgeClass(self|string|null $estado): string
    {
        $enum = $estado instanceof self ? $estado : self::tryFromLenient($estado);

        return $enum?->badgeClass() ?? self::badgeClassDefault();
    }

    /**
     * Resuelve de forma segura el icono FontAwesome de un estado, aplicando fallback neutro.
     */
    public static function resolverIcono(self|string|null $estado): string
    {
        $enum = $estado instanceof self ? $estado : self::tryFromLenient($estado);

        return $enum?->icono() ?? self::iconoDefault();
    }

    public function puedeTransicionarA(self $nuevo): bool
    {
        return match ($this) {
            self::BORRADOR => in_array($nuevo, [self::EN_REVISION, self::VIGENTE], true),
            self::EN_REVISION => in_array($nuevo, [self::VIGENTE, self::BORRADOR], true),
            self::VIGENTE => $nuevo === self::OBSOLETO,
            self::OBSOLETO => false,
        };
    }

    public static function tryFromLenient(?string $value): ?self
    {
        if (! $value) {
            return null;
        }

        $clean = strtolower(trim($value));
        $clean = str_replace([' ', '-', 'ó'], ['_', '_', 'o'], $clean);

        return self::tryFrom($clean);
    }
}
