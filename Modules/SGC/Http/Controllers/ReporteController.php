<?php

declare(strict_types=1);

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\SGC\DTOs\ResultadoReporte;
use Modules\SGC\Enums\TipoReporte;
use Modules\SGC\Exceptions\FalloGeneracionReporte;
use Modules\SGC\Exceptions\FormatoNoPermitidoParaReporte;
use Modules\SGC\Exceptions\ReporteSinDatos;
use Modules\SGC\Http\Requests\GenerarReporteRequest;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\ReporteGenerado;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Services\ServicioReportes;

/**
 * ReporteController (reemplaza el ReportesController legado)
 * Controlador delgado: valida (FormRequest), llama al servicio y devuelve respuesta.
 * Sin lógica de negocio, consultas ni cálculos. PSR-12, strict_types.
 */
final class ReporteController extends Controller
{
    public function __construct(
        private readonly ServicioReportes $servicio,
    ) {}

    /**
     * GET /sgc/reportes
     * Página principal de reportes con formulario de selección.
     */
    public function index(): \Illuminate\View\View
    {
        $tipos    = TipoReporte::cases();
        $procesos = Proceso::orderBy('nombre')->get(['id', 'nombre']);
        $areas    = Area::orderBy('nombre')->get(['id', 'nombre']);
        $tiposDoc = TipoDocumento::orderBy('nombre')->get(['id', 'nombre']);

        $fechaInicioDefecto = now()->startOfYear()->format('Y-m-d');
        $fechaFinDefecto    = now()->format('Y-m-d');

        // KPIs reales para las tarjetas del dashboard de reportes
        $totalDocumentos = \Modules\SGC\Models\Documento::count();
        $docsPorVencer   = \Modules\SGC\Models\Documento::where('estado', 'vigente')
            ->whereNotNull('fecha_proxima_revision')
            ->where('fecha_proxima_revision', '<=', now()->addDays(30))
            ->count();
        $solicitudesMes = \Modules\SGC\Models\Solicitud::whereYear('creado_en', now()->year)
            ->whereMonth('creado_en', now()->month)
            ->count();
        $mesNombre = \Carbon\Carbon::now('America/Bogota')->translatedFormat('F');

        return view('sgc::Admin.Reportes.index', compact(
            'tipos',
            'procesos',
            'areas',
            'tiposDoc',
            'fechaInicioDefecto',
            'fechaFinDefecto',
            'totalDocumentos',
            'docsPorVencer',
            'solicitudesMes',
            'mesNombre',
        ));
    }

    /**
     * POST /sgc/reportes/vista-previa
     * Genera el resultado del reporte y devuelve la vista previa en HTML (parcial AJAX).
     */
    public function vistaPrevia(GenerarReporteRequest $request): JsonResponse
    {
        try {
            $filtros   = $request->toFiltros();
            $resultado = $this->servicio->generarVistaPrev($filtros);

            return response()->json([
                'success'    => true,
                'html'       => view('sgc::reportes.partials.tabla-resultado', compact('resultado'))->render(),
                'indicadores' => $resultado->indicadores,
                'totalFilas' => $resultado->totalFilas(),
                'titulo'     => $resultado->titulo,
            ]);
        } catch (ReporteSinDatos $e) {
            return response()->json([
                'success' => false,
                'tipo'    => 'sin_datos',
                'message' => $e->getMessage(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'tipo'    => 'validacion',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('[SGC] Error generando vista previa de reporte', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'tipo'    => 'error',
                'message' => 'Ocurrió un error al generar el reporte. Intenta de nuevo o contacta al administrador.',
            ], 500);
        }
    }

    /**
     * POST /sgc/reportes/exportar
     * Exporta el reporte al formato seleccionado y devuelve el archivo para descarga.
     */
    public function exportar(GenerarReporteRequest $request): \Symfony\Component\HttpFoundation\Response
    {
        try {
            $filtros = $request->toFiltros();

            // Límite de filas para PDF (DomPDF es pesado en memoria)
            if ($filtros->formato->value === 'pdf') {
                $limitePdf = (int) config('sgc.reportes.limite_filas_pdf', 500);
                $totalEstimado = $this->estimarFilas($filtros);

                if ($totalEstimado > $limitePdf) {
                    return back()->with('warning', sprintf(
                        'El reporte contiene aproximadamente %d registros, lo que excede el límite de %d para PDF. Por favor, use el formato Excel/CSV o aplique filtros más específicos.',
                        $totalEstimado,
                        $limitePdf,
                    ));
                }
            }

            $archivo = $this->servicio->exportarConManejodeError($filtros);

            return response($archivo->contenido, 200, [
                'Content-Type'        => $archivo->mimeType,
                'Content-Disposition' => "attachment; filename=\"{$archivo->nombreArchivo}\"",
                'Content-Length'      => strlen($archivo->contenido),
                'Cache-Control'       => 'no-store, no-cache, must-revalidate',
                'Pragma'              => 'no-cache',
            ]);
        } catch (FormatoNoPermitidoParaReporte $e) {
            return back()->with('error', $e->getMessage());
        } catch (ReporteSinDatos $e) {
            return back()->with('warning', $e->getMessage());
        } catch (FalloGeneracionReporte $e) {
            return back()->with('error', 'Ocurrió un error al generar el reporte. Intenta de nuevo o contacta al administrador.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('[SGC] Error inesperado en exportar reporte', [
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Ocurrió un error al generar el reporte. Intenta de nuevo o contacta al administrador.');
        }
    }

    /**
     * GET /sgc/reportes/historial
     * Listado paginado del historial de reportes generados.
     */
    public function historial(Request $request): \Illuminate\View\View
    {
        $historial = ReporteGenerado::query()
            ->with('generador')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('sgc::reportes.historial', compact('historial'));
    }

    /**
     * Estimación rápida de filas (sin cargar todos los datos) para el límite PDF.
     */
    private function estimarFilas(\Modules\SGC\DTOs\FiltrosReporte $filtros): int
    {
        return match ($filtros->tipo) {
            TipoReporte::DOCUMENTOS_VIGENTES => \Modules\SGC\Models\Documento::where('estado', 'vigente')->count(),
            TipoReporte::DOCUMENTOS_PROXIMOS_VENCER => \Modules\SGC\Models\Documento::where('estado', 'vigente')
                ->whereNotNull('fecha_proxima_revision')
                ->where('fecha_proxima_revision', '<=', now()->addDays(config('sgc.reportes.umbral_vencimiento_dias', 30)))
                ->count(),
            TipoReporte::ACTIVIDAD_POR_PROCESO => \Modules\SGC\Models\Proceso::count(),
            TipoReporte::AUDITORIA_DOCUMENTAL  => \Modules\SGC\Models\Documento::where('estado', 'vigente')->count(),
        };
    }

    /**
     * Compatibilidad para rutas legadas.
     */
    public function generar(Request $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('sgc.reportes.index');
    }

    public function exportExcel(Request $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('sgc.reportes.index');
    }
}
