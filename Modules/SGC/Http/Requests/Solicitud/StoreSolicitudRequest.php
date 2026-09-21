<?php

namespace Modules\SGC\Http\Requests\Solicitud;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class StoreSolicitudRequest
 * 
 * StoreSolicitudRequest
 * Esto sirve para validar los datos de radicación de una solicitud de creación, modificación o eliminación documental en el SGC.
 */
class StoreSolicitudRequest extends FormRequest
{
    /**
     * authorize
     * Esto sirve para determinar si el usuario autenticado puede radicar solicitudes documentales.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     * Esto sirve para definir las reglas de validación (tipo de solicitud, justificación, proceso, área, adjunto y validación del evaluador asignado).
     */
    public function rules(): array
    {
        return [
            'tipo'              => 'required|in:creacion,modificacion,eliminacion,Creación,Modificación,Eliminación,Creacion,Modificacion,Eliminacion',
            'proceso_id'        => 'required|exists:procesos,id',
            'area_id'           => 'required|exists:areas,id',
            'tipo_doc_id'       => 'nullable|exists:tipos_documento,id',
            'documento_id'      => 'nullable|exists:documentos,id',
            'nombre_propuesto'  => 'nullable|string|max:255',
            'descripcion_cambio'=> 'nullable|string',
            'justificacion'     => 'required|string|min:10',
            'adjunto'           => 'nullable|file|mimes:pdf,docx,doc,xlsx,xls,png,jpg|max:20480',
            'asignado_a'        => [
                'required',
                'integer',
                'exists:usuarios,id',
                function ($attribute, $value, $fail) {
                    if (!$value) {
                        return;
                    }
                    $usuario = \App\Models\User::with('rol.permisos')->find($value);
                    if (!$usuario || !$usuario->activo) {
                        $fail('El evaluador seleccionado no es un usuario activo en el sistema.');
                        return;
                    }

                    $tienePermiso = $usuario->tieneAccesoModulo('SGC', 'aprobar_solicitud')
                        || $usuario->tieneAccesoModulo('SGC', 'evaluar_solicitud');

                    if (!$tienePermiso) {
                        $fail('El usuario seleccionado no cuenta con los permisos necesarios para evaluar y aprobar solicitudes en el SGC.');
                    }
                },
            ],
        ];
    }

    /**
     * messages
     * Esto sirve para personalizar los mensajes de validación en español al radicar una solicitud documental.
     */
    public function messages(): array
    {
        return [
            'tipo.required'         => 'Debe seleccionar el tipo de solicitud (Creación, Modificación o Eliminación).',
            'tipo.in'               => 'El tipo de solicitud seleccionado no es válido.',
            'proceso_id.required'   => 'Debe seleccionar el proceso correspondiente.',
            'proceso_id.exists'     => 'El proceso seleccionado no existe.',
            'area_id.required'      => 'Debe seleccionar el área solicitante.',
            'area_id.exists'        => 'El área seleccionada no existe.',
            'justificacion.required'=> 'La justificación de la solicitud es obligatoria.',
            'justificacion.min'     => 'La justificación debe contener al menos 10 caracteres explicativos.',
            'adjunto.mimes'         => 'El archivo borrador debe estar en formato PDF, Word, Excel o Imagen.',
            'adjunto.max'           => 'El archivo borrador no puede superar los 20 MB.',
            'asignado_a.required'   => 'Debe seleccionar obligatoriamente a qué evaluador se asignará la solicitud.',
            'asignado_a.exists'     => 'El evaluador seleccionado no existe en el sistema.',
        ];
    }
}
