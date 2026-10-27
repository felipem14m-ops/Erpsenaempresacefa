<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Exportación para Auditoría – SGC SENA</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', sans-serif;
            font-size: 9.5pt;
            color: #1e293b;
            line-height: 1.5;
        }
        .header-institucional {
            border-bottom: 3px solid #39A900;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .logo-wrap { float: left; margin-right: 12px; }
        .logo-wrap img { width: 50px; height: auto; }
        .info-inst { overflow: hidden; }
        .institucion { font-size: 12pt; font-weight: bold; color: #004a1c; }
        .centro { font-size: 8.5pt; color: #475569; }
        .titulo-reporte { margin-top: 5px; font-size: 11pt; font-weight: bold; color: #1e293b; }
        .clearfix::after { content: ''; display: table; clear: both; }
        .sello-auditoria {
            background: #f0fdf4;
            border: 2px solid #39A900;
            border-radius: 4px;
            padding: 8px 12px;
            margin: 10px 0;
            font-size: 8pt;
        }
        .sello-auditoria .sello-titulo {
            font-weight: bold;
            color: #004a1c;
            font-size: 9pt;
            margin-bottom: 4px;
        }
        .sello-auditoria .sello-item { margin-bottom: 2px; }
        .sello-auditoria .sello-label { color: #64748b; font-weight: bold; }
        .seccion-titulo {
            background: #004a1c;
            color: #fff;
            padding: 5px 10px;
            font-size: 9pt;
            font-weight: bold;
            margin: 14px 0 6px 0;
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .tabla-datos {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        .tabla-datos thead th {
            background-color: #065f46;
            color: #fff;
            padding: 5px 7px;
            text-align: left;
            font-size: 7.5pt;
            text-transform: uppercase;
        }
        .tabla-datos tbody tr:nth-child(even) { background-color: #f8fafc; }
        .tabla-datos tbody td { padding: 4px 7px; border-bottom: 1px solid #e2e8f0; }
        .resumen-grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9pt; }
        .resumen-grid td { padding: 5px 10px; border: 1px solid #e2e8f0; }
        .resumen-grid .r-label { font-weight: bold; color: #004a1c; background: #f0fdf4; width: 50%; }
        .resumen-grid .r-valor { text-align: center; font-weight: bold; }
        .footer-doc {
            margin-top: 16px;
            border-top: 2px solid #39A900;
            padding-top: 8px;
            font-size: 7.5pt;
            color: #64748b;
            background: #f8fafc;
            padding: 8px 12px;
        }
        .advertencia-integridad {
            font-size: 7pt;
            color: #64748b;
            font-style: italic;
            margin-top: 4px;
        }
        .codigo-grande {
            font-size: 12pt;
            font-family: 'DejaVu Sans Mono', monospace;
            font-weight: bold;
            color: #004a1c;
            letter-spacing: 2px;
        }
    </style>
</head>
<body>

    {{-- ENCABEZADO INSTITUCIONAL --}}
    <div class="header-institucional clearfix">
        <div class="logo-wrap">
            @if(file_exists($logoRuta))
                <img src="{{ $logoRuta }}" alt="Logo SENA">
            @endif
        </div>
        <div class="info-inst">
            <div class="institucion">{{ $institucion }}</div>
            <div class="centro">{{ $centro }}</div>
            <div class="titulo-reporte">Exportación para Auditoría Documental</div>
        </div>
    </div>

    {{-- METADATOS DEL REPORTE --}}
    <table style="width:100%;border-collapse:collapse;font-size:8.5pt;margin-bottom:10px;">
        <tr>
            <td style="padding:3px 6px;color:#64748b;font-weight:bold;width:130px;">Período de análisis:</td>
            <td>{{ $resultado->filtros->periodoDescripcion() }}</td>
            <td style="padding:3px 6px;color:#64748b;font-weight:bold;width:110px;">Fecha generación:</td>
            <td>{{ $fechaHoraGen }}</td>
        </tr>
        <tr>
            <td style="padding:3px 6px;color:#64748b;font-weight:bold;">Generado por:</td>
            <td>{{ $usuarioGen }}</td>
            <td style="padding:3px 6px;color:#64748b;font-weight:bold;">Sistema:</td>
            <td>SGC – Gestión de Calidad Documental</td>
        </tr>
    </table>

    {{-- SELLO DE INTEGRIDAD --}}
    <div class="sello-auditoria">
        <div class="sello-titulo">🔏 Sello de Integridad del Sistema</div>
        <div class="sello-item">
            <span class="sello-label">Código de Verificación:</span>
            <span class="codigo-grande">{{ $codigoVerif }}</span>
        </div>
        <div class="sello-item">
            <span class="sello-label">SHA-256 (completo):</span>
            <span style="font-family:'DejaVu Sans Mono',monospace;font-size:7pt;word-break:break-all;">{{ $hash }}</span>
        </div>
        <div class="advertencia-integridad">
            NOTA: Este sello es un código de verificación de integridad generado por el sistema (HMAC-SHA256).
            NO es una firma electrónica certificada con valor legal. La integridad del reporte puede verificarse
            comparando el código de verificación con el registrado en el sistema (tabla reportes_generados).
        </div>
    </div>

    {{-- SECCIÓN 1: DOCUMENTOS VIGENTES --}}
    <div class="seccion-titulo">1. Inventario de Documentos Vigentes</div>
    @if(!empty($resultado->metadatos['documentos_vigentes']) && $resultado->metadatos['documentos_vigentes']->isNotEmpty())
    <table class="tabla-datos">
        <thead>
            <tr>
                <th>Código</th><th>Nombre</th><th>Versión</th><th>Proceso</th><th>Área</th><th>F. Publicación</th><th>Responsable</th>
            </tr>
        </thead>
        <tbody>
            @foreach($resultado->metadatos['documentos_vigentes'] as $doc)
            <tr>
                <td>{{ $doc->codigo }}</td>
                <td>{{ $doc->nombre }}</td>
                <td>v{{ $doc->version }}</td>
                <td>{{ $doc->proceso }}</td>
                <td>{{ $doc->area }}</td>
                <td>{{ $doc->fecha_publicacion ? \Carbon\Carbon::parse($doc->fecha_publicacion)->format('d/m/Y') : '—' }}</td>
                <td>{{ $doc->responsable }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p style="padding:8px;background:#fef9c3;font-size:8.5pt;">Sin documentos vigentes en el alcance definido.</p>
    @endif

    {{-- SECCIÓN 2: RESUMEN DE SOLICITUDES --}}
    <div class="seccion-titulo">2. Resumen de Solicitudes Documentales</div>
    @if(!empty($resultado->metadatos['resumen_solicitudes']))
    @php $rs = $resultado->metadatos['resumen_solicitudes']; @endphp
    <table class="resumen-grid">
        <tr>
            <td class="r-label">Solicitudes Radicadas</td><td class="r-valor">{{ $rs['radicadas'] }}</td>
            <td class="r-label">Solicitudes Aprobadas</td><td class="r-valor">{{ $rs['aprobadas'] }}</td>
        </tr>
        <tr>
            <td class="r-label">Solicitudes Rechazadas</td><td class="r-valor">{{ $rs['rechazadas'] }}</td>
            <td class="r-label">En Revisión</td><td class="r-valor">{{ $rs['en_revision'] }}</td>
        </tr>
    </table>
    @endif

    {{-- SECCIÓN 3: VERSIONES DEL PERÍODO --}}
    <div class="seccion-titulo">3. Versiones Publicadas / Obsoletizadas en el Período</div>
    @if(!empty($resultado->metadatos['versiones']) && $resultado->metadatos['versiones']->isNotEmpty())
    <table class="tabla-datos">
        <thead>
            <tr>
                <th>Código</th><th>Documento</th><th>Versión</th><th>Estado</th><th>F. Publicación</th><th>Publicado Por</th><th>Proceso</th>
            </tr>
        </thead>
        <tbody>
            @foreach($resultado->metadatos['versiones'] as $v)
            <tr>
                <td>{{ $v->codigo }}</td>
                <td>{{ $v->nombre }}</td>
                <td>v{{ $v->numero_version }}</td>
                <td>{{ ucfirst($v->estado_version) }}</td>
                <td>{{ $v->fecha_publicacion ? \Carbon\Carbon::parse($v->fecha_publicacion)->format('d/m/Y') : '—' }}</td>
                <td>{{ $v->publicado_por }}</td>
                <td>{{ $v->proceso }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p style="padding:8px;background:#fef9c3;font-size:8.5pt;">Sin versiones publicadas en el período definido.</p>
    @endif

    {{-- SECCIÓN 4: EXTRACTO BITÁCORA SGC --}}
    <div class="seccion-titulo">4. Extracto de Bitácora SGC (Evidencia de Trazabilidad)</div>
    @if(!empty($resultado->metadatos['bitacora']) && $resultado->metadatos['bitacora']->isNotEmpty())
    <table class="tabla-datos">
        <thead>
            <tr>
                <th>Fecha y Hora</th><th>Acción</th><th>Usuario</th><th>Entidad</th><th>Descripción</th><th>Resultado</th>
            </tr>
        </thead>
        <tbody>
            @foreach($resultado->metadatos['bitacora'] as $b)
            <tr>
                <td>{{ $b->registrado_en ? \Carbon\Carbon::parse($b->registrado_en)->format('d/m/Y H:i') : '—' }}</td>
                <td>{{ $b->accion }}</td>
                <td>{{ $b->usuario }}</td>
                <td>{{ $b->entidad }}@if($b->entidad_id) #{{ $b->entidad_id }}@endif</td>
                <td>{{ \Illuminate\Support\Str::limit($b->descripcion, 80) }}</td>
                <td>{{ ucfirst($b->resultado ?? '') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p style="padding:8px;background:#fef9c3;font-size:8.5pt;">Sin eventos en la bitácora SGC para el período definido.</p>
    @endif

    {{-- PIE DE FIRMA --}}
    <div class="footer-doc">
        <div><strong>{{ $piePagina }}</strong></div>
        <div style="margin-top:4px;">{{ $firmaPie }}</div>
        <div class="advertencia-integridad">
            Las restricciones de permisos del PDF son una barrera de uso, no una garantía criptográfica.
            Para verificar la integridad, compare el código de verificación con el registrado en el sistema.
        </div>
    </div>

</body>
</html>
