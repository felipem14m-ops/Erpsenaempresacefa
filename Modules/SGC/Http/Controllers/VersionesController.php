<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\ListadoMaestro;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Models\VersionDoc;
use Modules\SGC\Services\DocumentoPdfGeneratorService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class VersionesController
 *
 * VersionesController
 * Esto sirve para administrar el ciclo de vida, trazabilidad histórica, publicación,
 * cambio de estados y descarga de versiones documentales dentro del SGC.
 */
class VersionesController extends Controller
{
    /**
     * index
     * Esto sirve para mostrar el panel principal de control y gestión de versiones documentales con filtros y métricas.
     */
    public function index(Request $request)
    {
        $search = trim($request->get('search', ''));
        $estado = $request->get('estado', 'all');
        $procesoId = $request->get('proceso_id', 'all');
        $areaId = $request->get('area_id', 'all');
        $tipoDocId = $request->get('tipo_doc_id', 'all');
        $fecha = $request->get('fecha', '');

        // 1. Métricas / KPIs Generales
        $totalVersiones = VersionDoc::count();
        $versionesVigentes = VersionDoc::where('estado', 'vigente')->count();
        $versionesObsoletas = VersionDoc::where('estado', 'obsoleto')->count();
        $versionesRecientes = VersionDoc::where('creado_en', '>=', Carbon::now()->subDays(30))->count();

        // 2. Consulta base con relaciones
        $query = VersionDoc::with([
            'documento.proceso',
            'documento.area',
            'documento.tipoDoc',
            'documento.responsable',
            'publicador',
            'creador',
        ])
            ->orderBy('creado_en', 'desc')
            ->orderBy('id', 'desc');

        $query->filtrar([
            'search' => $search,
            'estado' => $estado,
            'proceso_id' => $procesoId,
            'area_id' => $areaId,
            'tipo_doc_id' => $tipoDocId,
            'fecha' => $fecha,
        ]);

        $versiones = $query->paginate(10)->withQueryString();

        // 3. Estructura documental para los selectores de filtro y modales
        $procesos = Proceso::where('activo', 1)->orderBy('nombre')->get();
        $areas = Area::where('activo', 1)->orderBy('nombre')->get();
        $tiposDoc = TipoDocumento::where('activo', 1)->orderBy('nombre')->get();
        $documentosList = Documento::with('versionActual')->orderBy('codigo')->get();

        return view('sgc::Admin.Versiones.index', compact(
            'versiones',
            'totalVersiones',
            'versionesVigentes',
            'versionesObsoletas',
            'versionesRecientes',
            'procesos',
            'areas',
            'tiposDoc',
            'documentosList',
            'search',
            'estado',
            'procesoId',
            'areaId',
            'tipoDocId',
            'fecha'
        ));
    }

    /**
     * show
     * Esto sirve para consultar y retornar los datos completos de una versión en formato JSON para visualización en modal.
     */
    public function show($id)
    {
        $version = VersionDoc::with([
            'documento.proceso',
            'documento.area',
            'documento.tipoDoc',
            'documento.responsable',
            'publicador',
            'creador',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'version' => [
                'id' => $version->id,
                'numero_version' => $version->numero_version,
                'descripcion_cambio' => $version->descripcion_cambio,
                'archivo_nombre' => $version->archivo_nombre,
                'archivo_tamano_kb' => $version->archivo_tamano_kb,
                'archivo_formato' => strtoupper($version->archivo_formato ?? 'PDF'),
                'archivo_ruta' => $version->archivo_ruta,
                'estado' => $version->estado,
                'fecha_publicacion' => $version->fecha_publicacion ? $version->fecha_publicacion->format('d/m/Y H:i') : 'No publicada',
                'fecha_obsolescencia' => $version->fecha_obsolescencia ? $version->fecha_obsolescencia->format('d/m/Y H:i') : null,
                'creado_en' => $version->creado_en ? $version->creado_en->format('d/m/Y H:i') : 'N/A',
                'publicador_nombre' => $version->publicador->nombre_completo ?? ($version->publicador->nombre_usuario ?? 'Sistema / Calidad'),
                'creador_nombre' => $version->creador->nombre_completo ?? ($version->creador->nombre_usuario ?? 'Sistema SGC'),
                'download_url' => route('sgc.versiones.download', $version->id),
                'documento' => [
                    'id' => $version->documento->id ?? null,
                    'codigo' => $version->documento->codigo ?? 'N/A',
                    'nombre' => $version->documento->nombre ?? 'N/A',
                    'proceso' => $version->documento->proceso->nombre ?? 'General',
                    'area' => $version->documento->area->nombre ?? 'Centro',
                    'tipo' => $version->documento->tipoDoc->nombre ?? 'Documento',
                    'responsable' => $version->documento->responsable->nombre_completo ?? ($version->documento->responsable->nombre_usuario ?? 'Sin Asignar'),
                    'estado_doc' => $version->documento->estado ?? 'vigente',
                ],
            ],
        ]);
    }

    /**
     * historialView
     * Esto sirve para mostrar la vista dedicada de Historial de Cambios y línea de tiempo de un Documento específico.
     */
    public function historialView(Request $request, $documentoId = null)
    {
        $tipoCambio = $request->get('tipo_cambio', 'all');
        $fechaDesde = $request->get('fecha_desde', '');
        $fechaHasta = $request->get('fecha_hasta', '');

        // Obtener documento solicitado o el primero disponible
        $consulta = Documento::with([
            'proceso',
            'area',
            'tipoDoc',
            'responsable',
            'versionActual',
            'versiones' => function ($q) {
                $q->with(['creador', 'publicador'])->orderBy('creado_en', 'desc')->orderBy('id', 'desc');
            },
            'historialEstados.usuario',
        ]);
        $documento = ($documentoId ? (clone $consulta)->find($documentoId) : null) ?? $consulta->first();

        $documentosList = Documento::orderBy('codigo')->get();

        // Construir la lista de eventos de la línea de tiempo
        $timelineEvents = collect();

        if ($documento) {
            $versiones = $documento->versiones;

            foreach ($versiones as $index => $v) {
                $fechaObj = $v->fecha_publicacion ?: ($v->creado_en ?: now());
                $mesesEs = ['Jan' => 'Ene', 'Feb' => 'Feb', 'Mar' => 'Mar', 'Apr' => 'Abr', 'May' => 'May', 'Jun' => 'Jun', 'Jul' => 'Jul', 'Aug' => 'Ago', 'Sep' => 'Sep', 'Oct' => 'Oct', 'Nov' => 'Nov', 'Dec' => 'Dic'];
                $mes = $mesesEs[$fechaObj->format('M')] ?? $fechaObj->format('M');
                $fechaFormateada = $fechaObj->format('d').'-'.$mes.'-'.$fechaObj->format('Y, h:i A');

                $autorNombre = $v->publicador->nombre_completo ?? ($v->creador->nombre_completo ?? ($v->creador->nombre_usuario ?? 'No registrado'));
                $autorRol = ($v->publicado_por || $v->estado === EstadoDocumento::VIGENTE) ? 'Resp. Calidad' : 'Líder';

                // Determinar el tipo de cambio y estilos
                $tipoBadge = 'Cambio de estado';
                $dotColor = 'green';
                $badgeBg = '#EAF2EC';
                $badgeText = '#2E6F40';

                $descLower = strtolower($v->descripcion_cambio);
                if (str_contains($descLower, 'corrección') || str_contains($descLower, 'correccion') || str_contains($descLower, 'ortográfic') || str_contains($descLower, 'ajuste menor')) {
                    $tipoBadge = 'Corrección';
                    $dotColor = 'orange';
                    $badgeBg = '#fef3c7';
                    $badgeText = '#b45309';
                } elseif (str_contains($descLower, 'flujograma') || str_contains($descLower, 'actualización') || str_contains($descLower, 'contenido') || str_contains($descLower, 'borrador') || $v->estado === EstadoDocumento::BORRADOR) {
                    $tipoBadge = 'Actualización de contenido';
                    $dotColor = 'blue';
                    $badgeBg = '#EDF1F7';
                    $badgeText = '#1A2B4C';
                } elseif ($v->numero_version === '1.0' || str_contains($descLower, 'inicial') || str_contains($descLower, 'creación')) {
                    $tipoBadge = 'Creación inicial';
                    $dotColor = 'green';
                    $badgeBg = '#EAF2EC';
                    $badgeText = '#2E6F40';
                }

                $timelineEvents->push([
                    'id' => $v->id,
                    'version_label' => 'Versión '.$v->numero_version.($v->estado === EstadoDocumento::BORRADOR ? '-Draft' : ''),
                    'estado' => $v->estado_label,
                    'tipo_badge' => $tipoBadge,
                    'tipo_badge_slug' => strtolower(str_replace(' ', '_', $tipoBadge)),
                    'dot_color' => $dotColor,
                    'badge_bg' => $badgeBg,
                    'badge_text' => $badgeText,
                    'autor' => "Por: {$autorNombre} ({$autorRol})",
                    'descripcion' => $v->descripcion_cambio,
                    'fecha_hora' => $fechaFormateada,
                    'fecha_raw' => $fechaObj,
                    'archivo_nombre' => $v->archivo_nombre,
                    'archivo_tamano_kb' => $v->archivo_tamano_kb,
                    'archivo_formato' => strtoupper($v->archivo_formato ?? 'PDF'),
                    'download_url' => route('sgc.versiones.download', $v->id),
                ]);
            }

            // Aplicar filtro por tipo de cambio si está definido
            if (! empty($tipoCambio) && $tipoCambio !== 'all') {
                $timelineEvents = $timelineEvents->filter(function ($item) use ($tipoCambio) {
                    // Sin tildes: el selector envía "correccion" y la etiqueta es "Corrección".
                    return str_contains(Str::lower(Str::ascii($item['tipo_badge'])), Str::lower(Str::ascii($tipoCambio)));
                });
            }
        }

        return view('sgc::Admin.Versiones.Historial', compact(
            'documento',
            'documentosList',
            'timelineEvents',
            'tipoCambio',
            'fechaDesde',
            'fechaHasta'
        ));
    }

    /**
     * historialDocumento
     * Esto sirve para retornar la cronología / línea de tiempo completa y versiones de un documento vía JSON.
     */
    public function historialDocumento($documentoId)
    {
        $documento = Documento::with([
            'proceso',
            'area',
            'tipoDoc',
            'versiones' => function ($q) {
                $q->with(['creador', 'publicador'])->orderBy('creado_en', 'desc')->orderBy('id', 'desc');
            },
        ])->findOrFail($documentoId);

        $versionesList = $documento->versiones->map(function ($v) {
            return [
                'id' => $v->id,
                'numero_version' => $v->numero_version,
                'descripcion_cambio' => $v->descripcion_cambio,
                'archivo_nombre' => $v->archivo_nombre,
                'archivo_tamano_kb' => $v->archivo_tamano_kb,
                'archivo_formato' => strtoupper($v->archivo_formato ?? 'PDF'),
                'estado' => $v->estado,
                'creado_en' => $v->creado_en ? $v->creado_en->format('d/m/Y H:i') : 'N/A',
                'creado_en_diff' => $v->creado_en ? $v->creado_en->diffForHumans() : '',
                'publicado_por' => $v->publicador->nombre_completo ?? ($v->publicador->nombre_usuario ?? 'Calidad'),
                'creado_por' => $v->creador->nombre_completo ?? ($v->creador->nombre_usuario ?? 'Sistema'),
                'download_url' => route('sgc.versiones.download', $v->id),
            ];
        });

        return response()->json([
            'success' => true,
            'documento' => [
                'id' => $documento->id,
                'codigo' => $documento->codigo,
                'nombre' => $documento->nombre,
                'proceso' => $documento->proceso->nombre ?? 'General',
                'area' => $documento->area->nombre ?? 'Centro',
                'tipo' => $documento->tipoDoc->nombre ?? 'Documento',
                'total_versiones' => $versionesList->count(),
            ],
            'versiones' => $versionesList,
        ]);
    }

    /**
     * store
     * Esto sirve para registrar y subir una nueva versión para un documento existente, archivando versiones vigentes anteriores si aplica.
     */
    public function store(Request $request)
    {
        $request->validate([
            'documento_id' => 'required|exists:documentos,id',
            'numero_version' => 'required|string|max:20',
            'descripcion_cambio' => 'required|string|min:5',
            'archivo' => 'nullable|file|mimes:pdf,docx,doc,xlsx,xls,pptx,ppt|max:20480',
            'estado' => 'required|in:vigente,borrador,obsoleto,en_revision',
        ]);

        $userId = auth()->id();
        $userName = auth()->user()->nombre_completo ?? (auth()->user()->nombre_usuario ?? 'Administrador SGC');
        $documento = Documento::findOrFail($request->documento_id);

        // Validar unicidad de número de versión para el documento
        $existsVersion = VersionDoc::where('documento_id', $documento->id)
            ->where('numero_version', trim($request->numero_version))
            ->exists();

        if ($existsVersion) {
            return redirect()->back()
                ->withInput()
                ->with('error', "La versión {$request->numero_version} ya se encuentra registrada para el documento {$documento->codigo}.");
        }

        DB::transaction(function () use ($request, $documento, $userId, $userName) {
            $filePath = 'sgc/documentos/default.pdf';
            $fileName = "documento_{$documento->codigo}_v".str_replace('.', '_', $request->numero_version).'.pdf';
            $extension = 'pdf';
            $sizeKb = 150;

            if ($request->hasFile('archivo')) {
                $file = $request->file('archivo');
                $extension = strtolower($file->getClientOriginalExtension());
                $fileName = $file->getClientOriginalName();
                $sizeKb = round($file->getSize() / 1024);
                $cleanCode = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $documento->codigo));
                $storageName = $cleanCode.'_v'.str_replace('.', '_', $request->numero_version).'_'.time().'.'.$extension;
                $filePath = $file->storeAs('sgc/documentos', $storageName, 'public');
            }

            $nuevoEstado = $request->estado;

            // Si la nueva versión se publica como VIGENTE, archivar las versiones previas
            if ($nuevoEstado === 'vigente') {
                VersionDoc::where('documento_id', $documento->id)
                    ->where('estado', 'vigente')
                    ->update([
                        'estado' => 'obsoleto',
                        'fecha_obsolescencia' => now(),
                    ]);
            }

            $version = VersionDoc::create([
                'documento_id' => $documento->id,
                'numero_version' => trim($request->numero_version),
                'descripcion_cambio' => trim($request->descripcion_cambio),
                'archivo_ruta' => $filePath,
                'archivo_nombre' => $fileName,
                'archivo_tamano_kb' => $sizeKb,
                'archivo_formato' => $extension,
                'estado' => $nuevoEstado,
                'publicado_por' => ($nuevoEstado === 'vigente') ? $userId : null,
                'fecha_publicacion' => ($nuevoEstado === 'vigente') ? now() : null,
                'creado_por' => $userId,
                'creado_en' => now(),
            ]);

            // Actualizar documento y Listado Maestro si la versión es vigente
            if ($nuevoEstado === 'vigente') {
                $documento->update([
                    'estado' => 'vigente',
                    'actualizado_en' => now(),
                ]);

                ListadoMaestro::updateOrCreate(
                    ['documento_id' => $documento->id],
                    [
                        'version_id' => $version->id,
                        'proceso_id' => $documento->proceso_id,
                        'publicado_por' => $userId,
                        'fecha_pub' => now(),
                        'activo' => true,
                    ]
                );
            }

            // Registro en Bitácora
            Bitacora::registrar(
                'Creación',
                "Nueva versión {$version->numero_version} registrada para el documento {$documento->codigo} ({$nuevoEstado}) por {$userName}.",
                'versiones_doc',
                $version->id,
                null,
                [
                    'documento_id' => $documento->id,
                    'codigo' => $documento->codigo,
                    'version' => $version->numero_version,
                    'estado' => $nuevoEstado,
                ],
                'exitoso',
                'Versiones Documentales'
            );
        });

        return redirect()->route('sgc.versiones.index')
            ->with('success', "La versión {$request->numero_version} del documento {$documento->codigo} fue registrada exitosamente.");
    }

    /**
     * cambiarEstado
     * Esto sirve para cambiar el estado de una versión específica (Vigente / Obsoleto / Borrador / En Revisión) y actualizar el Listado Maestro.
     */
    public function cambiarEstado(Request $request, $id)
    {
        $request->validate([
            'estado' => 'required|in:vigente,obsoleto,borrador,en_revision',
        ]);

        $version = VersionDoc::with('documento')->findOrFail($id);
        $documento = $version->documento;
        $estadoAnterior = $version->estado?->value;
        $nuevoEstado = $request->estado;
        $userId = auth()->id();
        $userName = auth()->user()->nombre_completo ?? (auth()->user()->nombre_usuario ?? 'Administrador SGC');

        DB::transaction(function () use ($version, $documento, $estadoAnterior, $nuevoEstado, $userId, $userName) {
            if ($nuevoEstado === 'vigente') {
                // Marcar otras versiones como obsoletas
                VersionDoc::where('documento_id', $documento->id)
                    ->where('id', '!=', $version->id)
                    ->where('estado', 'vigente')
                    ->update([
                        'estado' => 'obsoleto',
                        'fecha_obsolescencia' => now(),
                    ]);

                $version->update([
                    'estado' => 'vigente',
                    'publicado_por' => $userId,
                    'fecha_publicacion' => now(),
                    'fecha_obsolescencia' => null,
                ]);

                // Actualizar Listado Maestro
                ListadoMaestro::updateOrCreate(
                    ['documento_id' => $documento->id],
                    [
                        'version_id' => $version->id,
                        'proceso_id' => $documento->proceso_id,
                        'publicado_por' => $userId,
                        'fecha_pub' => now(),
                        'activo' => true,
                    ]
                );
                $documento->update([
                    'estado' => 'vigente',
                    'fecha_publicacion' => $documento->fecha_publicacion ?? now(),
                    'fecha_obsolescencia' => null,
                ]);
            } elseif ($nuevoEstado === 'obsoleto') {
                $version->update([
                    'estado' => 'obsoleto',
                    'fecha_obsolescencia' => now(),
                ]);

                // Verificar si queda alguna otra versión vigente para este documento
                $otraVigente = VersionDoc::where('documento_id', $documento->id)
                    ->where('id', '!=', $version->id)
                    ->where('estado', 'vigente')
                    ->latest('id')
                    ->first();

                if ($otraVigente) {
                    ListadoMaestro::updateOrCreate(
                        ['documento_id' => $documento->id],
                        [
                            'version_id' => $otraVigente->id,
                            'proceso_id' => $documento->proceso_id,
                            'publicado_por' => $userId,
                            'fecha_pub' => now(),
                            'activo' => true,
                        ]
                    );
                    $documento->update(['estado' => 'vigente']);
                } else {
                    ListadoMaestro::where('documento_id', $documento->id)->update(['activo' => false]);
                    $documento->update(['estado' => 'obsoleto', 'fecha_obsolescencia' => now()]);
                }
            } else {
                $version->update([
                    'estado' => $nuevoEstado,
                    'fecha_obsolescencia' => null,
                ]);

                // El documento solo cambia si no conserva otra versión vigente.
                $conservaVigente = VersionDoc::where('documento_id', $documento->id)
                    ->where('estado', 'vigente')
                    ->exists();
                if (! $conservaVigente) {
                    ListadoMaestro::where('documento_id', $documento->id)->update(['activo' => false]);
                    $documento->update(['estado' => $nuevoEstado, 'fecha_obsolescencia' => null]);
                }
            }

            // Bitácora
            Bitacora::registrar(
                'Modificación',
                "Estado de la versión {$version->numero_version} del documento {$documento->codigo} actualizado de '{$estadoAnterior}' a '{$nuevoEstado}' por {$userName}.",
                'versiones_doc',
                $version->id,
                ['estado' => $estadoAnterior],
                ['estado' => $nuevoEstado],
                'exitoso',
                'Versiones Documentales'
            );
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Estado de la versión {$version->numero_version} actualizado a {$nuevoEstado}.",
            ]);
        }

        return redirect()->back()
            ->with('success', "Estado de la versión {$version->numero_version} actualizado exitosamente a {$nuevoEstado}.");
    }

    /**
     * download
     * Esto sirve para descargar el archivo físico asociado a una versión documental específica.
     */
    public function download($id, DocumentoPdfGeneratorService $pdfService, Request $request)
    {
        $version = VersionDoc::with('documento')->findOrFail($id);
        $forzarDescarga = $request->boolean('download', false);

        return $pdfService->descargarOVisualizar($version->documento, $version, $forzarDescarga);
    }

    /**
     * exportExcel
     * Esto sirve para exportar el listado filtrado de versiones a formato CSV / Excel.
     */
    public function exportExcel(Request $request)
    {
        $search = trim($request->get('search', ''));
        $estado = $request->get('estado', 'all');
        $procesoId = $request->get('proceso_id', 'all');
        $areaId = $request->get('area_id', 'all');
        $tipoDocId = $request->get('tipo_doc_id', 'all');
        $fecha = $request->get('fecha', '');

        $query = VersionDoc::with([
            'documento.proceso',
            'documento.area',
            'documento.tipoDoc',
            'publicador',
            'creador',
        ])
            ->orderBy('creado_en', 'desc');

        $query->filtrar([
            'search' => $search,
            'estado' => $estado,
            'proceso_id' => $procesoId,
            'area_id' => $areaId,
            'tipo_doc_id' => $tipoDocId,
            'fecha' => $fecha,
        ]);

        $versiones = $query->get();
        $fileName = 'Reporte_Versiones_SGC_'.date('Y-m-d_His').'.csv';

        $response = new StreamedResponse(function () use ($versiones) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8

            // Cabeceras
            fputcsv($handle, [
                'ID Versión',
                'Código Documento',
                'Nombre Documento',
                'Versión',
                'Estado',
                'Proceso',
                'Área',
                'Tipo Documento',
                'Descripción del Cambio',
                'Formato Archivo',
                'Tamaño (KB)',
                'Fecha Creación',
                'Fecha Publicación',
                'Fecha Obsolescencia',
                'Creado Por',
                'Publicado Por',
            ], ';');

            foreach ($versiones as $v) {
                fputcsv($handle, [
                    $v->id,
                    $v->documento->codigo ?? 'N/A',
                    $v->documento->nombre ?? 'N/A',
                    $v->numero_version,
                    strtoupper($v->estado?->value ?? ''),
                    $v->documento->proceso->nombre ?? 'N/A',
                    $v->documento->area->nombre ?? 'N/A',
                    $v->documento->tipoDoc->nombre ?? 'N/A',
                    $v->descripcion_cambio,
                    strtoupper($v->archivo_formato ?? 'PDF'),
                    $v->archivo_tamano_kb ?? 0,
                    $v->creado_en ? $v->creado_en->format('d/m/Y H:i') : 'N/A',
                    $v->fecha_publicacion ? $v->fecha_publicacion->format('d/m/Y H:i') : 'N/A',
                    $v->fecha_obsolescencia ? $v->fecha_obsolescencia->format('d/m/Y H:i') : 'N/A',
                    $v->creador->nombre_completo ?? ($v->creador->nombre_usuario ?? 'N/A'),
                    $v->publicador->nombre_completo ?? ($v->publicador->nombre_usuario ?? 'N/A'),
                ], ';');
            }

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$fileName.'"');

        return $response;
    }
}
