<?php

declare(strict_types=1);

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Actions\AprobarSolicitud;
use Modules\SGC\Actions\IniciarRevisionSolicitud;
use Modules\SGC\Actions\RadicarSolicitud;
use Modules\SGC\Actions\RechazarSolicitud;
use Modules\SGC\DTOs\AprobarSolicitudDTO;
use Modules\SGC\DTOs\RechazarSolicitudDTO;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Enums\TipoSolicitud;
use Modules\SGC\Exceptions\DocumentoConSolicitudActiva;
use Modules\SGC\Exceptions\FalloPublicacion;
use Modules\SGC\Exceptions\SolicitudYaResuelta;
use Modules\SGC\Exceptions\TransicionNoPermitida;
use Modules\SGC\Http\Requests\Solicitud\AprobarSolicitudRequest;
use Modules\SGC\Http\Requests\Solicitud\RechazarSolicitudRequest;
use Modules\SGC\Http\Requests\Solicitud\StoreSolicitudRequest;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\TipoDocumento;

/**
 * SolicitudController
 * Controlador delgado para la gestión de solicitudes documentales.
 * Delega la lógica de negocio a Actions específicas y se enfoca en recibir el request y retornar la respuesta.
 */
class SolicitudController extends Controller
{
    use AuthorizesRequests;

    /**
     * Bandeja de solicitudes documentales (Cola completa para revisores con permiso).
     */
    public function index(Request $request)
    {
        $query = Solicitud::with(['documento', 'proceso', 'area', 'tipoDoc', 'solicitante', 'resolutor'])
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

        if ($request->filled('tipo') && $request->tipo !== 'all') {
            $tipoEnum = TipoSolicitud::tryFromLenient($request->tipo);
            if ($tipoEnum) {
                $query->where('tipo', $tipoEnum->value);
            }
        }

        if ($request->filled('estado') && $request->estado !== 'all') {
            $query->where('estado', $request->estado);
        }

        $solicitudes = $query->paginate(10)->withQueryString();

        return view('sgc::Resp_Calidad.Solicitudes.index', compact('solicitudes'));
    }

    /**
     * Bandeja de solicitudes para el Líder de Área (HU-08 Escenario 3: solo ve las suyas).
     */
    public function indexLiderArea(Request $request)
    {
        $userId = auth()->id();
        $query = Solicitud::with(['documento', 'proceso', 'area', 'tipoDoc', 'solicitante', 'resolutor', 'historial.usuario'])
            ->where('solicitado_por', $userId);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                    ->orWhere('justificacion', 'like', "%{$search}%")
                    ->orWhere('nombre_propuesto', 'like', "%{$search}%")
                    ->orWhereDate('fecha_radicacion', 'like', "%{$search}%")
                    ->orWhereDate('creado_en', 'like', "%{$search}%")
                    ->orWhereRaw("DATE_FORMAT(fecha_radicacion, '%d-%m-%Y') LIKE ?", ["%{$search}%"])
                    ->orWhereRaw("DATE_FORMAT(fecha_radicacion, '%d/%m/%Y') LIKE ?", ["%{$search}%"])
                    ->orWhereHas('documento', function ($qd) use ($search) {
                        $qd->where('nombre', 'like', "%{$search}%")
                            ->orWhere('codigo', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('tipo') && $request->tipo !== 'all') {
            $tipoEnum = TipoSolicitud::tryFromLenient($request->tipo);
            if ($tipoEnum) {
                $query->where('tipo', $tipoEnum->value);
            }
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

        // Métricas de las solicitudes del líder
        $baseMetricsQuery = Solicitud::where('solicitado_por', $userId);
        $totalRadicadas = (clone $baseMetricsQuery)->count();
        $enTramite = (clone $baseMetricsQuery)->activas()->count();
        $aprobadas = (clone $baseMetricsQuery)->where('estado', EstadoSolicitud::APROBADA->value)->count();
        $rechazadas = (clone $baseMetricsQuery)->where('estado', EstadoSolicitud::RECHAZADA->value)->count();

        $solicitudes = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        $procesos = Proceso::where('activo', 1)->orderBy('nombre')->get();
        $areas = Area::where('activo', 1)->orderBy('nombre')->get();
        $tiposDoc = TipoDocumento::where('activo', 1)->orderBy('nombre')->get();
        $documentos = Documento::with(['proceso', 'area', 'tipoDoc', 'versionActual', 'tramitePendiente'])
            ->where('estado', 'vigente')
            ->orderBy('codigo')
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
            'documentos'
        ));
    }

    /**
     * Consola integral de solicitudes para el Administrador del Sistema.
     */
    public function indexAdmin(Request $request)
    {
        $userId = auth()->id();
        $query = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'resolutor']);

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
            $tipoEnum = TipoSolicitud::tryFromLenient($request->tipo);
            if ($tipoEnum) {
                $query->where('tipo', $tipoEnum->value);
            }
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
        $enTramite = (clone $baseMetricsQuery)->activas()->count();
        $aprobadas = (clone $baseMetricsQuery)->where('estado', EstadoSolicitud::APROBADA->value)->count();
        $rechazadas = (clone $baseMetricsQuery)->where('estado', EstadoSolicitud::RECHAZADA->value)->count();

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
     * Redirige al formulario modal de radicación de nueva solicitud.
     */
    public function create()
    {
        return redirect()->route('sgc.lider_area.solicitudes.index', ['abrir_modal' => 1]);
    }

    /**
     * Radica una nueva solicitud documental a través de la Action RadicarSolicitud.
     */
    public function store(StoreSolicitudRequest $request, RadicarSolicitud $action)
    {
        try {
            $dto = $request->toDTO((int) auth()->id());
            $solicitud = $action->execute($dto, auth()->user());

            if ($dto->tipo === TipoSolicitud::MODIFICACION) {
                $mensajeExito = 'Solicitud de modificación radicada exitosamente.';
            } else {
                $mensajeExito = "Solicitud radicada exitosamente. Número de solicitud: {$solicitud->numero}.";
            }

            return redirect()->back()->with('success', $mensajeExito);
        } catch (DocumentoConSolicitudActiva $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al radicar la solicitud: '.$e->getMessage());
        }
    }

    /**
     * Detalle de la solicitud (con Policy de privacidad del Líder de Área).
     */
    public function show($id)
    {
        $solicitud = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'resolutor', 'historial.usuario'])
            ->findOrFail($id);

        $this->authorize('view', $solicitud);

        return view('sgc::Resp_Calidad.Solicitudes.aprobar', compact('solicitud'));
    }

    public function showLiderArea($id)
    {
        $solicitud = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'resolutor', 'historial.usuario'])
            ->findOrFail($id);

        $this->authorize('view', $solicitud);

        return view('sgc::Lider_Area.Solicitudes.Detalle', compact('solicitud'));
    }

    public function showAdmin($id)
    {
        $solicitud = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'resolutor', 'historial.usuario'])
            ->findOrFail($id);

        $this->authorize('view', $solicitud);

        return view('sgc::Admin.Solicitudes.Detalle', compact('solicitud'));
    }

    /**
     * Vista de evaluación técnica de la solicitud.
     */
    public function evaluar($id)
    {
        $solicitud = Solicitud::with(['documento.versionActual', 'proceso', 'area', 'tipoDoc', 'solicitante.rol', 'resolutor', 'historial.usuario'])
            ->findOrFail($id);

        $this->authorize('resolver', $solicitud);

        return view('sgc::Resp_Calidad.Solicitudes.aprobar', compact('solicitud'));
    }

    /**
     * Pone formalmente la solicitud en revisión técnica (HU-07 Escenario 1).
     */
    public function enviarARevision($id, IniciarRevisionSolicitud $action)
    {
        $solicitud = Solicitud::findOrFail($id);
        $this->authorize('resolver', $solicitud);

        try {
            $action->execute($solicitud, auth()->user());

            return redirect()->back()->with('success', "La solicitud N° {$solicitud->numero} está en revisión.");
        } catch (TransicionNoPermitida $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Aprueba la solicitud documental y publica el documento (HU-07 Escenario 2 y 4).
     */
    public function aprobar(AprobarSolicitudRequest $request, $id, AprobarSolicitud $action)
    {
        $solicitud = Solicitud::findOrFail($id);
        $this->authorize('resolver', $solicitud);

        if ($solicitud->estaResuelta()) {
            $mensaje = "La solicitud N° {$solicitud->numero} ya fue resuelta previamente ({$solicitud->estado?->etiqueta()}) y no puede ser modificada.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $mensaje], 409);
            }

            return redirect()->back()->with('warning', $mensaje);
        }

        try {
            $dto = new AprobarSolicitudDTO(
                aprobadorId: (int) auth()->id(),
                observaciones: $request->input('observaciones')
            );

            $action->execute($solicitud, $dto, auth()->user());

            $mensaje = 'Documento aprobado y publicado exitosamente.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $mensaje]);
            }

            return redirect()->back()->with('success', $mensaje);
        } catch (SolicitudYaResuelta|TransicionNoPermitida $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            return redirect()->back()->with('error', $e->getMessage());
        } catch (FalloPublicacion $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Rechaza la solicitud documental con observaciones obligatorias (HU-07 Escenario 3).
     */
    public function rechazar(RechazarSolicitudRequest $request, $id, RechazarSolicitud $action)
    {
        $solicitud = Solicitud::findOrFail($id);
        $this->authorize('resolver', $solicitud);

        if ($solicitud->estaResuelta()) {
            $mensaje = "La solicitud N° {$solicitud->numero} ya fue resuelta previamente ({$solicitud->estado?->etiqueta()}) y no puede ser modificada.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $mensaje], 409);
            }

            return redirect()->back()->with('warning', $mensaje);
        }

        try {
            $dto = new RechazarSolicitudDTO(
                rechazadorId: (int) auth()->id(),
                observaciones: (string) $request->input('observaciones')
            );

            $action->execute($solicitud, $dto, auth()->user());

            $mensaje = "La solicitud N° {$solicitud->numero} ha sido rechazada.";

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $mensaje]);
            }

            return redirect()->back()->with('warning', $mensaje);
        } catch (SolicitudYaResuelta|TransicionNoPermitida $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Error al procesar el rechazo: '.$e->getMessage()], 422);
            }

            return redirect()->back()->with('error', 'Error al procesar el rechazo: '.$e->getMessage());
        }
    }

    /**
     * Descarga segura de archivo adjunto con verificación de integridad SHA-256.
     */
    public function downloadAdjunto($id)
    {
        $solicitud = Solicitud::findOrFail($id);
        $this->authorize('view', $solicitud);

        if (! $solicitud->adjunto_ruta) {
            return redirect()->back()->with('error', 'El archivo borrador adjunto no se encuentra disponible.');
        }

        $disk = config('sgc.disk', 'local');
        if (! Storage::disk($disk)->exists($solicitud->adjunto_ruta) && ! Storage::disk('public')->exists($solicitud->adjunto_ruta)) {
            return redirect()->back()->with('error', 'El archivo borrador adjunto no existe en el almacenamiento.');
        }

        $storageDisk = Storage::disk($disk)->exists($solicitud->adjunto_ruta) ? Storage::disk($disk) : Storage::disk('public');
        $rutaCompleta = $storageDisk->path($solicitud->adjunto_ruta);

        // Verificación de integridad SHA-256 si está registrado
        if ($solicitud->adjunto_hash && file_exists($rutaCompleta)) {
            $hashCalculado = hash_file('sha256', $rutaCompleta);
            if ($hashCalculado !== $solicitud->adjunto_hash) {
                abort(500, 'Fallo de integridad del archivo adjunto: el hash SHA-256 no coincide.');
            }
        }

        return $storageDisk->download($solicitud->adjunto_ruta);
    }
}
