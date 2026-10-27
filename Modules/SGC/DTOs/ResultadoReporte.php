<?php

declare(strict_types=1);

namespace Modules\SGC\DTOs;

/**
 * ResultadoReporte — DTO de solo lectura
 * Transporta el resultado estructurado de cualquier generador.
 * Los exportadores (PDF/CSV) reciben este DTO, nunca consultas ni modelos.
 */
final readonly class ResultadoReporte
{
    /**
     * @param  string                  $titulo      Título descriptivo del reporte
     * @param  array<int, string>      $columnas    Encabezados de las columnas
     * @param  array<int, array<mixed>> $filas      Filas de datos (ya calculadas/formateadas)
     * @param  array<string, mixed>    $indicadores Totales, promedios y resúmenes
     * @param  array<string, mixed>    $metadatos   Información adicional (secciones del PDF de auditoría, etc.)
     * @param  FiltrosReporte          $filtros     Filtros originales del reporte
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
            'titulo'     => $this->titulo,
            'columnas'   => $this->columnas,
            'filas'      => $this->filas,
            'indicadores' => $this->indicadores,
            'filtros'    => $this->filtros->toArray(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return hash('sha256', $contenido);
    }
}
