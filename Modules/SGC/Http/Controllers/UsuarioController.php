<?php

namespace Modules\SGC\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Modules\SGC\Http\Requests\Usuario\StoreUsuarioRequest;
use Modules\SGC\Http\Requests\Usuario\UpdateUsuarioRequest;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\HistorialEstado;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\VersionDoc;
use Modules\SGC\Rules\UnicoResponsableCalidadActivo;

/**
 * UsuarioController
 * Esto sirve para administrar las cuentas de usuario, asignación de roles y estados de acceso en el módulo SGC.
 * Proporciona el listado y filtrado de usuarios, registro con validación reforzada y hash seguro de contraseñas,
 * edición de perfiles, conmutación de estado activo/inactivo y eliminación segura protegiendo la trazabilidad histórica institucional.
 */
class UsuarioController extends Controller
{
    /**
     * index
     * Esto sirve para consultar y paginar el directorio de usuarios con acceso al SGC,
     * permitiendo búsquedas textuales por nombre, usuario o correo, así como filtrado por rol institucional.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');
        $rolId = $request->query('rol_id');

        $query = User::with('rol')->orderBy('id', 'desc');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre_completo', 'LIKE', "%{$search}%")
                    ->orWhere('nombre_usuario', 'LIKE', "%{$search}%")
                    ->orWhere('correo', 'LIKE', "%{$search}%");
            });
        }

        if (! empty($rolId) && $rolId !== 'all') {
            $query->where('rol_id', $rolId);
        }

        $users = $query->paginate(10)->withQueryString();
        $roles = Rol::orderBy('id')->get();

        return view('sgc::Admin.Usuarios.Dashboard', compact('users', 'roles', 'search', 'rolId'));
    }

    /**
     * store
     * Esto sirve para registrar un nuevo usuario en la base de datos del SGC.
     * Valida la unicidad y reglas mediante StoreUsuarioRequest, encripta la contraseña con Bcrypt, asigna el estado activo
     * y genera la entrada de auditoría en la bitácora del sistema.
     */
    public function store(StoreUsuarioRequest $request)
    {
        $data = $request->validated();
        $data['password_hash'] = Hash::make($request->password);
        $data['activo'] = $request->boolean('activo', true);
        unset($data['password']);

        $user = User::create($data);

        Bitacora::registrar(
            'Creación',
            "Registró nuevo usuario '{$user->full_name}' en el sistema.",
            'usuarios',
            $user->id,
            null,
            ['nombre' => $user->full_name, 'correo' => $user->correo, 'rol_id' => $user->rol_id],
            'exitoso',
            'Usuarios'
        );

        return redirect()->back()->with('success', 'Usuario registrado exitosamente en el módulo SGC.');
    }

    /**
     * update
     * Esto sirve para modificar los datos de un usuario existente en el SGC.
     * Valida el formulario con UpdateUsuarioRequest, actualiza la contraseña únicamente si se suministró una nueva
     * y audita en la bitácora los valores previos y nuevos del usuario.
     */
    public function update(UpdateUsuarioRequest $request, $id)
    {
        $user = User::findOrFail($id);
        $prevData = ['nombre' => $user->full_name, 'correo' => $user->correo, 'rol_id' => $user->rol_id, 'activo' => $user->activo];
        $data = $request->validated();

        if ($request->filled('password')) {
            $data['password_hash'] = Hash::make($request->password);
        }
        unset($data['password']);

        $data['activo'] = $request->boolean('activo');

        $user->update($data);

        Bitacora::registrar(
            'Modificación',
            "Actualizó información del usuario '{$user->full_name}'.",
            'usuarios',
            $user->id,
            $prevData,
            ['nombre' => $user->full_name, 'correo' => $user->correo, 'rol_id' => $user->rol_id, 'activo' => $user->activo],
            'exitoso',
            'Usuarios'
        );

        return redirect()->back()->with('success', 'Usuario actualizado exitosamente.');
    }

    /**
     * toggleStatus
     * Esto sirve para conmutar el estado de acceso (activar o desactivar) de un usuario en el SGC,
     * impidiendo el inicio de sesión a usuarios inactivos y auditando el evento en la bitácora.
     */
    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        if (! $user->activo) {
            $validacion = Validator::make(
                ['rol_id' => $user->rol_id],
                ['rol_id' => [new UnicoResponsableCalidadActivo((int) $user->id)]]
            );
            if ($validacion->fails()) {
                return redirect()->back()->with('error', $validacion->errors()->first('rol_id'));
            }
        }

        $user->activo = ! $user->activo;
        $user->save();

        $estado = $user->activo ? 'activado' : 'desactivado';

        Bitacora::registrar(
            'Modificación',
            "Cambió estado a {$estado} del usuario '{$user->full_name}'.",
            'usuarios',
            $user->id,
            null,
            ['activo' => $user->activo],
            'exitoso',
            'Usuarios'
        );

        return redirect()->back()->with('success', "El usuario {$user->full_name} ha sido {$estado}.");
    }

    /**
     * destroy
     * Esto sirve para eliminar un usuario del sistema o desactivarlo automáticamente si cuenta con registros históricos asociados
     * (bitácora, solicitudes radicadas o evaluadas, autoría de documentos y versiones), protegiendo la integridad referencial y legal institucional.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $name = $user->full_name;

        // 1. Evitar que el usuario elimine su propia cuenta en sesión
        if ((int) $user->id === (int) auth()->id()) {
            Bitacora::registrar(
                'Eliminación',
                "Intento rechazado de eliminar la propia cuenta '{$name}'.",
                'usuarios', $user->id, null, null, 'fallido', 'Usuarios'
            );

            return redirect()->back()->with('error', 'No puede eliminar su propia cuenta de usuario en sesión activa.');
        }

        // 2. Verificar si el usuario cuenta con registros históricos asociados
        $tieneHistorial = $user->bitacoras()->exists()
            || $user->notificaciones()->exists()
            || Solicitud::where('solicitado_por', $id)->orWhere('resuelta_por', $id)->exists()
            || Documento::where('creado_por', $id)->orWhere('responsable_id', $id)->exists()
            || VersionDoc::where('creado_por', $id)->orWhere('publicado_por', $id)->exists()
            || HistorialEstado::where('cambiado_por', $id)->exists();

        if ($tieneHistorial) {
            // Desactivar usuario en lugar de eliminación física para proteger la integridad referencial
            $user->update(['activo' => false]);

            Bitacora::registrar(
                'Modificación',
                "Desactivó la cuenta del usuario '{$name}' para preservar la trazabilidad institucional (posee registros históricos asociados).",
                'usuarios',
                $user->id,
                ['activo' => true],
                ['activo' => false],
                'exitoso',
                'Usuarios'
            );

            return redirect()->back()->with(
                'warning',
                "El usuario '{$name}' cuenta con registros históricos en el sistema (bitácora, solicitudes o documentos) y no puede ser eliminado físicamente. Ha sido desactivado para preservar la trazabilidad institucional."
            );
        }

        // 3. Si no tiene historial, proceder con la eliminación segura
        try {
            $user->delete();

            Bitacora::registrar(
                'Eliminación',
                "Eliminó el usuario '{$name}' del sistema.",
                'usuarios',
                $id,
                null,
                null,
                'exitoso',
                'Usuarios'
            );

            return redirect()->back()->with('success', "Usuario '{$name}' eliminado correctamente.");
        } catch (QueryException $e) {
            $user->update(['activo' => false]);

            return redirect()->back()->with(
                'warning',
                "No fue posible eliminar físicamente al usuario '{$name}' por dependencias de integridad. Ha sido desactivado."
            );
        }
    }
}
