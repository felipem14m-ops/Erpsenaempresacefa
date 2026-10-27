<?php

declare(strict_types=1);

namespace Modules\SGC\Reportes;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Contracts\GeneradorReporte;
use Modules\SGC\DTOs\FiltrosReporte;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Exceptions\FalloGeneracionReporte;

/**
 * DocumentosProximosVencerReporte
 * Reporte 2 de HU-12: documentos vigentes cuya fecha de próxima revisión
 * cae dentro del umbral (configurable, default 30 días).
 *
 * Criterio adoptado (documentado en SGC_REPORTES_CAMBIOS.md):
 * - Se incluyen los ya vencidos (días restantes negativos) marcados como "Vencido".
 * - Orden: menos días restantes primero (más urgentes primero).
 * - Los que ya vencieron aparecen antes que los próximos a vencer.
 * - El cálculo de días restantes se realiza en esta capa (no en la vista).
 */
final class DocumentosProximosVencerReporte implements GeneradorReporte
{
    public function generar(FiltrosReporte $filtros): ResultadoReporte
    {
        try {
            /** @var int $umbralDias */
            $umbralDias = (int) config('sgc.reportes.umbral_vencimiento_dias', 30);

            $hoy = Carbon::now('America/Bogota')->startOfDay();
            $limite = $hoy->copy()->addDays($umbralDias)->endOfDay();

            $registros = DB::table('documentos as d')
                ->join('procesos as p', 'd.proceso_id', '=', 'p.id')
                ->leftJoin(
                    DB::raw('(SELECT documento_id, MAX(id) as max_id FROM versiones_doc WHERE estado = ? GROUP BY documento_id) as lv'),
                    'd.id',
                    '=',
                    'lv.documento_id',
                )
                ->leftJoin('versiones_doc as vd', 'vd.id', '=', 'lv.max_id')
                ->where('d.estado', EstadoDocumento::VIGENTE->value)
                ->whereNotNull('d.fecha_proxima_revision')
                ->where('d.fecha_proxima_revision', '<=', $limite)  // hasta hoy + umbral
                ->orderBy('d.fecha_proxima_revision', 'asc')        // más urgente primero
                ->select([
                    'd.id',
                    'd.codigo',
                    'd.nombre',
                    'p.nombre as proceso',
                    'd.fecha_publicacion',
                    'd.fecha_proxima_revision',
                    DB::raw("COALESCE(vd.numero_version, '1.0') as numero_version"),
                ])
                ->addBinding(EstadoDocumento::VIGENTE->value, 'join')
                ->get();

            $filas = $registros->map(function ($r) use ($hoy) {
                $fechaRevision = Carbon::parse($r->fecha_proxima_revision, 'America/Bogota')->startOfDay();
                $diasRestantes = (int) $hoy->diffInDays($fechaRevision, false);

                $diasLabel = $diasRestantes < 0
                    ? "Vencido hace {$diasRestantes} días"  // negativo
                    : ($diasRestantes === 0 ? 'Vence hoy' : "En {$diasRestantes} días");

                return [
                    $r->codigo,
                    $r->nombre,
                    $r->proceso,
                    $r->fecha_publicacion
                        ? Carbon::parse($r->fecha_publicacion)->format('d/m/Y')
                        : '—',
                    $diasLabel,
                    $diasRestantes,  // col auxiliar para sorting en vista (no expuesto en columnas visuales)
                ];
            })->sortBy(fn ($fila) => $fila[5])->values()->map(fn ($fila) => array_slice($fila, 0, 5))->all();

            $vencidos = collect($registros)->filter(fn ($r) => Carbon::parse($r->fecha_proxima_revision, 'America/Bogota')->startOfDay()->lt($hoy))->count();

            $indicadores = [
                'total'          => count($filas),
                'vencidos'       => $vencidos,
                'proximos'       => count($filas) - $vencidos,
                'umbral_dias'    => $umbralDias,
                'generado_en'    => now()->timezone('America/Bogota')->format('d/m/Y H:i'),
            ];

            return new ResultadoReporte(
                titulo: "Documentos Próximos a Vencer (umbral: {$umbralDias} días)",
                columnas: ['Código', 'Nombre del Documento', 'Proceso', 'Fecha de Publicación', 'Días Restantes'],
                filas: $filas,
                indicadores: $indicadores,
                metadatos: [],
                filtros: $filtros,
            );
        } catch (\Throwable $e) {
            throw FalloGeneracionReporte::porCausa('DocumentosProximosVencer: ' . $e->getMessage(), $e);
        }
    }
}
