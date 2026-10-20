# ARQUITECTURA DE SOFTWARE Y TEORÍA DE PROGRAMACIÓN ORIENTADA A OBJETOS (POO)
## Módulo SGC (Sistema de Gestión de Calidad) — ERP SENA Empresa CEFA

---

## 1. INTRODUCCIÓN Y FILOSOFÍA DE DISEÑO

El desarrollo tradicional en frameworks MVC frecuentemente cae en el antipatrón de **Controladores Gordos (*Fat Controllers*)** y **Modelos Dios (*God Models*)**, donde la lógica de negocio, las validaciones, el acceso a datos y las notificaciones se mezclan en una única función de 200 líneas.

En la refactorización e implementación del flujo documental del módulo SGC se aplicó una **Arquitectura en Capas orientada al Dominio**, apalancada en los cuatro pilares fundamentales de la Programación Orientada a Objetos (**POO**) y en los cinco principios **SOLID**.

```
  ┌─────────────────────────────────────────────────────────────┐
  │                 CAPA DE ENTRADA / HTTP                      │
  │     (Rutas, FormRequests, Controladores Delgados)          │
  └──────────────────────────────┬──────────────────────────────┘
                                 │ Convierte HTTP en DTOs
                                 ▼
  ┌─────────────────────────────────────────────────────────────┐
  │                   CAPA DE APLICACIÓN                        │
  │        (Actions: Radicar, Aprobar, Rechazar, Publicar)      │
  │          - Orquestación de Casos de Uso                     │
  │          - Transacciones Atómicas (DB::transaction)         │
  └──────────────┬───────────────────────────────┬──────────────┘
                 │                               │
    Usa Interfaces/Contratos           Dispara Eventos Post-Commit
                 ▼                               ▼
  ┌──────────────────────────────┐ ┌────────────────────────────┐
  │      SERVICIOS / CONTRATOS   │ │    EVENTOS & LISTENERS     │
  │ (Notificador, Resolvedor, IA)│ │ (Notificar revisor, líder) │
  └──────────────┬───────────────┘ └────────────────────────────┘
                 │
                 ▼
  ┌─────────────────────────────────────────────────────────────┐
  │                   CAPA DE DOMINIO                           │
  │ - Enums con lógica de transición (EstadoSolicitud, Doc)     │
  │ - Excepciones de Dominio Tipadas                            │
  │ - Modelos Eloquent delgados con métodos de intención        │
  │ - Reglas de Invariante de Negocio (Validation Rules)        │
  └─────────────────────────────────────────────────────────────┘
```

---

## 2. PILARES POO Y PRINCIPIOS SOLID APLICADOS

### 2.1 Los 4 Pilares de POO

1. **Encapsulamiento:**  
   Los datos internos de las entidades no se manipulan de forma arbitraria con `$solicitud->estado = 'aprobada'`. En su lugar, se exponen métodos de intención de dominio como `$solicitud->marcarAprobada($usuario, $obs)` que protegen las invariantes y validan que el estado actual permita la transición.
2. **Abstracción:**  
   Las acciones de negocio no conocen si las notificaciones se guardan en MySQL, se envían por correo o se transmiten por WebSockets. Interactúan únicamente con la interfaz abstracta `Notificador`.
3. **Polimorfismo:**  
   Diferentes implementaciones pueden satisfacer un mismo contrato. Por ejemplo, `ResolvedorRevisoresPorPermiso` implementa `ResolvedorRevisores`, y `NotificadorBD` implementa `Notificador`. El sistema puede intercambiar la implementación sin tocar una sola línea de las acciones.
4. **Herencia y Composición (Favorecer Composición sobre Herencia):**  
   En vez de crear clases gigantes mediante herencia, las acciones (`RadicarSolicitud`, `AprobarSolicitud`) se componen inyectando servicios especializados (`GeneradorNumeroSolicitud`, `PublicarVersion`, `DocumentoCodigoService`).

---

### 2.2 Principios SOLID en el Código

- **S — Single Responsibility Principle (Responsabilidad Única):**  
  Cada clase tiene una sola razón para cambiar:
  - `RadicarSolicitud`: únicamente orquesta el alta de una solicitud y sus versiones iniciales.
  - `GeneradorNumeroSolicitud`: únicamente calcula y formatea el correlativo `SOL-AAAA-NNNN`.
  - `SolicitudPolicy`: únicamente decide quién tiene autorización sobre un recurso.
- **O — Open/Closed Principle (Abierto/Cerrado):**  
  El sistema está abierto a extensión pero cerrado a modificación. Si en el futuro se incorpora un asistente IA mediante Ollama local o Gemini en la nube, se crea una clase que implemente `Contracts\AsistenteIA` y se enlaza en el `ServiceProvider`, sin modificar el controlador ni las acciones.
- **L — Liskov Substitution Principle (Sustitución de Liskov):**  
  Cualquier clase que implemente `Contracts\Notificador` puede sustituir a `NotificadorBD` sin alterar el comportamiento esperado del sistema.
- **I — Interface Segregation Principle (Segregación de Interfaces):**  
  En lugar de una interfaz gigantesca con métodos de bitácora, notificaciones, IA y consecutivos, se definieron contratos pequeños y especializados (`Notificador`, `ResolvedorRevisores`, `AsistenteIA`).
- **D — Dependency Inversion Principle (Inversión de Dependencias):**  
  Los módulos de alto nivel (como los Listeners o las Actions) dependen de abstracciones (`Contracts\Notificador`, `Contracts\ResolvedorRevisores`), nunca de detalles concretos de la base de datos. Laravel resuelve estas dependencias automáticamente mediante el Contenedor de Inversión de Control (IoC).

---

## 3. MAPA DE NUEVAS CARPETAS EN `Modules/SGC`

```
Modules/SGC/
├── Actions/                    # Casos de uso atómicos ejecutables (Patrón Action)
├── Console/                    # Comandos Artisan programados (Scheduler)
├── Contracts/                  # Interfaces abstractas del módulo (DIP)
├── DTOs/                       # Data Transfer Objects inmutables (Tipado fuerte)
├── Enums/                      # Enums nativos de PHP 8.2+ con métodos de dominio
├── Events/                     # Eventos de dominio disparados tras el commit
├── Exceptions/                 # Excepciones de negocio personalizadas
├── Http/
│   ├── Controllers/            # Controladores delgados (Slim Controllers)
│   ├── Requests/               # FormRequests de validación y autorización
│   └── ViewComposers/          # Proveedores de datos para vistas
├── Jobs/                       # Tareas asíncronas en segundo plano (Worker)
├── Listeners/                  # Manejadores desacoplados de eventos (Side Effects)
├── Models/                     # Modelos Eloquent con métodos de intención
├── Policies/                   # Reglas de autorización a nivel de registro
├── Rules/                      # Reglas de validación de invariantes de negocio
├── Services/                   # Servicios de soporte de dominio
└── Tests/                      # Pruebas automatizadas (Unitarias y de Feature)
```

---

## 4. DESGLOSE DETALLADO DE ARCHIVOS Y SU CONTENIDO

### 4.1 Carpeta `Enums/` (Tipos de Dominio y Máquinas de Estado)
Los Enums nativos de PHP reemplazan las cadenas mágicas (*magic strings*) dispersas por el código, proporcionando seguridad en tiempo de compilación y autocompletado.

#### 1. `EstadoSolicitud.php`
- **Propósito:** Modela el ciclo de vida de una solicitud documental (`RADICADA`, `EN_REVISION`, `APROBADA`, `RECHAZADA`).
- **Lógica interna:**
  - `puedeTransicionarA(EstadoSolicitud $nuevoEstado): bool`: Define las transiciones legales. Por ejemplo, de `APROBADA` o `RECHAZADA` (estados terminales) no se puede cambiar a ningún otro.
  - `tryFromLenient(?string $valor): ?self`: Mecanismo retrocompatible que normaliza cadenas legadas como `'pendiente'` al valor formal `RADICADA`.
  - `badgeColor()` y `label()`: Métodos de presentación para renderizar en las vistas sin lógica condicional en Blade.

#### 2. `EstadoDocumento.php`
- **Propósito:** Representa el estado legal de un documento y de sus versiones (`BORRADOR`, `EN_REVISION`, `VIGENTE`, `OBSOLETO`).
- **Lógica interna:**
  - `puedePublicarse(): bool`: Valida si el documento/versión puede pasar a `VIGENTE`.
  - Regla estricta: `BORRADOR` no puede saltar directamente a `VIGENTE` sin haber sido aprobado en el flujo formal.

#### 3. `TipoSolicitud.php`
- **Propósito:** Tipifica los requerimientos del Líder de Área (`CREACION`, `MODIFICACION`, `ELIMINACION`).
- **Lógica interna:** Soporta acentos y normalización tolerante a mayúsculas/minúsculas (`Creación` → `CREACION`).

#### 4. `TipoNotificacionSgc.php`
- **Propósito:** Cataloga las alertas del módulo (`SOLICITUD_RADICADA`, `SOLICITUD_EN_REVISION`, `SOLICITUD_APROBADA`, `SOLICITUD_RECHAZADA`, `ALERTA_REVISION`, `FALLO_PUBLICACION`).
- **Lógica interna:** Asocia a cada tipo su clase de icono FontAwesome y color hexadecimal representativo.

---

### 4.2 Carpeta `DTOs/` (Data Transfer Objects)
Clases inmutables con propiedades `readonly` que transfieren datos desde el exterior (HTTP Requests) hacia el interior (Actions), eliminando la dependencia de arreglos asociativos no tipados (`$data['campo']`).

#### 1. `RadicarSolicitudDTO.php`
- **Contenido:** Propiedades fuertemente tipadas:
  - `TipoSolicitud $tipo`
  - `int $solicitadoPor`
  - `string $justificacion`
  - `?string $nombrePropuesto`
  - `?int $documentoId` (para modificación/eliminación)
  - `?UploadedFile $archivo`
  - `?int $procesoId`, `?int $areaId`, `?int $tipoDocId`
- **Ventaja:** Si un parámetro falta o no coincide de tipo, PHP lanza un `TypeError` inmediato antes de tocar la base de datos.

#### 2. `AprobarSolicitudDTO.php` y `RechazarSolicitudDTO.php`
- **Contenido:** Encapsulan los datos de resolución: usuario resolutor y observaciones obligatorias (en rechazo) u opcionales (en aprobación).

---

### 4.3 Carpeta `Exceptions/` (Excepciones de Dominio)
Permiten expresar fallos de reglas de negocio como conceptos de primer nivel en lugar de usar códigos de error numéricos o excepciones genéricas `Exception`.

- **`TransicionNoPermitida.php`:** Lanzada cuando se intenta un cambio de estado ilegal (ej. saltar de borrador a vigente sin aprobación). Mensaje: *"No se puede saltar estados del flujo documental."*
- **`DocumentoConSolicitudActiva.php`:** Protege contra solicitudes concurrentes sobre un mismo documento. Mensaje: *"Ya existe una solicitud en trámite sobre este documento."*
- **`SolicitudYaResuelta.php`:** Lanzada si se intenta aprobar o rechazar una solicitud que ya estaba en estado terminal. Mensaje: *"Esta solicitud ya fue resuelta y no puede modificarse."*
- **`FalloPublicacion.php`:** Maneja contingencias críticas durante la transacción de publicación, garantizando rollback y notificando al administrador.

---

### 4.4 Carpeta `Contracts/` (Interfaces / Inversión de Dependencias)
Definen **qué** debe hacerse sin acoplarse al **cómo** se hace.

- **`Notificador.php`:** Declara métodos como `notificarUsuario()`, `notificarUsuarios()` y `enviar()`.
- **`ResolvedorRevisores.php`:** Declara el método `obtenerRevisores(): Collection` para consultar dinámicamente quiénes deben evaluar solicitudes.
- **`AsistenteIA.php`:** Declara la firma para la generación de resúmenes ejecutivos y análisis semántico de versiones documentales.

---

### 4.5 Carpeta `Services/` (Lógica de Soporte de Dominio)
Clases utilitarias con responsabilidades bien delimitadas:

- **`GeneradorNumeroSolicitud.php`:**  
  Genera identificadores correlativos como `SOL-2026-0001`. Utiliza consultas de bloqueo para evitar duplicados cuando dos líderes radican simultáneamente en el mismo milisegundo.
- **`ResolvedorRevisoresPorPermiso.php`:**  
  Consulta la base de datos buscando usuarios activos que posean el permiso `aprobar_solicitud` del módulo SGC. Si no existe ninguno, registra un `Log::warning` y notifica a los administradores para que configuren los roles, evitando que la solicitud quede huérfana.
- **`NotificadorBD.php`:**  
  Implementa `Contracts\Notificador`. Inserta registros en la tabla compartida `notificaciones` garantizando siempre el atributo `modulo = 'SGC'` y persistiendo referencias a la entidad relacionada.
- **`DocumentoCodigoService.php`:**  
  Calcula el código oficial correlativo institucional del documento (ej. `POL-DIR-001`) a partir del proceso, área y tipo de documento.

---

### 4.6 Carpeta `Actions/` (Casos de Uso del Negocio — Patrón Action)
Cada Action representa un **verbo** del negocio y contiene la lógica de orquestación transaccional:

#### 1. `RadicarSolicitud.php`
- **Operación:**
  1. Abre `DB::transaction`.
  2. Valida la integridad del archivo subido (PDF/DOCX máx 50MB) y computa su huella **SHA-256**.
  3. Si es modificación o eliminación, aplica bloqueo pesimista (`lockForUpdate`) sobre el documento y valida que no tenga otra solicitud activa.
  4. Genera el consecutivo único `SOL-AAAA-NNNN`.
  5. Crea el documento y/o la versión en estado `BORRADOR`.
  6. Crea el registro de la solicitud en estado `RADICADA` y escribe en la `Bitacora`.
  7. Registra el primer hito en `solicitud_historial`.
  8. Tras el commit exitoso (`afterCommit`), dispara el evento `SolicitudRadicada`.

#### 2. `IniciarRevisionSolicitud.php`
- **Operación:** Pasa la solicitud de `RADICADA` a `EN_REVISION` y el documento/versión a `EN_REVISION`. Persiste el cambio en el historial y dispara `SolicitudEnRevision`.

#### 3. `AprobarSolicitud.php` y `PublicarVersion.php`
- **Operación:** La más crítica del sistema.
  1. Aplica `lockForUpdate` sobre la solicitud, el documento y la versión vigente actual.
  2. Valida transiciones permitidas.
  3. Llama a `PublicarVersion`: convierte la nueva versión a `VIGENTE` y, en la **misma consulta atómica**, marca cualquier versión previa como `OBSOLETA`, asegurando la regla: **siempre una y solo una versión vigente por documento**.
  4. Marca la solicitud como `APROBADA` registrando `resuelta_por` y fecha de resolución.
  5. Si cualquier paso falla, se ejecuta un rollback total y se lanza `FalloPublicacion`.

#### 4. `RechazarSolicitud.php`
- **Operación:** Exige observaciones justificadas (mínimo 10 caracteres). En solicitudes de modificación, la versión previa que ya era vigente permanece pública e inalterada.

#### 5. `MarcarDocumentoObsoleto.php`
- **Operación:** Permite la desincorporación controlada de un documento vigente, marcándolo como obsoleto y registrando la fecha de salida.

---

### 4.7 Carpeta `Events/` y `Listeners/` (Efectos Secundarios Asíncronos)
Separan la lógica principal de sus consecuencias (como el envío de notificaciones):

- **`SolicitudRadicada` (`ShouldDispatchAfterCommit`):**  
  Se despacha solo cuando la transacción en la base de datos se confirmó exitosamente. Su listener `NotificarRevisoresDeSolicitudRadicada` resuelve a los revisores y les crea la notificación en la campanita.
- **`SolicitudRespondida`:**  
  Notifica al Líder de Área si su solicitud fue aprobada (documento publicado) o rechazada (incluyendo las observaciones del revisor).
- **`FalloPublicacion`:**  
  Alerta de inmediato al Administrador del sistema si ocurrió un problema de consistencia durante la aprobación.

---

### 4.8 Carpeta `Policies/` y `Rules/` (Seguridad y Reglas de Negocio)

- **`SolicitudPolicy.php`:**  
  Controla la visibilidad y operación por registro:
  - `view`: El Líder de Área solo puede ver sus propias solicitudes (`solicitado_por == auth()->id()`). El Revisor puede ver toda la cola.
  - `evaluar`: Solo usuarios con permiso de aprobación/rechazo pueden intervenir una solicitud y solo si se encuentra activa (`radicada` o `en_revision`).
- **`NotificacionPolicy.php`:**  
  Impide que un usuario A consulte o marque como leídas las notificaciones de un usuario B.
- **`Rules/UnicoResponsableCalidadActivo.php`:**  
  Regla de validación reutilizable que garantiza la invariante de negocio: *"Solo puede existir un Responsable de Calidad activo en el sistema."*

---

### 4.9 Controladores Delgados (`Http/Controllers/`)

Los controladores `SolicitudController` y `NotificacionController` no contienen lógica de base de datos ni condicionales de negocio. Su estructura responde estrictamente al patrón:

```php
public function store(StoreSolicitudRequest $request, RadicarSolicitud $action): RedirectResponse
{
    // 1. Recibir datos ya validados por el FormRequest
    $dto = $request->toDTO();

    // 2. Delegar la orquestación a la Action
    $solicitud = $action->execute($dto, auth()->user());

    // 3. Responder al usuario
    return redirect()->route('sgc.lider_area.solicitudes.index')
        ->with('success', "Solicitud radicada exitosamente. Número de solicitud: {$solicitud->numero}");
}
```

---

## 5. DIAGRAMA DE FLUJO DE DATOS Y OBJETOS (EJEMPLO: RADICACIÓN)

```
[Líder de Área en Navegador]
           │
           │ HTTP POST /sgc/solicitudes (con PDF adjunto)
           ▼
[StoreSolicitudRequest] ──> Valida MIME (pdf/docx), peso (máx 50MB) y campos obligatorios
           │
           │ toDTO()
           ▼
[RadicarSolicitudDTO] ──> Objeto inmutable tipado
           │
           ▼
[SolicitudController::store()] ──> Inyecta el DTO en la Action
           │
           ▼
[RadicarSolicitud (Action)]
     ├── Inicia DB::transaction
     ├── Llama a GeneradorNumeroSolicitud ──> "SOL-2026-0001"
     ├── Calcula SHA-256 y almacena en storage/app/private/
     ├── Crea Documento en EstadoDocumento::BORRADOR
     ├── Crea VersionDoc 1.0 en EstadoDocumento::BORRADOR
     ├── Crea Solicitud en EstadoSolicitud::RADICADA (Sin asignado_a)
     ├── Inserta primer registro en SolicitudHistorial
     ├── Inserta auditoría inmutable en Bitacora (modulo='SGC')
     └── Confirma DB::commit
           │
           ▼
[Evento: SolicitudRadicada] ──> (Disparado post-commit)
           │
           ▼
[Listener: NotificarRevisoresDeSolicitudRadicada]
     ├── ResolvedorRevisoresPorPermiso ──> Obtiene IDs de revisores activos
     └── NotificadorBD ──> Inserta notificación con modulo='SGC'
           │
           ▼
[Campanita del Revisor] ──> Polling reactivo detecta nueva notificación y muestra badge
```

---

## 6. BENEFICIOS OBTENIDOS CON ESTA ARQUITECTURA

1. **Testabilidad al 100%:**  
   Al separar la lógica en Actions y DTOs, se pueden escribir pruebas unitarias y de integración simulando componentes (`Event::fake()`, `Storage::fake()`, mocks de interfaces) sin necesidad de levantar navegadores ni depender de datos manuales.
2. **Cero Duplicación de Código:**  
   La lógica para hacer vigente una versión y marcar la anterior como obsoleta vive en una sola clase (`PublicarVersion`). Es reutilizada tanto por la aprobación de solicitudes del líder como por la publicación directa del responsable de calidad.
3. **Mantenibilidad y Escalabilidad:**  
   Si la regla para calcular el código de documento cambia, únicamente se modifica `DocumentoCodigoService`. Si se decide enviar notificaciones por correo o Telegram, únicamente se crea un nuevo `NotificadorEmail` que implemente `Contracts\Notificador`.
4. **Seguridad y Robustez Transaccional:**  
   El uso de transacciones atómicas con bloqueo pesimista (`lockForUpdate`) previene que dos usuarios publiquen o modifiquen el mismo documento simultáneamente, eliminando condiciones de carrera (*race conditions*).
