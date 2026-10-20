<?php

declare(strict_types=1);

namespace Modules\SGC\Exceptions;

use DomainException;

final class DocumentoConSolicitudActiva extends DomainException
{
    public static function crear(string $codigoDoc, string $numeroSolicitud): self
    {
        return new self("Ya existe una solicitud en trámite sobre este documento. (Documento: {$codigoDoc}, Solicitud activa: {$numeroSolicitud}).");
    }
}
