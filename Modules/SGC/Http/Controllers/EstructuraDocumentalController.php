<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\TipoDocumento;

/**
 * EstructuraDocumentalController
 * Coordinar y centralizar la visualización de la Estructura Documental del Sistema de Gestión de Calidad (SGC):
 * Procesos institucionales, Áreas o dependencias operativas, y Tipos Documentales (formatos, guías, manuales, etc.).
 */
class EstructuraDocumentalController extends Controller
{
    /**
     * index
     * Consultar y cargar simultáneamente los registros de Procesos, Áreas y Tipos Documentales junto con el conteo de sus documentos asociados,
     * renderizando la interfaz de administración de la Estructura Documental del SGC.
     */
    public function index()
    {
        $procesos = Proceso::withCount(['areas', 'documentos'])->orderBy('nombre')->get();
        $areas = Area::with(['proceso'])->withCount('documentos')->orderBy('nombre')->get();
        $tiposDocumento = TipoDocumento::withCount('documentos')->orderBy('nombre')->get();

        return view('sgc::Admin.EstructuraDocumental.index', compact('procesos', 'areas', 'tiposDocumento'));
    }
}
