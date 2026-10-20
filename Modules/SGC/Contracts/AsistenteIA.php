<?php

declare(strict_types=1);

namespace Modules\SGC\Contracts;

use Modules\SGC\Models\VersionDoc;

interface AsistenteIA
{
    /**
     * Punto de integración para análisis semántico, extracción de palabras clave
     * y resumen ejecutivo asistido por IA (HU-13).
     *
     * @return array{estado: string, resumen?: string, palabras_clave?: array<string>, cambios?: string}
     */
    public function analizar(VersionDoc $version): array;
}
