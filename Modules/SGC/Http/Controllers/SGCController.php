<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\VersionDoc;
use Barryvdh\DomPDF\Facade\Pdf;
use Modules\SGC\Services\DocumentoPdfGeneratorService;

/**
 * SGCController
 * Esto sirve para coordinar la puerta de entrada institucional del módulo SGC (Sistema de Gestión de Calidad),
 * el enrutamiento inteligente a los tableros de control según el rol del usuario (Administrador, Responsable de Calidad y Líder de Área)
 * y la entrega de servicios públicos (Listado Maestro institucional, ficha técnica, visor previo y descarga estandarizada de documentos y versiones en PDF).
 */
class SGCController extends Controller
{
    /**
     * index
     * Esto sirve para renderizar la página principal/landing institucional del SGC abierta al público,
     * cargando los procesos activos y los documentos vigentes del Listado Maestro oficial.
     */
    public function index()
    {
        $documentosVigentes = Documento::with(['proceso', 'area', 'tipoDoc', 'versionVigente', 'versionActual', 'versiones.creador', 'responsable'])
            ->where('estado', 'vigente')
            ->orderBy('codigo', 'asc')
            ->get();

        $procesos = Proceso::where('activo', 1)
            ->orderBy('nombre', 'asc')
            ->get();

        return view('sgc::welcome', compact('documentosVigentes', 'procesos'));
    }

    /**
     * dashboard
     * Esto sirve como enrutador central hacia el tablero de control correspondiente según los permisos del usuario.
     */
    public function dashboard()
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login', ['redirect' => '/sgc']);
        }

        if ($user->hasSuperAdmin() || $user->tieneAccesoModulo('SGC', 'gestionar_roles_permisos')) {
            return redirect()->route('sgc.admin.dashboard');
        }

        if ($user->tieneAccesoModulo('SGC', 'aprobar_solicitud') || $user->tieneAccesoModulo('SGC', 'gestionar_versiones')) {
            return redirect()->route('sgc.resp_calidad.dashboard');
        }

        return redirect()->route('sgc.lider_area.dashboard');
    }

    /**
     * adminDashboard
     * Esto sirve para construir el tablero de control ejecutivo del Administrador del Sistema (Rol ID: 1),
     * consolidando métricas globales de documentos vigentes, solicitudes en trámite, usuarios activos, solicitudes recientes y bitácora de auditoría.
     */
    public function adminDashboard()
    {
        $metricVigentes = Documento::where('estado', 'vigente')->count();
        $metricPendientes = Solicitud::whereIn('estado', ['radicada', 'en_revision'])->count();
        $metricUsuarios = User::where('activo', 1)->count();
        $metricRoles = \App\Models\Rol::count();
        $metricProximosVencer = Documento::where('estado', 'vigente')
            ->whereNotNull('fecha_proxima_revision')
            ->whereBetween('fecha_proxima_revision', [now(), now()->addDays(30)])
            ->count();

        $solicitudes = Solicitud::with(['solicitante', 'documento', 'tipoDoc', 'area'])
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $bitacora = Bitacora::with('usuario')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        return view('sgc::Admin.Dashboard', compact(
            'metricVigentes',
            'metricPendientes',
            'metricUsuarios',
            'metricRoles',
            'metricProximosVencer',
            'solicitudes',
            'bitacora'
        ));
    }

    /**
     * respCalidadDashboard
     * Esto sirve para renderizar el tablero de gestión técnica para el Responsable de Calidad (Rol ID: 2),
     * cargando la bandeja de solicitudes pendientes de dictamen técnico y la bitácora de cambios recientes.
     */
    public function respCalidadDashboard()
    {
        // 1. Contadores y Métricas Reales
        $metricVigentes = Documento::where('estado', 'vigente')->count();
        $metricPendientes = Solicitud::whereIn('estado', ['radicada', 'en_revision'])->count();
        $metricProximosVencer = Documento::where('estado', 'vigente')
            ->whereNotNull('fecha_proxima_revision')
            ->whereBetween('fecha_proxima_revision', [now(), now()->addDays(30)])
            ->count();
        $metricVersionesHoy = VersionDoc::whereDate('fecha_publicacion', now()->toDateString())->count();

        // 2. Solicitudes Pendientes para la Tabla
        $solicitudes = Solicitud::with(['solicitante', 'documento', 'tipoDoc', 'area'])
            ->whereIn('estado', ['radicada', 'en_revision'])
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        // 3. Actividad Reciente de Bitácora
        $bitacora = Bitacora::with('usuario')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        return view('sgc::Resp_Calidad.Dashboard', compact(
            'metricVigentes',
            'metricPendientes',
            'metricProximosVencer',
            'metricVersionesHoy',
            'solicitudes',
            'bitacora'
        ));
    }

    /**
     * liderAreaDashboard
     * Esto sirve para desplegar el portal operativo para los Líderes de Área (Rol ID: 3),
     * enfocado en la radicación de solicitudes de creación/cambio y el seguimiento al estado de sus trámites.
     */
    public function liderAreaDashboard()
    {
        $user = Auth::user();
        $userId = $user ? $user->id : 0;

        // Determinar área del líder: por asignación o por su última solicitud radicada
        $areaId = $user->area_id ?? Solicitud::where('solicitado_por', $userId)->whereNotNull('area_id')->value('area_id');

        $metricDocumentosArea = Documento::where('estado', 'vigente')
            ->when($areaId, fn($q) => $q->where('area_id', $areaId))
            ->count();

        $metricSolicitudesTramite = Solicitud::where('solicitado_por', $userId)
            ->whereIn('estado', ['radicada', 'en_revision'])
            ->count();

        $metricFormatos = Documento::where('estado', 'vigente')
            ->where(function ($q) {
                $q->where('codigo', 'like', 'FO-%')
                  ->orWhere('codigo', 'like', 'F-%')
                  ->orWhereHas('tipoDoc', fn($t) => $t->where('nombre', 'like', '%Formato%'));
            })
            ->count();

        $metricSolicitudesAprobadas = Solicitud::where('solicitado_por', $userId)
            ->where('estado', 'aprobada')
            ->count();

        $solicitudes = Solicitud::with(['documento', 'tipoDoc', 'area'])
            ->where('solicitado_por', $userId)
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $novedades = Notificacion::delModulo('SGC')
            ->deUsuario($userId)
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        return view('sgc::Lider_Area.Dashboard', compact(
            'metricDocumentosArea',
            'metricSolicitudesTramite',
            'metricFormatos',
            'metricSolicitudesAprobadas',
            'solicitudes',
            'novedades'
        ));
    }

    /**
     * documentoDetallePublico
     * Esto sirve para generar una respuesta en formato JSON con la ficha técnica detallada de un documento vigente
     * y su historial completo de versiones publicado, para alimentar dinámicamente el modal público de consulta.
     */
    public function documentoDetallePublico($id)
    {
        $doc = Documento::with(['proceso', 'area', 'tipoDoc', 'versionVigente', 'versionActual', 'versiones.creador', 'responsable'])
            ->where('estado', 'vigente')
            ->findOrFail($id);

        $mesesEn = ['Jan' => 'Ene', 'Feb' => 'Feb', 'Mar' => 'Mar', 'Apr' => 'Abr', 'May' => 'May', 'Jun' => 'Jun', 'Jul' => 'Jul', 'Aug' => 'Ago', 'Sep' => 'Sep', 'Oct' => 'Oct', 'Nov' => 'Nov', 'Dec' => 'Dic'];

        $versiones = $doc->versiones->map(function ($ver) use ($doc, $mesesEn) {
            $versionNum = $ver->numero_version ?? '1.0';
            $ext = strtolower($ver->archivo_formato ?? pathinfo($ver->archivo_ruta ?? '', PATHINFO_EXTENSION) ?: 'pdf');
            $cleanCodigo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $doc->codigo ?? 'DOC');
            $cleanNombre = preg_replace('/[^a-zA-Z0-9_-]/', '_', $doc->nombre ?? 'Documento');
            $stdFileName = "{$cleanCodigo}_{$cleanNombre}_v{$versionNum}.{$ext}";

            $dt = $ver->fecha_publicacion ?? ($ver->creado_en ?? now());
            $fechaFormateada = $dt ? $dt->format('d-M-Y, h:i A') : date('d-M-Y, h:i A');
            foreach ($mesesEn as $en => $es) {
                $fechaFormateada = str_replace($en, $es, $fechaFormateada);
            }

            $tipoCambio = $ver->tipo_cambio ?? ($ver->numero_version == '1.0' || $ver->numero_version == '1' ? 'Creación inicial' : 'Actualización de contenido');
            $creadorNom = $ver->creador?->nombre_completo ?? ($ver->creador?->nombre_usuario ?? ($doc->responsable?->nombre_completo ?? 'Andres Felipe Montes'));

            $estadoVer = $ver->estado instanceof \BackedEnum ? $ver->estado->value : (string) $ver->estado;

            return [
                'id' => $ver->id,
                'numero_version' => $ver->numero_version,
                'estado' => strtoupper($estadoVer),
                'descripcion_cambio' => $ver->descripcion_cambio ?? ($ver->numero_version == '1.0' || $ver->numero_version == '1' ? 'Prueba de Creacion y publicacion' : 'Actualización autorizada de contenido'),
                'fecha_publicacion' => $ver->fecha_publicacion ? $ver->fecha_publicacion->format('d/m/Y') : ($ver->creado_en ? $ver->creado_en->format('d/m/Y') : date('d/m/Y')),
                'fecha_publicacion_formatted' => $fechaFormateada,
                'tipo_badge' => $tipoCambio,
                'creador' => $creadorNom,
                'autor_label' => "Por: {$creadorNom} (Resp. Calidad)",
                'archivo_formato' => strtoupper($ext),
                'archivo_tamano_kb' => $ver->archivo_tamano_kb ?? 0,
                'archivo_nombre' => $stdFileName,
                'download_url' => route('sgc.public.version.download', $ver->id) . '?download=1',
            ];
        });

        $dtDoc = $doc->fecha_publicacion ?? ($doc->fecha_elaboracion ?? now());
        $fechaVigenciaStr = $dtDoc ? $dtDoc->format('d-M-Y') : date('d-M-Y');
        foreach ($mesesEn as $en => $es) {
            $fechaVigenciaStr = str_replace($en, $es, $fechaVigenciaStr);
        }

        $versionVigente = $doc->versionVigente ?? $doc->versionActual;
        $versionActualNum = $versionVigente?->numero_version ?? '1.0';
        $extDoc = strtolower($versionVigente?->archivo_formato ?? pathinfo($versionVigente?->archivo_ruta ?? '', PATHINFO_EXTENSION) ?: 'pdf');
        $cleanCodigo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $doc->codigo ?? 'DOC');
        $cleanNombre = preg_replace('/[^a-zA-Z0-9_-]/', '_', $doc->nombre ?? 'Documento');
        $stdFileName = "{$cleanCodigo}_{$cleanNombre}_v{$versionActualNum}.{$extDoc}";
        $estadoDoc = $doc->estado instanceof \BackedEnum ? $doc->estado->value : (string) $doc->estado;

        return response()->json([
            'success' => true,
            'documento' => [
                'id' => $doc->id,
                'codigo' => $doc->codigo,
                'nombre' => $doc->nombre,
                'descripcion' => $doc->descripcion ?? 'Prueba de Creacion y publicacion',
                'estado' => strtoupper($estadoDoc),
                'proceso' => $doc->proceso?->nombre ?? 'Tecnología',
                'area' => $doc->area?->nombre ?? 'Sistemas e Infraestructura TIC',
                'tipo_doc' => $doc->tipoDoc?->nombre ?? 'Guía',
                'responsable' => $doc->responsable?->nombre_completo ?? ($doc->responsable?->nombre_usuario ?? 'Juan Felipe'),
                'fecha_vigencia' => $fechaVigenciaStr,
                'version_actual' => 'V'.$versionActualNum,
                'archivo_formato' => strtoupper($extDoc),
                'std_filename' => $stdFileName,
                'download_url' => route('sgc.public.documento.pdf', $doc->id) . '?download=1',
                'preview_url' => route('sgc.public.documento.preview', $doc->id),
                'versiones' => $versiones,
            ],
        ]);
    }

    /**
     * documentoPreviewPublico
     * Esto sirve para renderizar la vista previa interactiva en el navegador del documento institucional en su versión vigente.
     */
    public function documentoPreviewPublico($id)
    {
        $documento = Documento::with(['proceso', 'area', 'tipoDoc', 'versionVigente', 'versionActual', 'versiones.creador'])
            ->where('estado', 'vigente')
            ->findOrFail($id);

        $version = $documento->versionVigente ?? $documento->versionActual;

        return view('sgc::public.documento-preview', compact('documento', 'version'));
    }

    /**
     * documentoPdfPublico
     * Esto sirve para descargar el archivo oficial en PDF de la versión vigente de un documento,
     * garantizando la nomenclatura estandarizada institucional (Código_Nombre_Versión.pdf).
     */
    public function documentoPdfPublico($id, DocumentoPdfGeneratorService $pdfService, Request $request)
    {
        $documento = Documento::with(['versionVigente', 'versionActual'])->where('estado', 'vigente')->findOrFail($id);
        $forzarDescarga = $request->boolean('download', false);

        return $pdfService->descargarOVisualizar($documento, null, $forzarDescarga);
    }

    /**
     * versionDownloadPublico
     * Esto sirve para permitir la descarga directa de cualquier versión histórica específica de un documento,
     * aplicando la nomenclatura de archivo normada por el sistema.
     */
    public function versionDownloadPublico($versionId, DocumentoPdfGeneratorService $pdfService, Request $request)
    {
        $version = VersionDoc::with('documento')->findOrFail($versionId);
        $forzarDescarga = $request->boolean('download', false);

        return $pdfService->descargarOVisualizar($version->documento, $version, $forzarDescarga);
    }

    /**
     * listadoMaestroPdfPublico
     * Esto sirve para generar y descargar el Listado Maestro oficial de documentos vigentes en formato PDF protegido,
     * con estructura formal institucional SENA, marca de agua de control documental, resumen ejecutivo y hash de integridad.
     */
    public function listadoMaestroPdfPublico(Request $request)
    {
        $procesoFiltro = $request->query('proceso');

        $query = Documento::with(['proceso', 'area', 'tipoDoc', 'versionVigente', 'versionActual', 'responsable'])
            ->where('estado', 'vigente')
            ->orderBy('codigo', 'asc');

        if (!empty($procesoFiltro) && $procesoFiltro !== 'TODOS') {
            $query->whereHas('proceso', function ($q) use ($procesoFiltro) {
                $q->where('nombre', $procesoFiltro);
            });
        }

        $documentos = $query->get();
        $procesos = Proceso::where('activo', 1)->orderBy('nombre')->get();

        $fechaHora = now()->timezone('America/Bogota')->format('d/m/Y h:i A');
        $rawHashData = $documentos->pluck('codigo')->implode('|') . '|' . $documentos->pluck('id')->implode(',') . '|' . date('Ymd');
        $hash = hash('sha256', $rawHashData);
        $codigoVerif = 'SGC-LM-' . strtoupper(substr($hash, 0, 10));

        $pdf = Pdf::loadView('sgc::pdf.listado-maestro', [
            'documentos' => $documentos,
            'procesos' => $procesos,
            'procesoFiltro' => $procesoFiltro ?: 'TODOS',
            'fechaHora' => $fechaHora,
            'hash' => $hash,
            'codigoVerif' => $codigoVerif,
        ])->setPaper('letter', 'landscape');

        $pdf->getDomPDF()->getOptions()->setIsRemoteEnabled(true);
        $pdf->getDomPDF()->getOptions()->setDefaultFont('Helvetica');
        $pdf->render();

        $canvas = $pdf->getDomPDF()->getCanvas();
        if (method_exists($canvas, 'get_cpdf')) {
            $cpdf = $canvas->get_cpdf();
            if ($cpdf && method_exists($cpdf, 'setEncryption')) {
                $key = config('app.key', 'sicefa_sgc_secure_key');
                $ownerPassword = hash('sha256', "sgc_pdf_owner_{$key}");
                $cpdf->setEncryption('', $ownerPassword, ['print']);
            }
        }

        $font = $pdf->getDomPDF()->getFontMetrics()->get_font("Helvetica", "normal");
        $canvas->page_text(710, 580, "Página {PAGE_NUM} de {PAGE_COUNT}", $font, 8, [0.4, 0.45, 0.5]);

        $safeProc = $procesoFiltro && $procesoFiltro !== 'TODOS' ? '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $procesoFiltro) : '';
        $fileName = "Listado_Maestro_SGC_SENA" . $safeProc . "_" . date('Ymd') . ".pdf";

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }
}
