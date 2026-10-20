<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Http\Requests\Proceso\ProcesoRequest;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Traits\RegistraBitacora;

class ProcesoController extends Controller
{
    use RegistraBitacora;

    /**
     * Registra un nuevo proceso en el SGC.
     */
    public function store(ProcesoRequest $request)
    {
        $proceso = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['codigo'] = strtoupper(trim($data['codigo']));
            $data['activo'] = $request->boolean('activo', true);
            $data['creado_en'] = now();

            $p = Proceso::create($data);
            $this->registrar('crear_proceso', 'procesos', $p->id, null, $p->toArray());

            return $p;
        });

        return redirect()->back()->with('success', "Proceso '{$proceso->nombre}' ({$proceso->codigo}) registrado exitosamente.");
    }

    /**
     * update
     * Esto sirve para actualizar los datos identificativos (código, nombre, descripción) de un macroproceso existente.
     * Valida las reglas de unicidad mediante ProcesoRequest, persiste los cambios de forma transaccional y audita en la bitácora los valores previos y nuevos.
     */
    public function update(ProcesoRequest $request, Proceso $proceso)
    {
        DB::transaction(function () use ($request, $proceso) {
            $antes = $proceso->toArray();
            $data = $request->validated();
            $data['codigo'] = strtoupper(trim($data['codigo']));

            $proceso->update($data);
            $this->registrar('editar_proceso', 'procesos', $proceso->id, $antes, $proceso->fresh()->toArray());
        });

        return redirect()->back()->with('success', "Proceso '{$proceso->nombre}' actualizado correctamente.");
    }

    /**
     * toggleStatus
     * Esto sirve para conmutar el estado de disponibilidad operativa (activo / inactivo) de un macroproceso.
     * Invierte el campo booleano 'activo', actualiza la base de datos y deja registro del cambio de estado en la bitácora del SGC.
     */
    public function toggleStatus(Proceso $proceso)
    {
        DB::transaction(function () use ($proceso) {
            $antes = $proceso->toArray();
            $proceso->update(['activo' => ! $proceso->activo]);
            $this->registrar('cambiar_estado_proceso', 'procesos', $proceso->id, $antes, $proceso->fresh()->toArray());
        });

        $estado = $proceso->fresh()->activo ? 'activado' : 'desactivado';

        return redirect()->back()->with('success', "El proceso '{$proceso->nombre}' ha sido {$estado}.");
    }

    /**
     * destroy
     * Esto sirve para eliminar un macroproceso del sistema.
     * Verifica previamente que no existan áreas ni documentos asociados a dicho proceso para proteger la integridad del mapa de procesos;
     * de no existir dependencias, ejecuta la eliminación y la registra en bitácora.
     */
    public function destroy(Proceso $proceso)
    {
        if ($proceso->documentos()->exists() || $proceso->areas()->exists()) {
            return redirect()->back()->with('error', "No se puede eliminar el proceso '{$proceso->nombre}' porque contiene áreas o documentos asociados.");
        }

        DB::transaction(function () use ($proceso) {
            $antes = $proceso->toArray();
            $proceso->delete();
            $this->registrar('eliminar_proceso', 'procesos', $proceso->id, $antes, null);
        });

        return redirect()->back()->with('success', 'Proceso eliminado correctamente.');
    }
}
