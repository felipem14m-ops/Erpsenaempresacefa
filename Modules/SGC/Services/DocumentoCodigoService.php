<?php

namespace Modules\SGC\Services;

use Illuminate\Support\Str;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Proceso;

class DocumentoCodigoService
{
    /**
     * Genera un código de documento único y correlativo según el área solicitante.
     *
     * @param  Area|int  $area  Modelo de Área o su ID numérico.
     * @return string Código generado y garantizado único (ej: 'ADM-001').
     *
     * @throws \InvalidArgumentException Si el área no existe.
     */
    public function generar(Area|int $area): string
    {
        $areaModel = $area instanceof Area ? $area : Area::find($area);

        if (! $areaModel) {
            throw new \InvalidArgumentException('El área solicitante especificada no existe.');
        }

        $siglas = $this->obtenerSiglasArea($areaModel);
        $siguienteNumero = $this->obtenerSiguienteNumero($siglas);

        // Construir candidato con correlativo de al menos 3 dígitos
        $codigoCandidato = sprintf('%s-%03d', $siglas, $siguienteNumero);

        // Salvaguarda atómica frente a concurrencia o inserciones directas
        while (Documento::where('codigo', $codigoCandidato)->exists()) {
            $siguienteNumero++;
            $codigoCandidato = sprintf('%s-%03d', $siglas, $siguienteNumero);
        }

        return $codigoCandidato;
    }

    /**
     * Genera el siguiente código según proceso, tipo y opcionalmente área.
     */
    public function generarCodigoSiguiente(int $procesoId, int $tipoDocId, ?int $areaId = null): string
    {
        if ($areaId && Area::where('id', $areaId)->exists()) {
            return $this->generar($areaId);
        }

        $proceso = Proceso::find($procesoId);
        $prefijo = $proceso?->codigo ?? 'DOC';
        $siguiente = $this->obtenerSiguienteNumero($prefijo);

        $codigoCandidato = sprintf('%s-%03d', $prefijo, $siguiente);
        while (Documento::where('codigo', $codigoCandidato)->exists()) {
            $siguiente++;
            $codigoCandidato = sprintf('%s-%03d', $prefijo, $siguiente);
        }

        return $codigoCandidato;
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
    public function asegurarCodigoUnico(?string $codigoPropuesto, Area|int $area): string
    {
        $codigoNormalizado = strtoupper(trim($codigoPropuesto ?? ''));

        if (! empty($codigoNormalizado)) {
            $existe = Documento::where('codigo', $codigoNormalizado)->exists();
            if (! $existe) {
                return $codigoNormalizado;
            }
        }

        // Si estaba vacío o ya existía, generar el siguiente consecutivo único
        return $this->generar($area);
    }
}
