<?php

namespace Modules\SGC\Http\Requests\Permiso;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class PermisoSGCRequest
 * 
 * PermisoSGCRequest
 * Esto sirve para validar los datos de creación o edición de permisos del sistema SGC.
 */
class PermisoSGCRequest extends FormRequest
{
    /**
     * authorize
     * Esto sirve para verificar si el usuario autenticado tiene autorización para gestionar permisos del SGC.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     * Esto sirve para definir las reglas de validación (acción obligatoria, descripción opcional y módulo fijado en SGC).
     */
    public function rules(): array
    {
        return [
            'accion'      => 'required|string|max:60',
            'descripcion' => 'nullable|string|max:255',
            'modulo'      => 'required|string|in:SGC',
        ];
    }

    /**
     * prepareForValidation
     * Esto sirve para forzar e inyectar el valor del módulo 'SGC' antes de validar la petición, garantizando la seguridad.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['modulo' => 'SGC']);
    }

    /**
     * messages
     * Esto sirve para personalizar los mensajes de error en español para la validación del permiso.
     */
    public function messages(): array
    {
        return [
            'accion.required' => 'El nombre de la acción del permiso es obligatorio.',
            'accion.max'      => 'El nombre de la acción no puede superar los 60 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 255 caracteres.',
            'modulo.in'       => 'El permiso debe pertenecer exclusivamente al módulo SGC.',
        ];
    }
}
