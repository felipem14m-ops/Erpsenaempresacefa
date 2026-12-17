<?php

namespace Modules\SGC\Http\Requests\Version;

use Illuminate\Foundation\Http\FormRequest;

/**
 * CambiarEstadoVersionRequest
 * Valida el nuevo estado de una versión (vigente, obsoleto, borrador o en revisión).
 * La autorización la resuelve el middleware 'acceso.modulo:SGC,gestionar_versiones'.
 */
class CambiarEstadoVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estado' => 'required|in:vigente,obsoleto,borrador,en_revision',
        ];
    }
}
