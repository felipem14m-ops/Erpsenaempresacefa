{{-- Plantilla institucional: el encabezado y el pie se repiten en todas las páginas.
     PdfInstitucionalService agrega el número de página. --}}
@php $logo = public_path(config('sgc.reportes.logo_ruta')); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>@yield('titulo') – SGC SENA</title>
    <style>
        @page { margin: 36mm 13mm 22mm 13mm; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; line-height: 1.35; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; }

        .encabezado { position: fixed; top: -28mm; left: 0; right: 0; height: 23mm; border-bottom: 3px solid #39A900; }
        .encabezado td { vertical-align: middle; padding: 0 8px; }
        .encabezado .logo { width: 20mm; padding-left: 0; }
        .encabezado .logo img { width: 18mm; }
        .encabezado .textos { border-left: 2px solid #39A900; }
        .encabezado .institucion { font-size: 12pt; font-weight: bold; color: #39A900; }
        .encabezado .centro { font-size: 7.5pt; color: #475569; }
        .encabezado .titulo { margin-top: 3px; font-size: 10.5pt; font-weight: bold; color: #00304D; text-transform: uppercase; }
        .encabezado .ficha { width: 48mm; padding: 5px 8px; background: #00304D; color: #ffffff; font-size: 7pt; }

        .pie { position: fixed; bottom: -15mm; left: 0; right: 0; height: 10mm; padding-top: 5px; border-top: 2px solid #39A900; font-size: 7pt; color: #475569; }
        .pie .texto { margin-right: 40mm; }
        .pie strong { color: #00304D; }

        .info { margin-bottom: 10px; }
        .info td { padding: 5px 8px; border: 1px solid #d7e3d0; }
        .info .etiqueta { width: 17%; background: #f1f9ec; color: #00304D; font-weight: bold; }

        .indicadores { table-layout: fixed; margin-bottom: 12px; }
        .indicadores td { padding: 6px 4px; border: 1px solid #d7e3d0; border-top: 3px solid #39A900; text-align: center; }
        .indicadores .valor { font-size: 13pt; font-weight: bold; color: #007832; }
        .indicadores .nombre { font-size: 6.5pt; color: #475569; }

        .seccion { margin: 14px 0 6px; padding: 5px 9px; border-left: 5px solid #39A900; background: #00304D; color: #ffffff; font-size: 9pt; font-weight: bold; page-break-after: avoid; }

        .salto { page-break-before: always; margin-top: 0; }

        .datos { font-size: 7.5pt; }
        .datos th { padding: 6px; border: 1px solid #007832; background: #007832; color: #ffffff; font-size: 7pt; text-align: left; }
        .datos td { padding: 5px 6px; border: 1px solid #d9e2ec; word-wrap: break-word; }
        .datos tr { page-break-inside: avoid; }
        .datos tbody tr:nth-child(even) td { background: #f6fbf3; }
        .datos tbody tr.totales td { border-top: 2px solid #39A900; background: #ddf0d2; color: #00304D; font-weight: bold; }
        .datos td:first-child { white-space: nowrap; }
        .datos .centrado { text-align: center; }

        .aviso { padding: 8px; border-left: 4px solid #FDC300; background: #fff8dc; }
        .sello { margin-top: 12px; padding: 8px 10px; border: 1px solid #39A900; background: #f1f9ec; font-size: 7pt; page-break-inside: avoid; }
        .sello .codigo { font-size: 11pt; font-weight: bold; color: #007832; }
        .sello .nota { margin-top: 4px; font-size: 6.5pt; color: #475569; }
        @yield('estilos')
    </style>
</head>
<body>
    <div class="encabezado">
        <table>
            <tr>
                <td class="logo">
                    @if(is_file($logo))
                        <img src="{{ $logo }}" alt="Logo SENA">
                    @endif
                </td>
                <td class="textos">
                    <div class="institucion">{{ config('sgc.reportes.institucion') }}</div>
                    <div class="centro">{{ config('sgc.reportes.centro') }}</div>
                    <div class="titulo">@yield('titulo')</div>
                </td>
                <td class="ficha">@yield('ficha')</td>
            </tr>
        </table>
    </div>

    <div class="pie">
        <div class="texto">
            <strong>{{ config('sgc.reportes.pie_pagina') }}</strong><br>
            @yield('pie')
        </div>
    </div>

    @yield('contenido')
</body>
</html>
