# Arquitectura del módulo SGC

El módulo sigue una arquitectura **en capas**: la petición HTTP entra por una ruta, se valida en un *FormRequest*,
el controlador delega la regla de negocio en una *Action* o un *Service*, los modelos persisten y los *eventos*
disparan efectos secundarios (notificaciones). Cada capa solo conoce a la de abajo.

```
Ruta (Routes/web.php) + middleware de permiso
   │
   ▼
FormRequest (Http/Requests)      ← valida la entrada
   │
   ▼
Controller (Http/Controllers)    ← coordina: recibe, delega, responde
   │
   ├──► Action (Actions)         ← un caso de uso con transacción
   │       ├─ Service (Services) ← lógica técnica reutilizable
   │       ├─ Model (Models)     ← persistencia + Bitácora
   │       └─ Event (Events) ──► Listener (Listeners) ──► Notificador
   │
   └──► View (Resources/views)   ← respuesta HTML / PDF / JSON
```

## Carpetas de `Modules/SGC`

### Entrada HTTP

| Carpeta | Qué hace | Ejemplo |
|---|---|---|
| `Routes/` | `web.php` declara todas las URL del módulo bajo el prefijo `/sgc` y el nombre `sgc.*`. Cada grupo lleva el middleware `acceso.modulo:SGC,<permiso>` (definido en `app/Http/Middleware/VerificarAccesoModulo.php`), que bloquea el acceso si el rol no tiene el permiso. | `acceso.modulo:SGC,crear_solicitud` |
| `Http/Controllers/` | Un controlador por módulo funcional. Reciben la petición, llaman a la acción o servicio y devuelven la vista. Cada método público tiene una ruta (lo verifica CP14). | `SolicitudController@aprobar` |
| `Http/Requests/` | Validación de formularios, **una carpeta por entidad**: `Area`, `Documento`, `Permiso`, `Proceso`, `Reporte`, `Solicitud`, `TipoDocumento`, `Usuario`, `Version`. | `Solicitud/AprobarSolicitudRequest` |
| `Policies/` | Autorización a nivel de registro (¿puede este usuario ver *esta* solicitud/documento/notificación?). | `SolicitudPolicy` |
| `Rules/` | Reglas de validación personalizadas. | `UnicoResponsableCalidadActivo` |

Controladores y su responsabilidad:

| Controlador | Módulo |
|---|---|
| `PortalPublicoController` | Portal sin sesión: portada, áreas, Listado Maestro, ficha, visor y PDF |
| `TableroController` | Tablero de inicio de cada rol y redirección según permisos |
| `DocumentoController` | Gestión de documentos y documentos vigentes |
| `EstructuraDocumentalController`, `ProcesoController`, `AreaController`, `TipoDocumentoController` | Estructura documental (pantalla + CRUD de cada catálogo) |
| `SolicitudController` | Radicar, bandeja, evaluar, aprobar, rechazar, supervisión |
| `VersionesController` | Control de versiones e historial |
| `TrazabilidadController` | Consulta y exportación de la bitácora |
| `ReporteController` | Vista previa, exportación e historial de reportes |
| `UsuarioController`, `RolesPermisosController` | Usuarios y matriz de permisos |
| `NotificacionController` | Campanita (JSON) y centro de notificaciones |

### Negocio

| Carpeta | Qué hace |
|---|---|
| `Actions/` | **Casos de uso**: una clase = una operación de negocio con `handle()`, envuelta en `DB::transaction`, con bloqueo del registro y validación de la transición de estado. Agrupadas por dominio: `Solicitudes/` (Radicar, IniciarRevision, Aprobar, Rechazar), `Documentos/` (MarcarDocumentoObsoleto), `Versiones/` (PublicarVersion). |
| `Services/` | Lógica técnica reutilizable, sin reglas de flujo. `Pdf/` (generación, sellado, protección, conversión Word/Excel→PDF con sus `Scripts/` de PowerShell, firma del sistema), `Excel/` (formato institucional), `Documentos/` (código automático PRO-ARE-TIP-###), `Solicitudes/` (número de radicado, quién revisa), `Notificaciones/` (`NotificadorBD`). |
| `Reportes/` | Todo el dominio de reportes: `ServicioReportes` (orquesta), `RegistroDeReportes` (catálogo), `Definiciones/` (un reporte por clase) y `Exportadores/` (Excel y PDF). |
| `Contracts/` | Interfaces: `Notificador`, `ResolvedorRevisores`, `Exportador`, `GeneradorReporte`, `AsistenteIA`. El `SGCServiceProvider` las enlaza con su implementación, así se puede cambiar (p. ej. notificar por correo) sin tocar las acciones. |
| `DTOs/` | Objetos inmutables que viajan del controlador a la acción (`RadicarSolicitudDTO`, `AprobarSolicitudDTO`, `FiltrosReporte`…). Evitan pasar el `Request` a la capa de negocio. |
| `Enums/` | Valores cerrados del dominio. `EstadoSolicitud` define la **máquina de estados** (`puedeTransicionarA`); también `EstadoDocumento`, `TipoSolicitud`, `TipoReporte`, `FormatoExportacion`, `TipoNotificacionSgc`. |
| `Exceptions/` | Errores de negocio con nombre propio: `TransicionNoPermitida`, `SolicitudYaResuelta`, `FalloPublicacion`, `DocumentoConSolicitudActiva`, `ReporteSinDatos`… El controlador los traduce a un mensaje para el usuario. |

### Efectos secundarios

| Carpeta | Qué hace |
|---|---|
| `Events/` | Hechos que ya ocurrieron: `SolicitudRadicada`, `SolicitudEnRevision`, `SolicitudRespondida`, `PublicacionFallida`. |
| `Listeners/` | Reaccionan a los eventos (registrados en `Providers/EventServiceProvider`). Hoy todos notifican. |
| `Jobs/` | Trabajo en cola: `AnalizarVersionConIA` (se lanza al radicar, después del commit). |
| `Console/` | Comando `sgc:alertar-revisiones`, programado a diario: avisa de documentos vigentes con revisión en ≤ 30 días. |

### Datos

| Carpeta | Qué hace |
|---|---|
| `Models/` | Eloquent. Núcleo: `Documento`, `VersionDoc`, `Solicitud`, catálogos `Proceso`/`Area`/`TipoDocumento`. Evidencia: `Bitacora`, `SolicitudHistorial`, `HistorialEstado`, `ListadoMaestro`, `ReporteGenerado`, `AlertaRevision`. |
| `Database/Migrations` | Esquema de las tablas del módulo. |
| `Database/Seeders` | Seeder del módulo (punto de entrada para datos iniciales). |
| `Traits/` | `RegistraBitacora`: atajo para registrar auditoría desde los controladores de catálogos. |
| `Config/` | `config.php`: parámetros del módulo (logo de PDF, etc.). |

### Presentación y soporte

| Carpeta | Qué hace |
|---|---|
| `Resources/views/` | Vistas por módulo funcional (ver [FRONTEND.md](FRONTEND.md)). |
| `View/Components/` | Componentes Blade con clase (`InsigniaEstado`). |
| `Providers/` | `SGCServiceProvider` (bindings de contratos, componentes, comando programado), `RouteServiceProvider`, `EventServiceProvider`. |
| `Tests/Feature/` | CP01–CP14: un archivo por historia/proceso. |

## Reglas de la arquitectura (verificadas por `CP14ArquitecturaBackendTest`)

1. El namespace de cada clase coincide con su carpeta.
2. `Actions/`, `Services/` y `Http/Requests/` solo contienen subcarpetas por dominio.
3. Los métodos que escriben (`store`, `update`, `aprobar`…) validan con FormRequest, no con `$request->validate()`.
4. Ningún método público de controlador queda sin ruta.

Además: los controladores no contienen reglas de flujo (van en `Actions/`), y toda operación que cambia datos
deja rastro en `Bitacora` (ver [TRAZABILIDAD.md](TRAZABILIDAD.md)).
