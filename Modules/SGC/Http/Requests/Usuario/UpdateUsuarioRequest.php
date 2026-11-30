<?php

namespace Modules\SGC\Http\Requests\Usuario;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SGC\Rules\UnicoResponsableCalidadActivo;

/**
 * Class UpdateUsuarioRequest
 *
 * UpdateUsuarioRequest
 * Esto sirve para validar los datos de edición de un usuario existente, contemplando excepciones de unicidad y contraseña opcional.
 */
class UpdateUsuarioRequest extends FormRequest
{
    /**
     * authorize
     * Esto sirve para verificar si el usuario autenticado tiene permisos para actualizar los datos del usuario.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     * Esto sirve para definir las reglas de validación (nombre, usuario único exceptuando el actual, correo único exceptuando el actual, rol y contraseña opcional).
     */
    public function rules(): array
    {
        $userId = $this->route('user') ?? $this->route('id');

        return [
            'nombre_completo' => 'required|string|max:255',
            'nombre_usuario' => 'required|string|max:255|unique:usuarios,nombre_usuario,'.$userId,
            'correo' => 'required|string|email|max:255|unique:usuarios,correo,'.$userId,
            'rol_id' => array_merge(
                ['required', 'exists:roles,id'],
                $this->boolean('activo') ? [new UnicoResponsableCalidadActivo((int) $userId)] : []
            ),
            'password' => 'nullable|string|min:8',
            'activo' => 'nullable|boolean',
        ];
    }

    /**
     * messages
     * Esto sirve para personalizar los mensajes de validación en español al actualizar el usuario.
     */
    public function messages(): array
    {
        return [
            'nombre_completo.required' => 'El nombre completo es obligatorio.',
            'nombre_usuario.required' => 'El nombre de usuario es obligatorio.',
            'nombre_usuario.unique' => 'El nombre de usuario ya está asignado a otra cuenta.',
            'correo.required' => 'El correo electrónico es obligatorio.',
            'correo.email' => 'Debe ingresar un correo electrónico válido.',
            'correo.unique' => 'El correo electrónico ya está registrado por otro usuario.',
            'rol_id.required' => 'Debe seleccionar un rol para el usuario.',
            'rol_id.exists' => 'El rol seleccionado no es válido.',
            'password.min' => 'Si ingresa una nueva contraseña, debe tener al menos 8 caracteres.',
        ];
    }
}
