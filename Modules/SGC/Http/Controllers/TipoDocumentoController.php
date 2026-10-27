<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Http\Requests\TipoDocumento\TipoDocumentoRequest;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Traits\RegistraBitacora;

/**
 * TipoDocumentoController
 * Esto sirve para administrar la tipología y categorización documental normativa del SGC (formatos, instructivos, manuales, guías, procedimientos, etc.).
 * Permite registrar nuevas tipologías documentales con su respectiva sigla o código, actualizar su información, conmutar su estado operativo y eliminarlas con validación de dependencias.
 */
class TipoDocumentoController extends Controller
{
    use RegistraBitacora;

    /**
     * store
     * Esto sirve para registrar una nueva tipología documental en la base de datos del SGC.
     * Valida los datos recibidos mediante TipoDocumentoRequest, estandariza la sigla en mayúsculas, asigna el estado activo,
     * efectúa la inserción de manera transaccional y genera la traza correspondiente en la bitácora.
     */
    public function store(TipoDocumentoRequest $request)
    {
        $tipo = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['codigo'] = strtoupper(trim($data['codigo']));
            $data['activo'] = $request->boolean('activo', true);

            $t = TipoDocumento::create($data);
            $this->registrar('crear_tipo_documento', 'tipos_documento', $t->id, null, $t->toArray());

            return $t;
        });

        return redirect()->back()->with('success', "Tipo documental '{$tipo->nombre}' ({$tipo->codigo}) registrado exitosamente.");
    }

    /**
     * update
     * Esto sirve para modificar la información de una tipología documental existente.
     * Valida la sigla y descripción mediante TipoDocumentoRequest, guarda los cambios de forma transaccional y registra el antes y después en la bitácora institucional.
     */
    public function update(TipoDocumentoRequest $request, TipoDocumento $tipoDocumento)
    {
        DB::transaction(function () use ($request, $tipoDocumento) {
            $antes = $tipoDocumento->toArray();
            $data = $request->validated();
            $data['codigo'] = strtoupper(trim($data['codigo']));

            $tipoDocumento->update($data);
            $this->registrar('editar_tipo_documento', 'tipos_documento', $tipoDocumento->id, $antes, $tipoDocumento->fresh()->toArray());
        });

        return redirect()->back()->with('success', "Tipo documental '{$tipoDocumento->nombre}' actualizado correctamente.");
    }

    /**
     * toggleStatus
     * Esto sirve para alternar el estado activo / inactivo de un tipo documental en el sistema.
     * Invierte el campo booleano 'activo', persiste la actualización y deja constancia del cambio en la bitácora de eventos.
     */
    public function toggleStatus(TipoDocumento $tipoDocumento)
    {
        DB::transaction(function () use ($tipoDocumento) {
            $antes = $tipoDocumento->toArray();
            $tipoDocumento->update(['activo' => ! $tipoDocumento->activo]);
            $this->registrar('cambiar_estado_tipo_documento', 'tipos_documento', $tipoDocumento->id, $antes, $tipoDocumento->fresh()->toArray());
        });

        $estado = $tipoDocumento->fresh()->activo ? 'activado' : 'desactivado';

        return redirect()->back()->with('success', "El tipo documental '{$tipoDocumento->nombre}' ha sido {$estado}.");
    }

    /**
     * destroy
     * Esto sirve para eliminar un tipo documental de la estructura documental.
     * Valida previamente que no existan documentos vigentes o históricos asociados a dicha tipología;
     * tras superar la validación, elimina el registro y audita la acción en la bitácora.
     */
    public function destroy(TipoDocumento $tipoDocumento)
    {
        if ($tipoDocumento->documentos()->exists()) {
            return redirect()->back()->with('error', "No se puede eliminar el tipo documental '{$tipoDocumento->nombre}' porque está asignado a documentos existentes.");
        }

        DB::transaction(function () use ($tipoDocumento) {
            $antes = $tipoDocumento->toArray();
            $tipoDocumento->delete();
            $this->registrar('eliminar_tipo_documento', 'tipos_documento', $tipoDocumento->id, $antes, null);
        });

        return redirect()->back()->with('success', 'Tipo documental eliminado correctamente.');
    }
}
