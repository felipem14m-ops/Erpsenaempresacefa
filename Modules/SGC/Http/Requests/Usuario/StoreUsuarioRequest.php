<?php

namespace Modules\SGC\Http\Requests\Usuario;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SGC\Rules\UnicoResponsableCalidadActivo;

/**
 * Class StoreUsuarioRequest
 *
 * StoreUsuarioRequest
 * Esto sirve para validar los datos de registro de un nuevo usuario y su asignación de rol en el sistema.
 */
class StoreUsuarioRequest extends FormRequest
{
    /**
     * authorize
     * Esto sirve para determinar si el usuario autenticado tiene permisos para crear usuarios.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     * Esto sirve para definir las reglas de validación (nombre, usuario único, correo único, rol válido y longitud de contraseña).
     */
    public function rules(): array
    {
        return [
            'nombre_completo' => 'required|string|max:255',
            'nombre_usuario' => 'required|string|max:255|unique:usuarios,nombre_usuario',
            'correo' => 'required|string|email|max:255|unique:usuarios,correo',
            'rol_id' => array_merge(
                ['required', 'exists:roles,id'],
                $this->boolean('activo', true) ? [new UnicoResponsableCalidadActivo] : []
            ),
            'password' => 'required|string|min:8',
            'activo' => 'nullable|boolean',
        ];
    }

    /**
     * messages
     * Esto sirve para personalizar los mensajes de error en español para el formulario de creación de usuario.
     */
    public function messages(): array
    {
        return [
            'nombre_completo.required' => 'El nombre completo es obligatorio.',
            'nombre_usuario.required' => 'El nombre de usuario es obligatorio.',
            'nombre_usuario.unique' => 'El nombre de usuario ya se encuentra registrado.',
            'correo.required' => 'El correo electrónico institucional es obligatorio.',
            'correo.email' => 'Debe ingresar un correo electrónico válido.',
            'correo.unique' => 'El correo electrónico ya está registrado en el sistema.',
            'rol_id.required' => 'Debe seleccionar un rol para el usuario.',
            'rol_id.exists' => 'El rol seleccionado no es válido.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ];
    }
}
