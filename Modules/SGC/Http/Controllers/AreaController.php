<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Http\Requests\Area\AreaRequest;
use Modules\SGC\Models\Area;
use Modules\SGC\Traits\RegistraBitacora;

/**
 * AreaController
 * Esto sirve para administrar la estructura de áreas y dependencias institucionales del Sistema de Gestión de Calidad (SGC).
 * Permite registrar nuevas áreas vinculadas a macroprocesos, actualizar sus metadatos,
 * gestionar la imagen representativa del área, alternar su estado operativo y manejar su eliminación segura.
 */
class AreaController extends Controller
{
    use RegistraBitacora;

    /**
     * store
     * Esto sirve para registrar una nueva área en la base de datos del SGC.
     * Valida los datos mediante AreaRequest, estandariza el código en mayúsculas,
     * procesa la imagen opcional (JPG/PNG/WebP, máx 2 MB) almacenándola en disco público,
     * ejecuta la inserción dentro de una transacción segura y registra la acción en la bitácora.
     */
    public function store(AreaRequest $request)
    {
        $area = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['codigo'] = strtoupper(trim($data['codigo']));
            $data['activo'] = $request->boolean('activo', true);
            $data['creado_en'] = now();

            // Procesar imagen si fue cargada
            if ($request->hasFile('imagen') && $request->file('imagen')->isValid()) {
                $data['imagen'] = $request->file('imagen')->store('areas', 'public');
            }

            $a = Area::create($data);
            $this->registrar('crear_area', 'areas', $a->id, null, $a->toArray());

            return $a;
        });

        return redirect()->back()->with('success', "Área '{$area->nombre}' ({$area->codigo}) registrada exitosamente.");
    }

    /**
     * update
     * Esto sirve para actualizar la información de un área existente en la estructura documental.
     * Valida la estructura mediante AreaRequest, procesa la imagen opcional (reemplaza la anterior si existe),
     * actualiza los campos dentro de una transacción y genera un registro de auditoría en la bitácora.
     */
    public function update(AreaRequest $request, Area $area)
    {
        DB::transaction(function () use ($request, $area) {
            $antes = $area->toArray();
            $data = $request->validated();
            $data['codigo'] = strtoupper(trim($data['codigo']));

            // Procesar imagen si fue cargada: eliminar la anterior y guardar la nueva
            if ($request->hasFile('imagen') && $request->file('imagen')->isValid()) {
                // Eliminar imagen previa del disco si existe
                if (! empty($area->imagen) && Storage::disk('public')->exists($area->imagen)) {
                    Storage::disk('public')->delete($area->imagen);
                }
                $data['imagen'] = $request->file('imagen')->store('areas', 'public');
            } else {
                // Preservar imagen existente si no se sube una nueva
                unset($data['imagen']);
            }

            $area->update($data);
            $this->registrar('editar_area', 'areas', $area->id, $antes, $area->fresh()->toArray());
        });

        return redirect()->back()->with('success', "Área '{$area->nombre}' actualizada correctamente.");
    }

    /**
     * toggleStatus
     * Esto sirve para alternar el estado operativo (activo/inactivo) de un área determinada.
     * Invierte el valor booleano del campo 'activo', guarda los cambios de manera transaccional
     * y registra el evento de cambio de estado en la bitácora institucional.
     */
    public function toggleStatus(Area $area)
    {
        DB::transaction(function () use ($area) {
            $antes = $area->toArray();
            $area->update(['activo' => ! $area->activo]);
            $this->registrar('cambiar_estado_area', 'areas', $area->id, $antes, $area->fresh()->toArray());
        });

        $estado = $area->fresh()->activo ? 'activada' : 'desactivada';

        return redirect()->back()->with('success', "El área '{$area->nombre}' ha sido {$estado}.");
    }

    /**
     * destroy
     * Esto sirve para eliminar un área de la estructura documental institucional.
     * Realiza validación de integridad referencial asegurando que no tenga documentos asociados;
     * de cumplir con la condición, elimina la imagen del disco (si existe), ejecuta el borrado físico
     * y registra el evento de eliminación en la bitácora.
     */
    public function destroy(Area $area)
    {
        if ($area->documentos()->exists()) {
            return redirect()->back()->with('error', "No se puede eliminar el área '{$area->nombre}' porque tiene documentos vinculados.");
        }

        DB::transaction(function () use ($area) {
            $antes = $area->toArray();

            // Eliminar imagen del disco si existe
            if (! empty($area->imagen) && Storage::disk('public')->exists($area->imagen)) {
                Storage::disk('public')->delete($area->imagen);
            }

            $area->delete();
            $this->registrar('eliminar_area', 'areas', $area->id, $antes, null);
        });

        return redirect()->back()->with('success', 'Área eliminada correctamente.');
    }
}
