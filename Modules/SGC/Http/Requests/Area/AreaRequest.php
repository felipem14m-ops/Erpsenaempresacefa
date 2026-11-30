<?php

namespace Modules\SGC\Http\Requests\Area;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class AreaRequest
 *
 * AreaRequest
 * Esto sirve para validar los datos de entrada al crear o actualizar un área en el módulo SGC.
 */
class AreaRequest extends FormRequest
{
    /**
     * authorize
     * Esto sirve para determinar si el usuario autenticado tiene permisos para ejecutar esta solicitud de validación.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     * Esto sirve para definir las reglas de validación (código único, nombre, proceso asociado, imagen opcional) para crear o editar un área.
     */
    public function rules(): array
    {
        $areaId = $this->route('area')?->id ?? $this->route('area');

        return [
            'codigo' => 'required|string|max:20|unique:areas,codigo,'.($areaId ?? 'NULL').',id',
            'nombre' => 'required|string|max:100',
            'proceso_id' => 'required|exists:procesos,id',
            'activo' => 'nullable|boolean',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    /**
     * messages
     * Esto sirve para personalizar los mensajes de error en español para las validaciones del formulario de área.
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'El código del área es obligatorio.',
            'codigo.unique' => 'El código ingresado ya se encuentra registrado para otra área.',
            'codigo.max' => 'El código no puede superar los 20 caracteres.',
            'nombre.required' => 'El nombre del área es obligatorio.',
            'nombre.max' => 'El nombre del área no puede superar los 100 caracteres.',
            'proceso_id.required' => 'Debe seleccionar el proceso al que pertenece esta área.',
            'proceso_id.exists' => 'El proceso seleccionado no es válido en el sistema.',
            'imagen.image' => 'El archivo cargado debe ser una imagen válida.',
            'imagen.mimes' => 'Solo se aceptan imágenes en formato JPG, PNG o WebP.',
            'imagen.max' => 'La imagen no puede superar los 2 MB de tamaño.',
        ];
    }
}
