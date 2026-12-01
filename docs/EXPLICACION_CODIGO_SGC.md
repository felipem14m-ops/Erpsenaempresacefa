# Explicación del código del módulo SGC (Sistema de Gestión de Calidad)

> Proyecto: `erpsenaempresacefa` (ERP SENA Empresa CEFA) · Módulo: `Modules/SGC`
> Framework: **Laravel 13** con arquitectura **modular** (`nwidart/laravel-modules`) y patrón **MVC**.
> Documento generado a partir de la lectura del código fuente (solo lectura, no se modificó nada).

---

## Índice

1. [Tecnologías y librerías utilizadas](#1-tecnologías-y-librerías-utilizadas)
2. [Arquitectura general: cómo está organizado el módulo](#2-arquitectura-general)
3. [Conceptos de POO aplicados en el código](#3-conceptos-de-poo-aplicados)
4. [Ciclo de vida de una petición (MVC + rutas)](#4-ciclo-de-vida-de-una-petición)
5. [Seguridad transversal: autenticación, middleware de permisos, policies y bitácora](#5-seguridad-transversal)
6. [Módulo 1 · Autenticación (login / logout)](#6-módulo-1--autenticación)
7. [Módulo 2 · Portal público y Listado Maestro](#7-módulo-2--portal-público-y-listado-maestro)
8. [Módulo 3 · Tableros de control (dashboards por rol)](#8-módulo-3--tableros-de-control)
9. [Módulo 4 · Gestión de usuarios](#9-módulo-4--gestión-de-usuarios)
10. [Módulo 5 · Roles y permisos](#10-módulo-5--roles-y-permisos)
11. [Módulo 6 · Estructura documental (procesos, áreas, tipos)](#11-módulo-6--estructura-documental)
12. [Módulo 7 · Gestión documental](#12-módulo-7--gestión-documental)
13. [Módulo 8 · Solicitudes documentales](#13-módulo-8--solicitudes-documentales)
14. [Módulo 9 · Control de versiones](#14-módulo-9--control-de-versiones)
15. [Módulo 10 · Trazabilidad y auditoría](#15-módulo-10--trazabilidad-y-auditoría)
16. [Módulo 11 · Reportes e indicadores](#16-módulo-11--reportes-e-indicadores)
17. [Módulo 12 · Notificaciones y alertas automáticas](#17-módulo-12--notificaciones)
18. [Generación de PDF controlado (servicios compartidos)](#18-generación-de-pdf-controlado)
19. [Componentes de interfaz reutilizables](#19-componentes-de-interfaz-reutilizables)
20. [Pruebas automatizadas](#20-pruebas-automatizadas)
21. [Tabla resumen de rutas](#21-tabla-resumen-de-rutas)

---

## 1. Tecnologías y librerías utilizadas

### 1.1 Backend (PHP / Composer)

| Tecnología / paquete | Versión | Para qué se usa en el SGC |
|---|---|---|
| **PHP** | ^8.3 | Lenguaje. Se aprovechan `enum` con valores (*backed enums*), `readonly`, constructores con promoción de propiedades, `match`, argumentos con nombre y `declare(strict_types=1)`. |
| **Laravel Framework** | ^13.0 | Framework MVC: rutas, controladores, Eloquent ORM, validación (Form Requests), Gates/Policies, eventos, colas, Blade, Scheduler. |
| **nwidart/laravel-modules** | ^13.0 | Divide el ERP en módulos (`Modules/SGC`, `Modules/SICA`, etc.). Cada módulo tiene sus propias rutas, vistas, modelos y *Service Providers*. Las vistas se llaman con el prefijo `sgc::`. |
| **barryvdh/laravel-dompdf** | ^3.1 | Genera PDF a partir de vistas Blade (Listado Maestro, reportes, PDF de respaldo de documentos). |
| **tecnickcom/tcpdf** | ^6.10 | Motor PDF usado junto con FPDI para dibujar encabezado, pie y marca de agua sobre el PDF original. |
| **setasign/fpdi** | ^2.6 | Importa las páginas de un PDF existente para "sellarlas" (copia controlada / documento obsoleto). |
| **phpoffice/phpspreadsheet** | ^5.12 | Genera los archivos Excel (`.xlsx`) institucionales: reportes, versiones y bitácora. |
| **laravel/tinker** | ^3.0 | Consola interactiva para pruebas manuales. |
| **Symfony Process** (incluido en Laravel) | — | Ejecuta scripts PowerShell que convierten Word/Excel a PDF. |

Dependencias de desarrollo: **PHPUnit** (^11.5 / ^12) para pruebas, **Faker** para datos falsos, **Mockery**, **Laravel Pint** (formato de código), **Laravel Pail** (logs en vivo), **Laravel Sail** (Docker), **Laravel Breeze** y **Collision** (errores en consola).

### 1.2 Frontend

| Tecnología | Versión | Cómo se carga | Uso |
|---|---|---|---|
| **Blade** | (Laravel) | Motor de plantillas | Todas las vistas `.blade.php`. Layout maestro `sgc::layouts.master`. |
| **Bootstrap** | 5.3.2 | CDN jsDelivr | Rejilla, tarjetas, tablas, **modales** (crear/editar), pestañas, paginador. |
| **AdminLTE** | 3.2 | CDN jsDelivr | Estructura de panel administrativo (sidebar + navbar). |
| **jQuery** | 3.7.1 | CDN code.jquery.com | Requerido por AdminLTE. |
| **SweetAlert2** | 11 | CDN jsDelivr | Diálogos de confirmación (eliminar, activar/desactivar) y alertas de éxito/error. |
| **Font Awesome** | 6.5.1 | CDN cdnjs | Iconos (`fas fa-...`). |
| **Bootstrap Icons** | 1.11.3 | CDN jsDelivr | Iconos complementarios. |
| **Google Fonts** | — | CDN | Outfit, Plus Jakarta Sans, Sora, Inter, Source Sans Pro. |
| **JavaScript nativo (Fetch API)** | — | En las vistas | Llamadas AJAX: notificaciones, matriz de permisos, vista previa de reportes, código automático del documento, áreas públicas. |
| **CSS propio** | — | `public/modules/sgc/css/app.css`, `ui.css`, `theme-verde.css` | Tema verde institucional. Se versiona con `filemtime()` para evitar caché. |
| **JS propio** | — | `public/modules/sgc/js/fluid.js` | Efectos/animaciones de la interfaz. |
| **Vite 7 + Tailwind CSS 4 + Axios** | — | `package.json` del ERP raíz | Configurados en el *skeleton* de Laravel (`resources/css/app.css`). El módulo SGC **no** depende de ellos; usa Bootstrap por CDN. |

> **Importante sobre "datatable":** el SGC **no usa el plugin jQuery DataTables**. Las tablas son tablas HTML de Bootstrap llenadas con un `@foreach` de Blade, y la **paginación, búsqueda y filtros son del lado del servidor** con Eloquent (`->paginate(10)->withQueryString()`), renderizados con un paginador personalizado (`sgc::layouts.partials.pagination`). Más detalle en el módulo de usuarios.

### 1.3 Infraestructura

- **Servidor local:** Laragon (Apache/Nginx + PHP + MySQL) en `C:\laragon\www\erpsenaempresacefa`.
- **Base de datos:** MySQL/MariaDB (el código usa funciones MySQL como `DATE_FORMAT` y `CAST(... AS UNSIGNED)`). Tablas propias en español: `usuarios`, `roles`, `permisos`, `rol_permisos`, `documentos`, `versiones_doc`, `solicitudes`, `solicitud_historial`, `bitacora`, `notificaciones`, `listado_maestro`, `historial_estados`, `procesos`, `areas`, `tipos_documento`, `documentos_frecuentes`, `alertas_revision`, `reportes_generados`.
- **Almacenamiento de archivos:** `Storage` de Laravel, discos `public` (documentos en `storage/app/public/sgc/documentos`, imágenes de áreas en `areas/`) y `local` (adjuntos de solicitudes en `sgc/solicitudes`).
- **Conversión Word/Excel → PDF:** scripts PowerShell (`Services/Scripts/convert_word_to_pdf.ps1` y `convert_excel_to_pdf.ps1`) que usan Microsoft Office instalado en Windows.
- **Colas:** el Job `AnalizarVersionConIA` implementa `ShouldQueue` (cola de Laravel).
- **Scheduler:** comando diario `sgc:alertar-revisiones`.

---

## 2. Arquitectura general

### 2.1 Estructura de carpetas del módulo

```
Modules/SGC/
├── Actions/            ← Casos de uso (lógica de negocio de una sola acción)
├── Config/config.php   ← Configuración del módulo (config('sgc.*'))
├── Console/            ← Comandos Artisan (alertas programadas)
├── Contracts/          ← Interfaces (Notificador, Exportador, GeneradorReporte...)
├── Database/Migrations ← Migraciones de las tablas del SGC
├── DTOs/               ← Objetos de transferencia de datos (inmutables)
├── Enums/              ← Estados y tipos (EstadoDocumento, EstadoSolicitud...)
├── Events/ Listeners/  ← Eventos de dominio y sus manejadores (notificaciones)
├── Exceptions/         ← Excepciones de negocio con mensajes claros
├── Exportadores/       ← Estrategias de exportación (PDF / Excel)
├── Http/
│   ├── Controllers/    ← CONTROLADORES (la "C" de MVC)
│   ├── Requests/       ← Form Requests (validación)
│   └── ViewComposers/  ← Datos compartidos con vistas (notificaciones del navbar)
├── Jobs/               ← Trabajos en cola
├── Models/             ← MODELOS Eloquent (la "M" de MVC)
├── Policies/           ← Autorización a nivel de registro
├── Providers/          ← Registro del módulo, rutas, eventos y bindings
├── Reportes/           ← Un generador por tipo de reporte
├── Resources/views/    ← VISTAS Blade (la "V" de MVC)
├── Routes/web.php      ← Rutas web del módulo (prefijo /sgc)
├── Rules/              ← Reglas de validación personalizadas
├── Services/           ← Servicios reutilizables (PDF, Excel, códigos, notificador)
├── Tests/Feature/      ← Pruebas automáticas por caso de prueba (CP01…CP12)
├── Traits/             ← Comportamiento reutilizable (RegistraBitacora)
└── View/Components/    ← Componentes Blade de clase (BadgeEstado)
```

Además, el SGC usa piezas del **núcleo del ERP** en `app/`:

- `app/Models/User.php` (tabla `usuarios`), `Rol.php`, `Permiso.php`, `Notificacion.php`, `Bitacora.php`.
- `app/Http/Middleware/VerificarAccesoModulo.php` (alias `acceso.modulo`).
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php` (login/logout).
- `routes/web.php` (login, logout, portal del ERP).
- `bootstrap/app.php` (registro del alias de middleware y redirección de invitados).

### 2.2 ¿Cómo se "enciende" el módulo? (Service Providers)

1. `Modules/SGC/module.json` declara el proveedor `Modules\SGC\Providers\SGCServiceProvider`.
2. **`SGCServiceProvider`** (hereda de `ModuleServiceProvider` de nwidart):
   - **`register()`**: enlaza interfaces con implementaciones en el contenedor de servicios (inyección de dependencias):
     - `Notificador` → `NotificadorBD`
     - `ResolvedorRevisores` → `ResolvedorRevisoresPorPermiso`
     - *Singletons*: `FirmaDelSistema`, `RegistroDeReportes`, `ExportadorPdf`, `ExportadorExcel`, `ServicioReportes`.
   - **`boot()`**:
     - Registra **Policies**: `Documento → DocumentoPolicy`, `Solicitud → SolicitudPolicy`, `Notificacion → NotificacionPolicy`.
     - Registra el componente Blade `<x-sgc::badge-estado>`.
     - Registra el comando `sgc:alertar-revisiones` y lo programa **diariamente** en el Scheduler.
     - Registra el *View Composer* `NotificacionesComposer` para el navbar y las vistas del Líder de Área.
3. **`RouteServiceProvider`** carga `Routes/web.php` con el middleware `web` (sesión, cookies, CSRF) y `Routes/api.php` con prefijo `api` (Sanctum, actualmente sin endpoints).
4. **`EventServiceProvider`** mapea eventos → listeners:

| Evento | Listener | Qué hace |
|---|---|---|
| `SolicitudRadicada` | `NotificarRevisoresDeSolicitudRadicada` | Notifica a los revisores (Resp. Calidad) |
| `SolicitudEnRevision` | `NotificarSolicitanteEnRevision` | Avisa al líder que su solicitud está en revisión |
| `SolicitudRespondida` | `NotificarSolicitanteDeResolucion` | Avisa al líder si fue aprobada o rechazada |
| `FalloPublicacion` | `NotificarFalloPublicacion` | Avisa si falló la publicación |

### 2.3 Capas (de arriba hacia abajo)

```
Navegador (Blade + Bootstrap + JS Fetch)
        │  HTTP (GET/POST/PUT/DELETE + token CSRF)
        ▼
Routes/web.php  ── middleware: web → auth → acceso.modulo:SGC,accion
        ▼
Form Request (validación)  →  Controller  →  Policy (Gate::authorize)
        ▼
Action (caso de uso) / Service   ← reciben DTOs, usan transacciones
        ▼
Models Eloquent (relaciones, scopes, enums)  →  MySQL
        ▼
Event → Listener → Notificador (tabla notificaciones)
Bitacora::registrar(...)  (auditoría de todo)
        ▼
Respuesta: view('sgc::...') | redirect()->with('success') | response()->json() | PDF/XLSX
```

---

## 3. Conceptos de POO aplicados

| Concepto | Dónde se ve en el código | Explicación |
|---|---|---|
| **Clase y objeto** | `class Documento extends Model` | Cada fila de `documentos` se convierte en un objeto `Documento`. |
| **Herencia** | `UsuarioController extends Controller`, `Documento extends Model`, `StoreUsuarioRequest extends FormRequest` | Las clases heredan comportamiento del framework (guardar, validar, responder). |
| **Encapsulamiento** | `private function solicitudAutorizada()`, `private const MODULO = 'SGC'`, `private readonly ...` | Lo interno del objeto queda oculto; se expone solo lo necesario. |
| **Interfaces (abstracción)** | `Contracts/Notificador`, `Contracts/Exportador`, `Contracts/GeneradorReporte`, `Contracts/ResolvedorRevisores` | El código depende de un "contrato", no de una clase concreta. |
| **Polimorfismo** | `ExportadorPdf` y `ExportadorExcel` implementan `Exportador::exportar()`; los 4 reportes implementan `GeneradorReporte::generar()` | El mismo mensaje (`exportar`) se comporta distinto según el objeto. |
| **Inyección de dependencias** | `public function __construct(private readonly ServicioReportes $servicio)`; parámetros de métodos como `RadicarSolicitud $action` | Laravel crea y entrega los objetos automáticamente (contenedor de servicios). |
| **Inversión de dependencias (SOLID-D)** | `bind(Notificador::class, NotificadorBD::class)` | Mañana se puede cambiar a notificaciones por correo sin tocar los listeners. |
| **Responsabilidad única (SOLID-S)** | Una *Action* por caso de uso: `RadicarSolicitud`, `AprobarSolicitud`, `RechazarSolicitud`... | Cada clase hace una sola cosa. |
| **Abierto/cerrado (SOLID-O)** | `TipoReporte::claseGeneradora()` + `RegistroDeReportes` | Para un nuevo reporte se agrega una clase y un caso del enum, sin modificar el servicio. |
| **Enums con comportamiento** | `EstadoSolicitud::puedeTransicionarA()`, `etiqueta()`, `badgeClass()` | El estado sabe sus reglas de transición y cómo se pinta. Es una **máquina de estados**. |
| **DTO (Data Transfer Object)** | `RadicarSolicitudDTO`, `AprobarSolicitudDTO`, `FiltrosReporte` | Objetos inmutables (`readonly`) que llevan datos validados del controlador a la acción. |
| **Traits (reutilización horizontal)** | `trait RegistraBitacora` usado por `ProcesoController`, `AreaController`, `TipoDocumentoController` | Comparte el método `registrar()` sin herencia. |
| **Métodos estáticos de fábrica** | `Bitacora::registrar(...)`, `ReporteGenerado::crear(...)`, `SolicitudYaResuelta::crear(...)` | Crean objetos con una interfaz expresiva. |
| **Patrón Observer** | Eventos + Listeners | Al radicar una solicitud, "alguien escucha" y notifica. |
| **Patrón Strategy** | Exportadores y generadores de reportes | Se elige la estrategia en tiempo de ejecución con `match`. |
| **Patrón Registry** | `RegistroDeReportes::resolver()` | Resuelve qué clase generadora usar según el tipo. |
| **Inmutabilidad** | `ReporteGenerado::save()` lanza excepción si ya existe; `delete()` siempre lanza | El registro de reportes no se puede alterar (evidencia de auditoría). |

---

## 4. Ciclo de vida de una petición

Ejemplo genérico: el usuario pulsa **"Guardar"** en un formulario.

1. **Vista (Blade):** el `<form method="POST" action="{{ route('sgc.usuarios.store') }}">` incluye `@csrf` (token anti-falsificación). Para editar/eliminar se usa `@method('PUT')` / `@method('DELETE')` porque HTML solo envía GET/POST.
2. **Ruta:** `Routes/web.php` busca la URI y el verbo → apunta a `[Controlador::class, 'método']`.
3. **Middleware:** `web` (sesión + CSRF) → `auth` (¿hay sesión?) → `acceso.modulo:SGC,permiso` (¿el rol tiene el permiso?).
4. **Form Request:** si el método recibe `StoreXRequest`, Laravel valida **antes** de entrar al método. Si falla, redirige atrás con `$errors` y `old()`.
5. **Controlador:** orquesta: busca modelos, llama Policies, Actions o Services.
6. **Modelo:** Eloquent ejecuta el SQL (`create`, `update`, `where`, relaciones).
7. **Auditoría:** `Bitacora::registrar(...)` guarda quién, qué, cuándo, IP y navegador.
8. **Respuesta:** `redirect()->back()->with('success', '...')` → la vista muestra el mensaje con `partials/flash-alerts` / SweetAlert2. Las peticiones AJAX reciben `response()->json(...)`.

---

## 5. Seguridad transversal

### 5.1 Middleware `acceso.modulo` (control de acceso por permisos)

- **Registro:** `bootstrap/app.php` → `$middleware->alias(['acceso.modulo' => VerificarAccesoModulo::class])`.
- **Uso en rutas:** `acceso.modulo:SGC,gestionar_usuarios` → parámetros `$modulo = 'SGC'`, `$accion = 'gestionar_usuarios'`. Admite varias acciones con `|` (OR): `acceso.modulo:SGC,aprobar_solicitud|gestionar_roles_permisos`.
- **Lógica (`VerificarAccesoModulo::handle`)**:
  1. Si no hay sesión → JSON 401 o redirige a `login` guardando `?redirect=` la URL pedida.
  2. Llama `$usuario->tieneAccesoModulo($modulo, $accion)`.
  3. Si no tiene permiso → registra en bitácora un intento **fallido** y responde 403 (JSON) o redirige al dashboard con mensaje "Acceso Denegado".
- **`User::tieneAccesoModulo()`**: si el usuario está inactivo → `false`; si es super admin (`rol_id = 1` o slug `admin/superadmin/administrador`) → `true`; si no, delega a `Rol::tienePermiso()`.
- **`Rol::tienePermiso()`**: consulta la relación `permisos()` (tabla pivote `rol_permisos`) filtrando `modulo` y `accion` (con soporte de `|` o `,` usando `whereIn`).

### 5.2 Policies (autorización por registro)

- **`DocumentoPolicy`**
  - `view`: cualquiera puede ver un documento **vigente**; los no vigentes solo quien tenga permisos de gestión.
  - `verNoPublicados`: true si tiene alguno de `crear_documento`, `editar_documento`, `gestionar_versiones`, `aprobar_solicitud`, `rechazar_solicitud`, `gestionar_roles_permisos`.
- **`SolicitudPolicy`**
  - `view`: revisores/admin ven todas; el líder solo **las suyas** (`solicitado_por === user.id`).
  - `resolver` / `evaluar`: solo si la solicitud está **activa** y el usuario tiene `aprobar_solicitud` o `rechazar_solicitud` (o es admin).
  - `before`: el admin pasa directo, excepto `resolver/evaluar` que siempre revisan el estado.
- **`NotificacionPolicy::update`**: solo el dueño marca su notificación como leída.

En los controladores se usan con `Gate::authorize('view', $documento)`, `Gate::allows('verNoPublicados', Documento::class)` o `$this->authorize('resolver', $solicitud)` (trait `AuthorizesRequests`).

### 5.3 Bitácora (auditoría)

`Modules\SGC\Models\Bitacora::registrar($accion, $descripcion, $entidad, $entidadId, $anteriores, $nuevos, $resultado, $modulo, $usuarioId)` inserta en la tabla `bitacora` con `usuario_id`, `ip_address = request()->ip()`, `user_agent`, datos anteriores y nuevos (JSON). Se llama en **todas** las operaciones de escritura, en descargas públicas, en login y en accesos denegados. El trait `RegistraBitacora` envuelve esta llamada con descripciones por defecto para la estructura documental.

### 5.4 Transacciones y bloqueos

Las operaciones críticas usan `DB::transaction(...)` (todo o nada) y `lockForUpdate()` (bloqueo pesimista de la fila) para evitar que dos personas aprueben la misma solicitud al tiempo o que se dupliquen consecutivos.

---

## 6. Módulo 1 · Autenticación

**Archivos:** `routes/web.php` (raíz), `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Models/User.php`, `bootstrap/app.php`.

### Rutas

| Método | URI | Nombre | Controlador@método |
|---|---|---|---|
| GET | `/login` | `login` | `AuthenticatedSessionController@create` |
| POST | `/login` | `login.post` | `AuthenticatedSessionController@store` |
| GET/POST | `/logout` | `logout` | `AuthenticatedSessionController@destroy` |
| GET/POST | `/register` | `register` / `register.post` | Closure: redirige a login ("registro público deshabilitado") |

### Funciones

- **`create()`**: si ya hay sesión redirige; si no, muestra la vista `login` conservando el parámetro `redirect`.
- **`store()`** (iniciar sesión), paso a paso:
  1. Valida `correo` (o `email`) y `password` como obligatorios.
  2. Busca el usuario por **correo o nombre de usuario** (`User::where('correo', ...)->orWhere('nombre_usuario', ...)`).
  3. **¿Cuenta bloqueada?** Si `bloqueado_hasta` es futuro → error con minutos restantes y bitácora `login_bloqueado`.
  4. **Credenciales correctas** (`Hash::check($password, $user->password_hash)`):
     - Si `activo = 0` → error "cuenta desactivada" + bitácora `login_inactivo`.
     - Reinicia `intentos_fallidos`, limpia `bloqueado_hasta`, guarda `ultimo_acceso`.
     - `Auth::login($user, $remember)` y `session()->regenerate()` (evita *session fixation*).
     - Bitácora `login_exitoso` y **redirección inteligente** a la URL pedida o a `sgc.dashboard`.
  5. **Credenciales incorrectas:** incrementa `intentos_fallidos`; al llegar a `MAX_INTENTOS_FALLIDOS` (5) bloquea la cuenta `MINUTOS_BLOQUEO` (15) minutos. Registra en bitácora (también si el usuario no existe).
- **`destroy()`**: registra el cierre en bitácora, `Auth::logout()`, invalida y regenera el token de sesión, redirige a login.

> **Detalle:** el modelo `User` usa la tabla `usuarios` y la columna `password_hash`; por eso sobreescribe `getAuthPassword()` para que Laravel sepa dónde está la contraseña.

**Redirección de invitados (`bootstrap/app.php`):** si alguien entra a `/sgc/...` sin sesión, `redirectGuestsTo` guarda un mensaje flash y envía a `login?redirect=/sgc/...` para volver después de autenticarse.

---

## 7. Módulo 2 · Portal público y Listado Maestro

**Controlador:** `SGCController` · **Vista principal:** `sgc::welcome` · **Sin autenticación.**

### Rutas

| Método | URI | Nombre | Función |
|---|---|---|---|
| GET | `/sgc` | `sgc.index` | `index` |
| GET | `/sgc/public/listado-maestro/pdf` | `sgc.public.listado-maestro.pdf` | `listadoMaestroPdfPublico` |
| GET | `/sgc/public/documentos/{id}/detalle` | `sgc.public.documento.detalle` | `documentoDetallePublico` |
| GET | `/sgc/public/documentos/{id}/preview` | `sgc.public.documento.preview` | `documentoPreviewPublico` |
| GET | `/sgc/public/documentos/{id}/pdf` | `sgc.public.documento.pdf` | `documentoPdfPublico` |
| GET | `/sgc/public/versiones/{versionId}/download` | `sgc.public.version.download` | `versionDownloadPublico` |
| GET | `/sgc/public/areas` | `sgc.public.areas` | `areasPublicas` (JSON) |
| GET | `/sgc/public/areas/{areaId}/documentos` | `sgc.public.area.documentos` | `documentosPublicosPorArea` (JSON) |

### Funciones

- **`index()`**: carga documentos **vigentes** con *eager loading* (`with(['proceso','area','tipoDoc','versionVigente',...])` para evitar el problema N+1), procesos, áreas y tipos activos → `view('sgc::welcome', compact(...))`.
- **`areasPublicas()`**: API JSON paginada de **6 en 6** (`paginate(6)`), devuelve `id`, `nombre`, `imagen_url` y metadatos de paginación. La vista `welcome` la consume con `fetch()` (`API_AREAS?page=N`) y anima las tarjetas con `IntersectionObserver`.
- **`documentosPublicosPorArea($areaId)`**: JSON con los documentos vigentes del área; filtros opcionales `proceso_id`, `tipo_doc_id` y búsqueda `q` (código o nombre). Devuelve URLs de vista previa y descarga generadas con `route()`.
- **`documentoDetallePublico($id)`**: arma un arreglo con los datos del documento y **solo sus versiones vigentes** (fechas traducidas a español, nombre estándar de archivo `CODIGO_Nombre_vX.pdf`). Si `?vista=html` devuelve el *partial* `detalle-publico`; si no, JSON.
- **`documentoPreviewPublico($id)`**: vista `public.documento-preview` (visor embebido).
- **`documentoPdfPublico($id)`**: oculta versiones no publicadas, y si `?download=1` registra el acceso en `DocumentoFrecuente` y en bitácora. Delega en `DocumentoPdfGeneratorService::descargarOVisualizar()` (ver sección 18).
- **`versionDownloadPublico($versionId)`**: igual, pero para una versión vigente concreta.
- **`listadoMaestroPdfPublico()`**: genera el **Listado Maestro en PDF**:
  1. Consulta documentos vigentes (filtro opcional por `?proceso=`).
  2. Calcula un **hash SHA-256** sobre los códigos/ids + fecha, y un código de verificación `SGC-LM-XXXXXXXXXX`.
  3. `PdfInstitucionalService::crear('sgc::pdf.listado-maestro', [...])` (DomPDF, carta horizontal, "Página X de Y").
  4. `ProtectorPdfService::proteger($pdf)` → cifra el PDF permitiendo solo imprimir.
  5. Responde como descarga `Listado_Maestro_SGC_SENA_YYYYMMDD.pdf` sin caché.

---

## 8. Módulo 3 · Tableros de control

**Controlador:** `SGCController` · **Middleware:** `auth`, `acceso.modulo:SGC` (admin además requiere `gestionar_roles_permisos`).

| Método | URI | Nombre | Función | Vista |
|---|---|---|---|---|
| GET | `/sgc/dashboard` | `sgc.dashboard` | `dashboard` | (redirige) |
| GET | `/sgc/admin/dashboard` | `sgc.admin.dashboard` | `adminDashboard` | `Admin.Dashboard` |
| GET | `/sgc/resp-calidad/dashboard` | `sgc.resp_calidad.dashboard` | `respCalidadDashboard` | `Resp_Calidad.Dashboard` |
| GET | `/sgc/lider-area/dashboard` | `sgc.lider_area.dashboard` | `liderAreaDashboard` | `Lider_Area.Dashboard` |

- **`dashboard()`** es un **enrutador por rol**: `reflash()` conserva el mensaje de bienvenida y redirige según permisos: admin (`gestionar_roles_permisos`) → admin; `aprobar_solicitud` o `gestionar_versiones` → Responsable de Calidad; resto → Líder de Área.
- **`adminDashboard()`**: KPIs con `count()`: documentos vigentes, solicitudes pendientes (`radicada`, `en_revision`), usuarios activos, roles, documentos que vencen en 30 días (`whereBetween('fecha_proxima_revision', [today(), today()->addDays(30)])`); últimas 5 solicitudes y últimos 6 registros de bitácora.
- **`respCalidadDashboard()`**: KPIs similares + versiones publicadas hoy; bandeja de 5 solicitudes pendientes.
- **`liderAreaDashboard()`**: KPIs del propio líder (documentos vigentes de su área, solicitudes en trámite/aprobadas/rechazadas, formatos `FO-`), sus últimas 5 solicitudes y sus 5 notificaciones (`Notificacion::delModulo('SGC')->deUsuario($id)`).

**Vistas:** usan los *partials* `partials/dashboard/hero`, `kpi` (tarjeta de indicador) y `feature`. El layout incluye el **sidebar según el rol** (`SidebarAdmin`, `SidebarRespCalidad`, `SidebarLider`).

---

## 9. Módulo 4 · Gestión de usuarios

**Controlador:** `Modules/SGC/Http/Controllers/UsuarioController.php`
**Modelos:** `App\Models\User` (tabla `usuarios`), `App\Models\Rol`
**Validación:** `Http/Requests/Usuario/StoreUsuarioRequest.php`, `UpdateUsuarioRequest.php`, regla `Rules/UnicoResponsableCalidadActivo.php`
**Vista:** `Resources/views/Admin/Usuarios/Dashboard.blade.php` (+ `layouts/partials/pagination.blade.php`)
**Middleware del grupo:** `auth`, `acceso.modulo:SGC,gestionar_usuarios`

### 9.1 Rutas

| Método | URI | Nombre | Función |
|---|---|---|---|
| GET | `/sgc/usuarios` | `sgc.usuarios.index` | `index` (listado + filtros + paginación) |
| POST | `/sgc/usuarios` | `sgc.usuarios.store` | `store` (registrar) |
| PUT | `/sgc/usuarios/{user}` | `sgc.usuarios.update` | `update` (editar) |
| DELETE | `/sgc/usuarios/{user}` | `sgc.usuarios.destroy` | `destroy` (eliminar o desactivar) |
| POST | `/sgc/usuarios/{user}/toggle-status` | `sgc.usuarios.toggle-status` | `toggleStatus` (activar/desactivar) |

### 9.2 Dashboard de usuarios: tabla con buscador, filtro y paginador

**¿Es un DataTable?** Visualmente cumple la función de un *datatable* (tabla + búsqueda + filtro + paginación), pero está construido **del lado del servidor**, sin el plugin jQuery DataTables:

**En el controlador (`index`)**:

```php
$query = User::with('rol')->orderBy('id', 'desc');      // eager loading del rol
if (! empty($search)) {
    $query->where(function ($q) use ($search) {         // agrupa los OR entre paréntesis
        $q->where('nombre_completo', 'LIKE', "%{$search}%")
          ->orWhere('nombre_usuario', 'LIKE', "%{$search}%")
          ->orWhere('correo', 'LIKE', "%{$search}%");
    });
}
if (! empty($rolId) && $rolId !== 'all') {
    $query->where('rol_id', $rolId);
}
$users = $query->paginate(10)->withQueryString();       // 10 por página, conserva ?search=&rol_id=
$roles = Rol::orderBy('id')->get();
return view('sgc::Admin.Usuarios.Dashboard', compact('users', 'roles', 'search', 'rolId'));
```

- `paginate(10)` ejecuta dos consultas: un `COUNT(*)` y un `SELECT ... LIMIT 10 OFFSET n` según `?page=`.
- `withQueryString()` hace que los enlaces del paginador **mantengan** la búsqueda y el filtro.

**En la vista**:

- **Buscador y filtro:** un `<form method="GET" action="{{ route('sgc.usuarios.index') }}">` con `<input name="search">` y `<select name="rol_id">` que se envían solos con `onchange="this.form.submit()"`.
- **Tabla:** `@foreach($users as $userItem)` pinta cada fila con nombre, usuario, correo, **badge de rol** (color según `admin`, `resp_calidad`, `lider_area`) y estado activo/inactivo.
- **Paginador:** `{{ $users->links('sgc::layouts.partials.pagination') }}`. Este *partial* personalizado dibuja botones Bootstrap (`pagination pagination-sm`), flechas con Font Awesome, separadores `...`, la página actual activa, y si se borró el último registro de la última página ofrece "Ir a la última página con registros".
- **Acciones por fila:** botón **Editar** (abre modal), formulario oculto **Activar/Desactivar** y formulario oculto **Eliminar** (`@csrf @method('DELETE')`), ambos confirmados con **SweetAlert2** (`Swal.fire({...}).then(r => r.isConfirmed && form.submit())`).
- **Mensajes:** `@include('sgc::partials.flash-alerts')` muestra `session('success'|'error'|'warning')` y los `$errors` de validación.

### 9.3 Registrar un nuevo usuario (flujo completo)

1. **Formulario (vista):** el botón "Nuevo usuario" abre el modal Bootstrap `#modalCreateUser` (`data-bs-toggle="modal"`). Contiene `<form action="{{ route('sgc.usuarios.store') }}" method="POST">` con `@csrf` y los campos `nombre_completo`, `nombre_usuario`, `correo`, `rol_id` (select con `@foreach($roles)`), `activo` y `password`.
2. **Ruta:** `POST /sgc/usuarios` → `sgc.usuarios.store` → `UsuarioController@store`.
3. **Middleware:** `web` verifica el token CSRF → `auth` → `acceso.modulo:SGC,gestionar_usuarios`.
4. **Validación (`StoreUsuarioRequest::rules`)**:
   - `nombre_completo`: requerido, texto, máx. 255.
   - `nombre_usuario`: requerido, **único** en `usuarios.nombre_usuario`.
   - `correo`: requerido, formato email, **único** en `usuarios.correo`.
   - `rol_id`: requerido, `exists:roles,id` y, si el usuario queda activo, la regla **`UnicoResponsableCalidadActivo`**.
   - `password`: requerido, mínimo 8.
   - `activo`: opcional, booleano.
   - `messages()` traduce todos los errores al español.
   - Si algo falla, Laravel redirige atrás con los errores (el controlador **no** se ejecuta).
5. **Regla personalizada `UnicoResponsableCalidadActivo`** (implementa `ValidationRule`): busca si el rol elegido es `resp_calidad` (slug configurable en `config('sgc.rol_responsable_calidad')`); si lo es y ya existe **otro** usuario activo con ese rol, falla con "Ya existe un Responsable de Calidad activo…". Regla de negocio: solo puede haber uno.
6. **Controlador (`store`)**:
   ```php
   $data = $request->validated();                       // solo campos validados
   $data['password_hash'] = Hash::make($request->password);   // bcrypt
   $data['activo'] = $request->boolean('activo', true);
   unset($data['password']);                            // nunca se guarda en texto plano
   $user = User::create($data);                         // INSERT INTO usuarios
   ```
7. **Modelo:** `User::create()` usa *mass assignment* protegido por `$fillable`.
8. **Bitácora:** `Bitacora::registrar('Creación', "Registró nuevo usuario ...", 'usuarios', $user->id, null, [nombre, correo, rol_id], 'exitoso', 'Usuarios')`.
9. **Respuesta:** `redirect()->back()->with('success', 'Usuario registrado exitosamente...')` → vuelve al listado y se muestra la alerta.

### 9.4 Editar un usuario

1. **Vista:** el botón Editar ejecuta `openEditModal({{ json_encode($userItem) }})`: JavaScript llena los campos del modal `#modalEditUser`, cambia el `action` del formulario a `/sgc/usuarios/{id}` y lo abre con `new bootstrap.Modal(...).show()`. El formulario usa `@method('PUT')`.
2. **Ruta:** `PUT /sgc/usuarios/{user}` → `update`.
3. **Validación (`UpdateUsuarioRequest`)**: igual que el registro, pero `unique:usuarios,correo,{id}` **excluye al propio usuario**, la contraseña es **opcional** (`nullable|min:8`) y la regla de Responsable de Calidad ignora al usuario actual.
4. **Controlador:** guarda una "foto" de los datos previos (`$prevData`), si se envió contraseña la vuelve a hashear, actualiza con `$user->update($data)` y registra en bitácora **antes y después**.
5. **Respuesta:** redirect back con "Usuario actualizado exitosamente".

### 9.5 Activar / desactivar (`toggleStatus`)

1. Busca el usuario (`findOrFail` → 404 si no existe).
2. Si se va a **activar**, valida manualmente con `Validator::make(..., [new UnicoResponsableCalidadActivo($id)])` para no tener dos Responsables de Calidad activos.
3. Invierte `activo`, guarda, registra en bitácora y responde "El usuario X ha sido activado/desactivado". Un usuario inactivo **no puede iniciar sesión** y `tieneAccesoModulo()` le devuelve `false`.

### 9.6 Eliminar (`destroy`): borrado seguro

1. **No puedes borrarte a ti mismo:** si `$user->id === auth()->id()` → error + bitácora con resultado `fallido`.
2. **¿Tiene historial?** Revisa bitácora, notificaciones, solicitudes (solicitadas o resueltas), documentos (creados o responsable), versiones (creadas o publicadas) e historial de estados.
3. Si **tiene historial** → **no se borra**, se **desactiva** (`activo = false`) para conservar la trazabilidad institucional, y se avisa con `warning`.
4. Si **no tiene historial** → `$user->delete()` + bitácora. Si aun así la BD lanza `QueryException` por llaves foráneas, se desactiva como respaldo.

---

## 10. Módulo 5 · Roles y permisos

**Controlador:** `RolesPermisosController` · **Modelos:** `Rol`, `Permiso` (pivote `rol_permisos`) · **Validación:** `PermisoSGCRequest`, `AsignarPermisoSGCRequest`
**Vistas:** `Admin/Roles-Permisos/index.blade.php` (matriz), `usuarios.blade.php`
**Middleware:** `auth`, `acceso.modulo:SGC,gestionar_roles_permisos` · **Prefijo:** `/sgc/roles-permisos`, nombre `sgc.roles-permisos.*`

| Método | URI | Nombre | Función |
|---|---|---|---|
| GET | `/` | `index` | Matriz roles × permisos |
| POST | `/permisos` | `permisos.store` | Crear permiso |
| PUT | `/permisos/{permiso}` | `permisos.update` | Editar permiso |
| DELETE | `/permisos/{permiso}` | `permisos.destroy` | Eliminar permiso |
| POST | `/asignar` | `asignar` | Dar permiso a un rol (AJAX) |
| POST | `/quitar` | `quitar` | Quitar permiso a un rol (AJAX) |
| GET | `/usuarios` | `usuarios` | Usuarios con acceso al SGC (paginado 15) |

### Funciones

- **`index()`**: ordena los roles (Admin, Resp. Calidad, Líder, otros) con `orderByRaw("CASE ...")`, trae los permisos del módulo con el *scope* `Permiso::deModulo('SGC')` y las asignaciones actuales con un `join` sobre `rol_permisos`. La vista dibuja una **matriz** donde cada celda es un *switch*.
- **`storePermiso()`**: crea el permiso forzando `modulo = 'SGC'` (`array_merge($request->validated(), ['modulo' => 'SGC'])`) y lo audita.
- **`updatePermiso()` / `destroyPermiso()`**: buscan el permiso **solo dentro del SGC** (`deModulo(...)->findOrFail`), y al eliminar primero borran sus filas en `rol_permisos`.
- **`asignar()`** y **`quitar()`** (flujo AJAX en tiempo real):
  1. En la vista, cada `.permission-switch` tiene `data-rol-id` y `data-permiso-id`. Al cambiar, JavaScript hace `fetch(url, {method:'POST', headers:{'X-CSRF-TOKEN': csrfToken, 'Accept':'application/json'}, body: JSON.stringify({rol_id, permiso_id})})`, eligiendo la ruta `asignar` o `quitar` según si quedó marcado.
  2. `AsignarPermisoSGCRequest` valida que `rol_id` y `permiso_id` existan.
  3. `asignar` usa `DB::table('rol_permisos')->updateOrInsert([...])` (no duplica); `quitar` hace `delete()`.
  4. Bitácora y, como la petición pide JSON (`$request->wantsJson()`), responde `{success, assigned, message}`; la vista muestra un aviso sin recargar la página.
- **`usuariosPorRol()`**: usuarios cuyo rol tiene algún permiso del SGC (`whereHas('rol.permisos', ...)`), paginados.

**Permisos del SGC usados en las rutas:** `consultar_documento`, `crear_documento`, `editar_documento`, `gestionar_usuarios`, `gestionar_roles_permisos`, `gestionar_estructura_documental`, `crear_solicitud`, `consultar_solicitud`, `aprobar_solicitud`, `rechazar_solicitud`, `gestionar_versiones`, `ver_trazabilidad`, `ver_reportes`.

---

## 11. Módulo 6 · Estructura documental

**Controladores:** `EstructuraDocumentalController` (vista), `ProcesoController`, `AreaController`, `TipoDocumentoController`
**Modelos:** `Proceso` (`procesos`), `Area` (`areas`), `TipoDocumento` (`tipos_documento`)
**Validación:** `ProcesoRequest`, `AreaRequest`, `TipoDocumentoRequest` · **Trait:** `RegistraBitacora`
**Vista:** `Admin/EstructuraDocumental/index.blade.php` (pestañas Procesos / Áreas / Tipos, con modales)
**Middleware:** `auth`, `acceso.modulo:SGC,gestionar_estructura_documental`

### Rutas

| Método | URI | Nombre | Función |
|---|---|---|---|
| GET | `/sgc/estructura-documental` | `sgc.estructura-documental.index` | `EstructuraDocumentalController@index` |
| POST / PUT / DELETE | `/sgc/procesos` · `/sgc/procesos/{proceso}` | `sgc.procesos.store/update/destroy` | `ProcesoController` |
| POST | `/sgc/procesos/{proceso}/toggle-status` | `sgc.procesos.toggle-status` | `toggleStatus` |
| POST / PUT / DELETE | `/sgc/areas` · `/sgc/areas/{area}` | `sgc.areas.*` | `AreaController` |
| POST | `/sgc/areas/{area}/toggle-status` | `sgc.areas.toggle-status` | `toggleStatus` |
| POST / PUT / DELETE | `/sgc/tipos-documento` · `/sgc/tipos-documento/{tipo_documento}` | `sgc.tipos-documento.*` | `TipoDocumentoController` |
| POST | `/sgc/tipos-documento/{tipo_documento}/toggle-status` | `sgc.tipos-documento.toggle-status` | `toggleStatus` |

### Relaciones de los modelos

- `Proceso` **hasMany** `Area`, `Documento`, `ListadoMaestro`.
- `Area` **belongsTo** `Proceso`; **hasMany** `Documento`; accesor `imagen_url` (URL pública de la imagen).
- `TipoDocumento` **hasMany** `Documento`.

### Funciones

- **`EstructuraDocumentalController@index`**: `Proceso::withCount(['areas','documentos'])`, `Area::with('proceso')->withCount('documentos')`, `TipoDocumento::withCount('documentos')`. `withCount` agrega columnas `areas_count` / `documentos_count` sin cargar los registros.
- **Route Model Binding:** las rutas usan `{proceso}`, `{area}`, `{tipo_documento}` y los métodos reciben `Proceso $proceso`: Laravel busca el registro por id automáticamente (404 si no existe).
- **`store()`** (los tres controladores siguen el mismo patrón):
  1. Form Request valida (código y nombre únicos, etc.).
  2. Dentro de `DB::transaction`: normaliza `codigo` a MAYÚSCULAS (`strtoupper(trim())`), pone `activo`, crea el registro.
  3. **Áreas:** si llega `imagen`, se guarda con `$request->file('imagen')->store('areas', 'public')`.
  4. `$this->registrar('crear_proceso', 'procesos', $p->id, null, $p->toArray())` (trait) → bitácora.
  5. Redirect back con mensaje.
- **`update()`**: guarda `$antes = $modelo->toArray()`, actualiza y audita antes/después. En áreas, si hay imagen nueva **borra la anterior** del disco.
- **`toggleStatus()`**: invierte `activo` (los inactivos no aparecen en los selects del sistema porque las consultas filtran `where('activo', 1)`).
- **`destroy()`**: **integridad referencial**: no se elimina un proceso con áreas o documentos, un área con documentos ni un tipo con documentos; en ese caso responde `error`.

> Importancia: los **códigos** de proceso, área y tipo forman el código automático de cada documento (ver 12.3).

---

## 12. Módulo 7 · Gestión documental

**Controlador:** `DocumentoController` (inyecta `DocumentoCodigoService` en el constructor)
**Modelos:** `Documento`, `VersionDoc`, `DocumentoFrecuente`, `HistorialEstado`, `ListadoMaestro`, `AlertaRevision`
**Validación:** `StoreDocumentoRequest`, `UpdateDocumentoRequest` · **Action:** `MarcarDocumentoObsoleto`
**Vistas:** `Admin/Documento/GestionDocumentos.blade.php`, `Admin/Documento/create.blade.php`, `Lider_Area/Documentos/documentosVigentes.blade.php`, partials `partials/documento/*`

### 12.1 Rutas

| Método | URI | Nombre | Función | Permiso |
|---|---|---|---|---|
| GET | `/sgc/documentos` | `sgc.documentos.index` | `index` | `consultar_documento` |
| GET | `/sgc/documentos-vigentes` | `sgc.documentosVigentes.index` | `documentosVigentes` | `consultar_documento` |
| GET | `/sgc/documentos/{id}` | `sgc.documentos.show` | `show` | `consultar_documento` |
| GET | `/sgc/documentos/{id}/download` | `sgc.documentos.download` | `download` | `consultar_documento` |
| GET | `/sgc/documentos/create` | `sgc.documentos.create` | `create` | `crear_documento` |
| GET | `/sgc/documentos/siguiente-codigo` | `sgc.documentos.siguiente-codigo` | `siguienteCodigo` (JSON) | `crear_documento` |
| POST | `/sgc/documentos` | `sgc.documentos.store` | `store` | `crear_documento` |
| PUT | `/sgc/documentos/{id}` | `sgc.documentos.update` | `update` | `editar_documento` |
| POST | `/sgc/documentos/{id}/marcar-obsoleto` | `sgc.documentos.marcar-obsoleto` | `marcarObsoleto` | `editar_documento` |
| DELETE | `/sgc/documentos/{id}` | `sgc.documentos.destroy` | `destroy` | `editar_documento` |

> `->where('id', '[0-9]+')` obliga a que `{id}` sea numérico; así `/documentos/create` no choca con `/documentos/{id}`.

### 12.2 Modelo `Documento` (lo más importante)

- `$table = 'documentos'`, timestamps renombrados (`CREATED_AT = 'creado_en'`, `UPDATED_AT = 'actualizado_en'`).
- `casts()`: `estado` → **enum `EstadoDocumento`** (`borrador`, `en_revision`, `vigente`, `obsoleto`), fechas como `date`.
- **Relaciones:** `proceso`, `area`, `tipoDoc`, `responsable`, `creador` (belongsTo); `versiones`, `historialEstados`, `frecuentes`, `alertasRevision`, `solicitudes` (hasMany); `listadoMaestro` (hasOne);
  - `versionActual()` → `hasOne(...)->latestOfMany('id')` (última versión creada);
  - `versionVigente()` → `hasOne(...)->ofMany(['id'=>'max'], fn($q) => $q->where('estado','vigente'))` (última versión **vigente**);
  - `tramitePendiente()` → solicitud `radicada` o `en_revision` del documento.
- **Scopes:** `vigente()`, `obsoleto()`, **`filtrar(array $filtros)`** (búsqueda en código/nombre/descripción + filtros por proceso, área, tipo y estado). Reutilizado por varios controladores.
- **Accesores:** `estado_label`, `estado_badge_class`, `estado_icono`, `version_publica` ("V.2.0").
- **Métodos de negocio:** `esVigente()`, `estaBloqueadoPorTramite()`, `ocultarVersionesNoPublicadas()` (reemplaza la relación `versiones` por solo vigentes/obsoletas para quien no puede ver borradores), `marcarObsoleto(User, motivo)` (valida la transición con el enum, pone `obsoleto`, vuelve obsoletas las versiones vigentes y retira el documento del Listado Maestro).

### 12.3 Código automático del documento (`DocumentoCodigoService`)

Formato: **`PROCESO-AREA-TIPO-NNN`**, por ejemplo `GC-TI-PR-004`.

1. `generar($procesoId, $areaId, $tipoDocId)` obtiene las siglas: `normalizarSigla()` limpia acentos (`Str::ascii`) y símbolos; `obtenerSiglasArea()` usa el código del área (quitando prefijos `AR-`) o, si no tiene, las iniciales del nombre ignorando palabras como "de", "la", "y".
2. `obtenerSiguienteNumero($prefijo)` busca los códigos existentes con ese prefijo y toma el máximo + 1.
3. `sprintf('%s-%03d', ...)` rellena con ceros.
4. `asegurarCodigoUnico()` respeta el código propuesto si no existe; si existe, genera uno nuevo.

En la vista `create`/`GestionDocumentos`, al elegir proceso, área y tipo, JavaScript llama `fetch(route('sgc.documentos.siguiente-codigo') + '?proceso_id=..&area_id=..&tipo_doc_id=..')` y muestra el código sugerido. `siguienteCodigo()` responde `{success, codigo}` o error 400/500.

### 12.4 Registrar documento (`store`), flujo completo

1. **Formulario:** `create.blade.php` (o el modal de `GestionDocumentos`) con `enctype="multipart/form-data"` para subir archivo.
2. **Ruta:** `POST /sgc/documentos` → `store` (permiso `crear_documento`).
3. **Validación `StoreDocumentoRequest`:** `nombre` (máx. 200), `codigo` opcional y único, `numero_version`, `proceso_id`/`area_id`/`tipo_doc_id` con `exists`, `responsable_id` `exists:usuarios,id`, `fecha_elaboracion` fecha, `fecha_proxima_revision` `after_or_equal:fecha_elaboracion`, `archivo` **requerido** `mimes:xlsx,docx,pdf` máx. 25 MB.
4. **Controlador** (todo en `DB::transaction`):
   - Asegura el código único.
   - Guarda el archivo: `$file->storeAs('sgc/documentos', "{codigo}_v{version}_{time}.{ext}", 'public')`.
   - `Documento::create([... 'estado' => 'borrador' ...])` (flujo UML: nace en **Borrador**).
   - `VersionDoc::create([... 'archivo_ruta', 'archivo_nombre', 'archivo_tamano_kb', 'archivo_formato', 'estado' => 'borrador' ...])`.
   - `Bitacora::registrar('registro_documento', ...)`.
5. **Respuesta:** éxito "Documento X registrado. Pendiente de revisión y aprobación". Si algo falla, `catch (\Throwable)`: `Log::error` + `withInput()` + mensaje de error (la transacción se revierte).

### 12.5 Listado de gestión (`index`)

- `Gate::allows('verNoPublicados', Documento::class)` decide si se ven borradores/en revisión; si no, se aplica `->vigente()`.
- `->filtrar([...])->paginate(10)->withQueryString()` (mismo patrón de tabla con paginador que usuarios).
- **"Documentos frecuentes":** top 3 de `DocumentoFrecuente` del usuario ordenado por `total_accesos`; si hay menos de 3, se completa con documentos vigentes.
- Para usuarios sin permiso se llama `->each->ocultarVersionesNoPublicadas()` (*higher order messages* de colecciones).

`documentosVigentes()` es la versión para el **Líder de Área** (solo vigentes).

### 12.6 Ver detalle (`show`)

Carga relaciones, `Gate::authorize('view', $documento)`, registra el acceso frecuente. Con `?vista=admin` o `?vista=lider` devuelve el *partial* HTML `detalle-admin` / `detalle-lider`, que la vista inserta en una pestaña con la función JS `sgcCargarDetalle()` (`partials/scripts-comunes`, usa `fetch` y descarta respuestas viejas si el usuario hace clic en otro documento). Sin `vista` devuelve JSON con el documento y su bitácora.

### 12.7 Editar (`update`)

Valida con `UpdateDocumentoRequest`, actualiza metadatos (nombre, proceso, área, tipo, responsable, descripción, próxima revisión). Si sube un archivo nuevo, **reemplaza el archivo de la versión actual**. Audita antes/después.

### 12.8 Marcar obsoleto (`marcarObsoleto`)

Recibe la *Action* `MarcarDocumentoObsoleto` por inyección: en transacción bloquea el documento, **impide** la acción si tiene una solicitud en trámite (`DomainException`), llama `$documento->marcarObsoleto()` y audita. Responde JSON (AJAX) o redirect; los errores de negocio devuelven 422.

### 12.9 Eliminar (`destroy`)

1. Rechaza si hay solicitudes en trámite.
2. En transacción borra en orden las dependencias: `ListadoMaestro`, `AlertaRevision`, `DocumentoFrecuente`, `HistorialEstado`, desvincula `Solicitud` (`documento_id = null`), `VersionDoc`, y el documento.
3. **Después** de confirmar la transacción elimina los archivos físicos (`Storage::disk('public')->delete`), así no se pierden archivos si la BD falla.

### 12.10 Descargar (`download`)

Autoriza, oculta versiones no publicadas si corresponde, registra el acceso y delega en `DocumentoPdfGeneratorService` (sección 18). `?download=1` fuerza descarga; sin él se visualiza en el navegador.

---

## 13. Módulo 8 · Solicitudes documentales

Es el módulo con la arquitectura más completa: **Controller → Form Request → DTO → Action → Model (máquina de estados) → Event → Listener → Notificador**.

**Controlador:** `SolicitudController` (usa el trait `AuthorizesRequests`)
**Actions:** `RadicarSolicitud`, `IniciarRevisionSolicitud`, `AprobarSolicitud`, `RechazarSolicitud`, `PublicarVersion`
**DTOs:** `RadicarSolicitudDTO`, `AprobarSolicitudDTO`, `RechazarSolicitudDTO`
**Enums:** `TipoSolicitud` (creacion, modificacion, eliminacion), `EstadoSolicitud` (radicada, en_revision, aprobada, rechazada)
**Modelos:** `Solicitud`, `SolicitudHistorial`
**Excepciones:** `DocumentoConSolicitudActiva`, `SolicitudYaResuelta`, `TransicionNoPermitida`, `FalloPublicacion`
**Vistas:** `Lider_Area/Solicitudes/index` y `Detalle`, `Resp_Calidad/Solicitudes/index` y `aprobar`, `Admin/Solicitudes/index` y `Detalle`

### 13.1 Rutas

| Método | URI | Nombre | Función | Permiso |
|---|---|---|---|---|
| GET | `/sgc/solicitudes/create` | `sgc.solicitudes.create` | `create` (redirige y abre modal) | `crear_solicitud` |
| POST | `/sgc/solicitudes` | `sgc.solicitudes.store` | `store` (radicar) | `crear_solicitud` |
| GET | `/sgc/lider-area/solicitudes` | `sgc.lider_area.solicitudes.index` | `indexLiderArea` | `crear_solicitud` |
| GET | `/sgc/lider-area/solicitudes/{id}` | `sgc.lider_area.solicitudes.show` | `showLiderArea` | `crear_solicitud` |
| GET | `/sgc/solicitudes` | `sgc.solicitudes.index` | `index` (bandeja Resp. Calidad) | `aprobar_solicitud` |
| GET | `/sgc/solicitudes/{id}/evaluar` | `sgc.solicitudes.evaluar` | `evaluar` | `aprobar_solicitud \| gestionar_roles_permisos` |
| POST | `/sgc/solicitudes/{id}/enviar-a-revision` | `sgc.solicitudes.enviar-revision` | `enviarARevision` | ídem |
| POST | `/sgc/solicitudes/{id}/aprobar` | `sgc.solicitudes.aprobar` | `aprobar` | ídem |
| POST | `/sgc/solicitudes/{id}/rechazar` | `sgc.solicitudes.rechazar` | `rechazar` | `rechazar_solicitud \| gestionar_roles_permisos` |
| GET | `/sgc/admin/solicitudes` | `sgc.admin.solicitudes.index` | `indexAdmin` | `gestionar_roles_permisos` |
| GET | `/sgc/admin/solicitudes/{id}` | `sgc.admin.solicitudes.show` | `showAdmin` | `gestionar_roles_permisos` |
| GET | `/sgc/solicitudes/{id}` | `sgc.solicitudes.show` | `show` | `consultar_solicitud \| aprobar_solicitud \| gestionar_roles_permisos` |
| GET | `/sgc/solicitudes/{id}/download-adjunto` | `sgc.solicitudes.download-adjunto` | `downloadAdjunto` | `auth` + Policy `view` |

### 13.2 Máquina de estados (`EstadoSolicitud`)

```
RADICADA ──► EN_REVISION ──► APROBADA   (terminal)
   │              └────────► RECHAZADA  (terminal)
   ├────────────────────────► APROBADA
   └────────────────────────► RECHAZADA
```

- `puedeTransicionarA()` define las flechas permitidas; `esTerminal()` (aprobada/rechazada); `esActiva()` (radicada/en_revision).
- `Solicitud::transicionarA($nuevo, $actor, $obs)` valida la transición (lanza `SolicitudYaResuelta` o `TransicionNoPermitida`), cambia el estado, guarda `resuelta_por` y `fecha_resolucion` si es terminal, y escribe una fila en **`solicitud_historial`**.
- El enum también da `etiqueta()`, `etiquetaLider()` ("Con observaciones" en vez de "Rechazada"), `icono()` y `badgeStyle()` para la vista.

### 13.3 Radicar solicitud (Líder de Área), flujo completo

1. **Vista:** `Lider_Area/Solicitudes/index` tiene un modal con: tipo (Creación / Modificación / Eliminación), proceso, área, tipo de documento, documento vigente (para modificar/eliminar), nombre propuesto, descripción del cambio, justificación y **adjunto** (PDF/DOCX). Formulario `POST {{ route('sgc.solicitudes.store') }}` con `enctype="multipart/form-data"`.
2. **Ruta:** `POST /sgc/solicitudes` → `store` (permiso `crear_solicitud`).
3. **Validación `StoreSolicitudRequest`:** `tipo` requerido (acepta variantes con tilde), `proceso_id`/`area_id` existentes, `tipo_doc_id` y `nombre_propuesto` **obligatorios si es creación** (`required_if`), `documento_id` **obligatorio si es modificación/eliminación**, `justificacion` mín. 10 caracteres, `adjunto` `mimes:pdf,docx` máx. 50 MB.
4. **DTO:** `$request->toDTO(auth()->id())` construye un `RadicarSolicitudDTO` (tipado y `readonly`), convirtiendo el texto del tipo con `TipoSolicitud::tryFromLenient()`.
5. **Action `RadicarSolicitud::execute($dto, $user)`** (inyecta `GeneradorNumeroSolicitud` y `DocumentoCodigoService`), dentro de `DB::transaction`:
   - Si es **modificación/eliminación**: bloquea el documento (`lockForUpdate`) y verifica que **no tenga otra solicitud activa**; si la tiene lanza `DocumentoConSolicitudActiva`.
   - Si hay adjunto: calcula **hash SHA-256** (`hash_file`) para integridad y lo guarda en `sgc/solicitudes`.
   - Genera el número: `GeneradorNumeroSolicitud::generar()` → `SOL-SGC-2026-0001` (consecutivo anual con bloqueo).
   - **Creación:** genera código del documento, crea el `Documento` en `borrador` (próxima revisión a un año) y su versión `1.0` en borrador con el adjunto.
   - **Modificación:** calcula la siguiente versión mayor (`1.0 → 2.0`) y crea la nueva versión en borrador.
   - Crea la `Solicitud` en estado `RADICADA` y su primera fila de `SolicitudHistorial`.
   - Bitácora `radicar_solicitud_{tipo}`.
6. **Después de la transacción:** `event(new SolicitudRadicada($solicitud))` y `AnalizarVersionConIA::dispatch($versionId)->afterCommit()` (Job en cola; hoy en modo *stub*, solo deja log si no hay asistente IA configurado).
7. **Listener `NotificarRevisoresDeSolicitudRadicada`:** usa `ResolvedorRevisores` (usuarios activos cuyo rol tiene `aprobar_solicitud`; si no hay, los administradores) y `Notificador::notificarUsuarios()` inserta una notificación por revisor.
8. **Respuesta:** redirect a la bandeja del líder con "Solicitud radicada exitosamente. Número: SOL-SGC-...". Errores de negocio → `withInput()` + mensaje.

### 13.4 Bandejas (listados)

- **`indexLiderArea()`**: solo las solicitudes del usuario (`where('solicitado_por', $userId)`), búsqueda amplia (número, justificación, nombre, fechas con `DATE_FORMAT`, documento), `->filtrar(...)` (scope), KPIs (total, en trámite con `->activas()`, aprobadas, rechazadas) usando `clone` de la consulta base, `paginate(10)->withQueryString()`.
- **`index()`** (Responsable de Calidad): todas las solicitudes, búsqueda por número, solicitante o área.
- **`indexAdmin()`**: supervisión total, filtro `origen=mis_solicitudes`, rango de fechas validado (`fecha_hasta after_or_equal:fecha_desde`).

### 13.5 Evaluar / ver detalle

`show`, `showLiderArea`, `showAdmin` y `evaluar` usan el método privado **`solicitudAutorizada($id)`**: carga relaciones (documento, proceso, área, solicitante, historial...) y aplica `$this->authorize('view', $solicitud)`. Así un líder no puede ver la solicitud de otro cambiando el id en la URL.

### 13.6 Enviar a revisión (`enviarARevision`)

Policy `resolver` → Action `IniciarRevisionSolicitud`: solo desde `RADICADA`; pasa a `EN_REVISION`, cambia el documento y sus versiones de `borrador` a `en_revision`, audita y dispara `SolicitudEnRevision` (notifica al líder).

### 13.7 Aprobar (`aprobar`), flujo completo

1. **Vista:** `Resp_Calidad/Solicitudes/aprobar` → formulario `POST sgc.solicitudes.aprobar` con observaciones (o AJAX).
2. **Controlador:** `authorize('view')`; si ya está resuelta → `409`/warning; `authorize('resolver')`; crea `AprobarSolicitudDTO`.
3. **Action `AprobarSolicitud`** (transacción + `lockForUpdate`):
   - Verifica que no sea terminal y que pueda pasar a `APROBADA`.
   - Según el tipo:
     - **Creación:** publica la versión inicial con `PublicarVersion`.
     - **Modificación:** busca la versión en borrador/en revisión y la publica con `PublicarVersion`.
     - **Eliminación:** `$doc->marcarObsoleto(...)`.
   - `transicionarA(APROBADA)` + bitácora.
   - Tras la transacción: `event(new SolicitudRespondida(...))` → el líder recibe "Tu solicitud fue aprobada y el documento fue publicado".
   - Si algo falla: `Log::error`, `event(new FalloPublicacion(...))` y lanza `FalloPublicacion` ("la transacción fue revertida en su totalidad").
4. **`PublicarVersion`** (reutilizable): vuelve **obsoletas** las demás versiones vigentes, marca la nueva como **vigente** (`publicado_por`, `fecha_publicacion`), pone el documento en vigente, actualiza el **Listado Maestro** (`updateOrCreate`), crea `HistorialEstado` y audita.
5. **Respuesta:** `redirectDespuesDeDictamen()` envía al admin a su consola y al Resp. Calidad a su bandeja.

### 13.8 Rechazar (`rechazar`)

`RechazarSolicitudRequest` exige observaciones; la Action `RechazarSolicitud` además valida mínimo 10 caracteres, devuelve el documento/versiones a `borrador`, hace `transicionarA(RECHAZADA, obs)` y dispara `SolicitudRespondida` (el líder ve el rechazo con observaciones).

### 13.9 Descargar adjunto (`downloadAdjunto`)

Autoriza `view`, busca el archivo en el disco configurado o en `public`, **recalcula el SHA-256** y lo compara con `adjunto_hash`; si no coincide aborta con "Fallo de integridad". Si coincide, descarga con el nombre original.

---

## 14. Módulo 9 · Control de versiones

**Controlador:** `VersionesController` · **Modelo:** `VersionDoc` (`versiones_doc`) · **Servicios:** `DocumentoPdfGeneratorService`, `ExcelInstitucionalService`
**Vistas:** `Admin/Versiones/index.blade.php`, `Admin/Versiones/Historial.blade.php`
**Middleware:** `auth`, `acceso.modulo:SGC,gestionar_versiones` · **Prefijo:** `/sgc/versiones`, nombre `sgc.versiones.*`

| Método | URI | Nombre | Función |
|---|---|---|---|
| GET | `/` | `index` | Tabla de versiones + KPIs |
| GET | `/historial/{documento_id?}` | `historial-view` | Línea de tiempo de un documento |
| POST | `/` | `store` | Registrar nueva versión |
| GET | `/export/excel` | `export.excel` | Exportar a Excel |
| GET | `/documento/{documentoId}/historial` | `historial` | Historial JSON |
| GET | `/{id}` | `show` | Detalle JSON |
| POST | `/{id}/cambiar-estado` | `cambiar-estado` | Cambiar estado |
| GET | `/{id}/download` | `download` | PDF controlado de la versión |

### Funciones

- **`index()`**: KPIs (total, vigentes, obsoletas, últimos 30 días con `Carbon::now()->subDays(30)`), consulta con relaciones anidadas (`documento.proceso`, `documento.area`...), `VersionDoc::filtrar([...])` (búsqueda, estado, proceso, área, tipo, fecha), `paginate(10)`.
- **`show($id)`**: JSON con todos los datos de la versión y su documento (para un modal).
- **`historialView($documentoId)`**: construye una **línea de tiempo** (`$timelineEvents`): por cada versión calcula fecha en español, autor, rol, y clasifica el cambio ("Corrección", "Actualización de contenido", "Creación inicial", "Cambio de estado") analizando palabras de `descripcion_cambio`, con colores para el punto y el badge. Permite filtrar por tipo de cambio.
- **`historialDocumento($id)`**: lo mismo en JSON.
- **`store()`**: valida inline con `$request->validate([...])` (documento existente, número de versión, descripción mín. 5, archivo `pdf,docx,doc,xlsx,xls,pptx,ppt` máx. 20 MB, estado). Rechaza números de versión repetidos. En transacción: guarda el archivo, si la nueva es **vigente** vuelve obsoletas las anteriores, crea la versión, actualiza el documento y el **Listado Maestro**, audita.
- **`cambiarEstado($id)`**: tres caminos:
  - a **vigente** → obsoletas las demás, publica esta, actualiza Listado Maestro y documento;
  - a **obsoleto** → si queda otra vigente, el Listado Maestro apunta a ella; si no, el documento queda obsoleto y se desactiva del listado;
  - a **borrador/en revisión** → si ya no queda ninguna vigente, retira el documento del listado.
  Responde JSON o redirect.
- **`download($id)`**: PDF sellado de esa versión.
- **`exportExcel()`**: aplica los mismos filtros, arma 16 columnas y genera el `.xlsx` con `ExcelInstitucionalService::generar(titulo, columnas, filas, indicadores)` (PhpSpreadsheet: encabezado institucional, logo, tabla con estilo, bordes). Responde como descarga.

**Modelo `VersionDoc`:** `estado` casteado a `EstadoDocumento`; relaciones `documento`, `publicador`, `creador`; scopes `filtrar`, `vigente`, `obsoleto`, `borrador`; accesores `estado_label`, `estado_badge_class`, `estado_icono`; `categoriasCambio()`.

---

## 15. Módulo 10 · Trazabilidad y auditoría

**Controlador:** `TrazabilidadController` · **Modelo:** `Modules\SGC\Models\Bitacora` · **Vista:** `Admin/Trazabilidad/index.blade.php`
**Middleware:** `auth`, `acceso.modulo:SGC,ver_trazabilidad`

| Método | URI | Nombre | Función |
|---|---|---|---|
| GET | `/sgc/trazabilidad` | `sgc.trazabilidad.index` | Tabla filtrable de la bitácora |
| GET | `/sgc/trazabilidad/export` | `sgc.trazabilidad.export` | Exportar Excel o CSV |
| GET | `/sgc/trazabilidad/{id}` | `sgc.trazabilidad.show` | Detalle JSON de un registro |

### Funciones

- **`consultaFiltrada()`** (privada, reutilizada por `index` y `export`, principio DRY): búsqueda en descripción, módulo, acción, entidad, IP y usuario; filtro por **acción normalizada** (por ejemplo "Aprobación" también busca `%aprobar%`); filtro por usuario (id, nombre o "Sistema" = `usuario_id` nulo); filtro por fecha (`hoy` o una fecha). Orden descendente.
- **`index()`**: `paginate(10)->withQueryString()`, lista de usuarios y acciones para los selects.
- **`export()`**: si el total es ≤ `config('sgc.reportes.limite_filas_excel')` (5000) genera **Excel** institucional; si es mayor, genera un **CSV en streaming** (`response()->stream`) con BOM UTF-8, encabezado institucional y `chunk(200)` para no agotar la memoria.
- **`show($id)`**: JSON con usuario, rol, acción, IP, navegador y **datos anteriores / nuevos** (para ver exactamente qué cambió).

**Modelo `Bitacora`:** accesores `usuario_nombre`, `usuario_rol`, `fecha_formateada`, `accion_normalizada` (traduce `registro_documento`, `login_exitoso`... a categorías legibles), `badge_class`; método estático `registrar()`.

---

## 16. Módulo 11 · Reportes e indicadores

**Controlador:** `ReporteController` (final, inyecta `ServicioReportes`)
**Arquitectura:** `GenerarReporteRequest` → `FiltrosReporte` (DTO) → `ServicioReportes` → `RegistroDeReportes` → generador (`Reportes/*Reporte.php`) → `ResultadoReporte` (DTO) → `ExportadorPdf` / `ExportadorExcel` → `ArchivoExportado` (DTO) → `ReporteGenerado` (registro inmutable)
**Vistas:** `Admin/Reportes/index.blade.php`, `reportes/partials/tabla-resultado`, `reportes/pdf/generico|auditoria|layout`, `reportes/historial`
**Middleware:** `auth`, `acceso.modulo:SGC,ver_reportes`

| Método | URI | Nombre | Función |
|---|---|---|---|
| GET | `/sgc/reportes` | `sgc.reportes.index` | Pantalla de reportes |
| POST | `/sgc/reportes/vista-previa` | `sgc.reportes.vista-previa` | Vista previa (JSON + HTML) |
| POST | `/sgc/reportes/exportar` | `sgc.reportes.exportar` | Descargar PDF/XLSX |
| GET | `/sgc/reportes/historial` | `sgc.reportes.historial` | Historial de reportes generados |
| GET | `/sgc/reportes/export/excel` · GET/POST `/sgc/reportes/generar` | `...` | Rutas legadas, redirigen a `index` |

### Tipos de reporte (`TipoReporte`)

| Tipo | Clase generadora | Formatos | ¿Requiere período? |
|---|---|---|---|
| Documentos vigentes | `DocumentosVigentesReporte` | PDF, XLSX | No |
| Próximos a vencer (30 días) | `DocumentosProximosVencerReporte` | PDF, XLSX | No |
| Actividad por proceso | `ActividadPorProcesoReporte` | PDF, XLSX | Sí |
| Auditoría documental | `AuditoriaDocumentalReporte` | **Solo PDF** | Sí |

### Flujo "vista previa" (AJAX)

1. En la vista el usuario elige tipo, formato, fechas y filtros; JS hace `fetch(route('sgc.reportes.vista-previa'), {method:'POST', headers:{'X-CSRF-TOKEN':...}, body: FormData})`.
2. `GenerarReporteRequest` valida (fechas obligatorias si `requierePeriodo()`, `hasta >= desde`, ids existentes) y `toFiltros()` arma el DTO `FiltrosReporte` (con `Carbon` inicio/fin de día).
3. `ServicioReportes::generarVistaPrev()` → `RegistroDeReportes::generar()` → resuelve la clase con `TipoReporte::claseGeneradora()` y `App::make()` → `generar($filtros)` devuelve `ResultadoReporte` (título, columnas, filas, indicadores).
4. Si no hay datos → `ReporteSinDatos`. Si hay: bitácora `generar_reporte`.
5. El controlador responde JSON con el HTML de la tabla (`view(...)->render()`) e indicadores; la vista lo inserta.

### Flujo "exportar"

1. Si es PDF y supera `limite_filas_pdf` (500) → aviso para usar Excel o filtrar.
2. `exportarConManejodeError()` → `exportar()`: valida que el formato sea permitido para el tipo, genera el resultado, elige el exportador con `match` (**Strategy**).
3. **`ExportadorPdf`:** calcula hash SHA-256 del contenido, **código de verificación HMAC** (`FirmaDelSistema::calcularCodigoVerificacion`, formato `XXXX-XXXX-XXXX` con la `APP_KEY`), pie de firma con usuario y fecha, renderiza con DomPDF; el de auditoría además se **protege** con contraseña de propietario.
4. **`ExportadorExcel`:** PhpSpreadsheet con período, indicadores y fila de totales.
5. Guarda un **`ReporteGenerado`** (inmutable: tipo, formato, filtros, hash, código, usuario, resultado) y bitácora `exportar_reporte`.
6. Responde el archivo con `Content-Disposition: attachment`. Excepciones específicas (`FormatoNoPermitidoParaReporte`, `ReporteSinDatos`, `FalloGeneracionReporte`) se convierten en mensajes amigables.

---

## 17. Módulo 12 · Notificaciones

**Controlador:** `NotificacionController` · **Modelo:** `App\Models\Notificacion` (`notificaciones`) · **Servicio:** `NotificadorBD` (implementa `Notificador`)
**Enum:** `TipoNotificacionSgc` · **Policy:** `NotificacionPolicy` · **View Composer:** `NotificacionesComposer`
**Middleware:** `auth`, `acceso.modulo:SGC`

| Método | URI | Nombre | Función |
|---|---|---|---|
| GET | `/sgc/notificaciones` | `sgc.notificaciones.index` | Igual que `resumen` |
| GET | `/sgc/notificaciones/resumen` | `sgc.notificaciones.resumen` | JSON: no leídas + últimas 10 |
| GET | `/sgc/notificaciones/todas` | `sgc.notificaciones.todas` | Vista paginada (20) |
| POST | `/sgc/notificaciones/{id}/leer` | `sgc.notificaciones.leer` | Marcar una como leída |
| POST | `/sgc/notificaciones/leer-todas` | `sgc.notificaciones.leer-todas` | Marcar todas |

### ¿Cómo funciona la campanita?

1. `NavbarAdmin.blade.php` llama `cargarNotificaciones()` al cargar y cada **30 segundos** con `setInterval` (se pausa si la pestaña está oculta, `document.hidden`), y al abrir el menú.
2. `fetch(route('sgc.notificaciones.resumen'))` → JSON `{unread_count, notificaciones:[{titulo, mensaje, tiempo, icon_class, url...}]}` (los accesores `tiempo_relativo`, `icon_class`, `url_destino` del modelo arman el texto "hace 5 min", el icono y el enlace).
3. Al hacer clic: `fetch('/sgc/notificaciones/{id}/leer', {method:'POST', 'X-CSRF-TOKEN'})` → `Gate::authorize('update', $notif)` (solo el dueño) → `marcarLeida()`.
4. "Marcar todas": `update(['leida' => true, 'leida_en' => now()])` sobre las no leídas del usuario.

### ¿Quién crea las notificaciones?

- Listeners de eventos de solicitudes (sección 13) mediante `Notificador`.
- El comando programado **`sgc:alertar-revisiones`** (`AlertarRevisionesCommand`), que corre **diariamente** (registrado en `SGCServiceProvider`): busca documentos vigentes con `fecha_proxima_revision` en 30 días o menos, obtiene los revisores y crea una alerta "Documento por vencer" **solo si no hay ya una sin leer** para ese documento (idempotente). Requiere el scheduler de Laravel (`php artisan schedule:run`).

---

## 18. Generación de PDF controlado

Servicio central: **`DocumentoPdfGeneratorService::descargarOVisualizar($documento, $version, $forzarDescarga)`**, usado por documentos, versiones y el portal público.

1. Determina la versión (la indicada, la vigente o la última) y arma el nombre `CODIGO_Nombre_vX.pdf`.
2. Busca el archivo en los discos `public` o `local`.
3. Si **no es PDF** (Word/Excel), `WordToPdfConverterService::convertWordToPdf()` lo convierte ejecutando un script **PowerShell** con `Symfony\Process` (usa Microsoft Office), y guarda el resultado en caché (`storage/app/private/sgc/pdf_cache`, clave = sha1 de ruta + fecha de modificación).
4. **`SelladorPdfService::sellar()`** (TCPDF + FPDI): importa cada página, la reduce para dejar espacio, dibuja **encabezado** con la ficha "Código | Versión | Fecha | Estado", **pie** y **marca de agua** "COPIA CONTROLADA" (o "DOCUMENTO OBSOLETO"), y aplica **protección** (no modificar, no copiar, no extraer) con contraseña de propietario derivada de `APP_KEY`.
5. Si no hay archivo físico, genera un PDF de respaldo desde la vista `sgc::pdf.documento` con DomPDF.
6. Responde `inline` (ver) o `attachment` (descargar).

Otros servicios: `PdfInstitucionalService` (DomPDF tamaño carta horizontal, fuente DejaVu Sans, numeración "Página X de Y", sin recursos remotos), `ProtectorPdfService` (cifrado de PDFs de DomPDF permitiendo solo imprimir), `FirmaDelSistema` (hash y código HMAC de verificación).

---

## 19. Componentes de interfaz reutilizables

| Componente | Ubicación | Uso |
|---|---|---|
| Layout maestro | `layouts/master.blade.php` | Carga CSS/JS, navbar, sidebar por rol, `@yield('content')`, alertas SweetAlert2 de sesión. Cada vista hace `@extends('sgc::layouts.master')` y `@section('content')`. |
| Navbar | `layouts/NavbarAdmin.blade.php` | Usuario, campanita de notificaciones (polling). |
| Sidebars | `SidebarAdmin`, `SidebarRespCalidad`, `SidebarLider` | Menú según rol. |
| Paginador | `layouts/partials/pagination.blade.php` | Paginador Bootstrap personalizado para `->links()`. |
| Alertas | `partials/flash-alerts.blade.php` | Mensajes `success/error/warning/info` y errores de validación. |
| Scripts comunes | `partials/scripts-comunes.blade.php` | `sgcCargarDetalle()` (carga parciales con `fetch` y activa pestañas). |
| KPI / Hero / Feature | `partials/dashboard/*` | Tarjetas de los dashboards. |
| Detalle de documento | `partials/documento/detalle-*`, `historial-*` | Parciales HTML por rol (admin, líder, público). |
| `<x-sgc::badge-estado>` | `View/Components/BadgeEstado.php` + `components/badge-estado.blade.php` | Componente de **clase**: recibe un estado (enum o texto) y pinta el badge con etiqueta, clase e icono del enum. |

---

## 20. Pruebas automatizadas

Carpeta `Modules/SGC/Tests/Feature`, una clase por documento de casos de prueba del proyecto (`casos-de-prueba/CP_SGC_XX_*.xlsx`): `CP01AutenticacionTest`, `CP02PortalPublicoTest`, `CP03TablerosTest`, `CP04DocumentosTest`, `CP05SolicitudesTest`, `CP06VersionesTest`, `CP07EstructuraTest`, `CP08RolesPermisosTest`, `CP09UsuariosTest`, `CP10TrazabilidadTest`, `CP11ReportesTest`, `CP12NotificacionesTest`. Todas heredan de `SgcTestCase` (crea roles, permisos y usuarios de prueba). Se ejecutan con `php artisan test` (PHPUnit).

---

## 21. Tabla resumen de rutas

Todas las rutas del módulo tienen prefijo `/sgc` y nombre `sgc.` (`Route::prefix('sgc')->name('sgc.')`). Para ver la lista real en tu equipo: `php artisan route:list --path=sgc`.

| # | Módulo | Middleware | Controlador |
|---|---|---|---|
| 1 | Portal público | ninguno | `SGCController` |
| 2 | Dashboards | `auth`, `acceso.modulo:SGC` (admin: `gestionar_roles_permisos`) | `SGCController` |
| 3 | Documentos | `auth` + `consultar_documento` / `crear_documento` / `editar_documento` | `DocumentoController` |
| 4 | Usuarios | `auth` + `gestionar_usuarios` | `UsuarioController` |
| 5 | Roles y permisos | `auth` + `gestionar_roles_permisos` | `RolesPermisosController` |
| 6 | Estructura documental | `auth` + `gestionar_estructura_documental` | `EstructuraDocumentalController`, `ProcesoController`, `AreaController`, `TipoDocumentoController` |
| 7 | Solicitudes | `auth` + `crear_solicitud` / `aprobar_solicitud` / `rechazar_solicitud` / `consultar_solicitud` | `SolicitudController` |
| 8 | Versiones | `auth` + `gestionar_versiones` | `VersionesController` |
| 9 | Trazabilidad | `auth` + `ver_trazabilidad` | `TrazabilidadController` |
| 10 | Reportes | `auth` + `ver_reportes` | `ReporteController` |
| 11 | Notificaciones | `auth`, `acceso.modulo:SGC` | `NotificacionController` |
| — | Login / logout | `web` | `AuthenticatedSessionController` (núcleo ERP) |
| — | API | `auth:sanctum`, prefijo `api/v1/sgc` | (preparada, sin endpoints) |

---

### Glosario rápido

- **Eager loading (`with`)**: cargar relaciones en pocas consultas para evitar el problema N+1.
- **Scope**: filtro reutilizable del modelo (`scopeFiltrar` → `->filtrar()`).
- **Cast**: conversión automática de columnas (texto ↔ enum, fecha ↔ Carbon).
- **Mass assignment / `$fillable`**: lista de campos que se pueden llenar con `create()`/`update()`.
- **Route Model Binding**: Laravel convierte `{area}` en un objeto `Area`.
- **Form Request**: clase dedicada a validar una petición.
- **Policy / Gate**: reglas de autorización por objeto.
- **DTO**: objeto simple e inmutable para transportar datos entre capas.
- **Action**: clase con un único método `execute()` que implementa un caso de uso.
- **Event / Listener**: patrón Observer para reaccionar a hechos del dominio.
- **CSRF**: token que evita que otro sitio envíe formularios en nombre del usuario.
