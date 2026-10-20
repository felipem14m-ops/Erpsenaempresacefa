<?php

declare(strict_types=1);

namespace Modules\SGC\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Translation\PotentiallyTranslatedString;

final class UnicoResponsableCalidadActivo implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignorarUsuarioId = null
    ) {}

    /**
     * Valida que no exista más de un Responsable de Calidad activo en el sistema.
     *
     * @param  mixed  $value  El ID o slug del rol que se intenta asignar.
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $slugResponsable = (string) config('sgc.rol_responsable_calidad', 'responsable_calidad');

        // Resolver si $value corresponde al rol de responsable de calidad
        $esRolResponsable = false;

        if (is_numeric($value)) {
            $rol = DB::table('roles')->where('id', (int) $value)->first();
            if ($rol && ($rol->slug === $slugResponsable || $rol->nombre === $slugResponsable)) {
                $esRolResponsable = true;
            }
        } elseif (is_string($value) && ($value === $slugResponsable || strtolower($value) === strtolower($slugResponsable))) {
            $esRolResponsable = true;
        }

        if (! $esRolResponsable) {
            return;
        }

        $query = User::where('activo', 1)
            ->whereHas('rol', function ($q) use ($slugResponsable) {
                $q->where('slug', $slugResponsable)
                    ->orWhere('nombre', $slugResponsable);
            });

        if ($this->ignorarUsuarioId !== null) {
            $query->where('id', '!=', $this->ignorarUsuarioId);
        }

        if ($query->exists()) {
            $fail('Ya existe un Responsable de Calidad activo. Desactívalo antes de asignar este rol a otro usuario.');
        }
    }
}
