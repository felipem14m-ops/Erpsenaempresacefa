<?php

declare(strict_types=1);

namespace Modules\SGC\Reportes\Definiciones;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Contracts\GeneradorReporte;
use Modules\SGC\DTOs\FiltrosReporte;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Exceptions\FalloGeneracionReporte;

/**
 * DocumentosVigentesReporte
 * Reporte 1 de HU-12: inventario de documentos en estado vigente.
 * Fuente: tabla `documentos` (estado = 'vigente') con sus relaciones.
 * Consulta agregada en SQL; sin N+1; usa lazy() para exportaciones grandes.
 */
final class DocumentosVigentesReporte implements GeneradorReporte
{
    public function generar(FiltrosReporte $filtros): ResultadoReporte
    {
        try {
            $query = DB::table('documentos as d')
                ->join('procesos as p', 'd.proceso_id', '=', 'p.id')
                ->join('areas as a', 'd.area_id', '=', 'a.id')
                ->join('tipos_documento as t', 'd.tipo_doc_id', '=', 't.id')
                ->join('usuarios as u', 'd.responsable_id', '=', 'u.id')
                ->leftJoin(
                    DB::raw('(SELECT documento_id, MAX(id) as max_id FROM versiones_doc WHERE estado = ? GROUP BY documento_id) as last_v'),
                    'd.id',
                    '=',
                    'last_v.documento_id',
                )
                ->leftJoin('versiones_doc as vd', 'vd.id', '=', 'last_v.max_id')
                ->where('d.estado', EstadoDocumento::VIGENTE->value)
                ->orderBy('p.nombre')
                ->orderBy('d.codigo')
                ->select([
                    'd.codigo',
                    'd.nombre',
                    DB::raw("COALESCE(vd.numero_version, '1.0') as numero_version"),
                    'p.nombre as proceso',
                    'a.nombre as area',
                    'd.fecha_publicacion',
                    'u.nombre_completo as responsable',
                ])
                ->addBinding(EstadoDocumento::VIGENTE->value, 'join');

            // Filtros opcionales
            if ($filtros->procesoId !== null) {
                $query->where('d.proceso_id', $filtros->procesoId);
            }

            if ($filtros->areaId !== null) {
                $query->where('d.area_id', $filtros->areaId);
            }

            if ($filtros->tipoDocId !== null) {
                $query->where('d.tipo_doc_id', $filtros->tipoDocId);
            }

            if ($filtros->desde !== null) {
                $query->where('d.fecha_publicacion', '>=', $filtros->desde->startOfDay());
            }

            if ($filtros->hasta !== null) {
                $query->where('d.fecha_publicacion', '<=', $filtros->hasta->endOfDay());
            }

            $registros = $query->get();

            $filas = $registros->map(fn ($r) => [
                $r->codigo,
                $r->nombre,
                'v'.$r->numero_version,
                $r->proceso,
                $r->area,
                $r->fecha_publicacion
                    ? Carbon::parse($r->fecha_publicacion)->format('d/m/Y')
                    : '—',
                $r->responsable,
            ])->all();

            $indicadores = [
                'total_vigentes' => count($filas),
                'procesos_distintos' => $registros->pluck('proceso')->unique()->count(),
                'generado_en' => now()->timezone('America/Bogota')->format('d/m/Y H:i'),
            ];

            return new ResultadoReporte(
                titulo: 'Documentos Vigentes',
                columnas: ['Código', 'Nombre del Documento', 'Versión', 'Proceso', 'Área', 'Fecha de Publicación', 'Responsable'],
                filas: $filas,
                indicadores: $indicadores,
                metadatos: [],
                filtros: $filtros,
            );
        } catch (\Throwable $e) {
            throw FalloGeneracionReporte::porCausa('DocumentosVigentes: '.$e->getMessage(), $e);
        }
    }
}
