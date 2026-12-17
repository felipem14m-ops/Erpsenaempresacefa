<?php

namespace Modules\SGC\Services\Documentos;

use Illuminate\Support\Str;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\TipoDocumento;

class DocumentoCodigoService
{
    /**
     * Genera el código institucional [PROCESO]-[ÁREA]-[TIPO]-[CONSECUTIVO] (ej: PRO-PEC-GUI-001).
     */
    public function generar(int $procesoId, int $areaId, int $tipoDocId): string
    {
        $area = Area::find($areaId);
        $proceso = Proceso::find($procesoId);
        $tipo = TipoDocumento::find($tipoDocId);

        if (! $area || ! $proceso || ! $tipo) {
            throw new \InvalidArgumentException('El proceso, el área o el tipo documental especificado no existe.');
        }

        $prefijo = implode('-', [
            $this->normalizarSigla($proceso->codigo),
            $this->obtenerSiglasArea($area),
            $this->normalizarSigla($tipo->codigo),
        ]);

        return sprintf('%s-%03d', $prefijo, $this->obtenerSiguienteNumero($prefijo));
    }

    /** Limita cada sigla a 8 caracteres para respetar los 30 de documentos.codigo. */
    private function normalizarSigla(?string $codigo): string
    {
        $sigla = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii((string) $codigo)));

        return $sigla !== '' ? substr($sigla, 0, 8) : 'SGC';
    }

    /**
     * Extrae y normaliza las siglas oficiales del área solicitante.
     * Si el área cuenta con código institucional (ej: 'ADM', 'TH', 'TIC'), se sanitiza en mayúsculas.
     * Si no tiene código asignado o es inválido, genera las siglas a partir de las iniciales de su nombre.
     */
    public function obtenerSiglasArea(Area $area): string
    {
        $codigo = trim($area->codigo ?? '');

        if (! empty($codigo)) {
            // Remover prefijos comunes como 'AR-' o 'AREA-' si estuvieran presentes
            $limpio = preg_replace('/^(AR|AREA)[-_]/i', '', $codigo);
            $siglas = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $limpio));

            if (! empty($siglas)) {
                return substr($siglas, 0, 8);
            }
        }

        // Generación alternativa por iniciales del nombre
        $nombre = trim($area->nombre ?? '');
        $palabras = preg_split('/\s+/', $nombre);
        $siglas = '';
        $ignoradas = ['DE', 'DEL', 'LA', 'LAS', 'EL', 'LOS', 'Y', 'EN', 'PARA', 'POR', 'CON'];

        foreach ($palabras as $p) {
            $palabraLimpia = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($p)));
            if (! empty($palabraLimpia) && ! in_array($palabraLimpia, $ignoradas)) {
                $siglas .= mb_substr($palabraLimpia, 0, 1);
            }
        }

        return ! empty($siglas) ? substr($siglas, 0, 6) : 'SGC';
    }

    /**
     * Calcula el siguiente número consecutivo disponible para las siglas de un área.
     * Analiza todos los códigos existentes con el prefijo '{$siglas}-' para extraer el número máximo.
     *
     * @return int Siguiente consecutivo entero (1 si no hay documentos previos).
     */
    public function obtenerSiguienteNumero(string $siglas): int
    {
        $prefijo = strtoupper(trim($siglas)).'-';

        $codigos = Documento::where('codigo', 'LIKE', "{$prefijo}%")
            ->pluck('codigo');

        $maxNumero = 0;

        foreach ($codigos as $cod) {
            // Extraer el número consecutivo al final del prefijo (ej: ADM-001 -> 1, ADM-024 -> 24)
            if (preg_match('/^'.preg_quote($prefijo, '/').'(\d+)$/i', trim($cod), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumero) {
                    $maxNumero = $num;
                }
            }
        }

        return $maxNumero + 1;
    }

    /**
     * Asegura que el código final a persistir sea único.
     * Si el código provisto ya existe en la base de datos o está vacío,
     * autogenera el consecutivo garantizado único.
     */
    public function asegurarCodigoUnico(?string $codigoPropuesto, int $procesoId, int $areaId, int $tipoDocId): string
    {
        $codigoNormalizado = strtoupper(trim($codigoPropuesto ?? ''));

        if (! empty($codigoNormalizado)) {
            $existe = Documento::where('codigo', $codigoNormalizado)->exists();
            if (! $existe) {
                return $codigoNormalizado;
            }
        }

        // Si estaba vacío o ya existía, generar el siguiente consecutivo único
        return $this->generar($procesoId, $areaId, $tipoDocId);
    }
}
