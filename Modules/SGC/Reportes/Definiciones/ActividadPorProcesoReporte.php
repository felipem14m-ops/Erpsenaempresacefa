<?php

declare(strict_types=1);

namespace Modules\SGC\Reportes\Definiciones;

use Illuminate\Support\Facades\DB;
use Modules\SGC\Contracts\GeneradorReporte;
use Modules\SGC\DTOs\FiltrosReporte;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Exceptions\FalloGeneracionReporte;

/**
 * ActividadPorProcesoReporte
 * Reporte 3 de HU-12: resumen estadístico por proceso en un período.
 *
 * Criterios adoptados:
 * - "Documentos vigentes": conteo actual (al momento de generar), sin filtro de fecha.
 * - "Solicitudes radicadas": con `creado_en` dentro del período.
 * - "Actualizaciones realizadas": versiones publicadas (estado=vigente) con
 *   `fecha_publicacion` dentro del período, cuyo documento ya existía antes.
 * - "Tiempo promedio de aprobación": promedio en horas de (fecha_resolucion - fecha_radicacion)
 *   de solicitudes con estado='aprobada' y fecha_resolucion dentro del período.
 *   Se formatea como "Xd Yh" para legibilidad.
 * - Procesos sin actividad aparecen con ceros.
 * - Totales generales al final.
 *
 * Todas las consultas son agregadas en SQL (GROUP BY), no en PHP.
 */
final class ActividadPorProcesoReporte implements GeneradorReporte
{
    public function generar(FiltrosReporte $filtros): ResultadoReporte
    {
        try {
            $desde = $filtros->desde?->startOfDay()->toDateTimeString();
            $hasta = $filtros->hasta?->endOfDay()->toDateTimeString();

            // ── 1. Procesos base ─────────────────────────────────────────────
            $procesos = DB::table('procesos')->orderBy('nombre')->select('id', 'nombre')->get();

            // ── 2. Documentos vigentes por proceso (snapshot actual) ──────────
            $vigentes = DB::table('documentos')
                ->where('estado', EstadoDocumento::VIGENTE->value)
                ->selectRaw('proceso_id, COUNT(*) as total')
                ->groupBy('proceso_id')
                ->pluck('total', 'proceso_id');

            // ── 3. Solicitudes radicadas en el período ────────────────────────
            $queryRad = DB::table('solicitudes')
                ->selectRaw('proceso_id, COUNT(*) as total')
                ->groupBy('proceso_id');

            if ($desde) {
                $queryRad->where('creado_en', '>=', $desde);
            }
            if ($hasta) {
                $queryRad->where('creado_en', '<=', $hasta);
            }
            $radicadas = $queryRad->pluck('total', 'proceso_id');

            // ── 4. Actualizaciones: versiones vigentes publicadas en el período ─
            $queryActu = DB::table('versiones_doc as vd')
                ->join('documentos as d', 'vd.documento_id', '=', 'd.id')
                ->where('vd.estado', EstadoDocumento::VIGENTE->value)
                ->selectRaw('d.proceso_id, COUNT(*) as total')
                ->groupBy('d.proceso_id');

            if ($desde) {
                $queryActu->where('vd.fecha_publicacion', '>=', $desde);
            }
            if ($hasta) {
                $queryActu->where('vd.fecha_publicacion', '<=', $hasta);
            }
            $actualizaciones = $queryActu->pluck('total', 'proceso_id');

            // ── 5. Tiempo promedio de aprobación (segundos) ───────────────────
            $duracion = DB::getDriverName() === 'sqlite'
                ? "strftime('%s', fecha_resolucion) - strftime('%s', fecha_radicacion)"
                : 'TIMESTAMPDIFF(SECOND, fecha_radicacion, fecha_resolucion)';
            $queryProm = DB::table('solicitudes')
                ->where('estado', EstadoSolicitud::APROBADA->value)
                ->whereNotNull('fecha_resolucion')
                ->whereNotNull('fecha_radicacion')
                ->selectRaw("proceso_id, AVG({$duracion}) as promedio_seg")
                ->groupBy('proceso_id');

            if ($desde) {
                $queryProm->where('fecha_resolucion', '>=', $desde);
            }
            if ($hasta) {
                $queryProm->where('fecha_resolucion', '<=', $hasta);
            }
            $promedios = $queryProm->pluck('promedio_seg', 'proceso_id');

            // Sin movimientos en el período el reporte está vacío; los vigentes son una foto actual.
            $sinActividad = $radicadas->isEmpty() && $actualizaciones->isEmpty() && $promedios->isEmpty();

            // ── 6. Ensamblar filas ────────────────────────────────────────────
            $filas = [];
            $totVigentes = 0;
            $totRad = 0;
            $totActu = 0;

            foreach ($procesos as $proceso) {
                $v = (int) ($vigentes[$proceso->id] ?? 0);
                $r = (int) ($radicadas[$proceso->id] ?? 0);
                $a = (int) ($actualizaciones[$proceso->id] ?? 0);
                $ps = $promedios[$proceso->id] ?? null;

                $promLabel = $ps !== null
                    ? $this->formatearSegundos((int) round((float) $ps))
                    : '—';

                $filas[] = [$proceso->nombre, $v, $r, $a, $promLabel];

                $totVigentes += $v;
                $totRad += $r;
                $totActu += $a;
            }

            // Fila de totales al final
            $filas[] = ['TOTALES', $totVigentes, $totRad, $totActu, '—'];

            $indicadores = [
                'total_procesos' => $procesos->count(),
                'total_vigentes' => $totVigentes,
                'total_radicadas' => $totRad,
                'total_actualizaciones' => $totActu,
                'periodo' => $filtros->periodoDescripcion(),
                'generado_en' => now()->timezone('America/Bogota')->format('d/m/Y H:i'),
            ];

            return new ResultadoReporte(
                titulo: 'Actividad por Proceso',
                columnas: ['Proceso', 'Docs. Vigentes', 'Solicitudes Radicadas', 'Actualizaciones', 'Tiempo Prom. Aprobación'],
                filas: $sinActividad ? [] : $filas,
                indicadores: $indicadores,
                metadatos: ['fila_totales' => true],
                filtros: $filtros,
            );
        } catch (\Throwable $e) {
            throw FalloGeneracionReporte::porCausa('ActividadPorProceso: '.$e->getMessage(), $e);
        }
    }

    /** Convierte segundos a formato "Xd Yh" legible. */
    private function formatearSegundos(int $segundos): string
    {
        if ($segundos <= 0) {
            return '< 1h';
        }
        $dias = intdiv($segundos, 86400);
        $horas = intdiv($segundos % 86400, 3600);

        if ($dias > 0) {
            return "{$dias}d {$horas}h";
        }

        $mins = intdiv($segundos % 3600, 60);

        return $horas > 0 ? "{$horas}h {$mins}m" : "{$mins}m";
    }
}
