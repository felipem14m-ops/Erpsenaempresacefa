<?php

declare(strict_types=1);

namespace Modules\SGC\DTOs;

use Carbon\Carbon;
use Modules\SGC\Enums\FormatoExportacion;
use Modules\SGC\Enums\TipoReporte;

/**
 * FiltrosReporte — DTO de solo lectura
 * Encapsula todos los parámetros de filtrado que el usuario seleccionó.
 * Se pasa a los generadores y se serializa en reportes_generados.
 */
final readonly class FiltrosReporte
{
    public function __construct(
        public TipoReporte $tipo,
        public FormatoExportacion $formato,
        public ?Carbon $desde,
        public ?Carbon $hasta,
        public ?int $procesoId,
        public ?int $areaId,
        public ?int $tipoDocId,
        public ?string $estado,
    ) {}

    /**
     * Serializa los filtros a array para almacenar en la columna JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tipo'       => $this->tipo->value,
            'formato'    => $this->formato->value,
            'desde'      => $this->desde?->toDateString(),
            'hasta'      => $this->hasta?->toDateString(),
            'proceso_id' => $this->procesoId,
            'area_id'    => $this->areaId,
            'tipo_doc_id' => $this->tipoDocId,
            'estado'     => $this->estado,
        ];
    }

    /**
     * Genera una cadena descriptiva del período para encabezados de reportes.
     */
    public function periodoDescripcion(): string
    {
        if ($this->desde && $this->hasta) {
            return sprintf(
                'Del %s al %s',
                $this->desde->format('d/m/Y'),
                $this->hasta->format('d/m/Y'),
            );
        }

        if ($this->desde) {
            return 'Desde ' . $this->desde->format('d/m/Y');
        }

        if ($this->hasta) {
            return 'Hasta ' . $this->hasta->format('d/m/Y');
        }

        return 'Todos los períodos';
    }
}
