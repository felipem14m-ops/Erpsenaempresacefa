<?php

declare(strict_types=1);

namespace Modules\SGC\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Modules\SGC\Enums\FormatoExportacion;
use Modules\SGC\Enums\TipoReporte;

/**
 * GenerarReporteRequest
 * Valida los parámetros del formulario de reportes.
 * Las reglas de fechas varían según el tipo de reporte seleccionado.
 */
final class GenerarReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorización ya delegada a middleware acceso.modulo
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tipo = $this->enum('tipo_reporte', TipoReporte::class);
        $requierePeriodo = $tipo?->requierePeriodo() ?? false;

        return [
            'tipo_reporte' => ['required', 'string', 'in:' . implode(',', array_column(TipoReporte::cases(), 'value'))],
            'formato'      => ['required', 'string', 'in:' . implode(',', array_column(FormatoExportacion::cases(), 'value'))],
            'desde'        => [$requierePeriodo ? 'required' : 'nullable', 'date'],
            'hasta'        => [$requierePeriodo ? 'required' : 'nullable', 'date', 'after_or_equal:desde'],
            'proceso_id'   => ['nullable', 'integer', 'exists:procesos,id'],
            'area_id'      => ['nullable', 'integer', 'exists:areas,id'],
            'tipo_doc_id'  => ['nullable', 'integer', 'exists:tipos_documento,id'],
            'estado'       => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tipo_reporte.required' => 'Seleccione el tipo de reporte.',
            'tipo_reporte.in'       => 'El tipo de reporte seleccionado no es válido.',
            'formato.required'      => 'Seleccione el formato de exportación.',
            'formato.in'            => 'El formato seleccionado no es válido.',
            'desde.required'        => 'Seleccione el período de análisis para generar este reporte.',
            'hasta.required'        => 'Seleccione el período de análisis para generar este reporte.',
            'hasta.after_or_equal'  => 'El rango de fechas no es válido: la fecha inicial no puede ser posterior a la fecha final.',
        ];
    }

    /**
     * Construye el DTO FiltrosReporte a partir de los datos validados.
     */
    public function toFiltros(): \Modules\SGC\DTOs\FiltrosReporte
    {
        /** @var TipoReporte $tipo */
        $tipo    = TipoReporte::from($this->validated('tipo_reporte'));
        /** @var FormatoExportacion $formato */
        $formato = FormatoExportacion::from($this->validated('formato'));

        return new \Modules\SGC\DTOs\FiltrosReporte(
            tipo: $tipo,
            formato: $formato,
            desde: $this->filled('desde') ? Carbon::parse($this->input('desde'))->startOfDay() : null,
            hasta: $this->filled('hasta') ? Carbon::parse($this->input('hasta'))->endOfDay() : null,
            procesoId: $this->filled('proceso_id') ? (int) $this->input('proceso_id') : null,
            areaId: $this->filled('area_id') ? (int) $this->input('area_id') : null,
            tipoDocId: $this->filled('tipo_doc_id') ? (int) $this->input('tipo_doc_id') : null,
            estado: $this->input('estado'),
        );
    }
}
