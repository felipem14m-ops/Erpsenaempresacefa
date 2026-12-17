# Trazabilidad de los procesos del SGC

Cada proceso se describe de punta a punta: **quién** lo hace, **por dónde entra** (ruta y permiso), **qué clase**
lo ejecuta, **qué evidencia deja** y **qué prueba** lo valida. Así cualquier cambio se puede seguir desde la pantalla
hasta la base de datos y de vuelta.

## Dónde queda la evidencia

| Tabla / modelo | Qué guarda | Quién escribe |
|---|---|---|
| `bitacora` · `Bitacora` | Toda acción relevante: usuario, acción, entidad, id, datos antes/después, resultado (exitoso/fallido), IP. **Es la auditoría central.** | `Bitacora::registrar()` en acciones y controladores; trait `RegistraBitacora` en catálogos |
| `solicitud_historial` · `SolicitudHistorial` | Cada cambio de estado de una solicitud (de → a, actor, observaciones) | `Solicitud::transicionarA()` y `RadicarSolicitud` |
| `historial_estados` · `HistorialEstado` | Cambios de estado de documentos/versiones al publicar | `PublicarVersion` |
| `listado_maestro` · `ListadoMaestro` | Versión vigente oficial de cada documento | `PublicarVersion` |
| `notificaciones` · `App\Models\Notificacion` | Avisos a usuarios (módulo `SGC`) | Listeners vía `Contracts\Notificador` → `NotificadorBD` |
| `reportes_generados` · `ReporteGenerado` | Cada exportación con su código de verificación | `Reportes/ServicioReportes` |

La pantalla **Trazabilidad** (`TrazabilidadController`, permiso `ver_trazabilidad`) consulta y exporta la bitácora.

## Máquina de estados de la solicitud

Definida en `Enums/EstadoSolicitud::puedeTransicionarA()` y aplicada en `Models/Solicitud::transicionarA()`:

```
RADICADA ──► EN_REVISION ──► APROBADA   (terminal)
    │              └──────► RECHAZADA  (terminal; el líder la ve como "Con observaciones")
    └─────────────────────► APROBADA / RECHAZADA
```

Un salto no permitido lanza `TransicionNoPermitida`; actuar sobre una solicitud terminal lanza `SolicitudYaResuelta`.
Cada transición escribe en `solicitud_historial` y en `bitacora`.

---

## 1. Radicar una solicitud (Líder de Área)

| Paso | Elemento |
|---|---|
| Pantalla | `views/solicitudes/mis-solicitudes` (modal "Nueva solicitud") |
| Ruta | `POST /sgc/solicitudes` · `sgc.solicitudes.store` · permiso `crear_solicitud` |
| Validación | `Http/Requests/Solicitud/StoreSolicitudRequest` |
| Controlador | `SolicitudController@store` → construye `RadicarSolicitudDTO` |
| Caso de uso | `Actions/Solicitudes/RadicarSolicitud` (transacción) |
| Servicios | `Services/Solicitudes/GeneradorNumeroSolicitud` (número de radicado), `Services/Documentos/DocumentoCodigoService` (código para documentos nuevos) |
| Evidencia | `solicitudes` (estado `radicada`), `solicitud_historial`, `bitacora` |
| Evento | `SolicitudRadicada` → `NotificarRevisoresDeSolicitudRadicada` (usa `ResolvedorRevisores` para saber a quién avisar) |
| Cola | `Jobs/AnalizarVersionConIA` (después del commit) |
| Prueba | `CP05SolicitudesTest` |

## 2. Revisar y dictaminar (Responsable de Calidad / Administrador)

| Paso | Iniciar revisión | Aprobar | Rechazar |
|---|---|---|---|
| Pantalla | `solicitudes/bandeja` → `solicitudes/evaluar` | `solicitudes/evaluar` | `solicitudes/evaluar` |
| Ruta | `POST /sgc/solicitudes/{id}/enviar-a-revision` | `POST /sgc/solicitudes/{id}/aprobar` | `POST /sgc/solicitudes/{id}/rechazar` |
| Permiso | `aprobar_solicitud` o `gestionar_roles_permisos` | igual | `rechazar_solicitud` o `gestionar_roles_permisos` |
| Validación | — | `AprobarSolicitudRequest` → `AprobarSolicitudDTO` | `RechazarSolicitudRequest` → `RechazarSolicitudDTO` |
| Autorización | `SolicitudPolicy@resolver` | `SolicitudPolicy@resolver` | `SolicitudPolicy@resolver` |
| Caso de uso | `IniciarRevisionSolicitud` | `AprobarSolicitud` → **`Versiones/PublicarVersion`** | `RechazarSolicitud` |
| Evidencia | `solicitud_historial`, `bitacora` | + `historial_estados`, `listado_maestro`, versión anterior pasa a `obsoleto` | `solicitud_historial`, `bitacora` |
| Evento | `SolicitudEnRevision` → `NotificarSolicitanteEnRevision` | `SolicitudRespondida` → `NotificarSolicitanteDeResolucion` | igual que aprobar |

**Si la publicación falla** al aprobar: `AprobarSolicitud` revierte toda la transacción, emite `PublicacionFallida`
(→ `NotificarFalloPublicacion` avisa a los administradores) y lanza `Exceptions/FalloPublicacion`, que
`SolicitudController` convierte en un mensaje de error. La solicitud queda como estaba.

Prueba: `CP05SolicitudesTest`.

## 3. Gestión de documentos (Administrador / Calidad)

| Acción | Ruta · permiso | Clase | Evidencia | Prueba |
|---|---|---|---|---|
| Registrar | `POST /sgc/documentos` · `crear_documento` | `StoreDocumentoRequest` → `DocumentoController@store` + `DocumentoCodigoService` | `documentos` (borrador), `versiones_doc` 1.0, `bitacora` | CP04 |
| Editar | `PUT /sgc/documentos/{id}` · `editar_documento` | `UpdateDocumentoRequest` → `DocumentoController@update` | `bitacora` (antes/después) | CP04 |
| Marcar obsoleto | `POST /sgc/documentos/{id}/marcar-obsoleto` · `editar_documento` | `Actions/Documentos/MarcarDocumentoObsoleto` | `bitacora` | CP04 |
| Eliminar | `DELETE /sgc/documentos/{id}` · `editar_documento` | `DocumentoController@destroy` (bloquea si hay solicitud activa) | `bitacora` | CP04 |
| Descargar | `GET /sgc/documentos/{id}/download` · `consultar_documento` | `Services/Pdf/DocumentoPdfGeneratorService` + `SelladorPdfService` (copia controlada) | — | CP04 |

Pantallas: `documentos/index` (gestión con modales) y `documentos/vigentes` (Líder).

## 4. Control de versiones (Calidad)

| Acción | Ruta | Clase | Evidencia |
|---|---|---|---|
| Registrar versión | `POST /sgc/versiones` | `Version/StoreVersionRequest` → `VersionesController@store` | `versiones_doc`, `listado_maestro` si queda vigente, `bitacora` |
| Cambiar estado | `POST /sgc/versiones/{id}/cambiar-estado` | `Version/CambiarEstadoVersionRequest` → `VersionesController@cambiarEstado` | otras vigentes → obsoletas, `listado_maestro`, `bitacora` |
| Historial | `GET /sgc/versiones/historial/{documento?}` | `VersionesController@historialView` | — |
| Exportar | `GET /sgc/versiones/export/excel` | `Services/Excel/ExcelInstitucionalService` | — |

Permiso: `gestionar_versiones`. Prueba: `CP06VersionesTest`.

## 5. Estructura documental (Administrador)

Procesos, Áreas y Tipos de documento: un controlador por catálogo (`ProcesoController`, `AreaController`,
`TipoDocumentoController`), un FormRequest por catálogo y el trait `RegistraBitacora` para auditar crear, editar,
activar/desactivar y eliminar. Pantalla única `estructura-documental/index`. Permiso `gestionar_estructura_documental`.
Prueba: `CP07EstructuraTest`.

## 6. Usuarios, roles y permisos (Administrador)

| Acción | Clase | Evidencia | Prueba |
|---|---|---|---|
| Crear / editar / activar usuarios | `Store/UpdateUsuarioRequest` → `UsuarioController` (+ regla `UnicoResponsableCalidadActivo`) | `bitacora` | CP09 |
| Asignar / quitar permiso a un rol | `AsignarPermisoSGCRequest` → `RolesPermisosController@asignar/quitar` | `bitacora` | CP08 |

El permiso asignado aquí es el que luego exige el middleware `acceso.modulo` en cada ruta: **la matriz de permisos
es la que decide qué ve cada rol**.

## 7. Reportes (permiso `ver_reportes`)

```
GenerarReporteRequest → ReporteController → Reportes/ServicioReportes
     → RegistroDeReportes elige la Definición (Definiciones/*Reporte)
     → Exportadores/ExportadorExcel | ExportadorPdf (+ Services/Pdf/FirmaDelSistema)
     → evidencia: reportes_generados (código de verificación) + bitacora (exitoso / fallido)
```
Prueba: `CP11ReportesTest`.

## 8. Notificaciones

Los listeners escriben a través de `Contracts/Notificador` (implementado por `Services/Notificaciones/NotificadorBD`).
La campanita (`layouts/navbar`) consulta `GET /sgc/notificaciones/resumen` cada 30 s; el centro de notificaciones
es `GET /sgc/notificaciones/todas`. Marcar como leída pasa por `NotificacionPolicy`. Prueba: `CP12NotificacionesTest`.

Además, el comando diario `sgc:alertar-revisiones` (`Console/AlertarRevisionesCommand`) avisa de documentos
vigentes cuya revisión vence en 30 días o menos.

## 9. Portal público (sin sesión)

`PortalPublicoController` sirve la portada (`publico/inicio`), las áreas y documentos en JSON, la ficha técnica,
el visor y el PDF protegido (`Services/Pdf/ProtectorPdfService`). Solo expone documentos **vigentes**; nunca
borradores. Las descargas públicas de documentos quedan en `bitacora` (`descargar_documento_publico`). Prueba: `CP02PortalPublicoTest`.

## 10. Tableros

`TableroController@dashboard` redirige según permisos: `gestionar_roles_permisos` → Administrador;
`aprobar_solicitud` o `gestionar_versiones` → Responsable de Calidad; el resto → Líder de Área.
Vistas `tableros/admin`, `tableros/resp-calidad`, `tableros/lider-area`. Prueba: `CP03TablerosTest`.

---

## Cómo seguir un caso real

1. Abre **Trazabilidad**, filtra por la entidad (p. ej. `solicitudes`) y el id.
2. La bitácora muestra quién, cuándo, la acción y los datos antes/después.
3. Para una solicitud, `solicitud_historial` da la línea de tiempo de estados (se ve en el detalle de la solicitud).
4. Para un documento, el historial de versiones (`versiones/historial`) y `listado_maestro` muestran qué versión es
   la oficial y desde cuándo.
