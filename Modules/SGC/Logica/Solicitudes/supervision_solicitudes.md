# Consola de Supervisión Integral de Solicitudes (Administrador)

La lógica de esta funcionalidad se maneja principalmente desde el controlador `SolicitudController.php` y las vistas `Admin/Solicitudes/index.blade.php` y `Admin/Solicitudes/Detalle.blade.php`.

Para realizar esta acción, el usuario autenticado con rol de Administrador del SGC o Coordinador de Calidad accede a la opción "Supervisión de Solicitudes" dentro de la consola administrativa. A diferencia de las bandejas restringidas de los líderes de área, esta consola proporciona una vista global de todas las solicitudes radicadas en el centro de formación, consolidando métricas clave de gestión (total de radicadas, trámites activos, solicitudes aprobadas y solicitudes rechazadas). La petición se procesa en el método `indexAdmin` de `SolicitudController` a través de la ruta con nombre `sgc.admin.solicitudes.index`, que corresponde a la URL `/sgc/admin/solicitudes` mediante el método HTTP `GET`. Esta ruta se encuentra protegida por los middlewares `auth` y `acceso.modulo:SGC,gestionar_roles_permisos`, asegurando que solo usuarios con privilegios globales de supervisión puedan auditar la totalidad de los requerimientos institucionales.

Al recibir la petición `GET`, el método `indexAdmin` extrae los filtros enviados en el querystring:
1. `search`: Término de búsqueda textual libre que se evalúa concurrentemente con cláusulas `LIKE` sobre el consecutivo de la solicitud (`numero`), la `justificacion`, el `nombre_propuesto`, los nombres del usuario solicitante, el nombre del área y el código o nombre del documento vinculado.
2. `tipo`: Filtro por modalidad de trámite (`creacion`, `modificacion`, `eliminacion`).
3. `estado`: Filtro por estado operativo (`radicada`, `en_revision`, `aprobada`, `rechazada`).
4. `proceso_id` y `area_id`: Filtros taxonómicos para auditar qué dependencias y macroprocesos concentran la mayor cantidad de requerimientos.
5. `origen`: Permite conmutar entre la vista global de supervisión y el subconjunto de "Mis Solicitudes" (`origen = 'mis_solicitudes'`), adaptando dinámicamente las métricas superiores.

El controlador construye la consulta sobre el modelo `Solicitud` incorporando eager loading sobre sus relaciones principales: `documento.versionActual`, `proceso`, `area`, `tipoDoc`, `solicitante.rol` y `resolutor`. Ejecuta la paginación con `$query->paginate(10)->withQueryString()` para permitir una navegación fluida conservando los filtros aplicados.

Cuando el Administrador hace clic en el botón de inspección detallada de una solicitud, el sistema navega hacia la ruta `sgc.admin.solicitudes.show` (URL `/sgc/admin/solicitudes/{id}`, método HTTP `GET`). El método `showAdmin` de `SolicitudController`:
1. Localiza la solicitud mediante `findOrFail($id)` con sus relaciones y el historial completo de eventos (`historial.usuario`).
2. Valida la autorización de visualización mediante `$this->authorize('view', $solicitud)`.
3. Renderiza la vista `Admin/Solicitudes/Detalle.blade.php`, presentando la ficha técnica de radicación, el análisis de trazabilidad de tiempos de respuesta, los enlaces para la descarga segura del archivo adjunto y los dictámenes u observaciones emitidos por los evaluadores de calidad.

Esta consola de supervisión actúa como el núcleo de gobernanza y control del SGC, permitiendo detectar cuellos de botella en la revisión documental y asegurando que las decisiones de calidad cumplan con los tiempos y estándares normativos estipulados.
