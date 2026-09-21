<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\TipoDocumento;

/**
 * CatalogosController
 * Esto sirve para coordinar y centralizar la visualización de los tres catálogos maestros del Sistema de Gestión de Calidad (SGC):
 * Procesos institucionales, Áreas o dependencias operativas, y Tipos Documentales (formatos, guías, manuales, etc.).
 */
class CatalogosController extends Controller
{
    /**
     * index
     * Esto sirve para consultar y cargar simultáneamente los registros de Procesos, Áreas y Tipos Documentales junto con el conteo de sus documentos asociados,
     * renderizando la interfaz de administración del catálogo maestro del SGC según la vista configurada.
     */
    public function index()
    {
        $procesos = Proceso::withCount(['areas', 'documentos'])->orderBy('nombre')->get();
        $areas = Area::with(['proceso'])->withCount('documentos')->orderBy('nombre')->get();
        $tiposDocumento = TipoDocumento::withCount('documentos')->orderBy('nombre')->get();

        if (view()->exists('sgc::Admin.Catalogo.Catalogo')) {
            return view('sgc::Admin.Catalogo.Catalogo', compact('procesos', 'areas', 'tiposDocumento'));
        }

        if (view()->exists('sgc::Admin.Catalogo.index')) {
            return view('sgc::Admin.Catalogo.index', compact('procesos', 'areas', 'tiposDocumento'));
        }

        return view('sgc::catalogos.index', compact('procesos', 'areas', 'tiposDocumento'));
    }
}
