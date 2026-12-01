<?php

declare(strict_types=1);

namespace Modules\SGC\DTOs;

/**
 * ResultadoReporte — DTO de solo lectura
 * Transporta el resultado estructurado de cualquier generador.
 * Los exportadores (PDF/Excel) reciben este DTO, nunca consultas ni modelos.
 */
final readonly class ResultadoReporte
{
    /**
     * @param  string  $titulo  Título descriptivo del reporte
     * @param  array<int, string>  $columnas  Encabezados de las columnas
     * @param  array<int, array<mixed>>  $filas  Filas de datos (ya calculadas/formateadas)
     * @param  array<string, mixed>  $indicadores  Totales, promedios y resúmenes
     * @param  array<string, mixed>  $metadatos  Información adicional (secciones del PDF de auditoría, etc.)
     * @param  FiltrosReporte  $filtros  Filtros originales del reporte
     */
    public function __construct(
        public string $titulo,
        public array $columnas,
        public array $filas,
        public array $indicadores,
        public array $metadatos,
        public FiltrosReporte $filtros,
    ) {}

    /** ¿El reporte tiene filas de datos? */
    public function tieneDatos(): bool
    {
        return ! empty($this->filas);
    }

    /** Indica si la última fila contiene los totales. */
    public function tieneFilaTotales(): bool
    {
        return $this->tieneDatos() && ($this->metadatos['fila_totales'] ?? false);
    }

    /** Cantidad de registros, sin contar la fila de totales. */
    public function totalRegistros(): int
    {
        return $this->totalFilas() - ($this->tieneFilaTotales() ? 1 : 0);
    }

    /**
     * Indicadores con nombres legibles, sin el período ni la fecha,
     * que ya aparecen en el encabezado.
     *
     * @return array<string, mixed>
     */
    public function indicadoresVisibles(): array
    {
        $nombres = [
            'umbral_dias' => 'Umbral (días)',
            'proximos' => 'Próximos a vencer',
            'versiones_periodo' => 'Versiones del período',
            'eventos_bitacora' => 'Eventos de bitácora',
        ];

        return collect($this->indicadores)
            ->except(['periodo', 'generado_en'])
            ->mapWithKeys(fn ($valor, $clave) => [
                $nombres[$clave] ?? ucfirst(str_replace('_', ' ', $clave)) => $valor,
            ])
            ->all();
    }

    /** Cantidad de filas */
    public function totalFilas(): int
    {
        return count($this->filas);
    }

    /**
     * Genera el hash SHA-256 del contenido del reporte para la firma del sistema.
     * Incluye: título, columnas, filas, indicadores y filtros.
     */
    public function calcularHash(): string
    {
        $contenido = json_encode([
            'titulo' => $this->titulo,
            'columnas' => $this->columnas,
            'filas' => $this->filas,
            'indicadores' => $this->indicadores,
            'filtros' => $this->filtros->toArray(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return hash('sha256', $contenido);
    }
}
