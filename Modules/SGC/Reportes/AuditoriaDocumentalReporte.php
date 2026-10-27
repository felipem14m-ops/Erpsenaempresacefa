<?php

declare(strict_types=1);

namespace Modules\SGC\Reportes;

use Illuminate\Support\Facades\DB;
use Modules\SGC\Contracts\GeneradorReporte;
use Modules\SGC\DTOs\FiltrosReporte;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Exceptions\FalloGeneracionReporte;

/**
 * AuditoriaDocumentalReporte
 * Reporte 4 de HU-12: exportación para auditoría (solo PDF).
 * Contiene:
 *  - Inventario de documentos vigentes del alcance
 *  - Versiones publicadas u obsoletizadas en el período
 *  - Resumen de solicitudes (radicadas/aprobadas/rechazadas)
 *  - Extracto de la bitácora SGC del período (reutiliza la consulta)
 *
 * NO duplica la lógica de TrazabilidadController; en cambio, lee directamente
 * de la tabla bitacora filtrando modulo = 'SGC', que es la fuente única de verdad.
 */
final class AuditoriaDocumentalReporte implements GeneradorReporte
{
    public function generar(FiltrosReporte $filtros): ResultadoReporte
    {
        try {
            $desde = $filtros->desde?->startOfDay()->toDateTimeString();
            $hasta = $filtros->hasta?->endOfDay()->toDateTimeString();

            // ── 1. Documentos vigentes del alcance ────────────────────────────
            $queryDocs = DB::table('documentos as d')
                ->join('procesos as p', 'd.proceso_id', '=', 'p.id')
                ->join('areas as a', 'd.area_id', '=', 'a.id')
                ->join('usuarios as u', 'd.responsable_id', '=', 'u.id')
                ->leftJoin(
                    DB::raw('(SELECT documento_id, MAX(id) as max_id FROM versiones_doc WHERE estado = ? GROUP BY documento_id) as lv'),
                    'd.id',
                    '=',
                    'lv.documento_id',
                )
                ->leftJoin('versiones_doc as vd', 'vd.id', '=', 'lv.max_id')
                ->where('d.estado', EstadoDocumento::VIGENTE->value)
                ->addBinding(EstadoDocumento::VIGENTE->value, 'join')
                ->select([
                    'd.codigo', 'd.nombre',
                    DB::raw("COALESCE(vd.numero_version, '1.0') as version"),
                    'p.nombre as proceso', 'a.nombre as area',
                    'd.fecha_publicacion',
                    DB::raw('u.nombre_completo as responsable'),
                ])
                ->orderBy('p.nombre')->orderBy('d.codigo');

            if ($filtros->procesoId !== null) {
                $queryDocs->where('d.proceso_id', $filtros->procesoId);
            }
            if ($filtros->areaId !== null) {
                $queryDocs->where('d.area_id', $filtros->areaId);
            }

            $documentosVigentes = $queryDocs->get();

            // ── 2. Versiones del período (publicadas u obsoletizadas) ─────────
            $queryVers = DB::table('versiones_doc as vd')
                ->join('documentos as d', 'vd.documento_id', '=', 'd.id')
                ->join('procesos as p', 'd.proceso_id', '=', 'p.id')
                ->leftJoin('usuarios as u', 'vd.publicado_por', '=', 'u.id')
                ->whereIn('vd.estado', [EstadoDocumento::VIGENTE->value, EstadoDocumento::OBSOLETO->value])
                ->select([
                    'd.codigo', 'd.nombre',
                    'vd.numero_version', 'vd.estado as estado_version',
                    'vd.fecha_publicacion',
                    DB::raw("COALESCE(u.nombre_completo, 'Sistema') as publicado_por"),
                    'p.nombre as proceso',
                ])
                ->orderBy('vd.fecha_publicacion', 'desc');

            if ($desde) {
                $queryVers->where('vd.fecha_publicacion', '>=', $desde);
            }
            if ($hasta) {
                $queryVers->where('vd.fecha_publicacion', '<=', $hasta);
            }
            if ($filtros->procesoId !== null) {
                $queryVers->where('d.proceso_id', $filtros->procesoId);
            }

            $versiones = $queryVers->get();

            // ── 3. Resumen de solicitudes ─────────────────────────────────────
            $querySol = DB::table('solicitudes');
            if ($desde) {
                $querySol->where('creado_en', '>=', $desde);
            }
            if ($hasta) {
                $querySol->where('creado_en', '<=', $hasta);
            }
            if ($filtros->procesoId !== null) {
                $querySol->where('proceso_id', $filtros->procesoId);
            }

            $resumenSolicitudes = [
                'radicadas'  => (clone $querySol)->count(),
                'aprobadas'  => (clone $querySol)->where('estado', EstadoSolicitud::APROBADA->value)->count(),
                'rechazadas' => (clone $querySol)->where('estado', EstadoSolicitud::RECHAZADA->value)->count(),
                'en_revision' => (clone $querySol)->where('estado', EstadoSolicitud::EN_REVISION->value)->count(),
            ];

            // ── 4. Bitácora SGC del período (extracto) ────────────────────────
            $queryBit = DB::table('bitacora as b')
                ->leftJoin('usuarios as u', 'b.usuario_id', '=', 'u.id')
                ->where('b.modulo', 'SGC')
                ->select([
                    'b.registrado_en', 'b.accion',
                    'b.entidad', 'b.entidad_id',
                    'b.descripcion', 'b.resultado',
                    DB::raw("COALESCE(u.nombre_completo, 'Sistema SGC') as usuario"),
                    'b.ip_address',
                ])
                ->orderBy('b.registrado_en', 'desc');

            if ($desde) {
                $queryBit->where('b.registrado_en', '>=', $desde);
            }
            if ($hasta) {
                $queryBit->where('b.registrado_en', '<=', $hasta);
            }

            $bitacora = $queryBit->limit(500)->get();

            // ── 5. Filas del reporte principal (para CSV fallback) ────────────
            $filas = $documentosVigentes->map(fn ($r) => [
                $r->codigo, $r->nombre, 'v' . $r->version,
                $r->proceso, $r->area,
                $r->fecha_publicacion
                    ? \Carbon\Carbon::parse($r->fecha_publicacion)->format('d/m/Y')
                    : '—',
                $r->responsable,
            ])->all();

            $indicadores = [
                'total_vigentes'        => $documentosVigentes->count(),
                'versiones_periodo'     => $versiones->count(),
                'solicitudes_radicadas' => $resumenSolicitudes['radicadas'],
                'solicitudes_aprobadas' => $resumenSolicitudes['aprobadas'],
                'solicitudes_rechazadas' => $resumenSolicitudes['rechazadas'],
                'eventos_bitacora'      => $bitacora->count(),
                'periodo'               => $filtros->periodoDescripcion(),
                'generado_en'           => now()->timezone('America/Bogota')->format('d/m/Y H:i'),
            ];

            $metadatos = [
                'documentos_vigentes'   => $documentosVigentes,
                'versiones'             => $versiones,
                'resumen_solicitudes'   => $resumenSolicitudes,
                'bitacora'              => $bitacora,
            ];

            return new ResultadoReporte(
                titulo: 'Exportación para Auditoría Documental',
                columnas: ['Código', 'Nombre', 'Versión', 'Proceso', 'Área', 'Fecha Publicación', 'Responsable'],
                filas: $filas,
                indicadores: $indicadores,
                metadatos: $metadatos,
                filtros: $filtros,
            );
        } catch (\Throwable $e) {
            throw FalloGeneracionReporte::porCausa('AuditoriaDocumental: ' . $e->getMessage(), $e);
        }
    }
}
