<?php

namespace Modules\SGC\Http\Requests\Permiso;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class AsignarPermisoSGCRequest
 * 
 * AsignarPermisoSGCRequest
 * Esto sirve para validar los identificadores de rol y permiso al asignar o revocar accesos en el SGC.
 */
class AsignarPermisoSGCRequest extends FormRequest
{
    /**
     * authorize
     * Esto sirve para verificar si el usuario autenticado tiene autorización para gestionar asignaciones de permisos.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     * Esto sirve para definir las reglas de validación (existencia de rol y permiso en la base de datos).
     */
    public function rules(): array
    {
        return [
            'rol_id'     => 'required|exists:roles,id',
            'permiso_id' => 'required|exists:permisos,id',
        ];
    }

    /**
     * messages
     * Esto sirve para personalizar los mensajes de error en español para la asignación de permisos a roles.
     */
    public function messages(): array
    {
        return [
            'rol_id.required'     => 'Debe especificar el rol.',
            'rol_id.exists'       => 'El rol seleccionado no es válido en el sistema.',
            'permiso_id.required' => 'Debe especificar el permiso.',
            'permiso_id.exists'   => 'El permiso seleccionado no es válido en el sistema.',
        ];
    }
}
