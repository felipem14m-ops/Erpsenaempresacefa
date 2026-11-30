<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Actions\MarcarDocumentoObsoleto;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Http\Requests\Documento\StoreDocumentoRequest;
use Modules\SGC\Http\Requests\Documento\UpdateDocumentoRequest;
use Modules\SGC\Models\AlertaRevision;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\DocumentoFrecuente;
use Modules\SGC\Models\HistorialEstado;
use Modules\SGC\Models\ListadoMaestro;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Models\VersionDoc;
use Modules\SGC\Services\DocumentoCodigoService;
use Modules\SGC\Services\DocumentoPdfGeneratorService;

class DocumentoController extends Controller
{
    protected DocumentoCodigoService $codigoService;

    public function __construct(DocumentoCodigoService $codigoService)
    {
        $this->codigoService = $codigoService;
    }

    /**
     * Muestra el Listado Maestro de Documentos con filtros y documentos frecuentes.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');
        $procesoId = $request->query('proceso_id');
        $areaId = $request->query('area_id');
        $tipoDocId = $request->query('tipo_doc_id');
        $estado = $request->query('estado');

        $puedeVerNoPublicados = Gate::allows('verNoPublicados', Documento::class);

        // Query principal de documentos
        $query = Documento::with(['proceso', 'area', 'tipoDoc', 'responsable', 'versionActual', 'versionVigente', 'versiones'])
            ->when(! $puedeVerNoPublicados, fn ($q) => $q->vigente())
            ->orderBy('id', 'desc');

        $query->filtrar([
            'search' => $search,
            'proceso_id' => $procesoId,
            'area_id' => $areaId,
            'tipo_doc_id' => $tipoDocId,
            'estado' => $estado,
        ]);

        $documentos = $query->paginate(10)->withQueryString();

        // Carga de estructura documental para filtros y formularios
        $procesos = Proceso::where('activo', 1)->orderBy('nombre')->get();
        $areas = Area::where('activo', 1)->orderBy('nombre')->get();
        $tiposDoc = TipoDocumento::where('activo', 1)->orderBy('nombre')->get();
        $responsables = User::where('activo', 1)->orderBy('nombre_completo')->get();

        // Documentos Frecuentes (Top 3 destacados para las tarjetas superiores)
        $userId = auth()->id();
        $frecuentesQuery = DocumentoFrecuente::with(['documento.versionActual', 'documento.proceso'])
            ->whereHas('documento', fn ($q) => $q->when(! $puedeVerNoPublicados, fn ($d) => $d->vigente()));

        if ($userId) {
            $frecuentesQuery->where('usuario_id', $userId);
        }

        $frecuentes = $frecuentesQuery->orderBy('total_accesos', 'desc')
            ->take(3)
            ->get()
            ->pluck('documento');

        // Si no hay suficientes frecuentes por usuario, completar con documentos vigentes generales
        if ($frecuentes->count() < 3) {
            $extras = Documento::with(['versionActual', 'proceso'])
                ->where('estado', 'vigente')
                ->whereNotIn('id', $frecuentes->pluck('id')->toArray())
                ->take(3 - $frecuentes->count())
                ->get();
            $frecuentes = $frecuentes->concat($extras);
        }

        if (! $puedeVerNoPublicados) {
            $documentos->getCollection()->each->ocultarVersionesNoPublicadas();
            $frecuentes->each->ocultarVersionesNoPublicadas();
        }

        return view('sgc::Admin.Documento.GestionDocumentos', compact(
            'documentos',
            'procesos',
            'areas',
            'tiposDoc',
            'responsables',
            'frecuentes',
            'search',
            'procesoId',
            'areaId',
            'tipoDocId',
            'estado'
        ));
    }

    /**
     * Muestra la vista de consulta de Documentos Vigentes para Líderes de Área.
     * Solo lista documentos en estado Vigente, con opciones de descarga protegida y consulta de versiones.
     *
     * @see HU-06.2, HU-07.5, HU-09
     */
    public function documentosVigentes(Request $request)
    {
        $search = $request->query('search');
        $procesoId = $request->query('proceso_id');
        $areaId = $request->query('area_id');
        $tipoDocId = $request->query('tipo_doc_id');

        // Query principal restringida exclusivamente a documentos VIGENTES
        $query = Documento::with(['proceso', 'area', 'tipoDoc', 'responsable', 'versionActual', 'versionVigente', 'versiones.creador'])
            ->where('estado', EstadoDocumento::VIGENTE->value)
            ->orderBy('id', 'desc');

        $query->filtrar([
            'search' => $search,
            'proceso_id' => $procesoId,
            'area_id' => $areaId,
            'tipo_doc_id' => $tipoDocId,
        ]);

        $documentos = $query->paginate(10)->withQueryString();

        // Carga de estructura documental para filtros
        $procesos = Proceso::where('activo', 1)->orderBy('nombre')->get();
        $areas = Area::where('activo', 1)->orderBy('nombre')->get();
        $tiposDoc = TipoDocumento::where('activo', 1)->orderBy('nombre')->get();

        // Documentos Frecuentes (Top 3 vigentes destacados)
        $userId = auth()->id();
        $frecuentesQuery = DocumentoFrecuente::with(['documento.versionActual', 'documento.proceso'])
            ->whereHas('documento', function ($q) {
                $q->where('estado', EstadoDocumento::VIGENTE->value);
            });

        if ($userId) {
            $frecuentesQuery->where('usuario_id', $userId);
        }

        $frecuentes = $frecuentesQuery->orderBy('total_accesos', 'desc')
            ->take(3)
            ->get()
            ->pluck('documento');

        // Completar con otros documentos vigentes si son menos de 3
        if ($frecuentes->count() < 3) {
            $extras = Documento::with(['versionActual', 'proceso'])
                ->where('estado', EstadoDocumento::VIGENTE->value)
                ->whereNotIn('id', $frecuentes->pluck('id')->filter()->toArray())
                ->take(3 - $frecuentes->count())
                ->get();
            $frecuentes = $frecuentes->concat($extras);
        }

        $documentos->getCollection()->each->ocultarVersionesNoPublicadas();
        $frecuentes->each->ocultarVersionesNoPublicadas();

        return view('sgc::Lider_Area.Documentos.documentosVigentes', compact(
            'documentos',
            'procesos',
            'areas',
            'tiposDoc',
            'frecuentes',
            'search',
            'procesoId',
            'areaId',
            'tipoDocId'
        ));
    }

    public function create()
    {
        $procesos = Proceso::where('activo', 1)->orderBy('nombre')->get();
        $areas = Area::where('activo', 1)->orderBy('nombre')->get();
        $tiposDoc = TipoDocumento::where('activo', 1)->orderBy('nombre')->get();
        $responsables = User::where('activo', 1)->orderBy('nombre_completo')->get();

        return view('sgc::Admin.Documento.create', compact('procesos', 'areas', 'tiposDoc', 'responsables'));
    }

    /**
     * Genera y retorna el siguiente código institucional correlativo y único
     * según las siglas del área solicitante seleccionada.
     */
    public function siguienteCodigo(Request $request)
    {
        $areaId = $request->query('area_id');

        $procesoId = $request->query('proceso_id');
        $tipoDocId = $request->query('tipo_doc_id');

        if (! $procesoId || ! $areaId || ! $tipoDocId) {
            return response()->json([
                'success' => false,
                'message' => 'Debe especificar el proceso, el área y el tipo documental.',
            ], 400);
        }

        try {
            $codigo = $this->codigoService->generar((int) $procesoId, (int) $areaId, (int) $tipoDocId);

            return response()->json([
                'success' => true,
                'codigo' => $codigo,
            ]);
        } catch (\Throwable $e) {
            Log::error("Error al generar código de documento para área ID {$areaId}: ".$e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible generar el código para el área seleccionada.',
            ], 500);
        }
    }

    /**
     * Registra un nuevo documento cumpliendo el Flujo 1 (UML Registrar Documento).
     * Aplica la generación/aseguramiento de código único correlativo por área solicitante.
     */
    public function store(StoreDocumentoRequest $request)
    {
        $userId = auth()->id();

        try {
            $documento = DB::transaction(function () use ($request, $userId) {
                // 1. Garantizar código único identificando el área por siglas y número autoincrementado
                $codigoFinal = $this->codigoService->asegurarCodigoUnico(
                    $request->codigo,
                    (int) $request->proceso_id,
                    (int) $request->area_id,
                    (int) $request->tipo_doc_id
                );

                // 2. Almacenar archivo digital en almacenamiento seguro
                $file = $request->file('archivo');
                $extension = strtolower($file->getClientOriginalExtension());
                $originalName = $file->getClientOriginalName();
                $sizeKb = round($file->getSize() / 1024);
                $cleanCode = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $codigoFinal));
                $filename = $cleanCode.'_v'.str_replace('.', '_', $request->numero_version).'_'.time().'.'.$extension;
                $filePath = $file->storeAs('sgc/documentos', $filename, 'public');

                // 3. Almacena documento con estado 'Borrador' en el repositorio
                $doc = Documento::create([
                    'codigo' => $codigoFinal,
                    'nombre' => trim($request->nombre),
                    'descripcion' => $request->descripcion,
                    'proceso_id' => $request->proceso_id,
                    'area_id' => $request->area_id,
                    'tipo_doc_id' => $request->tipo_doc_id,
                    'responsable_id' => $request->responsable_id,
                    'estado' => 'borrador', // Flujo UML: Estado 'Borrador'
                    'fecha_elaboracion' => $request->fecha_elaboracion,
                    'fecha_proxima_revision' => $request->fecha_proxima_revision,
                    'creado_por' => $userId,
                    'creado_en' => now(),
                    'actualizado_en' => now(),
                ]);

                // 4. Crear versión inicial en versiones_doc
                $version = VersionDoc::create([
                    'documento_id' => $doc->id,
                    'numero_version' => trim($request->numero_version),
                    'descripcion_cambio' => $request->descripcion_cambio ?? 'Creación inicial del documento en estado Borrador.',
                    'archivo_ruta' => $filePath,
                    'archivo_nombre' => $originalName,
                    'archivo_tamano_kb' => $sizeKb,
                    'archivo_formato' => $extension,
                    'estado' => 'borrador',
                    'creado_por' => $userId,
                    'creado_en' => now(),
                ]);

                // 5. Registra acción en bitácora institucional
                $userName = auth()->user()?->nombre_completo ?? auth()->user()?->nombre_usuario ?? 'Responsable de Calidad';
                Bitacora::registrar(
                    'registro_documento',
                    "Documento {$doc->codigo} registrado en estado Borrador por {$userName}.",
                    'documentos',
                    $doc->id,
                    null,
                    [
                        'codigo' => $doc->codigo,
                        'nombre' => $doc->nombre,
                        'version' => $version->numero_version,
                        'estado' => 'borrador',
                        'archivo' => $originalName,
                    ]
                );

                return $doc;
            });

            return redirect()->back()->with(
                'success',
                "Documento {$documento->codigo} registrado exitosamente. Pendiente de revisión y aprobación."
            );

        } catch (\Throwable $e) {
            Log::error('Error al registrar nuevo documento: '.$e->getMessage(), [
                'exception' => $e,
            ]);

            return redirect()->back()->withInput()->with(
                'error',
                'Ocurrió un error al registrar el documento. Por favor verifique los datos e intente nuevamente.'
            );
        }
    }

    /**
     * Retorna el detalle completo y trazabilidad de versiones para el modal (Flujo 2).
     */
    public function show(Request $request, $id)
    {
        $documento = Documento::with([
            'proceso',
            'area',
            'tipoDoc',
            'responsable',
            'creador',
            'versiones.creador',
            'versiones.publicador',
            'historialEstados.usuario',
        ])->findOrFail($id);
        Gate::authorize('view', $documento);

        // El historial de estados y la bitácora pueden mencionar borradores.
        $puedeVerNoPublicados = Gate::allows('verNoPublicados', Documento::class);
        if (! $puedeVerNoPublicados) {
            $documento->ocultarVersionesNoPublicadas()->setRelation('historialEstados', collect());
        }

        if (auth()->check()) {
            DocumentoFrecuente::registrarAcceso(auth()->id(), $documento->id);
        }

        // Detalle para el modal: Blade genera y escapa el HTML
        $vista = $request->query('vista');
        if (in_array($vista, ['admin', 'lider'], true)) {
            return view("sgc::partials.documento.detalle-{$vista}", compact('documento'));
        }

        // Obtener historial de bitácora asociado al documento
        $bitacoras = $puedeVerNoPublicados
            ? Bitacora::where('entidad', 'documentos')
                ->where('entidad_id', $documento->id)
                ->with('usuario')
                ->orderBy('registrado_en', 'desc')
                ->get()
            : collect();

        return response()->json([
            'success' => true,
            'documento' => $documento,
            'bitacoras' => $bitacoras,
        ]);
    }

    /**
     * Actualiza los datos de un documento cumpliendo el Flujo 3 (UML Editar datos Documento).
     */
    public function update(UpdateDocumentoRequest $request, $id)
    {
        $documento = Documento::findOrFail($id);

        $anteriores = $documento->only(['nombre', 'proceso_id', 'area_id', 'tipo_doc_id', 'responsable_id', 'descripcion', 'fecha_proxima_revision']);

        // Persiste cambios en BD (actualizado_en)
        $documento->update([
            'nombre' => trim($request->nombre),
            'proceso_id' => $request->proceso_id,
            'area_id' => $request->area_id,
            'tipo_doc_id' => $request->tipo_doc_id,
            'responsable_id' => $request->responsable_id,
            'descripcion' => $request->descripcion,
            'fecha_proxima_revision' => $request->fecha_proxima_revision,
            'actualizado_en' => now(),
        ]);

        // Si se adjunta un nuevo archivo, actualizar la versión actual
        if ($request->hasFile('archivo')) {
            $file = $request->file('archivo');
            $extension = strtolower($file->getClientOriginalExtension());
            $originalName = $file->getClientOriginalName();
            $sizeKb = round($file->getSize() / 1024);
            $cleanCode = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $documento->codigo));
            $filename = $cleanCode.'_update_'.time().'.'.$extension;
            $filePath = $file->storeAs('sgc/documentos', $filename, 'public');

            $versionActual = $documento->versionActual;
            if ($versionActual) {
                $versionActual->update([
                    'archivo_ruta' => $filePath,
                    'archivo_nombre' => $originalName,
                    'archivo_tamano_kb' => $sizeKb,
                    'archivo_formato' => $extension,
                ]);
            }
        }

        // Registra edición en bitácora
        $userName = auth()->user()?->nombre_completo ?? auth()->user()?->nombre_usuario ?? 'Usuario';
        Bitacora::registrar(
            'edicion_documento',
            "Actualización de datos del documento {$documento->codigo} realizada por {$userName}.",
            'documentos',
            $documento->id,
            $anteriores,
            $documento->only(['nombre', 'proceso_id', 'area_id', 'tipo_doc_id', 'responsable_id', 'descripcion', 'fecha_proxima_revision'])
        );

        // Mensaje exacto del flujo
        return redirect()->back()->with('success', 'Datos actualizados exitosamente.');
    }

    /**
     * Elimina un documento, sus versiones y archivos físicos asociados con protección transaccional,
     * validación de dependencias de negocio y registro de auditoría en la bitácora.
     */
    public function destroy($id)
    {
        $documento = Documento::with('versiones')->findOrFail($id);
        $codigo = $documento->codigo;
        $nombre = $documento->nombre;

        // 1. Validar que no tenga solicitudes de cambio/revisión en trámite
        $tieneSolicitudesEnTramite = Solicitud::where('documento_id', $documento->id)
            ->whereIn('estado', ['radicada', 'en_revision', 'en_evaluacion'])
            ->exists();

        if ($tieneSolicitudesEnTramite) {
            return redirect()->back()->with(
                'error',
                "No se puede eliminar el documento '{$codigo}' porque tiene solicitudes de cambio o revisión actualmente en trámite."
            );
        }

        // 2. Obtener lista de rutas de archivos físicos de todas las versiones asociadas
        $archivosABorrar = [];
        foreach ($documento->versiones as $version) {
            if (! empty($version->archivo_ruta)) {
                $archivosABorrar[] = $version->archivo_ruta;
            }
        }

        $userName = auth()->user()?->nombre_completo ?? auth()->user()?->nombre_usuario ?? 'Usuario';

        // 3. Ejecutar eliminación en transacción atómica
        try {
            DB::transaction(function () use ($documento, $id, $codigo, $nombre, $userName, $archivosABorrar) {
                // Desvincular/eliminar del Listado Maestro si existe (evita fallo de integridad referencial)
                ListadoMaestro::where('documento_id', $id)->delete();

                // Eliminar alertas de revisión asociadas
                AlertaRevision::where('documento_id', $id)->delete();

                // Eliminar registros de documentos frecuentes
                DocumentoFrecuente::where('documento_id', $id)->delete();

                // Eliminar historial de estados asociado
                HistorialEstado::where('documento_id', $id)->delete();

                // Desvincular solicitudes resueltas (colocar documento_id en null)
                Solicitud::where('documento_id', $id)->update(['documento_id' => null]);

                // Eliminar versiones en base de datos
                VersionDoc::where('documento_id', $id)->delete();

                // Eliminar el documento principal
                $documento->delete();

                // Registrar en bitácora dentro de la transacción
                Bitacora::registrar(
                    'eliminacion_documento',
                    "Documento {$codigo} ('{$nombre}') eliminado del sistema por {$userName}.",
                    'documentos',
                    $id,
                    [
                        'codigo' => $codigo,
                        'nombre' => $nombre,
                        'versiones_eliminadas' => count($archivosABorrar),
                    ],
                    null,
                    'exitoso',
                    'Documentos'
                );
            });

            // 4. Si la transacción de base de datos fue exitosa, eliminar los archivos físicos del almacenamiento
            foreach ($archivosABorrar as $rutaArchivo) {
                if (Storage::disk('public')->exists($rutaArchivo)) {
                    Storage::disk('public')->delete($rutaArchivo);
                }
            }

            return redirect()->back()->with('success', "El documento {$codigo} y sus versiones asociadas han sido eliminados exitosamente.");

        } catch (\Throwable $e) {
            Log::error("Error al eliminar el documento {$codigo} (ID: {$id}): ".$e->getMessage(), [
                'exception' => $e,
            ]);

            return redirect()->back()->with('error', "No fue posible eliminar el documento '{$codigo}' debido a un error en el servidor. Intente nuevamente.");
        }
    }

    public function marcarObsoleto(Request $request, $id, MarcarDocumentoObsoleto $action)
    {
        $documento = Documento::with(['versiones', 'listadoMaestro'])->findOrFail($id);

        try {
            $motivo = trim((string) $request->input('motivo', '')) ?: null;
            $action->execute($documento, auth()->user(), $motivo);

            $mensajeExito = "El documento '{$documento->codigo} — {$documento->nombre}' fue marcado como obsoleto y retirado del Listado Maestro activo.";

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $mensajeExito,
                    'documento' => $documento->fresh(),
                ]);
            }

            return redirect()->back()->with('success', $mensajeExito);
        } catch (\DomainException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error("Error al marcar obsoleto el documento ID {$id}: ".$e->getMessage(), ['exception' => $e]);
            $mensaje = 'Ocurrió un error al procesar la acción. El documento no fue modificado.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $mensaje], 500);
            }

            return redirect()->back()->with('error', $mensaje);
        }
    }

    /**
     * Descarga o visualiza en línea el archivo oficial del documento en PDF y registra documento frecuente.
     */
    public function download($id, DocumentoPdfGeneratorService $pdfService, Request $request)
    {
        $documento = Documento::with('versionActual')->findOrFail($id);
        Gate::authorize('view', $documento);

        if (Gate::denies('verNoPublicados', Documento::class)) {
            $documento->ocultarVersionesNoPublicadas();
        }

        // Registrar acceso
        if (auth()->check()) {
            DocumentoFrecuente::registrarAcceso(auth()->id(), $documento->id);
        }

        $forzarDescarga = $request->boolean('download', false);

        return $pdfService->descargarOVisualizar($documento, null, $forzarDescarga);
    }
}
