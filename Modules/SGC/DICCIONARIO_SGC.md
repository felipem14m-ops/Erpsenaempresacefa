# 📖 Diccionario Técnico de Laravel y PHP — Módulo SGC (Sistema de Gestión de Calidad)

> **ERP SENA Empresa CEFA**  
> **Módulo:** `Modules/SGC`  
> **Propósito:** Guía de referencia y glosario explicativo detallado de cada signo, operador, directiva Blade, método de Eloquent, helper y palabra clave de PHP/Laravel empleados en el desarrollo y funcionamiento del sistema SGC.

---

## 📑 Tabla de Contenidos
1. [Signos y Operadores (PHP y Blade)](#1-signos-y-operadores-php-y-blade)
2. [Directivas de Blade (Vistas y Plantillas)](#2-directivas-de-blade-vistas-y-plantillas)
3. [Eloquent ORM y Query Builder (Base de Datos)](#3-eloquent-orm-y-query-builder-base-de-datos)
4. [Manejo de Peticiones y Respuestas HTTP (Request, Response y Archivos)](#4-manejo-de-peticiones-y-respuestas-http-request-response-y-archivos)
5. [Helpers y Fachadas (Facades) de Laravel](#5-helpers-y-fachadas-facades-de-laravel)
6. [Palabras Clave y Sintaxis del Núcleo de PHP](#6-palabras-clave-y-sintaxis-del-núcleo-de-php)
7. [Arquitectura y Conceptos Específicos del Sistema SGC](#7-arquitectura-y-conceptos-específicos-del-sistema-sgc)

---

## 1. Signos y Operadores (PHP y Blade)

| Signo / Operador | Nombre Técnico | Significado y Utilidad | Ejemplo Real en tu Sistema SGC |
| :--- | :--- | :--- | :--- |
| `->` | **Object Operator** (Flecha simple) | Accede a propiedades o métodos de una instancia de objeto en PHP. | `$documento->codigo`<br>`$file->getClientOriginalName()` |
| `?->` | **Nullsafe Operator** (Operador seguro de nulos - PHP 8+) | Permite encadenar llamadas a métodos o propiedades sin que arroje error fatal si el valor inicial es `null`. Si es `null`, simplemente devuelve `null`. | `$solicitud->actualizado_en?->translatedFormat('d-M-Y')`<br>`auth()->user()?->nombre_completo` |
| `::` | **Scope Resolution Operator** (Doble dos puntos / Paamayim Nekudotayim) | Permite acceder a métodos estáticos, propiedades estáticas, constantes de clase o casos de un `Enum`. | `Documento::with(...)`<br>`EstadoDocumento::VIGENTE->value`<br>`DB::transaction(...)` |
| `=>` | **Double Arrow Operator** (Flecha de asociación) | Asocia una clave con su respectivo valor dentro de un array asociativo. | `['proceso_id' => $request->proceso_id]` |
| `??` | **Null Coalescing Operator** (Fusión de nulos) | Retorna el primer operando si existe y no es nulo; de lo contrario, retorna el segundo operando por defecto. | `$userId = auth()->id() ?? 1;`<br>`$request->descripcion_cambio ?? 'Creación inicial...'` |
| `??=` | **Null Coalescing Assignment** | Asigna un valor a una variable únicamente si esta última es nula o no está definida. | `$limite ??= 10;` |
| `@` | **Prefijo de Directiva Blade** | Indica al motor de plantillas Blade que lo que sigue es una directiva de control, inclusión o inyección de código. | `@extends`, `@if`, `@foreach`, `@csrf` |
| `$` | **Prefijo de Variable PHP** | Define e identifica una variable en PHP. | `$search`, `$documentos`, `$solicitud` |
| `{{ }}` | **Blade Echo con Escape HTML** | Imprime una variable en HTML convirtiendo caracteres especiales en entidades seguras (`htmlspecialchars`), evitando ataques XSS. | `{{ $solicitud->numero }}`<br>`{{ $doc->nombre }}` |
| `{!! !!}` | **Blade Raw Echo (Sin escape)** | Imprime contenido HTML en bruto sin escapar. Se utiliza cuando la variable contiene etiquetas HTML preformateadas de confianza. | `{!! $documento->contenido_html !!}` |
| `{{-- --}}` | **Comentario Blade** | Comentario que es procesado y eliminado por el compilador de Blade. **No viaja ni aparece en el código HTML final** que ve el cliente en el navegador. | `{{-- HU-07: Banner de dictamen --}}` |
| `//` y `/* */` | **Comentarios de Código PHP** | Comentarios de una o múltiples líneas en archivos PHP. | `// Query principal de documentos` |
| `/** */` | **DocBlock / PHPDoc** | Bloque de comentarios estructurados con anotaciones (`@param`, `@return`, `@see`) usado para documentar clases, métodos e historias de usuario (HU). | `/** @see HU-06.2, HU-07.5, HU-09 */` |
| `.` | **Operador de Concatenación** | Une dos cadenas de texto (strings) en PHP. | `$cleanCode . '_update_' . time()` |
| `.=` | **Asignación por Concatenación** | Añade una cadena de texto al final del valor existente de la variable. | `$html .= '<tr>...</tr>';` |
| `...` | **Splat / Spread / Variadic Operator** | Desempaqueta arrays o argumentos en funciones. | `compact(...$variables)` |
| `===` | **Identidad Estricta** | Compara dos valores evaluando que sean iguales en **valor y en tipo de dato**. | `if ($procesoId === 'all')` |
| `!==` | **No Identidad Estricta** | Evalúa que dos valores sean diferentes en valor o en tipo de dato. | `if ($procesoId !== 'all')` |
| `==` / `!=` | **Igualdad / Desigualdad Débil** | Compara solo el valor realizando conversión automática de tipos (type coercion). | `$user->rol_id == 1` |
| `&&` | **Operador Lógico AND** | Evalúa que ambas condiciones sean verdaderas. | `if (!empty($areaId) && $areaId !== 'all')` |
| `\|\|` | **Operador Lógico OR** | Evalúa si al menos una de las condiciones es verdadera. | `$isAdmin \|\| $esLider` |
| `!` | **Operador Lógico NOT (Negación)** | Invierte el valor booleano de una expresión (convierte `true` en `false` y viceversa). | `if (! empty($search))` |
| `? :` | **Operador Ternario** | Condicional abreviado: `(condición) ? valor_si_verdadero : valor_si_falso`. | `$volverUrl = $isAdmin ? route('sgc.admin.solicitudes.index') : route('sgc.solicitudes.index');` |
| `[]` | **Sintaxis de Array** | Define un arreglo (lista indexada o diccionario clave-valor). | `$archivos = ['pdf', 'docx'];` |

---

## 2. Directivas de Blade (Vistas y Plantillas)

Las directivas de Blade son atajos provistos por Laravel para estructurar interfaces sin escribir PHP puro dentro del HTML. En el SGC se encuentran en `Modules/SGC/Resources/views`.

| Directiva | Significado | ¿Para qué sirve en tu SGC? | Ejemplo en el SGC |
| :--- | :--- | :--- | :--- |
| `@extends` | Herencia de plantilla | Define qué diseño base (layout maestro) heredará la vista actual. | `@extends('sgc::layouts.master')` |
| `@section` / `@endsection` | Sección de contenido | Define un bloque de código o título que será inyectado en un `@yield` del layout maestro. | `@section('title', 'SGC • Revisión Solicitud')`<br>`@section('content') ... @endsection` |
| `@yield` | Marcador de posición | Usado en el layout maestro (`master.blade.php`) para indicar el punto exacto donde se renderizará el contenido de las vistas hijas. | `@yield('content')`<br>`@yield('styles')` |
| `@include` | Inclusión de subvista | Inserta una vista parcial reutilizable (como alertas, modales o filtros) dentro de la vista actual. | `@include('sgc::partials.flash-alerts')` |
| `@if` / `@elseif` / `@else` / `@endif` | Estructuras condicionales | Muestra u oculta elementos del DOM según el estado de una variable lógica o rol de usuario. | `@if($solicitud->estaResuelta()) ... @endif` |
| `@foreach` / `@endforeach` | Bucle iterativo de colecciones | Recorre un arreglo o colección de Eloquent, repitiendo el bloque HTML por cada registro. | `@foreach($documentos as $doc) <tr>...</tr> @endforeach` |
| `@forelse` / `@empty` / `@endforelse` | Bucle con estado vacío integrado | Itera sobre registros; si la colección no contiene elementos, ejecuta automáticamente el bloque `@empty`. | `@forelse($bitacoras as $bit) ... @empty <tr>Sin auditorías</tr> @endforelse` |
| `@php` / `@endphp` | Bloque PHP en Blade | Permite ejecutar lógica de PHP nativo directamente en la plantilla sin llenar el archivo de etiquetas `<?php ?>`. | `@php $isAdmin = auth()->user()->rol_id == 1; @endphp` |
| `@csrf` | Token de Protección CSRF | Genera un campo oculto `<input type="hidden" name="_token" value="...">` para evitar ataques de falsificación de peticiones en formularios POST/PUT. | `<form method="POST"> @csrf ... </form>` |
| `@method` | Simulación de método HTTP | Crea un campo oculto `_method` para que Laravel reconozca peticiones como `PUT`, `PATCH` o `DELETE` desde formularios HTML estándar. | `@method('PUT')`<br>`@method('DELETE')` |
| `@error` / `@enderror` | Detección de error de validación | Comprueba si un campo específico del formulario falló la validación y permite renderizar su mensaje de error en rojo. | `@error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror` |
| `@stack` | Pila de renderizado | Marcador en el layout donde se insertarán scripts o estilos acumulados con `@push`. | `@stack('scripts')` |
| `@push` / `@endpush` | Apilar recursos | Empuja librerías JS (como DataTables, Chart.js o SweetAlert2) a la pila `@stack` del layout. | `@push('scripts') <script>initTable();</script> @endpush` |
| `@auth` / `@endauth` | Verificación de autenticación | Renderiza el contenido únicamente si el visitante ha iniciado sesión en el sistema. | `@auth <a href="{{ route('sgc.dashboard') }}">Panel</a> @endauth` |
| `@guest` / `@endguest` | Visitante no autenticado | Renderiza el contenido solo si el usuario aún no ha iniciado sesión (público general). | `@guest <a href="/login">Ingresar</a> @endguest` |
| `@json` | Serialización a JSON | Convierte arrays o colecciones PHP a un objeto JSON seguro para ser consumido por JavaScript. | `const docs = @json($frecuentes);` |
| `@vite` | Compilación de recursos frontend | Carga los archivos CSS/JS procesados por Vite en el entorno de desarrollo o producción. | `@vite(['Modules/SGC/Resources/assets/sass/app.scss'])` |

---

## 3. Eloquent ORM y Query Builder (Base de Datos)

Eloquent es el sistema ORM (Object-Relational Mapping) de Laravel. Convierte tablas de la base de datos MySQL en modelos de PHP y ofrece métodos fluidos para consultar y manipular información.

| Método Eloquent | Significado | ¿Para qué sirve en tu SGC? | Ejemplo en el SGC |
| :--- | :--- | :--- | :--- |
| `with` | **Eager Loading** (Carga ansiosa) | Carga las relaciones de antemano en una sola consulta SQL optimizada, **evitando el grave problema de rendimiento N+1**. | `Documento::with(['proceso', 'area', 'tipoDoc', 'versionActual'])` |
| `where` | Condicional SQL `WHERE` | Filtra registros que coincidan con una columna y valor específico. | `Proceso::where('activo', 1)`<br>`$query->where('proceso_id', $procesoId)` |
| `orWhere` | Condicional SQL `OR WHERE` | Agrega una condición lógica disyuntiva; basta con que una se cumpla. | `$q->where('codigo', 'LIKE', "%{$search}%")->orWhere('nombre', 'LIKE', "%{$search}%")` |
| `whereIn` | Condicional SQL `WHERE IN (...)` | Filtra registros cuyo valor se encuentre dentro de un conjunto o lista de valores. | `Solicitud::whereIn('estado', ['radicada', 'en_revision', 'en_evaluacion'])` |
| `whereNotIn` | Condicional SQL `WHERE NOT IN (...)` | Excluye los registros cuyos identificadores estén dentro del arreglo provisto. | `Documento::whereNotIn('id', $frecuentes->pluck('id')->toArray())` |
| `whereHas` | Filtro por existencia de relación | Filtra modelos comprobando que tengan registros relacionados que cumplan una condición. | `DocumentoFrecuente::whereHas('documento', function($q) { $q->where('estado', 'vigente'); })` |
| `orderBy` / `orderByDesc` | Ordenamiento SQL `ORDER BY` | Ordena los resultados de la consulta según una columna de forma ascendente (`asc`) o descendente (`desc`). | `Documento::orderBy('id', 'desc')`<br>`TipoDocumento::orderBy('nombre')` |
| `get` | Ejecución y obtención de resultados | Ejecuta la consulta SQL construida y devuelve una `Collection` con todas las filas encontradas. | `$procesos = Proceso::where('activo', 1)->orderBy('nombre')->get();` |
| `first` | Obtener el primer registro | Ejecuta la consulta y retorna solo el primer modelo que coincida, o `null` si no hay resultados. | `$documento = Documento::where('codigo', $codigo)->first();` |
| `findOrFail` | Búsqueda por ID con fallo controlado | Busca un registro por su clave primaria (`id`). Si no existe, **dispara automáticamente un error 404 (Not Found)** en lugar de fallar silenciosamente. | `$documento = Documento::findOrFail($id);` |
| `firstOrFail` | Primer registro o error 404 | Devuelve el primer resultado coincidente; si no lo encuentra, lanza una excepción `ModelNotFoundException` (HTTP 404). | `VersionDoc::where('codigo', $codigo)->firstOrFail();` |
| `find` | Búsqueda por clave primaria | Busca por clave primaria y devuelve el modelo o `null`. | `$user = User::find($id);` |
| `count` | Conteo de registros SQL `COUNT(*)` | Retorna la cantidad numérica total de elementos que cumplen con el filtro. | `if ($frecuentes->count() < 3)` |
| `exists` | Comprobación de existencia SQL `EXISTS` | Devuelve `true` si existe al menos un registro que coincida con la consulta; es mucho más rápido que usar `count() > 0`. | `$tieneSolicitudes = Solicitud::where('documento_id', $id)->exists();` |
| `pluck` | Extracción de columna única | Extrae los valores de una única columna de la colección y devuelve un array/colección simple. | `$frecuentes->pluck('id')->toArray()` |
| `take` / `limit` | Límite de resultados SQL `LIMIT` | Restringe el número máximo de registros devueltos por la consulta. | `$query->take(3)->get()` |
| `paginate` | Paginación automática | Divide los resultados en páginas (`LIMIT` y `OFFSET` calculados automáticamente) y gestiona la barra de navegación de páginas. | `$documentos = $query->paginate(10);` |
| `withQueryString` | Preservar filtros en paginador | Mantiene los parámetros de búsqueda (como `search=calidad&proceso_id=2`) en los enlaces de la paginación al cambiar de página. | `$query->paginate(10)->withQueryString();` |
| `create` | Inserción masiva de registro | Crea una nueva instancia del modelo, la guarda en la base de datos en un solo paso y retorna el objeto creado. Requiere `$fillable`. | `Documento::create(['codigo' => 'CAL-001', 'nombre' => 'Manual...']);` |
| `update` | Actualización masiva de registro | Actualiza los atributos especificados en el modelo y persiste los cambios inmediatamente en la BD. | `$documento->update(['nombre' => $request->nombre]);` |
| `save` | Persistencia de cambios | Guarda el modelo en la base de datos (tanto si es una inserción nueva como si es una modificación de atributos). | `$version->archivo_ruta = $ruta; $version->save();` |
| `delete` / `destroy` | Eliminación de registros | Borra el registro de la base de datos (o aplica borrado suave si usa `SoftDeletes`). | `$documento->delete();`<br>`Documento::destroy($id);` |
| `belongsTo` | Relación N:1 (Pertenece a) | Define que el modelo actual contiene la clave foránea que apunta a otro modelo padre. | `public function area() { return $this->belongsTo(Area::class, 'area_id'); }` |
| `hasMany` | Relación 1:N (Tiene muchos) | Define que el modelo actual es padre de múltiples registros en otra tabla. | `public function versiones() { return $this->hasMany(VersionDoc::class, 'documento_id'); }` |
| `hasOne` | Relación 1:1 (Tiene uno) | Define una relación uno a uno donde el otro modelo tiene la clave foránea. | `public function versionActual() { return $this->hasOne(VersionDoc::class)->latestOfMany(); }` |
| `only` | Filtrado selectivo de atributos | Devuelve únicamente un subconjunto de columnas/propiedades del modelo o request en forma de array. | `$anteriores = $documento->only(['nombre', 'proceso_id', 'area_id']);` |
| `concat` | Unión de colecciones | Une dos colecciones de Laravel en una sola instancia continua en memoria. | `$frecuentes = $frecuentes->concat($extras);` |

---

## 4. Manejo de Peticiones y Respuestas HTTP (Request, Response y Archivos)

Controla los datos enviados por los formularios, las descargas y las respuestas AJAX/JSON en los controladores de `Modules/SGC/Http/Controllers`.

| Método / Clase | Significado | ¿Para qué sirve en tu SGC? | Ejemplo en el SGC |
| :--- | :--- | :--- | :--- |
| `Request` | Objeto de Petición HTTP | Encapsula toda la información enviada por el navegador (parámetros GET, datos POST, archivos, headers, cookies, IP). | `public function index(Request $request)` |
| `query` | Parámetros de la URL (GET) | Lee una variable que viene en la URL de tipo query string (`?search=manual&estado=vigente`). | `$search = $request->query('search');` |
| `input` | Parámetros del cuerpo o URL | Obtiene el valor de un campo enviado por el usuario, independientemente del método HTTP. | `$motivo = $request->input('motivo_rechazo');` |
| `has` | Verificación de existencia | Determina si un campo fue enviado en la petición y no es nulo. | `if ($request->has('area_id'))` |
| `filled` | Verificación de contenido | Determina si el campo está presente en la petición y además **no es una cadena vacía**. | `if ($request->filled('search'))` |
| `hasFile` | Comprobación de archivo adjunto | Verifica si en el formulario se adjuntó un archivo válido y cargado exitosamente (`<input type="file" name="archivo">`). | `if ($request->hasFile('archivo')) { ... }` |
| `file` | Obtención de archivo subido | Recupera la instancia de `UploadedFile` para acceder a sus propiedades físicas y guardarlo. | `$file = $request->file('archivo');` |
| `getClientOriginalExtension` | Extensión original del archivo | Obtiene la extensión que el usuario tenía en su computador (`pdf`, `xlsx`, `docx`). | `$extension = strtolower($file->getClientOriginalExtension());` |
| `getClientOriginalName` | Nombre original del archivo | Lee el nombre original del archivo subido para guardarlo en la tabla de versiones. | `$originalName = $file->getClientOriginalName();` |
| `getSize` | Tamaño del archivo en bytes | Obtiene el peso exacto del archivo subido para calcular y guardar los Kilobytes (`KB`). | `$sizeKb = round($file->getSize() / 1024);` |
| `storeAs` | Guardado de archivo con nombre custom | Guarda el archivo en el disco indicado (`public` o `local`) con una ruta y nombre específicos generados por código. | `$filePath = $file->storeAs('sgc/documentos', $filename, 'public');` |
| `response` | Fábrica de respuestas HTTP | Helper que inicia la creación de una respuesta personalizada (código de estado, cabeceras, formato). | `return response();` |
| `json` | Respuesta en formato JSON | Devuelve datos en JSON estructurado con su respectivo código de estado HTTP (200, 400, 500) para peticiones AJAX / Modales. | `return response()->json(['success' => true, 'codigo' => $codigo]);` |
| `download` | Forzar descarga de archivo | Envía las cabeceras HTTP necesarias para que el navegador del usuario descargue el archivo en lugar de visualizarlo. | `return response()->download($rutaFisica, $nombreDescarga);` |
| `streamDownload` | Descarga por flujo (Stream) | Genera una descarga sobre la marcha (por ejemplo, al renderizar un PDF o Excel dinámico) sin tener que guardarlo primero en disco. | `return response()->streamDownload(function() { ... }, 'reporte.csv');` |
| `redirect` | Redirección HTTP | Redirige el flujo del navegador a otra URL o ruta nombrada. | `return redirect()->route('sgc.documentos.index');` |
| `back` | Redirección hacia atrás | Regresa al usuario exactamente a la página o formulario desde donde realizó la petición. | `return redirect()->back();` |
| `with` *(en redirect)* | Mensajes de sesión Flash | Inyecta un mensaje en la sesión (que dura un solo ciclo de recarga) para mostrar alertas de éxito o peligro con Toastr / SweetAlert. | `return redirect()->back()->with('success', 'Documento registrado exitosamente.');` |
| `withInput` | Repoblación de formulario | Preserva los datos que el usuario escribió en el formulario cuando falla una validación o captura una excepción, evitando que deba volver a escribir todo. | `return redirect()->back()->withInput()->with('error', 'Ocurrió un error...');` |
| `route` | Generador de URL nombrada | Genera la URL absoluta para una ruta registrada en `routes/web.php` a partir de su nombre simbólico. | `route('sgc.documentos.show', $documento->id)` |
| `url` | Generador de URL directa | Genera una URL relativa o absoluta basada en una ruta de cadena de texto. | `url('/sgc/documentos')` |

---

## 5. Helpers y Fachadas (Facades) de Laravel

Las fachadas y helpers proporcionan acceso estático y simple a servicios del contenedor de dependencias del framework.

| Helper / Fachada | Significado | ¿Para qué sirve en tu SGC? | Ejemplo en el SGC |
| :--- | :--- | :--- | :--- |
| `auth()` | Helper de Autenticación | Accede al administrador de sesiones y al usuario que se encuentra actualmente conectado. | `auth()->user()`, `auth()->id()`, `auth()->check()` |
| `auth()->user()` | Usuario autenticado | Retorna el modelo `User` del usuario en sesión con todos sus datos y relaciones (rol, área, email). | `$userName = auth()->user()->nombre_completo;` |
| `auth()->id()` | ID del usuario en sesión | Retorna directamente el número entero (`ID`) del usuario conectado sin cargar todo el modelo en memoria. | `$userId = auth()->id();` |
| `auth()->check()` | Validación de sesión activa | Retorna `true` si el visitante actual ha iniciado sesión; `false` si es un invitado anónimo. | `if (auth()->check()) { ... }` |
| `view()` | Helper de Renderizado | Compila y entrega una plantilla Blade al navegador, enviándole variables. | `return view('sgc::Admin.Documento.create', compact('procesos'));` |
| `compact()` | Helper PHP de empaquetado | Crea un array asociativo a partir de los nombres de variables locales pasadas como strings. | `compact('documentos', 'procesos', 'areas', 'search')` |
| `now()` | Fecha y hora actual | Retorna una instancia de `Carbon` con la fecha y hora exacta del servidor. | `'creado_en' => now()` |
| `today()` | Fecha de hoy (00:00:00) | Retorna una instancia de `Carbon` fijada al inicio del día de hoy. | `'fecha_elaboracion' => today()` |
| `DB::transaction` | Transacción de Base de Datos (ACID) | Ejecuta una serie de operaciones en la base de datos de forma atómica: **si alguna falla, revierte todo (Rollback)**; si todas triunfan, guarda todo (Commit). | `DB::transaction(function () use ($request) { ... });` |
| `DB::raw` | Expresión SQL Pura | Permite inyectar funciones nativas de base de datos SQL dentro de una consulta de Eloquent sin que Laravel escape las palabras reservadas. | `DB::raw('COUNT(*) as total')` |
| `Log::error` / `Log::info` | Registro en Bitácora del Sistema | Escribe incidencias, excepciones y errores en el archivo `storage/logs/laravel.log` para depuración sin interrumpir la experiencia del usuario. | `Log::error('Error al generar código: ' . $e->getMessage(), ['exception' => $e]);` |
| `Storage::disk` | Abstracción del Sistema de Archivos | Selecciona el disco de almacenamiento configurado (`public`, `local`, `s3`). | `Storage::disk('public')->exists($ruta);` |
| `Storage::exists` | Comprobación física de archivo | Comprueba si un archivo existe en el disco antes de intentar leerlo o descargarlo. | `if (Storage::disk('public')->exists($version->archivo_ruta)) { ... }` |
| `Storage::delete` | Borrado físico de archivo | Elimina un archivo físico del disco del servidor (usado al borrar un documento o versión). | `Storage::disk('public')->delete($archivoRuta);` |
| `Storage::path` | Ruta absoluta en el disco | Devuelve la ruta física completa en el servidor (`C:\laragon\www\...\storage\app\...`). | `$fullPath = Storage::disk('public')->path($ruta);` |
| `session()` | Gestión de Sesión | Accede a datos persistentes durante la navegación del usuario. | `session()->flash('notificacion', 'Bienvenido');` |
| `abort()` | Interrupción con Código HTTP | Detiene inmediatamente la ejecución del script y muestra una pantalla de error HTTP (403 Prohibido, 404 No encontrado, 500 Error Interno). | `abort(403, 'No tiene permisos para acceder al SGC.');` |
| `config()` | Lector de Configuración | Lee valores definidos en la carpeta `config/` o en `Modules/SGC/Config/config.php`. | `config('sgc.name')` |

---

## 6. Palabras Clave y Sintaxis del Núcleo de PHP

Estas son las palabras reservadas y estructuras nativas del lenguaje PHP sobre las cuales se construye todo el ERP y el módulo SGC.

| Palabra Clave / Sintaxis | Significado | ¿Para qué sirve en tu SGC? | Ejemplo en el SGC |
| :--- | :--- | :--- | :--- |
| `declare(strict_types=1);` | Tipado estricto | Obliga a PHP a respetar rigurosamente los tipos declarados en funciones y métodos, evitando conversiones implícitas que causen bugs. | Encabezado de `Documento.php` y clases de `Actions/` |
| `namespace` | Espacio de nombres | Organiza las clases en carpetas virtuales para evitar colisiones de nombres entre módulos del ERP. | `namespace Modules\SGC\Http\Controllers;` |
| `use` | Importación de clases / Cláusula de cierre | 1. Importa clases de otros paquetes para no escribir su ruta completa.<br>2. En funciones anónimas, permite acceder a variables del ámbito superior. | `use Modules\SGC\Models\Documento;`<br>`function () use ($request, $userId) { ... }` |
| `class` | Definición de Clase | Plano o molde de Programación Orientada a Objetos que contiene propiedades y métodos. | `class DocumentoController extends Controller` |
| `extends` | Herencia de clases | Permite que una clase hija herede métodos y propiedades de una clase padre. | `class Documento extends Model` |
| `implements` | Implementación de Interfaces | Fuerza a que una clase cumpla con el contrato definido en una interfaz. | `class PdfExportador implements Exportador` |
| `interface` | Contrato de Software | Define qué métodos debe tener una clase sin definir su implementación interna. | `interface Notificador { public function enviar(); }` |
| `trait` | Rasgo reutilizable | Permite compartir métodos entre diferentes clases sin necesidad de herencia múltiple. | `use HasFactory;` |
| `enum` | Tipo Enumerado (PHP 8.1+) | Define un conjunto cerrado de valores fijos y seguros con tipado estricto (evita strings mágicos en la BD). | `enum EstadoDocumento: string { case BORRADOR = 'borrador'; case VIGENTE = 'vigente'; }` |
| `public` | Visibilidad pública | El método o propiedad puede ser invocado desde cualquier parte del sistema. | `public function index() { ... }` |
| `protected` | Visibilidad protegida | Solo la propia clase y las clases que hereden de ella pueden acceder al método o propiedad. | `protected DocumentoCodigoService $codigoService;` |
| `private` | Visibilidad privada | Solo la propia clase que lo define puede acceder a ese método o propiedad. | `private function calcularCorrelativo() { ... }` |
| `static` | Miembro estático | Método o propiedad que pertenece a la clase en sí y no a una instancia particular del objeto; se invoca con `::`. | `Bitacora::registrar(...)` |
| `readonly` | Propiedad de solo lectura | Propiedad que solo puede asignarse una vez (normalmente en el constructor) y no puede ser modificada posteriormente. | `public readonly int $id;` |
| `return` | Retorno de valor | Finaliza la ejecución de una función o método y devuelve el resultado al punto donde fue llamado. | `return view(...);` |
| `try` / `catch` / `finally` | Manejo de excepciones | Ejecuta código propenso a fallas en el bloque `try`. Si ocurre un error, salta al `catch` evitando que la aplicación se caiga y permitiendo registrar el log. | `try { ... } catch (\Throwable $e) { Log::error(...); }` |
| `throw` | Disparo manual de excepción | Lanza una excepción deliberadamente cuando una regla de negocio es violada. | `throw new TransicionNoPermitida("Estado no válido");` |
| `new` | Instanciación de objeto | Crea una nueva instancia en memoria de una clase. | `new Documento()` |
| `empty()` | Verificación de vacío | Evalúa si una variable no existe o si su valor es falsy (`""`, `0`, `null`, `[]`). | `if (! empty($search))` |
| `isset()` | Verificación de definición | Comprueba si una variable está definida y su valor no es `null`. | `if (isset($request->area_id))` |
| `trim()` | Limpieza de espacios | Elimina espacios en blanco al inicio y al final de una cadena de texto. | `'nombre' => trim($request->nombre)` |
| `strtolower()` | Conversión a minúsculas | Convierte una cadena de caracteres a letras minúsculas. | `$extension = strtolower($file->getClientOriginalExtension());` |
| `round()` | Redondeo numérico | Redondea un número decimal al entero más cercano. | `$sizeKb = round($file->getSize() / 1024);` |
| `str_replace()` | Reemplazo de texto | Sustituye todas las apariciones de un texto buscado por otro. | `str_replace('.', '_', $request->numero_version)` |
| `preg_replace()` | Reemplazo con Expresiones Regulares | Busca patrones complejos y los reemplaza (limpieza de caracteres especiales). | `preg_replace('/[^a-zA-Z0-9_-]/', '_', $codigoFinal)` |
| `time()` | Marca de tiempo UNIX | Devuelve los segundos transcurridos desde el 1 de enero de 1970; ideal para generar nombres de archivo únicos e irrepetibles. | `$cleanCode . '_' . time() . '.' . $extension` |

---

## 7. Arquitectura y Conceptos Específicos del Sistema SGC

El módulo SGC implementa patrones de diseño modernos dentro de Laravel para asegurar el cumplimiento de la norma ISO 9001:

### 🏛️ Estructura del Módulo SGC (`Modules/SGC`)
```
Modules/SGC/
├── Actions/        -> Clases de acción única (Single Responsibility) para flujos de negocio (Aprobar, Radicar, Publicar).
├── Config/         -> Configuración interna del módulo SGC.
├── Console/        -> Comandos artisan programables (cron jobs de alertas de revisión).
├── Contracts/      -> Interfaces y contratos de software (Exportadores, Asistentes, Notificadores).
├── Database/       -> Migraciones y Seeders de tablas (documentos, solicitudes, versiones, bitacora).
├── DTOs/           -> Data Transfer Objects para mover información tipada entre capas.
├── Enums/          -> Estados oficiales de documentos y solicitudes (Borrador, En Revisión, Vigente, Obsoleto).
├── Exceptions/     -> Excepciones personalizadas del módulo (TransicionNoPermitida).
├── Http/           -> Controladores y FormRequests de validación.
├── Models/         -> Modelos de Eloquent con relaciones y scopes (Documento, VersionDoc, Solicitud, Bitacora).
├── Resources/      -> Vistas Blade (`views/`), estilos SASS y scripts JavaScript.
├── Routes/         -> Definición de rutas protegidas (`web.php`).
└── Services/       -> Servicios de lógica pesada (generación de códigos únicos, generación de PDF con membrete institucional).
```

### 🔍 Conceptos Clave de SGC en Código:

1. **`FormRequest` (Ej. `StoreDocumentoRequest`)**:
   - Separa la validación del controlador.
   - Contiene el método `authorize()` (quién puede hacerlo) y `rules()` (reglas como `required`, `mimes:pdf,docx,xlsx`, `max:25600`).
2. **`Actions` (Ej. `MarcarDocumentoObsoleto`, `AprobarSolicitud`)**:
   - Encapsulan un solo caso de uso del sistema. Evita controladores gigantescos y permite reutilizar la misma acción desde la interfaz web, comandos CLI o APIs.
3. **`Enums` (Ej. `EstadoDocumento`, `EstadoSolicitud`)**:
   - Aseguran que un documento solo pueda tener los estados formalmente permitidos: `'borrador'`, `'en_revision'`, `'vigente'`, `'obsoleto'`. Poseen métodos auxiliares como `badgeClass()` para pintar las etiquetas de color en Blade de forma automática.
4. **`Bitacora::registrar(...)`**:
   - Sistema de auditoría y trazabilidad integral del SGC. Cada vez que se crea, edita, aprueba o elimina un documento o solicitud, guarda quién lo hizo, fecha y hora, dirección IP, entidad afectada y datos anteriores vs nuevos.
5. **`DocumentoCodigoService`**:
   - Servicio inyectado en el constructor del controlador (`Dependency Injection`) encargado del algoritmo que calcula el código institucional consecutivo por área (por ejemplo: `CAL-PRC-001`).

---

> 💡 **Nota de Uso:** Puedes consultar o editar este archivo en cualquier momento en `Modules/SGC/DICCIONARIO_SGC.md` o en la raíz `DICCIONARIO_LARAVEL_PHP_SGC.md`.

