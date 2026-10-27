<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $resultado->titulo }} – SGC SENA</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', sans-serif;
            font-size: 10pt;
            color: #1e293b;
            line-height: 1.5;
        }
        .header-institucional {
            border-bottom: 3px solid #39A900;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header-institucional .logo-wrap {
            float: left;
            margin-right: 14px;
        }
        .header-institucional img { width: 52px; height: auto; }
        .header-institucional .info-inst { overflow: hidden; }
        .header-institucional .institucion {
            font-size: 13pt;
            font-weight: bold;
            color: #004a1c;
        }
        .header-institucional .centro { font-size: 9pt; color: #475569; }
        .header-institucional .titulo-reporte {
            margin-top: 6px;
            font-size: 12pt;
            font-weight: bold;
            color: #1e293b;
        }
        .clearfix::after { content: ''; display: table; clear: both; }
        .meta-tabla {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9pt;
        }
        .meta-tabla td { padding: 3px 6px; }
        .meta-tabla .label { color: #64748b; font-weight: bold; width: 140px; }
        /* Indicadores */
        .indicadores-wrap {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 14px;
        }
        .indicadores-wrap .ind-titulo {
            font-size: 9pt;
            font-weight: bold;
            color: #004a1c;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .indicadores-wrap .ind-grid { display: block; }
        .ind-item {
            display: inline-block;
            margin-right: 18px;
            margin-bottom: 4px;
        }
        .ind-label { font-size: 8pt; color: #64748b; }
        .ind-valor { font-size: 11pt; font-weight: bold; color: #004a1c; }
        /* Tabla principal */
        .tabla-datos {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .tabla-datos thead th {
            background-color: #004a1c;
            color: #ffffff;
            padding: 6px 8px;
            text-align: left;
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .tabla-datos tbody tr:nth-child(even) { background-color: #f8fafc; }
        .tabla-datos tbody tr:last-child { font-weight: bold; background-color: #e8f5e9; }
        .tabla-datos tbody td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; }
        /* Pie de página */
        .footer-doc {
            margin-top: 20px;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
            font-size: 8pt;
            color: #64748b;
        }
        .page-number:after { content: counter(page); }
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
            <div class="titulo-reporte">{{ $resultado->titulo }}</div>
        </div>
    </div>

    {{-- METADATOS DEL REPORTE --}}
    <table class="meta-tabla">
        <tr>
            <td class="label">Período:</td>
            <td>{{ $resultado->filtros->periodoDescripcion() }}</td>
            <td class="label">Generado:</td>
            <td>{{ $fechaHoraGen }}</td>
        </tr>
        <tr>
            <td class="label">Generado por:</td>
            <td>{{ $usuarioGen }}</td>
            <td class="label">Sistema:</td>
            <td>SGC – Sistema de Gestión de Calidad</td>
        </tr>
    </table>

    {{-- INDICADORES RESUMEN --}}
    @if(!empty($resultado->indicadores))
    <div class="indicadores-wrap">
        <div class="ind-titulo">Indicadores Resumen</div>
        <div class="ind-grid">
            @foreach($resultado->indicadores as $k => $v)
                <span class="ind-item">
                    <span class="ind-label">{{ ucfirst(str_replace('_', ' ', $k)) }}:</span>
                    <span class="ind-valor">{{ $v }}</span>
                </span>
            @endforeach
        </div>
    </div>
    @endif

    {{-- TABLA DE DATOS --}}
    @if($resultado->tieneDatos())
    <table class="tabla-datos">
        <thead>
            <tr>
                @foreach($resultado->columnas as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($resultado->filas as $fila)
            <tr>
                @foreach($fila as $celda)
                    <td>{{ $celda }}</td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p style="padding:12px;background:#fef9c3;border:1px solid #fde047;border-radius:4px;">
        No se encontraron registros para los filtros aplicados.
    </p>
    @endif

    {{-- PIE DE PÁGINA --}}
    <div class="footer-doc">
        <div>{{ $piePagina }}</div>
        <div style="margin-top:4px;">
            Generado por: {{ $usuarioGen }} | {{ $fechaHoraGen }}
        </div>
    </div>

</body>
</html>
