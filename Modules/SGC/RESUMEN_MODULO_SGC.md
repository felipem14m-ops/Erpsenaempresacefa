# 📋 Resumen Integral y Análisis Técnico — Módulo SGC (Sistema de Gestión de Calidad)

> **ERP SENA Empresa — Centro de Formación Agroindustrial La Angostura (CFA)**  
> **Ubicación:** `Modules/SGC`  
> **Framework:** Laravel 11 / 12 / 13 (Modular via `nwidart/laravel-modules`) | **PHP:** 8.2+ / 8.3  
> **Arquitectura:** MVC Modular + Action-Domain Pattern + Servicios Especializados + Control de Acceso RBAC

---

## 📑 Tabla de Contenidos
1. [Visión General del Módulo](#1-visión-general-del-módulo)
2. [Matriz de Roles y Perfiles del Sistema](#2-matriz-de-roles-y-perfiles-del-sistema)
3. [Funcionalidades Principales y Módulos Internos](#3-funcionalidades-principales-y-módulos-internos)
4. [Ciclo de Vida Documental y Flujos de Trabajo](#4-ciclo-de-vida-documental-y-flujos-de-trabajo)
5. [Estructura del Portal Público (Listado Maestro)](#5-estructura-del-portal-público-listado-maestro)
6. [Arquitectura de Base de Datos y Modelos](#6-arquitectura-de-base-de-datos-y-modelos)
7. [Capa de Lógica de Negocio (Actions, Services y Enums)](#7-capa-de-lógica-de-negocio-actions-services-y-enums)
8. [Seguridad, Trazabilidad y Auditoría](#8-seguridad-trazabilidad-y-auditoría)
9. [Mapa de Rutas y Endpoints](#9-mapa-de-rutas-y-endpoints)

---

## 1. Visión General del Módulo

El módulo **SGC (Sistema de Gestión de Calidad)** es el núcleo de estandarización, control normativo y trazabilidad documental del ERP SENA Empresa. Su propósito fundamental es centralizar la administración de documentos oficiales (manuales, procedimientos, instructivos, formatos y guías), regular su creación, revisión técnica y publicación, y garantizar que la comunidad educativa (aprendices, instructores, líderes y directivos) consulte exclusivamente **información vigente y protegida**.

### Principios Clave del SGC:
* **Acceso Público Controlado:** Consulta pública sin necesidad de login para documentos en estado **Vigente**. Borradores y obsoletos están estrictamente restringidos.
* **Integridad y Seguridad en PDF:** Entrega de documentos en formato PDF protegido, con marca de agua institucional ("COPIA CONTROLADA"), encabezado normado SENA y hash SHA-256 de verificación.
* **Separación de Responsabilidades:** Flujo estricto de radicación (Líder de Área) $\rightarrow$ dictamen/aprobación técnica (Responsable de Calidad) $\rightarrow$ supervisión global (Administrador).
* **Trazabilidad Inmutable:** Cada operación crítica (crear, editar, cambiar estado, dictaminar, emitir versión) genera un registro inmutable en la bitácora del sistema con valores anteriores y nuevos.

---

## 2. Matriz de Roles y Perfiles del Sistema

El módulo SGC implementa un modelo de control de acceso basado en roles (**RBAC**) gestionado granularmente mediante el middleware institucional `acceso.modulo:SGC,{permiso}`:

```mermaid
flowchart TD
    Publico["Público / Aprendiz / Instructor\n(Sin Autenticación)"] -->|Consulta en línea| Portal["Portal Público SGC\nListado Maestro"]
    
    subgraph Autenticados["Usuarios Autenticados SGC"]
        Lider["Líder de Área\n(Rol ID 3 / Permiso crear_solicitud)"]
        RespCalidad["Responsable de Calidad\n(Rol ID 2 / Permiso aprobar_solicitud)"]
        Admin["Administrador del Sistema\n(Rol ID 1 / Permiso gestionar_roles_permisos)"]
    end
    
    Lider -->|Radicar Solicitudes| Tramite["Bandeja de Trámites"]
    Lider -->|Gestionar Docs Área| DocsArea["Documentos de su Área"]
    
    RespCalidad -->|Dictamen Técnico| Evaluacion["Evaluar, Aprobar o Rechazar"]
    RespCalidad -->|Publicar / Versionar| Versiones["Control de Versiones y Obsolescencia"]
    RespCalidad -->|Indicadores| Reportes["Métricas de Calidad"]
    
    Admin -->|Supervisión Total| ConsolaAdmin["Consola Global de Solicitudes"]
    Admin -->|Gobierno Estructural| Estructura["Procesos, Áreas y Tipos Doc"]
    Admin -->|Seguridad| RBAC["Matriz de Permisos y Usuarios"]
    Admin -->|Auditoría| Trazabilidad["Bitácora Inmutable"]
```

### Detalle de Perfiles:

| Rol | Slug / ID | Enfoque y Atribuciones en SGC | Permisos Típicos Asociados |
| :--- | :--- | :--- | :--- |
| **Administrador del Sistema** | `admin` (ID 1) | **Gobierno total y supervisión técnica:** Configuración global, administración de usuarios, asignación dinámica de permisos RBAC, supervisión de todas las solicitudes, auditoría forense y control de estructura documental. | `gestionar_roles_permisos`<br>`gestionar_usuarios`<br>`gestionar_estructura_documental`<br>`ver_trazabilidad`<br>`ver_reportes` |
| **Responsable de Calidad** | `resp_calidad` (ID 2) | **Autoridad técnica y normativa:** Recepción y dictamen de solicitudes de creación/modificación/baja, publicación oficial de versiones, marcado de obsolescencia y emisión de reportes. *(Regla de negocio: Único usuario activo con este rol).* | `aprobar_solicitud`<br>`rechazar_solicitud`<br>`gestionar_versiones`<br>`ver_reportes`<br>`consultar_documento` |
| **Líder de Área / Proceso** | `lider_area` (ID 3) | **Gestión operativa delegada:** Radicación de solicitudes de documentación para su dependencia, subida de borradores y justificaciones, seguimiento al dictamen y gestión de documentos asociados. | `crear_solicitud`<br>`consultar_solicitud`<br>`crear_documento`<br>`editar_documento`<br>`consultar_documento` |
| **Aprendiz / Instructor / Público** | Sin sesión | **Consulta institucional libre:** Acceso al Welcome público, navegación por cuadrícula de tarjetas de áreas, búsqueda y filtrado dinámico de documentos vigentes, visor web de solo lectura y descarga en PDF protegido. | Acceso libre a rutas públicas (`sgc.public.*`) |

---

## 3. Funcionalidades Principales y Módulos Internos

El sistema se compone de **11 subsistemas integrados**:

```
Modules/SGC/
├── 1. Portal Público y Listado Maestro (Welcome)
├── 2. Enrutador y Tableros de Control (Dashboards)
├── 3. Catálogo y Gestión Documental
├── 4. Workflow de Solicitudes Documentales
├── 5. Control de Versiones e Historial Histórico
├── 6. Estructura Documental (Procesos, Áreas, Tipos)
├── 7. Matriz de Seguridad y Permisos (RBAC)
├── 8. Administración de Usuarios del Módulo
├── 9. Trazabilidad y Bitácora de Auditoría
├── 10. Motor de Reportes e Indicadores
└── 11. Centro de Notificaciones en Tiempo Real
```

### 3.1. Portal Público y Listado Maestro
* **Landing Institucional (`/sgc`):** Presentación visual corporativa del SGC con métricas clave, descripción de funcionalidades y roles.
* **Cuadrícula de Áreas por Tarjetas:** Vista pública organizada en tarjetas representativas (3 columnas en escritorio, 2 en tablet, 1 en móvil) con imagen personalizada, soporte de placeholder degradado y paginación de 6 en 6.
* **Filtros Dinámicos Sin Recarga (SPA):** Al hacer clic en un área, carga reactivamente sus documentos vigentes vía API JSON (`/sgc/public/areas/{id}/documentos`), con filtros combinables por Proceso, Tipo Documental y buscador en tiempo real.
* **Visor Solo Lectura (`Preview`):** Visualización del documento en el navegador sin permitir edición.
* **Descarga Segura en PDF:** Generación en el acto de PDF protegido institucional con hash de autenticidad.
* **Descarga del Listado Maestro Consolidado:** PDF apaisado (*landscape*) que recopila todos los documentos vigentes clasificados por macroproceso.

### 3.2. Tableros de Control Especializados (Dashboards)
* **Enrutamiento Inteligente (`/sgc/dashboard`):** Redirige de forma automática al tablero correspondiente según el rol del usuario conectado.
* **Tablero del Administrador (`/sgc/admin/dashboard`):** Métricas globales de documentos vigentes, solicitudes en trámite, usuarios activos, documentos próximos a vencer, accesos rápidos a bitácora y solicitudes recientes.
* **Tablero del Responsable de Calidad (`/sgc/resp-calidad/dashboard`):** Bandeja técnica de solicitudes pendientes por evaluar, contador de versiones emitidas en el día, alertas de vencimiento normativo a 30 días y bitácora reciente.
* **Tablero del Líder de Área (`/sgc/lider-area/dashboard`):** Estado de trámites radicados por el líder, solicitudes aprobadas/rechazadas, documentos vigentes de su área y acceso a nueva radicación.

### 3.3. Gestión Documental
* **Nomenclatura y Codificación Automática:** Servicio `DocumentoCodigoService` que construye el código normativo institucional bajo el formato: `[PROCESO]-[ÁREA]-[TIPO]-[CONSECUTIVO]` (Ejemplo: `PRO-PEC-GUI-001`).
* **Ficha Técnica del Documento:** Metadatos completos (proceso, área, tipo, objetivo, alcance, versión vigente, fecha de emisión, responsable).
* **Obsolescencia Controlada:** Mecanismo formal para retirar documentos que ya no aplican sin borrarlos físicamente de la base de datos.

### 3.4. Flujo de Solicitudes (Workflow Documental)
Permite gestionar la trazabilidad de cualquier cambio documental mediante 3 tipos de solicitud:
1. **Creación:** Registro de un nuevo documento en la estructura de calidad.
2. **Modificación:** Actualización de contenido, formato o parámetros de un documento vigente.
3. **Eliminación / Baja:** Solicitud justificada de retiro u obsolescencia.

### 3.5. Control de Versiones e Historial
* **Manejo de Estados de Versión:** `Borrador` $\rightarrow$ `En Revisión` $\rightarrow$ `Vigente` $\rightarrow$ `Obsoleto`.
* **Publicación Formal:** Acción `PublicarVersion` que archiva la versión vigente previa como obsoleta y eleva la nueva versión aprobada al Listado Maestro.
* **Conversión Automatizada:** Soporte para conversión de borradores en `.docx` a `.pdf` mediante el servicio `WordToPdfConverterService`.
* **Línea de Tiempo y Matriz de Cambios:** Visualización cronológica de cada versión con justificación de cambios y usuario responsable.

### 3.6. Estructura Documental
Módulo administrativo (`/sgc/estructura-documental`) para gobernar las entidades estructurales:
* **Procesos (Macroprocesos):** Estratégicos, Misionales/Productivos, de Apoyo, de Evaluación.
* **Áreas (Dependencias):** Unidades operativas (Pecuaria, Agrícola, Agroindustria, TIC, etc.) con imagen representativa y soporte Drag & Drop.
* **Tipos Documentales:** Formatos, Manuales, Instructivos, Procedimientos, Guías, Políticas.

### 3.7. Matriz de Roles y Permisos (RBAC Dinámico)
* **Consola Visual (`/sgc/roles-permisos`):** Matriz interactiva de checkboxes que vincula roles institucionales con acciones específicas de SGC.
* **Actualización Asíncrona (AJAX):** Asignación y revocación inmediata de permisos sin recargar la página.
* **Gestión Granular de Permisos:** Creación y modificación de nuevos permisos restringidos al módulo SGC.

### 3.8. Trazabilidad y Auditoría Forense
* **Bitácora Inmutable (`/sgc/trazabilidad`):** Registro de auditoría detallado que captura:
  * Fecha y hora exacta.
  * Usuario responsable e IP de origen.
  * Módulo, entidad afectada e ID de registro.
  * Estado anterior (`datos_anteriores` en JSON) vs Estado posterior (`datos_nuevos` en JSON).
  * Resultado de la operación (`exitoso` o `fallido`).
* **Exportación:** Descarga de registros forenses en formato Excel (CSV si supera el límite configurado).

### 3.9. Motor de Reportes e Indicadores
* **Informes Disponibles:**
  1. *Documentos Vigentes:* Consolidado por proceso, área y tipo.
  2. *Documentos Próximos a Vencer:* Alerta temprana para documentos con fecha de revisión programada.
  3. *Actividad por Proceso:* Cantidad de trámites, solicitudes y documentos activos por macroproceso.
  4. *Auditoría Documental:* Reporte histórico de movimientos y aprobaciones.
* **Formatos de Salida:** PDF formal con plantilla institucional y hojas de cálculo Excel (`.xlsx`).

### 3.10. Centro de Notificaciones
* Notificaciones internas en base de datos (`NotificadorBD`) que alertan al usuario sobre:
  * Nueva solicitud radicada para evaluación.
  * Solicitud aprobada o rechazada con dictamen.
  * Publicación de nueva versión vigente.
  * Alertas automáticas de documentos por vencer.

---

## 4. Ciclo de Vida Documental y Flujos de Trabajo

### Flujo de Radicación y Aprobación de una Solicitud:

```mermaid
sequenceDiagram
    autonumber
    actor Lider as Líder de Área
    participant Sol as SolicitudController
    participant ActRad as Action: RadicarSolicitud
    actor Calidad as Responsable de Calidad
    participant ActEval as Action: Evaluar/Aprobar
    participant ActPub as Action: PublicarVersion
    participant DB as Base de Datos / Bitácora
    actor Publico as Usuario Público

    Lider->>Sol: Radica solicitud (Creación/Modificación) + Adjunto
    Sol->>ActRad: Ejecuta validaciones y genera consecutivo (SOL-SGC-YYYY-XXXX)
    ActRad->>DB: Guarda Solicitud en estado "Radicada"
    ActRad->>DB: Registra evento en Bitácora y notifica a Calidad
    
    Calidad->>Sol: Abre solicitud y analiza borrador técnico
    alt Requiere Correcciones
        Calidad->>ActEval: Pasa a estado "En Revisión" con observaciones
        ActEval->>Lider: Notifica solicitud en revisión
    else Dictamen Rechazado
        Calidad->>ActEval: Rechaza solicitud con justificación obligatoria
        ActEval->>DB: Guarda estado "Rechazada" y audita en Bitácora
        ActEval->>Lider: Notifica motivo del rechazo
    else Dictamen Aprobado
        Calidad->>ActEval: Aprueba solicitud
        ActEval->>ActPub: Dispara PublicarVersion
        ActPub->>DB: Eleva documento/versión a estado "Vigente"
        ActPub->>DB: Marca versiones anteriores como "Obsoleta"
        ActPub->>DB: Genera PDF con hash SHA-256 y marca de agua
        ActPub->>Publico: Documento visible inmediatamente en Listado Maestro
    end
```

---

## 5. Estructura del Portal Público (Listado Maestro)

El frontend público de consulta se diseñó bajo criterios de alta velocidad, accesibilidad y experiencia SPA:

```mermaid
graph LR
    A["Vista 1: Cuadrícula de Áreas (6 por página)"] -->|Click en Tarjeta de Área| B["Vista 2: Listado de Documentos del Área"]
    B -->|Filtro: Proceso| B
    B -->|Filtro: Tipo Doc| B
    B -->|Buscador Keyword| B
    B -->|Botón Volver| A
    B -->|Acción: Visualizar| C["Visor Web Solo Lectura (Preview)"]
    B -->|Acción: Descargar| D["Descarga PDF Protegido"]
```

### Reglas de Negocio en la Vista Pública:
1. **Accesibilidad sin autenticación:** Accesible para cualquier visitante sin iniciar sesión.
2. **Filtro estricto de vigencia (RNF-02):** La base de datos solo entrega registros con `estado = 'vigente'`. Documentos en borrador, en revisión o dados de baja son completamente inaccesibles por API o interfaz.
3. **Paginación fija:** Cuadrícula de 6 áreas por página; el paginador se oculta si existen 6 áreas o menos.
4. **Conservación de Estado:** El botón «Volver» restaura la página exacta del paginador de áreas en que se encontraba el usuario.
5. **Respuesta menor a 3 segundos (RNF-01):** La consulta por área se ejecuta vía JSON asíncrono con transferencias inferiores a 5 KB.
6. **Flujo máximo de 3 pasos (RNF-05):** Selección de Área $\rightarrow$ Filtro opcional $\rightarrow$ Visualización/Descarga.

---

## 6. Arquitectura de Base de Datos y Modelos

El módulo cuenta con **13 modelos principales de Eloquent**:

| Modelo | Tabla | Propósito y Relaciones Clave |
| :--- | :--- | :--- |
| **`Documento`** | `documentos` | Entidad central del SGC. Almacena código, nombre, estado (`vigente`, `obsoleto`, `borrador`), objetivo, alcance. Relacionado con `Proceso`, `Area`, `TipoDocumento`, `VersionDoc` (actual y vigente) y `Solicitud`. |
| **`VersionDoc`** | `versiones_doc` | Histórico de versiones de cada documento. Registra número de versión (`1.0`, `2.0`), archivo físico, formato, justificación de cambios, creador y aprobador. |
| **`Solicitud`** | `solicitudes` | Trámite de creación, modificación o baja de documentos. Registra consecutivo formal (`SOL-SGC-...`), solicitante, revisor, estado (`radicada`, `en_revision`, `aprobada`, `rechazada`), dictamen y justificación. |
| **`SolicitudHistorial`**| `solicitudes_historial` | Trazabilidad del flujo de la solicitud (cambios de estado, fechas, observaciones técnicas). |
| **`Proceso`** | `procesos` | Macroprocesos institucionales (Estratégico, Misional, Apoyo, etc.). Agrupa áreas y documentos. |
| **`Area`** | `areas` | Dependencias operativas. Posee código, nombre, macroproceso asociado, atributo de imagen representativa (`imagen_url`) y documentos asociados. |
| **`TipoDocumento`** | `tipos_documento` | Formatos, manuales, guías, instructivos, procedimientos. |
| **`Bitacora`** | `bitacoras` | Registro forense de auditoría inmutable de todas las transacciones del sistema. |
| **`ReporteGenerado`**| `reportes_generados` | Historial de reportes descargados con fecha, tipo, filtros y usuario solicitante. |
| **`AlertaRevision`** | `alertas_revision` | Alertas automáticas para documentos próximos a cumplir su ciclo de revisión periódica. |
| **`DocumentoFrecuente`**| `documentos_frecuentes` | Registro estadístico de documentos más consultados/descargados. |
| **`HistorialEstado`** | `historial_estados` | Registro cronológico de variaciones en el estado operativo de los documentos. |
| **`ListadoMaestro`** | *Consolidado* | Modelo lógico de generación del listado maestro global en PDF. |

---

## 7. Capa de Lógica de Negocio (Actions, Services y Enums)

Para evitar controladores sobrecargados (*Fat Controllers*), el SGC utiliza el patrón **Action-Domain**:

### Actions (`Modules/SGC/Actions/`):
* `RadicarSolicitud`: Valida la duplicidad de trámites, asocia adjuntos y persiste la solicitud.
* `IniciarRevisionSolicitud`: Pasa la solicitud a revisión técnica por el Responsable de Calidad.
* `AprobarSolicitud`: Emite dictamen favorable y coordina la actualización del documento.
* `RechazarSolicitud`: Finaliza la solicitud registrando los motivos técnicos de rechazo.
* `PublicarVersion`: Genera la versión oficial, actualiza el estado del documento y genera el archivo formal.
* `MarcarDocumentoObsoleto`: Retira el documento del catálogo público de vigentes.

### Servicios (`Modules/SGC/Services/`):
* `DocumentoCodigoService`: Algoritmo de consecución automática de códigos normalizados.
* `DocumentoPdfGeneratorService`: Constructor DomPDF con encriptación, contraseñas de propietario y marcas de agua.
* `WordToPdfConverterService`: Script interoperable en PowerShell para transformar plantillas DOCX a PDF.
* `GeneradorNumeroSolicitud`: Generación de secuencias correlativas únicas anuales para solicitudes.
* `NotificadorBD`: Despachador de notificaciones internas para los actores del flujo.
* `ServicioReportes`: Motor de agregación y compilación de estadísticas documentales.

### Enums PHP 8 (`Modules/SGC/Enums/`):
* `EstadoDocumento`: `BORRADOR`, `EN_REVISION`, `VIGENTE`, `OBSOLETO`.
* `EstadoSolicitud`: `RADICADA`, `EN_REVISION`, `APROBADA`, `RECHAZADA`.
* `TipoSolicitud`: `CREACION`, `MODIFICACION`, `ELIMINACION`.
* `TipoReporte`: `VIGENTES`, `PROXIMOS_VENCER`, `ACTIVIDAD_PROCESO`, `AUDITORIA`.
* `FormatoExportacion`: `PDF`, `EXCEL`.
* `TipoNotificacionSgc`: Clasificación de avisos institucionales.

---

## 8. Seguridad, Trazabilidad y Auditoría

1. **Protección CSRF y Method Spoofing:** Todos los formularios internos emplean tokens criptográficos `@csrf` y simulación segura de verbos `@method('PUT')`, `@method('DELETE')`.
2. **Control Anti-Tamper en PDFs:** Los documentos emitidos llevan en su pie de página un hash SHA-256 calculado a partir del contenido, fecha y código del documento (`SGC-LM-XXXXXXXXXX`), permitiendo validar si el PDF impreso o digital ha sido adulterado.
3. **Auditoría Forense con `RegistraBitacora`:** Trait aplicado en controladores clave que serializa automáticamente el estado anterior y el nuevo en base de datos.
4. **Regla de Unicidad en Responsable de Calidad:** La regla `UnicoResponsableCalidadActivo` previene que más de un usuario ejerza simultáneamente la aprobación técnica en el centro.
5. **Prevención de Borrados Accidentales:** Se implementa integridad referencial: no es posible eliminar áreas ni procesos que tengan documentos o solicitudes históricas vinculadas.

---

## 9. Mapa de Rutas y Endpoints

### 9.1. Rutas Públicas (Sin Autenticación)
| Método | Ruta | Nombre de Ruta | Controlador y Acción |
| :--- | :--- | :--- | :--- |
| `GET` | `/sgc` | `sgc.index` | `SGCController@index` |
| `GET` | `/sgc/public/areas` | `sgc.public.areas` | `SGCController@areasPublicas` |
| `GET` | `/sgc/public/areas/{id}/documentos` | `sgc.public.area.documentos` | `SGCController@documentosPublicosPorArea` |
| `GET` | `/sgc/public/documentos/{id}/preview` | `sgc.public.documento.preview` | `SGCController@documentoPreviewPublico` |
| `GET` | `/sgc/public/documentos/{id}/pdf` | `sgc.public.documento.pdf` | `SGCController@documentoPdfPublico` |
| `GET` | `/sgc/public/listado-maestro/pdf` | `sgc.public.listado-maestro.pdf` | `SGCController@listadoMaestroPdfPublico` |
| `GET` | `/sgc/public/versiones/{id}/download` | `sgc.public.version.download` | `SGCController@versionDownloadPublico` |

### 9.2. Tableros y Enrutamiento Autenticado
| Método | Ruta | Permiso Requerido | Controlador y Acción |
| :--- | :--- | :--- | :--- |
| `GET` | `/sgc/dashboard` | `acceso.modulo:SGC` | `SGCController@dashboard` |
| `GET` | `/sgc/admin/dashboard` | `gestionar_roles_permisos` | `SGCController@adminDashboard` |
| `GET` | `/sgc/resp-calidad/dashboard` | `aprobar_solicitud` | `SGCController@respCalidadDashboard` |
| `GET` | `/sgc/lider-area/dashboard` | `acceso.modulo:SGC` | `SGCController@liderAreaDashboard` |

### 9.3. Gestión de Solicitudes
| Método | Ruta | Permiso Requerido | Descripción |
| :--- | :--- | :--- | :--- |
| `GET` | `/sgc/solicitudes` | `crear_solicitud` | Bandeja de solicitudes del líder |
| `GET` | `/sgc/solicitudes/create` | `crear_solicitud` | Formulario de radicación |
| `POST` | `/sgc/solicitudes` | `crear_solicitud` | Almacenar y radicar solicitud |
| `GET` | `/sgc/admin/solicitudes` | `gestionar_roles_permisos` | Consola de supervisión global |
| `POST` | `/sgc/solicitudes/{id}/aprobar` | `aprobar_solicitud` | Dictamen favorable y aprobación |
| `POST` | `/sgc/solicitudes/{id}/rechazar`| `rechazar_solicitud` | Dictamen desfavorable y rechazo |

### 9.4. Estructura y Administración
| Método | Ruta | Permiso Requerido | Descripción |
| :--- | :--- | :--- | :--- |
| `GET` | `/sgc/estructura-documental` | `gestionar_estructura_documental` | Panel de procesos, áreas y tipos |
| `POST` | `/sgc/procesos` | `gestionar_estructura_documental` | Registro de macroprocesos |
| `POST` | `/sgc/areas` | `gestionar_estructura_documental` | Registro de áreas con imagen |
| `POST` | `/sgc/tipos-documento` | `gestionar_estructura_documental` | Registro de tipos de archivo |
| `GET` | `/sgc/roles-permisos` | `gestionar_roles_permisos` | Matriz interactiva de permisos |
| `GET` | `/sgc/trazabilidad` | `ver_trazabilidad` | Bitácora y logs de auditoría |
| `GET` | `/sgc/reportes` | `ver_reportes` | Generador de reportes e indicadores |
| `GET` | `/sgc/usuarios` | `gestionar_usuarios` | Control de operadores del SGC |

---

## 10. Resumen Ejecutivo de Fortalezas del Módulo

1. **Cumplimiento Normativo SENA:** Respeta los estándares de codificación, control de cambios y marcas de agua de calidad exigidos institucionalmente.
2. **Diseño Visual Cohesivo:** Utiliza la paleta oficial SENA Empresa (*Dark Navy Blue*, *Forest Green*, *Neon Green*, *Off-White*, *Dark Grey*, *Cyan Blue*) con **cero estilos CSS inline** en vistas Blade y hojas de estilo desacopladas.
3. **Escalabilidad y Rendimiento:** Arquitectura desacoplada en Actions y Servicios, endpoints optimizados con respuesta menor a 100 ms y paginación en servidor.
4. **Seguridad y Confidencialidad:** Restricción de acceso en capa de base de datos (`where estado = 'vigente'`), PDFs protegidos contra copia o edición y auditoría completa de cambios.

