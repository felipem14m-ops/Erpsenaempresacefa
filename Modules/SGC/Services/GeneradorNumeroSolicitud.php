<?php

declare(strict_types=1);

namespace Modules\SGC\Services;

use Illuminate\Support\Facades\DB;

final class GeneradorNumeroSolicitud
{
    /**
     * Genera el siguiente número de solicitud con formato seguro ante concurrencia:
     * SOL-AAAA-NNNN (ej: SOL-2026-0001)
     */
    public function generar(?int $year = null): string
    {
        $year = $year ?? (int) date('Y');
        $prefijo = "SOL-{$year}-";

        // Consultar con lockForUpdate el último consecutivo del año actual
        $ultimoNumero = DB::table('solicitudes')
            ->where('numero', 'LIKE', "{$prefijo}%")
            ->orderByRaw('CAST(SUBSTRING(numero, 10) AS UNSIGNED) DESC')
            ->lockForUpdate()
            ->value('numero');

        $consecutivo = 1;
        if ($ultimoNumero && preg_match('/^SOL-\d{4}-(\d+)$/', (string) $ultimoNumero, $coincidencias)) {
            $consecutivo = ((int) $coincidencias[1]) + 1;
        }

        return sprintf('%s%04d', $prefijo, $consecutivo);
    }
}
