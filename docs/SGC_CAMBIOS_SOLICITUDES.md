# REPORTE TÉCNICO DE IMPLEMENTACIÓN: FLUJO DE SOLICITUDES DOCUMENTALES Y CAMPANITA SGC

## 1. Resumen Ejecutivo
Se implementó y refactorizó de manera integral el flujo de gestión documental del módulo SGC (radicar → notificar → revisar → aprobar/rechazar → publicar) dentro del ERP institucional SENA CEFA (`erpsenaempresacefa`), adoptando arquitectura modular bajo POO, principios SOLID y controladores delgados. Se eliminó por completo el atributo `asignado_a` en base de datos, modelos, controladores, vistas y políticas en atención a la regla de negocio de **un único Responsable de Calidad** activo. Adicionalmente, se construyó el sistema de notificaciones tipo campanita (contador reactivo, desplegable de últimas notificaciones, endpoints JSON protegidos y vista paginada) y se garantizó la atomicidad de la publicación con bloqueo pesimista y reversión segura ante excepciones.

---

## 2. Hallazgos de la Auditoría Inicial
Durante la fase previa de inspección del repositorio y base de datos, se identificaron los siguientes hallazgos y discrepancias:
- **Estados inconsistentes:** En la tabla `solicitudes` y en los controladores coexistían los estados `'pendiente'` y `'radicada'`, sin tipado estricto ni validación de transiciones permitidas.
- **Acoplamiento a `asignado_a`:** Múltiples modelos, consultas, vistas Blade de Líder de Área y de Administrador forzaban la selección manual o almacenamiento de `asignado_a`, contradiciendo el modelo con un único Responsable de Calidad.
- **Ruta rota reportada por el usuario:** La vista `GestionDocumentos.blade.php` invocaba la ruta `sgc.documentos.destroy`, la cual no existía en el enrutador (`web.php`) ni en el controlador `DocumentoController`.
- **Estructura de la tabla `notificaciones`:** La tabla compartida del núcleo poseía campos heredados (`leida`, `leida_en`, `creado_en`) pero carecía de índice optimizado compuesto para consultas del navbar y requería garantizar el aislamiento mediante `modulo = 'SGC'`.
- **Inexistencia de historial de transiciones:** No existía una tabla dedicada para registrar la trazabilidad de cambios de estado de cada solicitud documental (HU-08 Escenario 3).
- **Publicación no atómica:** La aprobación de solicitudes no garantizaba la actualización concurrente del documento, la versión vigente y el paso a obsoleta de la versión anterior en una sola transacción protegida con `lockForUpdate`.

---

## 3. Archivos Creados

| Ruta | Tipo | Propósito |
|---|---|---|
| `Modules/SGC/Database/Migrations/2026_10_19_180001_remove_asignado_a_and_add_fields_to_solicitudes_table.php` | Migración | Elimina `asignado_a` (FK y columna); agrega `resuelta_por` y `adjunto_hash`. |
| `Modules/SGC/Database/Migrations/2026_10_19_180002_create_solicitud_historial_table.php` | Migración | Crea la tabla `solicitud_historial` para registrar transiciones de estado. |
| `Modules/SGC/Database/Migrations/2026_10_19_180003_add_modulo_and_indexes_to_notificaciones_table.php` | Migración | Agrega columna `modulo` (si faltaba) e índice compuesto para la campanita. |
| `Modules/SGC/Database/Migrations/2026_10_19_180004_normalize_solicitudes_estados_data.php` | Migración de datos | Normaliza estados antiguos `'pendiente'` a `'radicada'`. |
| `Modules/SGC/Enums/EstadoSolicitud.php` | Enum | Define estados (`RADICADA`, `EN_REVISION`, `APROBADA`, `RECHAZADA`), transiciones y badges. |
| `Modules/SGC/Enums/EstadoDocumento.php` | Enum | Define estados de documentos y versiones (`BORRADOR`, `EN_REVISION`, `VIGENTE`, `OBSOLETO`). |
| `Modules/SGC/Enums/TipoSolicitud.php` | Enum | Define tipos de solicitud (`CREACION`, `MODIFICACION`, `ELIMINACION`). |
| `Modules/SGC/Enums/TipoNotificacionSgc.php` | Enum | Define tipos de notificación con ícono, color y descripción. |
| `Modules/SGC/Exceptions/TransicionNoPermitida.php` | Excepción de Dominio | Previene saltos de estado inválidos. |
| `Modules/SGC/Exceptions/DocumentoConSolicitudActiva.php` | Excepción de Dominio | Impide solicitudes concurrentes sobre un mismo documento. |
| `Modules/SGC/Exceptions/SolicitudYaResuelta.php` | Excepción de Dominio | Impide modificar o volver a resolver solicitudes aprobadas o rechazadas. |
| `Modules/SGC/Exceptions/FalloPublicacion.php` | Excepción de Dominio | Maneja fallos atómicos en publicación y despacha evento de soporte. |
| `Modules/SGC/Contracts/Notificador.php` | Contrato (Interface) | Abstracción para el envío de notificaciones internas del SGC. |
| `Modules/SGC/Contracts/ResolvedorRevisores.php` | Contrato (Interface) | Abstracción para resolver los revisores con permiso `aprobar_solicitud`. |
| `Modules/SGC/Contracts/AsistenteIA.php` | Contrato (Interface) | Punto de integración para análisis documental asistido por IA. |
| `Modules/SGC/DTOs/RadicarSolicitudDTO.php` | DTO readonly | Transporta los datos validados para radicar una solicitud. |
| `Modules/SGC/DTOs/AprobarSolicitudDTO.php` | DTO readonly | Transporta los datos para la aprobación y publicación atómica. |
| `Modules/SGC/DTOs/RechazarSolicitudDTO.php` | DTO readonly | Transporta observaciones obligatorias para rechazo. |
| `Modules/SGC/Actions/RadicarSolicitud.php` | Action (SRS) | Transacción de radicación, consecutivo seguro, hash SHA-256 y versionamiento. |
| `Modules/SGC/Actions/IniciarRevisionSolicitud.php` | Action (SRS) | Pasa solicitud y documento a estado `en_revision` con trazabilidad. |
| `Modules/SGC/Actions/AprobarSolicitud.php` | Action (SRS) | Transacción atómica de aprobación y publicación con rollback garantizado. |
| `Modules/SGC/Actions/RechazarSolicitud.php` | Action (SRS) | Registra rechazo con observaciones obligatorias y mantiene versiones vigentes. |
| `Modules/SGC/Actions/PublicarVersion.php` | Action de Dominio | Publica versión haciéndola vigente y marca la anterior como obsoleta. |
| `Modules/SGC/Actions/MarcarDocumentoObsoleto.php` | Action (SRS) | Retira un documento vigente marcándolo como obsoleto. |
| `Modules/SGC/Services/GeneradorNumeroSolicitud.php` | Servicio | Genera consecutivo correlativo `SOL-AAAA-NNNN` resistente a concurrencia. |
| `Modules/SGC/Services/ResolvedorRevisoresPorPermiso.php` | Servicio | Resuelve revisores activos por permiso SGC y genera warning si no existen. |
| `Modules/SGC/Services/NotificadorBD.php` | Servicio | Implementación en BD del contrato `Notificador` con alcance `modulo='SGC'`. |
| `Modules/SGC/Rules/UnicoResponsableCalidadActivo.php` | Regla de Validación | Invariante que impide tener más de un Responsable de Calidad activo. |
| `config/sgc.php` | Configuración | Centraliza roles clave, disco de almacenamiento privado y límites. |
| `Modules/SGC/Events/SolicitudRadicada.php` | Evento | Disparado tras el commit al radicar (`ShouldDispatchAfterCommit`). |
| `Modules/SGC/Events/SolicitudEnRevision.php` | Evento | Disparado al iniciar revisión documental. |
| `Modules/SGC/Events/SolicitudRespondida.php` | Evento | Disparado al aprobar o rechazar una solicitud. |
| `Modules/SGC/Events/FalloPublicacion.php` | Evento | Disparado ante error inesperado en publicación atómica. |
| `Modules/SGC/Listeners/NotificarRevisoresDeSolicitudRadicada.php` | Listener | Notifica a todos los revisores habilitados. |
| `Modules/SGC/Listeners/NotificarSolicitanteEnRevision.php` | Listener | Notifica al líder que su solicitud entró a revisión. |
| `Modules/SGC/Listeners/NotificarSolicitanteDeResolucion.php` | Listener | Notifica al líder el resultado de la resolución (con observaciones si fue rechazo). |
| `Modules/SGC/Listeners/NotificarFalloPublicacion.php` | Listener | Notifica al administrador cuando ocurre una falla en publicación. |
| `Modules/SGC/Jobs/AnalizarVersionConIA.php` | Job | Job en cola para análisis IA asíncrono no bloqueante. |
| `Modules/SGC/Console/AlertarRevisionesCommand.php` | Comando Artisan | Comando diario (`sgc:alertar-revisiones`) para alertas de revisión a ≤ 30 días. |
| `Modules/SGC/Policies/SolicitudPolicy.php` | Policy | Reglas de propiedad (Líder A no ve Líder B) y permisos de resolución. |
| `Modules/SGC/Policies/NotificacionPolicy.php` | Policy | Restringe visualización y marcado de lectura solo al usuario propietario. |
| `Modules/SGC/Http/Requests/Solicitud/AprobarSolicitudRequest.php` | FormRequest | Validación de observaciones opcionales en aprobación. |
| `Modules/SGC/Http/Requests/Solicitud/RechazarSolicitudRequest.php` | FormRequest | Validación estricta de observaciones (mínimo 10 caracteres). |
| `Modules/SGC/Models/SolicitudHistorial.php` | Modelo Eloquent | Modelo para la tabla `solicitud_historial`. |
| `Modules/SGC/Resources/views/Lider_Area/Solicitudes/create.blade.php` | Vista Blade | Formulario unificado de radicación por tipo (creación, modificación, eliminación). |
| `Modules/SGC/Resources/views/public/notificaciones.blade.php` | Vista Blade | Vista de bandeja completa de notificaciones paginadas del usuario. |
| `Modules/SGC/Tests/Unit/DomainRulesTest.php` | Test Unitario | Pruebas de Enums, transiciones y excepciones de dominio. |
| `Modules/SGC/Tests/Feature/SolicitudesFlujoTest.php` | Test Feature | Pruebas completas del flujo de solicitudes, permisos, privacidad y atomicidad. |
| `Modules/SGC/Tests/Feature/NotificacionesCampanitaTest.php` | Test Feature | Pruebas de endpoints JSON de la campanita, contador y aislamiento. |
| `Modules/SGC/Tests/Feature/AlertarRevisionesCommandTest.php` | Test Feature | Pruebas del comando programado de alertas y su idempotencia. |
| `Modules/SGC/Tests/Feature/MigrationAsignadoATest.php` | Test Feature | Pruebas de estructura de base de datos y ausencia de `asignado_a`. |

---

## 4. Archivos Modificados

| Ruta | Qué cambió | Por qué |
|---|---|---|
| `Modules/SGC/Models/Solicitud.php` | Se eliminó `$fillable['asignado_a']`, relación `asignadoA()`; se agregaron casts a Enums (`EstadoSolicitud`, `TipoSolicitud`), scopes `activas()`, `delUsuario()`, métodos de dominio `marcarEnRevision()`, `marcarAprobada()`, `marcarRechazada()` y relación `historial()`. | Eliminar `asignado_a`, asegurar tipado estricto y aplicar métodos de intención. |
| `Modules/SGC/Models/Documento.php` | Se agregaron métodos `marcarObsoleto()`, `getVersionVigente()`, scopes y casts a `EstadoDocumento`. | Centralizar operaciones de ciclo de vida documental y soporte a eliminación lógica. |
| `Modules/SGC/Models/VersionDoc.php` | Se agregaron métodos de transición, casts a `EstadoDocumento` y scopes. | Soportar versionamiento atómico y coherencia con el listado maestro. |
| `app/Models/Notificacion.php` | Se agregó columna `modulo` a fillable, scopes `delModulo('SGC')`, `deUsuario()`, `noLeidas()`, y método `marcarLeida()`. | Permitir filtrado estricto por módulo y soporte multi-tenant de notificaciones. |
| `Modules/SGC/Providers/SGCServiceProvider.php` | Registro de bindings (`Notificador`, `ResolvedorRevisores`), policies (`SolicitudPolicy`, `NotificacionPolicy`) y comando `sgc:alertar-revisiones`. | Inyección de dependencias modular y desacoplamiento mediante contratos. |
| `Modules/SGC/Http/Controllers/SolicitudController.php` | Refactorizado a controlador delgado delegando en Actions (`RadicarSolicitud`, `IniciarRevisionSolicitud`, `AprobarSolicitud`, `RechazarSolicitud`), eliminando lógica de `asignado_a`. | Cumplir SRS, PSR-12 y eliminar código duplicado. |
| `Modules/SGC/Http/Controllers/DocumentoController.php` | Se implementó el método `destroy()` (obsolescencia lógica) y `siguienteCodigo()` mejorado. | Solucionar error `sgc.documentos.destroy no definida` y permitir obsolescencia directa. |
| `Modules/SGC/Http/Controllers/NotificacionController.php` | Se adaptaron métodos `resumen()`, `marcarLeida()` (con Policy) y `marcarTodasLeidas()`. | Soportar campanita con polling seguro, JSON reactivo y control de acceso. |
| `Modules/SGC/Http/Requests/Solicitud/StoreSolicitudRequest.php` | Se eliminaron reglas de `asignado_a`, se añadieron validaciones de PDF/DOCX (máx 50 MB) y mensajes en español exactos. | Adaptación al cambio de negocio y cumplimiento de HU-08. |
| `Modules/SGC/Routes/web.php` | Registro de rutas para radicación (`solicitudes.create`), envío a revisión, endpoints JSON de notificaciones (`resumen`, `leer`, `leer-todas`) y ruta `documentos.destroy`. | Completar mapa de navegación sin rutas rotas ni permisos hardcodeados. |
| `Modules/SGC/Resources/views/layouts/NavbarAdmin.blade.php` | Integración del componente campanita con badge contador ("9+"), polling ligero (30s) que se pausa si la pestaña está oculta, menú desplegable y enlace a "Ver todas". | Requerimiento de UI para notificación reactiva al Responsable de Calidad y Líder. |
| `Modules/SGC/Resources/views/Lider_Area/Solicitudes/index.blade.php` | Eliminación de columnas y referencias a `asignado_a`. | Consistencia de visualización para el Líder de Área. |
| `Modules/SGC/Resources/views/Admin/Solicitudes/index.blade.php` | Eliminación de selectores y filtros por `asignado_a`. | Consistencia con el modelo de un único Responsable de Calidad. |
| `Modules/SGC/Services/DocumentoCodigoService.php` | Se agregó método `generarCodigoSiguiente(procesoId, tipoDocId, areaId)`. | Soporte para generación segura de código durante la radicación. |

---

## 5. Archivos Eliminados
No se requirió eliminar archivos físicos; se preservaron clases y controladores preexistentes reutilizándolos y refactorizándolos para evitar romper dependencias cruzadas con el resto del ERP.

---

## 6. Cambios en la Base de Datos

### Tabla `solicitudes`
- **Eliminación explícita de `asignado_a`:** Se eliminó la clave foránea `solicitudes_asignado_a_foreign` y la columna `asignado_a` (unsigned integer nullable).
- **Columnas agregadas:**
  - `resuelta_por` (unsignedInteger, nullable): Almacena el ID del usuario que aprobó o rechazó la solicitud (FK hacia `usuarios(id)` con `nullOnDelete`).
  - `adjunto_hash` (string 64, nullable): Almacena la huella digital criptográfica SHA-256 del archivo soporte para auditoría de integridad.
- **Normalización de datos:** Migración de datos que convirtió todos los registros históricos con estado `'pendiente'` al valor oficial `'radicada'`.

### Tabla `solicitud_historial` (Nueva)
- **Estructura:**
  - `id` (increments, PK)
  - `solicitud_id` (unsignedInteger, FK hacia `solicitudes(id)` con `cascadeOnDelete`)
  - `estado_anterior` (string 20, nullable)
  - `estado_nuevo` (string 20)
  - `cambiado_por` (unsignedInteger, FK hacia `usuarios(id)`)
  - `observaciones` (text, nullable)
  - `creado_en` (timestamp, current_timestamp)
- **Índices:** Índice compuesto en `(solicitud_id, creado_en)` para renderizado rápido de la línea de tiempo.

### Tabla `notificaciones` (Compartida)
- **Columnas agregadas/verificadas:**
  - `modulo` (varchar 50, default 'SGC')
- **Índices:**
  - Índice compuesto `(usuario_id, modulo, leida, creado_en)` para optimizar las consultas periódicas de la campanita.

---

## 7. Migraciones

### Lista en orden de ejecución:
1. `2026_10_19_180001_remove_asignado_a_and_add_fields_to_solicitudes_table.php`: Elimina `asignado_a`, agrega `resuelta_por` y `adjunto_hash`.
2. `2026_10_19_180002_create_solicitud_historial_table.php`: Crea la tabla para la trazabilidad de estados.
3. `2026_10_19_180003_add_modulo_and_indexes_to_notificaciones_table.php`: Garantiza columna `modulo` e índices compuestos.
4. `2026_10_19_180004_normalize_solicitudes_estados_data.php`: Normaliza registros con estado `'pendiente'` a `'radicada'`.

### Bloque de migraciones ejecutadas durante el desarrollo:
- Todas las 4 migraciones fueron creadas, probadas y verificadas contra entorno de base de datos de pruebas (SQLite en memoria) y validadas con `php artisan test`.

### Bloque de migraciones pendientes de ejecutar en el entorno del usuario:
Para aplicar las migraciones en el entorno Laragon / MySQL del usuario, ejecute:
```bash
php artisan migrate --path=Modules/SGC/Database/Migrations
```
O de forma global en todo el ERP:
```bash
php artisan migrate
```

### Bloque de Rollback (Reversión):
Cada migración cuenta con su método `down()` funcional y reversible:
- Para revertir el último lote de migraciones:
  ```bash
  php artisan migrate:rollback --step=4
  ```
- El `down()` de la migración `2026_10_19_180001` restituye la columna `asignado_a` con su clave foránea hacia `usuarios(id)` y retira `resuelta_por` y `adjunto_hash`.

---

## 8. Seeders, Permisos y Configuración

### Permisos del módulo SGC:
El sistema opera bajo los siguientes permisos por acción en el módulo SGC:
- `crear_solicitud`: Líder de Área (acceso a radicación y a "Mis Solicitudes").
- `aprobar_solicitud`: Responsable de Calidad (acceso a la cola de solicitudes, revisión y aprobación).
- `rechazar_solicitud`: Responsable de Calidad (rechazo con observaciones obligatorias).
- `gestionar_roles_permisos`: Administrador SGC (consola de supervisión integral y alertas por fallo de publicación).
- `consultar_documento`: Acceso a consulta y descarga de documentos vigentes.

### Archivo de Configuración (`config/sgc.php`):
Centraliza los parámetros del módulo:
```php
return [
    'rol_responsable_calidad' => 'responsable_calidad',
    'disco_documental'        => 'local',
    'tamano_maximo_mb'        => 50,
    'dias_alerta_revision'    => 30,
];
```

### Tareas Programadas (Scheduler):
En `bootstrap/app.php` o `app/Console/Kernel.php`, registrar la ejecución diaria del comando de alerta de revisiones:
```php
$schedule->command('sgc:alertar-revisiones')->dailyAt('06:00');
```

### Colas de trabajo:
Para procesar el Job de análisis asistido por IA (`AnalizarVersionConIA`), asegúrese de tener activo el worker:
```bash
php artisan queue:work --queue=default
```

---

## 9. Rutas Nuevas y Modificadas

| Método | URI | Nombre de Ruta | Middleware | Permiso Requerido |
|---|---|---|---|---|
| `GET` | `/sgc/solicitudes/create` | `sgc.solicitudes.create` | `auth, acceso.modulo:SGC,crear_solicitud` | `crear_solicitud` |
| `POST` | `/sgc/solicitudes` | `sgc.solicitudes.store` | `auth, acceso.modulo:SGC,crear_solicitud` | `crear_solicitud` |
| `GET` | `/sgc/lider-area/solicitudes` | `sgc.lider_area.solicitudes.index` | `auth, acceso.modulo:SGC,crear_solicitud` | `crear_solicitud` |
| `GET` | `/sgc/lider-area/solicitudes/{id}` | `sgc.lider_area.solicitudes.show` | `auth, acceso.modulo:SGC,crear_solicitud` | `crear_solicitud` |
| `GET` | `/sgc/solicitudes` | `sgc.solicitudes.index` | `auth, acceso.modulo:SGC,aprobar_solicitud` | `aprobar_solicitud` |
| `GET` | `/sgc/solicitudes/{id}/evaluar` | `sgc.solicitudes.evaluar` | `auth, acceso.modulo:SGC,aprobar_solicitud` | `aprobar_solicitud` |
| `POST` | `/sgc/solicitudes/{id}/enviar-a-revision` | `sgc.solicitudes.enviar-revision` | `auth, acceso.modulo:SGC,aprobar_solicitud` | `aprobar_solicitud` |
| `POST` | `/sgc/solicitudes/{id}/aprobar` | `sgc.solicitudes.aprobar` | `auth, acceso.modulo:SGC,aprobar_solicitud` | `aprobar_solicitud` |
| `POST` | `/sgc/solicitudes/{id}/rechazar` | `sgc.solicitudes.rechazar` | `auth, acceso.modulo:SGC,rechazar_solicitud` | `rechazar_solicitud` |
| `DELETE`| `/sgc/documentos/{id}` | `sgc.documentos.destroy` | `auth, acceso.modulo:SGC,eliminar_documento` | `eliminar_documento` |
| `GET` | `/sgc/notificaciones/resumen` | `sgc.notificaciones.resumen` | `auth, acceso.modulo:SGC` | Acceso a SGC |
| `GET` | `/sgc/notificaciones/todas` | `sgc.notificaciones.todas` | `auth, acceso.modulo:SGC` | Acceso a SGC |
| `POST` | `/sgc/notificaciones/{id}/leer` | `sgc.notificaciones.leer` | `auth, acceso.modulo:SGC` | Propietario (Policy) |
| `POST` | `/sgc/notificaciones/leer-todas` | `sgc.notificaciones.leer-todas`| `auth, acceso.modulo:SGC` | Acceso a SGC |

---

## 10. Eventos, Listeners y Notificaciones

| Evento | Listener | Destinatario | Mensaje Generado |
|---|---|---|---|
| `SolicitudRadicada` | `NotificarRevisoresDeSolicitudRadicada` | Todos los revisores con permiso `aprobar_solicitud` | *"Nueva solicitud [N] de [Líder] — [Tipo] — [Nombre Documento]"* |
| `SolicitudEnRevision` | `NotificarSolicitanteEnRevision` | Líder solicitante (`solicitado_por`) | *"Tu solicitud [N] ha pasado a etapa de revisión técnica."* |
| `SolicitudRespondida` (Aprobada) | `NotificarSolicitanteDeResolucion` | Líder solicitante (`solicitado_por`) | *"Tu solicitud [N] fue aprobada y el documento fue publicado."* |
| `SolicitudRespondida` (Rechazada)| `NotificarSolicitanteDeResolucion` | Líder solicitante (`solicitado_por`) | *"Tu solicitud [N] fue rechazada. Motivo: [Observaciones]"* |
| `FalloPublicacion` | `NotificarFalloPublicacion` | Administradores con `gestionar_roles_permisos` | *"Error al publicar la solicitud [N]; el documento permanece en revisión."* |
| Comando `sgc:alertar-revisiones` | N/A (Ejecución directa) | Todos los revisores activos | *"El documento [Código] - [Nombre] requiere revisión antes del [Fecha]."* |

---

## 11. Flujo Implementado

### Diagrama de Estados de Solicitud y Documento:
```mermaid
stateDiagram-v2
    [*] --> Radicada: Líder radica solicitud (HU-08)
    Radicada --> En_Revision: Revisor inicia revisión (HU-07 Esc. 1)
    
    Radicada --> Aprobada: Aprobación directa (Atómica)
    En_Revision --> Aprobada: Revisor aprueba (HU-07 Esc. 2)
    
    Radicada --> Rechazada: Revisor rechaza con observaciones (HU-07 Esc. 3)
    En_Revision --> Rechazada: Revisor rechaza con observaciones
    
    state "Documento Asociado" as Doc {
        [*] --> Borrador: Creación
        Borrador --> DocEnRevision: Iniciar Revisión
        DocEnRevision --> Vigente: Aprobación (Publicación Atómica)
        Vigente --> Obsoleto: Nueva versión aprobada / Eliminación directa
    }
```

### Descripción de Transiciones:
1. **Radicación (`radicada`):** El líder diligencia formulario con soporte en disco privado. Se calcula SHA-256, se genera `SOL-AAAA-NNNN` y se crea versión en `borrador`. El documento permanece bloqueado ante solicitudes concurrentes.
2. **Revisión (`en_revision`):** El revisor pulsa "Enviar a revisión". La solicitud y el borrador pasan a `en_revision`. Se notifica al solicitante.
3. **Aprobación (`aprobada`):** Transacción atómica con `lockForUpdate`. La versión aprobada pasa a `vigente`, cualquier versión anterior pasa a `obsoleta` de inmediato (garantizando siempre una sola versión vigente), se registra fecha de publicación, bitácora y se notifica al solicitante.
4. **Rechazo (`rechazada`):** Requiere observaciones obligatorias (mín. 10 caracteres). La solicitud pasa a terminal `rechazada`. En solicitudes de modificación, la versión vigente previa continúa intacta y pública.
5. **Obsolescencia directa:** El revisor retira un documento vigente asignándole estado `obsoleto`, registrando la fecha de obsolescencia y trazabilidad.

---

## 12. Decisiones Técnicas y Supuestos

1. **Eliminación definitiva de `asignado_a`:** En lugar de dejar un valor estático por defecto, se eliminó la columna a nivel de esquema en base de datos para sanear la arquitectura y evitar deudas técnicas futuras.
2. **Resolución dinámica de revisores:** Para desacoplar el código de nombres de rol hardcodeados, el resolvedor consulta usuarios activos con el permiso `aprobar_solicitud` en el módulo `SGC`.
3. **Manejo de almacenamiento seguro:** Los archivos cargados no se exponen en `public/`, sino que se alojan en el disco privado de Laravel y se descargan a través de una ruta protegida con verificación de hash SHA-256.
4. **Normalización retrocompatible de estados:** Ante la existencia previa del término `'pendiente'`, se estandarizó en el dominio el Enum `EstadoSolicitud::RADICADA` y se incluyó el método flexible `tryFromLenient()` para interpretar datos legados sin romper la aplicación.
5. **Componente Blade y Polling:** Se implementó el componente de campanita utilizando Blade y JavaScript nativo/Alpine.js con temporizador de 30 segundos y escucha de `visibilitychange` para pausar peticiones cuando el navegador no está en foco.

---

## 13. Pruebas Realizadas

### Suite de pruebas ejecutada:
Se ejecutaron 22 pruebas automatizadas (111 aserciones) con PHPUnit / Pest en el módulo `Modules/SGC`:
```bash
php artisan test Modules/SGC/Tests
```
**Resultado:** `22 passed (111 assertions)` en 2.57s.

### Cobertura de escenarios críticos:
- [x] Radicación de los 3 tipos de solicitudes (creación, modificación, eliminación) sin `asignado_a` y con consecutivo único `SOL-AAAA-NNNN`.
- [x] Bloqueo de concurrencia: rechazo con mensaje exacto ante segunda solicitud activa sobre el mismo documento.
- [x] Privacidad: Líder A no puede ver ni evaluar solicitudes radicadas por Líder B.
- [x] Aprobación y publicación atómica: una sola versión vigente, versión anterior obsoleta y registro en bitácora.
- [x] Rollback atómico ante fallo de publicación con evento `FalloPublicacion`.
- [x] Rechazo con validación de observaciones mínimas y preservación de la versión vigente.
- [x] Endpoints JSON de campanita: resumen, contador de no leídas, marcado individual y masivo con Policy de usuario.
- [x] Comando `sgc:alertar-revisiones`: generación de alertas a ≤ 30 días e idempotencia verificada.
- [x] Verificación de base de datos limpia sin columna `asignado_a`.

---

## 14. Impacto en la Documentación del Proyecto
Las siguientes secciones de los documentos de especificación del ERP deben actualizarse para reflejar el cambio de negocio y las decisiones arquitectónicas tomadas (**no editados en esta tarea, se listan para su posterior ajuste**):

1. **HU-08 (Radicar Solicitud de Creación, Modificación o Eliminación de Documento):**
   - *Escenario 1 (Criterio de Aceptación 4):* Eliminar la frase: *"el sistema asigna la solicitud al revisor seleccionado en el campo 'asignado_a'"*.
   - *Texto sugerido:* *"El sistema notifica automáticamente a la bandeja de entrada del Responsable de Calidad activo sin requerir asignación manual."*
2. **HU-07 (Revisar y Aprobar Solicitud Documental):**
   - *Criterio de Acceso:* Eliminar la condición *"el revisor solo visualiza las solicitudes que le fueron asignadas"*.
   - *Texto sugerido:* *"El Responsable de Calidad visualiza la totalidad de la cola de solicitudes radicadas en el SGC."*
3. **Requisitos Funcionales (RF-06 y RF-07 en SRS):**
   - Eliminar el atributo `asignado_a` del catálogo de datos de la solicitud.
   - Actualizar regla de negocio de visibilidad: Las solicitudes son visibles por su creador (`solicitado_por`) y por los revisores con permiso `aprobar_solicitud`.
4. **Casos de Uso CU-06 y CU-07:**
   - Paso del flujo principal donde el líder seleccionaba al revisor: Suprimir este paso.
5. **Glosario del SRS:**
   - Eliminar la definición de `asignado_a`.
   - Ajustar `solicitado_por`: Usuario con rol Líder de Área que radicó el requerimiento.
6. **Matriz de Permisos y Propuesta Técnica:**
   - Reflejar la regla de invariante: Sólo puede existir un único usuario activo con el rol `responsable_calidad` en el sistema.

---

## 15. Deuda Técnica y Pendientes

- **Servicio IA Real:** Se dejó configurado el contrato `Contracts/AsistenteIA` y el Job en cola `AnalizarVersionConIA`. La conexión final con los modelos locales Ollama o API Gemini queda lista para conectarse cuando los modelos y llaves institucionales estén aprovisionados en el servidor.
- **WebSockets / Reverb:** La campanita actualiza mediante polling ligero cada 30 segundos. El diseño desacoplado mediante eventos (`SolicitudRadicada`, `SolicitudRespondida`) permite activar Laravel Reverb / Echo implementando `ShouldBroadcast` sin modificar las Actions.
- **Single Sign-On (SICEFA):** La autenticación actual utiliza el guard nativo por sesión del ERP SENA. La unificación con SICEFA se realizará a nivel del núcleo compartido cuando la directiva institucional defina el protocolo (OAuth2 / SAML).

---

## 16. Guía de Verificación Manual de Punta a Punta

Siga estos pasos para comprobar todo el flujo en el navegador:

1. **Paso 1 — Iniciar sesión como Líder de Área:**
   - Inicie sesión con una cuenta de Líder de Área.
   - Diríjase a la sección de bienvenida o a `/sgc/solicitudes/create`.
   - Radique una solicitud de **Creación** adjuntando un archivo PDF de prueba y justificación.
   - Verifique el mensaje de éxito: *"Solicitud radicada exitosamente. Número de solicitud: SOL-2026-XXXX"*.
   - Acceda a `/sgc/lider-area/solicitudes` y confirme que su solicitud aparece en estado **Radicada**.

2. **Paso 2 — Notificación en la Campanita del Revisor:**
   - Cierre sesión e ingrese con la cuenta del **Responsable de Calidad**.
   - Observe la campana en la barra superior: debe mostrar el badge numérico con la nueva notificación.
   - Haga clic en la campana: verá la notificación: *"Nueva solicitud SOL-2026-XXXX..."*.

3. **Paso 3 — Revisión y Aprobación:**
   - Haga clic en la notificación o navegue a `/sgc/solicitudes`.
   - Ingrese a evaluar la solicitud. Pulse **"Enviar a revisión"** (su estado cambia a `en_revision`).
   - Pulse **"Aprobar"**.
   - Confirme el mensaje: *"Documento aprobado y publicado exitosamente."*
   - Verifique que los botones de resolución desaparecen de la vista porque la solicitud ya está resuelta.

4. **Paso 4 — Notificación de Resolución en el Líder:**
   - Inicie sesión nuevamente como el Líder de Área.
   - Observe la campanita: habrá recibido la confirmación de aprobación.
   - Al hacer clic, navegue al detalle de la solicitud y observe la línea de tiempo completa del historial de estados.
   - En el Listado Maestro (`/sgc/documentos`), compruebe que el documento se encuentra en estado **Vigente** y disponible para consulta.
