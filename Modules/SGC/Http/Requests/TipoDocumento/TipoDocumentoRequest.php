<?php

namespace Modules\SGC\Http\Requests\TipoDocumento;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class TipoDocumentoRequest
 * 
 * TipoDocumentoRequest
 * Esto sirve para validar los datos al registrar o actualizar tipos de documentos (Formatos, Instructivos, Procedimientos, etc.) en el SGC.
 */
class TipoDocumentoRequest extends FormRequest
{
    /**
     * authorize
     * Esto sirve para verificar si el usuario autenticado tiene permisos para gestionar tipos de documentos.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     * Esto sirve para definir las reglas de validación (código/sigla única, nombre y descripción) para los tipos documentales.
     */
    public function rules(): array
    {
        $tipoId = $this->route('tipo_documento')?->id ?? $this->route('tipoDocumento')?->id ?? $this->route('tipo_documento') ?? $this->route('tipoDocumento');

        return [
            'codigo'      => 'required|string|max:20|unique:tipos_documento,codigo,' . ($tipoId ?? 'NULL') . ',id',
            'nombre'      => 'required|string|max:80',
            'descripcion' => 'nullable|string|max:255',
            'activo'      => 'nullable|boolean',
        ];
    }

    /**
     * messages
     * Esto sirve para personalizar los mensajes de error en español para la validación de tipos documentales.
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'La sigla o código del tipo documental es obligatorio (ej: FO, IT, PR, MN, GU).',
            'codigo.unique'   => 'La sigla o código ingresado ya se encuentra registrado para otro tipo documental.',
            'codigo.max'      => 'El código no puede superar los 20 caracteres.',
            'nombre.required' => 'El nombre del tipo documental es obligatorio.',
            'nombre.max'      => 'El nombre no puede superar los 80 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 255 caracteres.',
        ];
    }
}
