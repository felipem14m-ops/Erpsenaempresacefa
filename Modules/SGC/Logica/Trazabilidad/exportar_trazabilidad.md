# Exportar Bitácora de Auditoría a CSV / Excel

La lógica de esta funcionalidad se maneja principalmente desde el controlador `TrazabilidadController.php` y la vista `Admin/Trazabilidad/index.blade.php`.

Para realizar esta acción, el usuario con privilegios de auditoría interactúa con el botón "Exportar Bitácora", ubicado en el extremo superior derecho del encabezado en la vista de trazabilidad documental. Este botón está programado como un enlace que concatena todos los filtros activos aplicados actualmente en la vista mediante `request()->all()`. La petición se remite al controlador `TrazabilidadController.php` a través de la ruta con nombre `sgc.trazabilidad.export`, que corresponde a la URL `/sgc/trazabilidad/export` mediante una solicitud de tipo `GET`. Esta ruta se encuentra salvaguardada por los middlewares `auth` y `acceso.modulo:SGC,ver_trazabilidad`, evitando descargas no autorizadas de información confidencial y de control institucional.

Al recibir la petición `GET`, el método `export` de la clase `TrazabilidadController` recibe los parámetros opcionales de filtrado: el término de búsqueda global (`search`), el tipo de acción seleccionada (`accion`), el usuario autor (`usuario`) y la fecha del evento (`fecha`). Con estos datos, construye exactamente el mismo árbol de consulta que la vista de consulta ordinaria sobre el modelo `Bitacora`, precargando las relaciones `with(['usuario.rol'])` y ordenando los eventos de forma cronológica inversa con `orderBy('registrado_en', 'desc')` y `orderBy('id', 'desc')`.

Si el usuario tiene activos criterios de búsqueda, el controlador aplica las cláusulas correspondientes:
- Coincidencia en descripciones, módulos, direcciones IP o datos del usuario si `search` contiene texto.
- Coincidencia en el tipo de acción institucional si `accion` es diferente a `all`.
- Filtrado por `usuario_id` específico o eventos de sistema (`whereNull('usuario_id')`) según el parámetro `usuario`.
- Delimitación por fecha actual o rango específico parseado con `Carbon::parse()` si `fecha` está presente.

Posteriormente, el controlador define un nombre de archivo institucional dinámico con marca de tiempo precisa (`SGC_Bitacora_Trazabilidad_YYYY-MM-DD_His.csv`) y configura las cabeceras HTTP de respuesta:
1. `Content-Type`: Establecido en `text/csv; charset=UTF-8` para garantizar la interpretación como hoja de cálculo.
2. `Content-Disposition`: Configurado como `attachment; filename="{nombre_archivo}"`, instruyendo al navegador web para forzar la descarga inmediata como archivo adjunto.
3. Cabeceras de control de caché (`Pragma: no-cache`, `Cache-Control: must-revalidate, post-check=0, pre-check=0`, `Expires: 0`) para asegurar que el archivo descargado contenga siempre los datos en tiempo real sin almacenamiento en búferes intermedios.

Para evitar saturar la memoria RAM del servidor PHP al procesar miles de registros históricos de auditoría, el controlador utiliza un objeto `StreamedResponse` mediante `response()->stream($callback, 200, $headers)`. Dentro de la función de devolución de llamada (*callback*):
- Abre el flujo de salida estándar `php://output` en modo de escritura (`fopen('php://output', 'w')`).
- Inyecta de forma obligatoria la secuencia de bytes del BOM UTF-8 (`fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF))`). Esta firma de orden de bytes es crucial para que suites ofimáticas como Microsoft Excel interpreten adecuadamente la codificación UTF-8, mostrando correctamente tildes, caracteres especiales y la letra 'ñ' sin requerir transformaciones manuales por parte del usuario.
- Escribe las líneas del encabezado institucional SENA:
  1. `SENA - CENTRO DE FORMACIÓN AGROINDUSTRIAL LA ANGOSTURA`
  2. `SISTEMA DE GESTIÓN DE CALIDAD (SGC) - BITÁCORA DE TRAZABILIDAD DOCUMENTAL`
  3. Metadatos de auditoría: `Generado el: [DD/MM/YYYY HH:mm:ss]`, junto con el conteo de `Total Registros: [N]`.
  4. Fila en blanco como separador visual.
- Escribe la fila de cabecera con las doce columnas estándar del reporte de auditoría: `ID`, `Fecha y Hora`, `Usuario`, `Rol Institucional`, `Acción`, `Módulo Afectado`, `Entidad`, `ID Entidad`, `Detalle de la Operación`, `Resultado`, `Dirección IP` y `Navegador / User Agent`.
- Procesa el conjunto de datos por lotes mediante el método `$query->chunk(200, function ($registros) use ($file) { ... })`. Por cada lote de doscientos registros, itera y escribe cada fila formateando la fecha (`d/m/Y H:i:s`), normalizando los nombres de usuario y roles, limpiando las descripciones y asegurando que las direcciones IP y navegadores clientes se capturen fielmente.
- Al culminar la iteración de todos los chunks, cierra el puntero de archivo con `fclose($file)`.

El navegador web del usuario recibe el flujo de datos y descarga directamente el archivo CSV generado. La operación no altera el estado de la página en la interfaz ni recarga la vista, permitiendo al usuario continuar consultando la información mientras se procesa la descarga. Si ocurre un fallo en la conexión del cliente o en la base de datos, el flujo se interrumpe de forma limpia liberando los recursos de memoria del servidor.
