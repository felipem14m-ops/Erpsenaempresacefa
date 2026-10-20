<?php

declare(strict_types=1);

namespace Modules\SGC\Http\Requests\Solicitud;

use Illuminate\Foundation\Http\FormRequest;

class RechazarSolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'observaciones' => 'required|string|min:10',
        ];
    }

    public function messages(): array
    {
        return [
            'observaciones.required' => 'Las observaciones de rechazo son obligatorias.',
            'observaciones.min' => 'Las observaciones de rechazo deben contener al menos 10 caracteres explicativos.',
        ];
    }
}
