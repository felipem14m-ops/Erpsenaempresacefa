<?php

declare(strict_types=1);

namespace Modules\SGC\Http\Requests\Solicitud;

use Illuminate\Foundation\Http\FormRequest;

class AprobarSolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'observaciones' => 'nullable|string',
        ];
    }
}
