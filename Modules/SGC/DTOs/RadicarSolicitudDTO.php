<?php

declare(strict_types=1);

namespace Modules\SGC\DTOs;

use Illuminate\Http\UploadedFile;
use Modules\SGC\Enums\TipoSolicitud;

final readonly class RadicarSolicitudDTO
{
    public function __construct(
        public TipoSolicitud $tipo,
        public int $solicitadoPor,
        public string $justificacion,
        public ?int $documentoId = null,
        public ?string $nombrePropuesto = null,
        public ?int $procesoId = null,
        public ?int $areaId = null,
        public ?int $tipoDocId = null,
        public ?string $descripcionCambio = null,
        public ?UploadedFile $archivo = null,
    ) {}
}
