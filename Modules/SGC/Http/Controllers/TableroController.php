<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Notificacion;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\VersionDoc;

/**
 * TableroController
 * Tableros de inicio por rol (Administrador, Responsable de Calidad, Líder de Área) y redirección al que corresponde.
 */
class TableroController extends Controller
{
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

        // Esta ruta solo redirige: conserva los mensajes para el tablero final.
        session()->reflash();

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
        $metricRoles = Rol::count();
        $metricProximosVencer = Documento::where('estado', 'vigente')
            ->whereNotNull('fecha_proxima_revision')
            ->whereBetween('fecha_proxima_revision', [today(), today()->addDays(30)])
            ->count();

        $solicitudes = Solicitud::with(['solicitante', 'documento', 'tipoDoc', 'area'])
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $bitacora = Bitacora::with('usuario')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        // Salud del sistema documental y del flujo de solicitudes.
        $docsPorEstado = $this->conteoPorEstado(Documento::query(), EstadoDocumento::cases());
        $solPorEstado = $this->conteoPorEstado(Solicitud::query(), EstadoSolicitud::cases());
        $metricVencidos = Documento::where('estado', 'vigente')
            ->whereNotNull('fecha_proxima_revision')
            ->whereDate('fecha_proxima_revision', '<', today())
            ->count();
        $metricUsuariosTotal = User::count();
        $docsPorArea = Area::withCount(['documentos as vigentes_count' => fn ($q) => $q->where('estado', 'vigente')])
            ->orderByDesc('vigentes_count')
            ->take(6)
            ->get()
            ->filter(fn ($a) => $a->vigentes_count > 0)
            ->values();
        $proximosVencer = $this->documentosPorRevisar();

        return view('sgc::tableros.admin', compact(
            'metricVigentes',
            'metricPendientes',
            'metricUsuarios',
            'metricUsuariosTotal',
            'metricRoles',
            'metricProximosVencer',
            'metricVencidos',
            'docsPorEstado',
            'solPorEstado',
            'docsPorArea',
            'proximosVencer',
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
            ->whereBetween('fecha_proxima_revision', [today(), today()->addDays(30)])
            ->count();
        $metricVersionesHoy = VersionDoc::whereDate('fecha_publicacion', now()->toDateString())->count();

        // 2. Solicitudes Pendientes para la Tabla
        // Bandeja de trabajo: primero lo que lleva más tiempo esperando.
        $solicitudes = Solicitud::with(['solicitante', 'documento', 'tipoDoc', 'area'])
            ->whereIn('estado', ['radicada', 'en_revision'])
            ->orderByRaw('COALESCE(fecha_radicacion, creado_en) asc')
            ->orderBy('id')
            ->take(6)
            ->get();

        // 3. Actividad Reciente de Bitácora
        $bitacora = Bitacora::with('usuario')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        $metricRadicadas = Solicitud::where('estado', 'radicada')->count();
        $metricEnRevision = Solicitud::where('estado', 'en_revision')->count();
        $resueltasMes = Solicitud::whereIn('estado', ['aprobada', 'rechazada'])
            ->where('fecha_resolucion', '>=', now()->startOfMonth())
            ->get(['estado']);
        $metricAprobadasMes = $resueltasMes->filter(fn ($s) => $s->estado?->value === 'aprobada')->count();
        $metricRechazadasMes = $resueltasMes->count() - $metricAprobadasMes;
        $proximosVencer = $this->documentosPorRevisar();
        $versionesRecientes = VersionDoc::with('documento')
            ->whereNotNull('fecha_publicacion')
            ->orderByDesc('fecha_publicacion')
            ->take(5)
            ->get();

        return view('sgc::tableros.resp-calidad', compact(
            'metricVigentes',
            'metricPendientes',
            'metricProximosVencer',
            'metricVersionesHoy',
            'metricRadicadas',
            'metricEnRevision',
            'metricAprobadasMes',
            'metricRechazadasMes',
            'proximosVencer',
            'versionesRecientes',
            'solicitudes',
            'bitacora'
        ));
    }

    /** Cuenta registros por estado y devuelve [valor => total] con todos los estados (incluidos los que están en cero). */
    private function conteoPorEstado($query, array $estados): array
    {
        $totales = $query->selectRaw('estado, COUNT(*) as total')->groupBy('estado')->get()
            ->mapWithKeys(fn ($r) => [($r->estado instanceof \BackedEnum ? $r->estado->value : (string) $r->estado) => (int) $r->total]);

        $resultado = [];
        foreach ($estados as $estado) {
            $resultado[$estado->value] = $totales[$estado->value] ?? 0;
        }

        return $resultado;
    }

    /** Documentos vigentes vencidos o con revisión en los próximos 30 días, los más urgentes primero. */
    private function documentosPorRevisar()
    {
        return Documento::with('area')
            ->where('estado', 'vigente')
            ->whereNotNull('fecha_proxima_revision')
            ->whereDate('fecha_proxima_revision', '<=', today()->addDays(30))
            ->orderBy('fecha_proxima_revision')
            ->take(5)
            ->get();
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

        $metricSolicitudesTramite = Solicitud::where('solicitado_por', $userId)
            ->whereIn('estado', ['radicada', 'en_revision'])
            ->count();

        $metricFormatos = Documento::where('estado', 'vigente')
            ->where(function ($q) {
                $q->where('codigo', 'like', 'FO-%')
                    ->orWhere('codigo', 'like', 'F-%')
                    ->orWhereHas('tipoDoc', fn ($t) => $t->where('nombre', 'like', '%Formato%'));
            })
            ->count();

        $metricSolicitudesAprobadas = Solicitud::where('solicitado_por', $userId)
            ->where('estado', 'aprobada')
            ->count();

        $metricSolicitudesRechazadas = Solicitud::where('solicitado_por', $userId)
            ->where('estado', 'rechazada')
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

        $metricSolicitudesTotal = Solicitud::where('solicitado_por', $userId)->count();

        return view('sgc::tableros.lider-area', compact(
            'metricSolicitudesTotal',
            'metricSolicitudesTramite',
            'metricFormatos',
            'metricSolicitudesAprobadas',
            'metricSolicitudesRechazadas',
            'solicitudes',
            'novedades'
        ));
    }
}
