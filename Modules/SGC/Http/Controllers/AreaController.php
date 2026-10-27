<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Http\Requests\Area\AreaRequest;
use Modules\SGC\Models\Area;
use Modules\SGC\Traits\RegistraBitacora;

/**
 * AreaController
 * Esto sirve para administrar la estructura de áreas y dependencias institucionales del Sistema de Gestión de Calidad (SGC).
 * Permite registrar nuevas áreas vinculadas a macroprocesos, actualizar sus metadatos, alternar su estado operativo y gestionar su eliminación segura.
 */
class AreaController extends Controller
{
    use RegistraBitacora;

    /**
     * store
     * Esto sirve para registrar una nueva área en la base de datos del SGC.
     * Valida los datos recibidos mediante AreaRequest, estandariza el código en mayúsculas, asigna el estado activo por defecto,
     * ejecuta la inserción dentro de una transacción segura y registra la acción en la bitácora de trazabilidad.
     */
    public function store(AreaRequest $request)
    {
        $area = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['codigo'] = strtoupper(trim($data['codigo']));
            $data['activo'] = $request->boolean('activo', true);
            $data['creado_en'] = now();

            $a = Area::create($data);
            $this->registrar('crear_area', 'areas', $a->id, null, $a->toArray());

            return $a;
        });

        return redirect()->back()->with('success', "Área '{$area->nombre}' ({$area->codigo}) registrada exitosamente.");
    }

    /**
     * update
     * Esto sirve para actualizar la información de un área existente en la estructura documental.
     * Valida la estructura mediante AreaRequest, actualiza los campos correspondientes dentro de una transacción
     * y genera un registro de auditoría en la bitácora con los valores anteriores y nuevos para preservar la trazabilidad.
     */
    public function update(AreaRequest $request, Area $area)
    {
        DB::transaction(function () use ($request, $area) {
            $antes = $area->toArray();
            $data = $request->validated();
            $data['codigo'] = strtoupper(trim($data['codigo']));

            $area->update($data);
            $this->registrar('editar_area', 'areas', $area->id, $antes, $area->fresh()->toArray());
        });

        return redirect()->back()->with('success', "Área '{$area->nombre}' actualizada correctamente.");
    }

    /**
     * toggleStatus
     * Esto sirve para alternar el estado operativo (activo/inactivo) de un área determinada.
     * Invierte el valor booleano del campo 'activo', guarda los cambios en base de datos de manera transaccional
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
     * Realiza una validación previa de integridad referencial asegurando que no tenga documentos asociados;
     * de cumplir con la condición, ejecuta el borrado físico y registra el evento de eliminación en la bitácora.
     */
    public function destroy(Area $area)
    {
        if ($area->documentos()->exists()) {
            return redirect()->back()->with('error', "No se puede eliminar el área '{$area->nombre}' porque tiene documentos vinculados.");
        }

        DB::transaction(function () use ($area) {
            $antes = $area->toArray();
            $area->delete();
            $this->registrar('eliminar_area', 'areas', $area->id, $antes, null);
        });

        return redirect()->back()->with('success', 'Área eliminada correctamente.');
    }
}
