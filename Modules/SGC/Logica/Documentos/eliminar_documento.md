# Eliminar Documento y Archivos Asociados

La lógica de esta funcionalidad se maneja principalmente desde el controlador `DocumentoController.php` y la vista `Admin/Documento/GestionDocumentos.blade.php`.

Para realizar esta acción, el usuario autenticado con permisos de administración interactúa con la opción "Eliminar" disponible en el menú de acciones de cada fila del catálogo documental. La interfaz solicita confirmación mediante un diálogo de seguridad para prevenir pérdidas accidentales de información. El formulario correspondiente envía la petición hacia el controlador `DocumentoController.php` a través de la ruta con nombre `sgc.documentos.destroy`, que apunta a la URL `/sgc/documentos/{id}` mediante el verbo HTTP `DELETE` (utilizando la directiva `@method('DELETE')`). Esta ruta se encuentra resguardada por los middlewares `auth` y `acceso.modulo:SGC,editar_documento`, garantizando que únicamente los usuarios con privilegios de gestión documental autorizados puedan ejecutar el borrado de registros.

Al recibir la petición `DELETE`, el método `destroy` de `DocumentoController` recupera la instancia del documento junto con todas sus versiones asociadas mediante `Documento::with('versiones')->findOrFail($id)`. 

Antes de proceder con la eliminación, el controlador ejecuta una verificación estricta de dependencias activas:
1. **Comprobación de Solicitudes en Trámite**: Consulta la tabla `solicitudes` verificando si existen trámites pendientes para el documento (`Solicitud::where('documento_id', $documento->id)->whereIn('estado', ['radicada', 'en_revision', 'en_evaluacion'])->exists()`). Si el documento tiene solicitudes activas en revisión o evaluación, el proceso se cancela de forma inmediata y el controlador retorna una redirección con mensaje de error (`with('error', "No se puede eliminar el documento '{codigo}' porque tiene solicitudes de cambio o revisión actualmente en trámite.")`), protegiendo el flujo de auditoría.
2. **Recolección de Rutas de Archivos Físicos**: Si no hay bloqueos, el controlador itera sobre la colección de versiones (`$documento->versiones`) y recopila en un arreglo en memoria (`$archivosABorrar`) todas las rutas físicas de los archivos cargados (`archivo_ruta`) para su posterior eliminación del disco una vez que la base de datos confirme la operación.

Superadas las comprobaciones previas, el controlador abre una transacción atómica mediante `DB::transaction()`. Dentro del bloque transaccional se ejecutan las siguientes acciones en estricto orden de integridad referencial:
1. Elimina la entrada asociada en el Listado Maestro (`ListadoMaestro::where('documento_id', $id)->delete()`).
2. Elimina las alertas de revisión vinculadas en la tabla `alertas_revision`.
3. Elimina los registros de acceso rápido en `documentos_frecuentes`.
4. Elimina la traza de cambios de estado en `historial_estados`.
5. Desvincula las solicitudes históricas ya resueltas (aprobadas o rechazadas) estableciendo `documento_id = null` en la tabla `solicitudes`, preservando intacto el histórico de trámites resueltos.
6. Elimina en cascada todas las versiones registradas en la tabla `versiones_doc`.
7. Ejecuta `$documento->delete()`, eliminando el registro principal de la tabla `documentos`.
8. Registra el evento en la tabla `bitacora` mediante `Bitacora::registrar('eliminacion_documento', ...)`, documentando el código y nombre del documento eliminado, el número de versiones suprimidas y el usuario autor de la eliminación.

Una vez que la transacción de base de datos concluye de manera exitosa (`commit`), el controlador procede a limpiar el almacenamiento físico: itera sobre la lista `$archivosABorrar` y, si el archivo existe en el disco público (`Storage::disk('public')->exists($ruta)`), invoca `Storage::disk('public')->delete($ruta)` para liberar espacio en el servidor.

Finalmente, el método retorna `redirect()->back()->with('success', "El documento {$codigo} y sus versiones asociadas han sido eliminados exitosamente.")`. Si ocurre cualquier falla de base de datos o excepción durante el proceso, la transacción ejecuta un `rollback` automático garantizando que ningún dato ni archivo sea borrado a medias, y el controlador notifica al usuario con un mensaje de error explicativo.
