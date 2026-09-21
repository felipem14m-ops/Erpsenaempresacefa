<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Bitacora;
use App\Models\Notificacion;
use App\Models\User;
use Modules\SGC\Http\Requests\Solicitud\StoreSolicitudRequest;
use Modules\SGC\Services\ResolutorSolicitudService;
use Modules\SGC\Events\SolicitudRadicada;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Class SolicitudController
 * 
 * SolicitudController
 * Esto sirve para coordinar la radicación, evaluación técnica, aprobación y rechazo de solicitudes documentales en el SGC.
 * El middleware de cada ruta controla el acceso por permisos, manteniendo los métodos limpios y desacoplados de roles fijos.
 */
class SolicitudController extends Controller
{
    use AuthorizesRequests;

    /**
     * index
     * Esto sirve para mostrar la bandeja de evaluación técnica de solicitudes documentales para el Responsable de Calidad.
     */
    public function index(Request $request)
    {
        $query = Solicitud::with(['documento', 'proceso', 'area', 'tipoDoc', 'solicitante', 'asignado'])
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                  ->orWhere('justificacion', 'like', "%{$search}%")
                  ->orWhere('nombre_propuesto', 'like', "%{$search}%")
                  ->orWhereHas('solicitante', function ($qs) use ($search) {
                      $qs->where('nombre_completo', 'like', "%{$search}%")
                         ->orWhere('nombre_usuario', 'like', "%{$search}%");
                  })
                  ->orWhereHas('area', function ($qa) use ($search) {
                      $qa->where('nombre', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('estado') && $request->estado !== 'all') {
            $query->where('estado', $request->estado);
        }

        $solicitudes = $query->paginate(10)->withQueryString();

        return view('sgc::Resp_Calidad.Solicitudes.index', compact('solicitudes'));
    }

    /**
     * indexLiderArea
     * Esto sirve para mostrar la bandeja de solicitudes radicadas por el Líder de Área autenticado.
     */
    public function indexLiderArea(Request $request)
    {
        $userId = auth()->id();
        $query = Solicitud::with(['documento', 'proceso', 'area', 'tipoDoc', 'solicitante', 'asignado']);

        if (!$request->has('ver_todos')) {
            $query->where('solicitado_por', $userId);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                  ->orWhere('justificacion', 'like', "%{$search}%")
                  ->orWhere('nombre_propuesto', 'like', "%{$search}%")
                  ->orWhereHas('documento', function ($qd) use ($search) {
                      $qd->where('nombre', 'like', "%{$search}%")
                         ->orWhere('codigo', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('tipo') && $request->tipo !== 'all') {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('estado') && $request->estado !== 'all') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('proceso_id') && $request->proceso_id !== 'all') {
            $query->where('proceso_id', $request->proceso_id);
        }

        if ($request->filled('area_id') && $request->area_id !== 'all') {
            $query->where('area_id', $request->area_id);
        }

        $baseMetricsQuery = !$request->has('ver_todos') ? Solicitud::where('solicitado_por', $userId) : Solicitud::query();
        $totalRadicadas = (clone $baseMetricsQuery)->count();
        $enTramite = (clone $baseMetricsQuery)->whereIn('estado', ['radicada', 'en_revision'])->count();
        $aprobadas = (clone $baseMetricsQuery)->where('estado', 'aprobada')->count();
        $rechazadas = (clone $baseMetricsQuery)->whereIn('estado', ['rechazada', 'devuelta', 'cancelada'])->count();

        $solicitudes = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        $procesos = Proceso::where('activo', 1)->orderBy('nombre')->get();
        $areas = Area::where('activo', 1)->orderBy('nombre')->get();
        $tiposDoc = TipoDocumento::where('activo', 1)->orderBy('nombre')->get();
        $documentos = Documento::with(['proceso', 'area', 'tipoDoc', 'versionActual'])
            ->where('estado', 'vigente')
            ->orderBy('codigo')
            ->get();

        $evaluadores = User::with('rol.permisos')
            ->where('activo', 1)
            ->where(function ($query) {
                $query->whereHas('rol.permisos', function ($q) {
                    $q->where('modulo', 'SGC')
                      ->whereIn('accion', ['evaluar_solicitud', 'aprobar_solicitud', 'gestionar_roles_permisos']);
                })
                ->orWhereHas('rol', function ($q) {
                    $q->whereIn('slug', ['superadmin', 'admin', 'administrador', 'resp_calidad', 'responsable_calidad']);
                });
            })
            ->orderBy('nombre_completo')
            ->get();

        return view('sgc::Lider_Area.Solicitudes.index', compact(
            'solicitudes',
            'totalRadicadas',
            'enTramite',
            'aprobadas',
            'rechazadas',
            'procesos',
            'areas',
            'tiposDoc',
            'documentos',
            'evaluadores'
        ));
    }

    /**
     * indexAdmin
     * Esto sirve para mostrar la consola integral de supervisión de solicitudes para el Administrador del Sistema.
     */
    public function indexAdmin(Request $request)
    {
        $userId = auth()->id();
        $query = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'asignado']);

        if ($request->filled('origen') && $request->origen === 'mis_solicitudes') {
            $query->where('solicitado_por', $userId);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                  ->orWhere('justificacion', 'like', "%{$search}%")
                  ->orWhere('nombre_propuesto', 'like', "%{$search}%")
                  ->orWhereHas('solicitante', function ($qs) use ($search) {
                      $qs->where('nombre_completo', 'like', "%{$search}%")
                         ->orWhere('nombre_usuario', 'like', "%{$search}%");
                  })
                  ->orWhereHas('area', function ($qa) use ($search) {
                      $qa->where('nombre', 'like', "%{$search}%");
                  })
                  ->orWhereHas('documento', function ($qd) use ($search) {
                      $qd->where('nombre', 'like', "%{$search}%")
                         ->orWhere('codigo', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('tipo') && $request->tipo !== 'all') {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('estado') && $request->estado !== 'all') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('proceso_id') && $request->proceso_id !== 'all') {
            $query->where('proceso_id', $request->proceso_id);
        }

        if ($request->filled('area_id') && $request->area_id !== 'all') {
            $query->where('area_id', $request->area_id);
        }

        $baseMetricsQuery = ($request->filled('origen') && $request->origen === 'mis_solicitudes')
            ? Solicitud::where('solicitado_por', $userId)
            : Solicitud::query();

        $totalRadicadas = (clone $baseMetricsQuery)->count();
        $enTramite = (clone $baseMetricsQuery)->whereIn('estado', ['radicada', 'en_revision'])->count();
        $aprobadas = (clone $baseMetricsQuery)->where('estado', 'aprobada')->count();
        $rechazadas = (clone $baseMetricsQuery)->whereIn('estado', ['rechazada', 'devuelta', 'cancelada'])->count();

        $solicitudes = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        $procesos = Proceso::where('activo', 1)->orderBy('nombre')->get();
        $areas = Area::where('activo', 1)->orderBy('nombre')->get();
        $tiposDoc = TipoDocumento::where('activo', 1)->orderBy('nombre')->get();
        $documentos = Documento::with(['proceso', 'area', 'tipoDoc', 'versionActual'])
            ->where('estado', 'vigente')
            ->orderBy('codigo')
            ->get();

        return view('sgc::Admin.Solicitudes.index', compact(
            'solicitudes',
            'totalRadicadas',
            'enTramite',
            'aprobadas',
            'rechazadas',
            'procesos',
            'areas',
            'tiposDoc',
            'documentos'
        ));
    }

    /**
     * showAdmin
     * Esto sirve para renderizar la vista de detalle de una solicitud para el Administrador.
     */
    public function showAdmin($id)
    {
        $solicitud = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'asignado'])
            ->findOrFail($id);

        return view('sgc::Admin.Solicitudes.Detalle', compact('solicitud'));
    }

    /**
     * showLiderArea
     * Esto sirve para renderizar la vista de detalle de una solicitud para el Líder de Área.
     */
    public function showLiderArea($id)
    {
        $solicitud = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'asignado'])
            ->findOrFail($id);

        return view('sgc::Lider_Area.Solicitudes.Detalle', compact('solicitud'));
    }

    /**
     * show
     * Esto sirve para mostrar el detalle de una solicitud documental.
     */
    public function show($id)
    {
        $solicitud = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'asignado'])
            ->findOrFail($id);

        return view('sgc::Resp_Calidad.Solicitudes.aprobar', compact('solicitud'));
    }

    /**
     * evaluar
     * Esto sirve para abrir la consola de revisión técnica de una solicitud, marcándola 'en_revision' si estaba 'radicada'.
     */
    public function evaluar($id)
    {
        $solicitud = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'asignado'])
            ->findOrFail($id);

        if (!$solicitud->estaPendiente()) {
            return redirect()->route('sgc.solicitudes.show', $solicitud->id)
                ->with('warning', "La solicitud N° {$solicitud->numero} ya fue resuelta anteriormente con estado '{$solicitud->estado}' y no puede evaluarse nuevamente.");
        }

        $this->authorize('resolver', $solicitud);

        $userName = auth()->user()->nombre_completo ?? (auth()->user()->nombre_usuario ?? 'Evaluador SGC');

        if ($solicitud->estado === 'radicada') {
            $solicitud->estado = 'en_revision';
            if (!$solicitud->asignado_a) {
                $solicitud->asignado_a = auth()->id();
            }
            $solicitud->save();

            if ($solicitud->solicitado_por) {
                Notificacion::notificarUsuario(
                    $solicitud->solicitado_por,
                    'solicitud_en_revision',
                    "Solicitud en Revisión ({$solicitud->numero})",
                    "Su solicitud {$solicitud->numero} ({$solicitud->tipo}) ha pasado a estado 'En Revisión'.",
                    'solicitudes',
                    $solicitud->id
                );
            }

            Bitacora::registrar(
                'Modificación',
                "Solicitud N° {$solicitud->numero} pasó a estado 'En Revisión' por {$userName}.",
                'solicitudes',
                $solicitud->id,
                ['estado' => 'radicada'],
                ['estado' => 'en_revision'],
                'exitoso',
                'Solicitudes'
            );
        }

        return view('sgc::Resp_Calidad.Solicitudes.aprobar', compact('solicitud'));
    }

    /**
     * aprobar
     * Esto sirve para dictaminar la aprobación técnica de una solicitud documental y publicar el documento mediante ResolutorSolicitudService.
     */
    public function aprobar(Request $request, $id, ResolutorSolicitudService $resolutorService)
    {
        $solicitud = Solicitud::findOrFail($id);

        if (!$solicitud->estaPendiente()) {
            $mensaje = "La solicitud N° {$solicitud->numero} ya fue resuelta anteriormente con estado '{$solicitud->estado}' y no puede procesarse nuevamente.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $mensaje], 409);
            }
            return redirect()->back()->with('error', $mensaje);
        }

        $this->authorize('resolver', $solicitud);

        $observaciones = $request->input('observaciones');
        $usuario = auth()->user();

        try {
            $resolutorService->aprobar($solicitud, $usuario, $observaciones);
        } catch (\DomainException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            \Log::error("Error al aprobar solicitud ID {$id}: " . $e->getMessage(), ['exception' => $e]);
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Error al procesar la aprobación: ' . $e->getMessage()], 422);
            }
            return redirect()->back()->withInput()->with('error', 'Error al procesar la aprobación: ' . $e->getMessage());
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "La solicitud N° {$solicitud->numero} ha sido aprobada y el documento oficial ha sido publicado exitosamente en el Listado Maestro.",
                'solicitud' => $solicitud->fresh(),
            ]);
        }

        return redirect()->back()
            ->with('success', "La solicitud N° {$solicitud->numero} ha sido aprobada y el documento oficial ha sido publicado exitosamente en el Listado Maestro.");
    }

    /**
     * rechazar
     * Esto sirve para rechazar una solicitud documental registrando las observaciones técnicas correspondientes.
     */
    public function rechazar(Request $request, $id, ResolutorSolicitudService $resolutorService)
    {
        $solicitud = Solicitud::findOrFail($id);

        if (!$solicitud->estaPendiente()) {
            $mensaje = "La solicitud N° {$solicitud->numero} ya fue resuelta anteriormente con estado '{$solicitud->estado}' y no puede procesarse nuevamente.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $mensaje], 409);
            }
            return redirect()->back()->with('error', $mensaje);
        }

        $this->authorize('resolver', $solicitud);

        $observaciones = $request->input('observaciones', '');
        if (empty(trim($observaciones))) {
            $observaciones = 'Solicitud rechazada en evaluación técnica documental.';
        }

        $usuario = auth()->user();

        try {
            $resolutorService->rechazar($solicitud, $usuario, $observaciones);
        } catch (\DomainException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            \Log::error("Error al rechazar solicitud ID {$id}: " . $e->getMessage(), ['exception' => $e]);
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Error al procesar el rechazo: ' . $e->getMessage()], 422);
            }
            return redirect()->back()->withInput()->with('error', 'Error al procesar el rechazo: ' . $e->getMessage());
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "La solicitud N° {$solicitud->numero} ha sido rechazada. Se notificó al solicitante con las observaciones registradas.",
                'solicitud' => $solicitud->fresh(),
            ]);
        }

        return redirect()->back()
            ->with('warning', "La solicitud N° {$solicitud->numero} ha sido rechazada. Se notificó al solicitante con las observaciones registradas.");
    }

    /**
     * store
     * Esto sirve para radicar una nueva solicitud documental (Creación, Modificación o Eliminación).
     */
    public function store(StoreSolicitudRequest $request)
    {
        $userId = auth()->id() ?? 1;
        $userName = auth()->user()->nombre_completo ?? (auth()->user()->nombre_usuario ?? 'Líder de Área');

        $solicitud = DB::transaction(function () use ($request, $userId, $userName) {
            $year = date('Y');
            $consecutivo = Solicitud::whereYear('creado_en', $year)->count() + 1;
            $numero = sprintf('SOL-%s-%04d', $year, $consecutivo);

            $adjuntoRuta = null;
            if ($request->hasFile('adjunto')) {
                $file = $request->file('adjunto');
                $filename = 'borrador_' . strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $numero)) . '_' . time() . '.' . $file->getClientOriginalExtension();
                $adjuntoRuta = $file->storeAs('sgc/solicitudes_adjuntos', $filename, 'public');
            }

            $procesoId = $request->proceso_id;
            $areaId = $request->area_id;
            $tipoDocId = $request->tipo_doc_id;

            if ($request->filled('documento_id')) {
                $doc = Documento::find($request->documento_id);
                if ($doc) {
                    $procesoId = $procesoId ?: $doc->proceso_id;
                    $areaId = $areaId ?: $doc->area_id;
                    $tipoDocId = $tipoDocId ?: $doc->tipo_doc_id;
                }
            }

            $sol = Solicitud::create([
                'numero' => $numero,
                'tipo' => $request->tipo,
                'estado' => 'radicada',
                'documento_id' => $request->documento_id,
                'nombre_propuesto' => $request->nombre_propuesto,
                'proceso_id' => $procesoId,
                'area_id' => $areaId,
                'tipo_doc_id' => $tipoDocId,
                'justificacion' => $request->justificacion,
                'descripcion_cambio' => $request->descripcion_cambio,
                'adjunto_ruta' => $adjuntoRuta,
                'solicitado_por' => $userId,
                'asignado_a' => $request->asignado_a,
                'fecha_radicacion' => now(),
                'creado_en' => now(),
                'actualizado_en' => now(),
            ]);

            $sol->load(['area', 'proceso', 'tipoDoc', 'documento']);
            $areaNombre = $sol->area->nombre ?? 'Centro Agroindustrial';

            Bitacora::registrar(
                'Creación',
                "Radicó la solicitud de {$sol->tipo} N° {$sol->numero} para el área {$areaNombre}.",
                'solicitudes',
                $sol->id,
                null,
                [
                    'numero'     => $sol->numero,
                    'tipo'       => $sol->tipo,
                    'proceso_id' => $sol->proceso_id,
                    'area_id'    => $sol->area_id,
                    'asignado_a' => $sol->asignado_a,
                ],
                'exitoso',
                'SGC',
                $userId
            );

            return $sol;
        });

        // Disparar evento de Solicitud Radicada fuera y después de la transacción
        event(new SolicitudRadicada($solicitud));

        return redirect()->back()
            ->with('success', "Solicitud N° {$solicitud->numero} radicada exitosamente ante Calidad. Se ha notificado al Responsable asignado.");
    }

    /**
     * downloadAdjunto
     * Esto sirve para descargar el archivo digital borrador de soporte de la solicitud documental.
     */
    public function downloadAdjunto($id)
    {
        $solicitud = Solicitud::findOrFail($id);

        if (!$solicitud->adjunto_ruta || !Storage::disk('public')->exists($solicitud->adjunto_ruta)) {
            return redirect()->back()->with('error', 'El archivo borrador adjunto no se encuentra disponible.');
        }

        return Storage::disk('public')->download($solicitud->adjunto_ruta);
    }
}
