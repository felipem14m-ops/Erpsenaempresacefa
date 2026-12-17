<?php

namespace Modules\SGC\Http\Requests\Version;

use Illuminate\Foundation\Http\FormRequest;

/**
 * StoreVersionRequest
 * Valida el registro manual de una nueva versión de un documento (número, descripción, archivo y estado inicial).
 * La autorización la resuelve el middleware 'acceso.modulo:SGC,gestionar_versiones'.
 */
class StoreVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'documento_id' => 'required|exists:documentos,id',
            'numero_version' => 'required|string|max:20',
            'descripcion_cambio' => 'required|string|min:5',
            'archivo' => 'nullable|file|mimes:pdf,docx,doc,xlsx,xls,pptx,ppt|max:20480',
            'estado' => 'required|in:vigente,borrador,obsoleto,en_revision',
        ];
    }
}
