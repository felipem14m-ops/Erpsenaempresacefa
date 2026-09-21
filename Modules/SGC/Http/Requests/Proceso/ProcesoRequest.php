<?php

namespace Modules\SGC\Http\Requests\Proceso;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class ProcesoRequest
 * 
 * ProcesoRequest
 * Esto sirve para validar los datos de entrada al crear o actualizar un proceso en el mapa de procesos del SGC.
 */
class ProcesoRequest extends FormRequest
{
    /**
     * authorize
     * Esto sirve para determinar si el usuario autenticado tiene permisos para gestionar procesos.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     * Esto sirve para definir las reglas de validación (código único, nombre y descripción) de un proceso.
     */
    public function rules(): array
    {
        $procesoId = $this->route('proceso')?->id ?? $this->route('proceso');

        return [
            'codigo'      => 'required|string|max:20|unique:procesos,codigo,' . ($procesoId ?? 'NULL') . ',id',
            'nombre'      => 'required|string|max:100',
            'descripcion' => 'nullable|string|max:255',
            'activo'      => 'nullable|boolean',
        ];
    }

    /**
     * messages
     * Esto sirve para personalizar los mensajes de error en español para la validación de procesos.
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'El código del proceso es obligatorio.',
            'codigo.unique'   => 'El código ingresado ya se encuentra registrado para otro proceso.',
            'codigo.max'      => 'El código no puede superar los 20 caracteres.',
            'nombre.required' => 'El nombre del proceso es obligatorio.',
            'nombre.max'      => 'El nombre del proceso no puede superar los 100 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 255 caracteres.',
        ];
    }
}
