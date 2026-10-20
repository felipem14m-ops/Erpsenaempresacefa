<?php

declare(strict_types=1);

namespace Modules\SGC\Http\Requests\Solicitud;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SGC\DTOs\RadicarSolicitudDTO;
use Modules\SGC\Enums\TipoSolicitud;

/**
 * Class StoreSolicitudRequest
 * Valida los datos de entrada para la radicación de solicitudes documentales.
 * Cumple con validación estricta de formatos (solo PDF y DOCX, máx 50MB) y sin asignación manual de revisor.
 */
class StoreSolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => 'required|in:creacion,modificacion,eliminacion,Creación,Modificación,Eliminación,Creacion,Modificacion,Eliminacion',
            'proceso_id' => 'required|exists:procesos,id',
            'area_id' => 'required|exists:areas,id',
            'tipo_doc_id' => 'nullable|required_if:tipo,creacion,Creación,Creacion|exists:tipos_documento,id',
            'documento_id' => 'nullable|required_if:tipo,modificacion,Modificación,Modificacion,eliminacion,Eliminación,Eliminacion|exists:documentos,id',
            'nombre_propuesto' => 'nullable|required_if:tipo,creacion,Creación,Creacion|string|max:255',
            'descripcion_cambio' => 'nullable|string',
            'justificacion' => 'required|string|min:10',
            // HU-08: Validación estricta solo PDF y DOCX, máx 50MB (51200 KB)
            'adjunto' => 'nullable|file|mimes:pdf,docx|max:51200',
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'Debe seleccionar el tipo de solicitud (Creación, Modificación o Eliminación).',
            'tipo.in' => 'El tipo de solicitud seleccionado no es válido.',
            'proceso_id.required' => 'Debe seleccionar el proceso correspondiente.',
            'proceso_id.exists' => 'El proceso seleccionado no existe.',
            'area_id.required' => 'Debe seleccionar el área solicitante.',
            'area_id.exists' => 'El área seleccionada no existe.',
            'tipo_doc_id.required_if' => 'Debe seleccionar el tipo de documento a crear.',
            'tipo_doc_id.exists' => 'El tipo de documento seleccionado no existe.',
            'documento_id.required_if' => 'Debe seleccionar el documento vigente a modificar o eliminar.',
            'documento_id.exists' => 'El documento seleccionado no existe.',
            'nombre_propuesto.required_if' => 'El nombre propuesto para el nuevo documento es obligatorio.',
            'nombre_propuesto.max' => 'El nombre propuesto no puede superar los 255 caracteres.',
            'justificacion.required' => 'La justificación de la solicitud es obligatoria.',
            'justificacion.min' => 'La justificación debe contener al menos 10 caracteres explicativos.',
            'adjunto.mimes' => 'El formato del archivo no está permitido. Solo se aceptan archivos PDF o DOCX protegidos.',
            'adjunto.max' => 'El archivo adjunto no puede superar el tamaño máximo de 50 MB.',
        ];
    }

    public function toDTO(int $solicitadoPorId): RadicarSolicitudDTO
    {
        $tipoEnum = TipoSolicitud::tryFromLenient($this->input('tipo')) ?? TipoSolicitud::CREACION;

        return new RadicarSolicitudDTO(
            tipo: $tipoEnum,
            solicitadoPor: $solicitadoPorId,
            justificacion: (string) $this->input('justificacion'),
            documentoId: $this->filled('documento_id') ? (int) $this->input('documento_id') : null,
            nombrePropuesto: $this->filled('nombre_propuesto') ? (string) $this->input('nombre_propuesto') : null,
            procesoId: $this->filled('proceso_id') ? (int) $this->input('proceso_id') : null,
            areaId: $this->filled('area_id') ? (int) $this->input('area_id') : null,
            tipoDocId: $this->filled('tipo_doc_id') ? (int) $this->input('tipo_doc_id') : null,
            descripcionCambio: $this->filled('descripcion_cambio') ? (string) $this->input('descripcion_cambio') : null,
            archivo: $this->file('adjunto'),
        );
    }
}
