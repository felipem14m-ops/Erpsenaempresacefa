<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $documento->codigo }} — {{ $documento->nombre }}</title>
    <style>
        @page {
            margin: 20mm 15mm 20mm 15mm;
            size: letter portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 11pt;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            border: 2px solid #39A900;
        }
        .header-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 12px;
            vertical-align: middle;
        }
        .logo-cell {
            width: 25%;
            text-align: center;
            background-color: #ffffff;
        }
        .sena-logo-text {
            color: #39A900;
            font-weight: 800;
            font-size: 20pt;
            letter-spacing: -0.5px;
            margin: 0;
        }
        .sena-sub-text {
            font-size: 7.5pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            margin-top: 2px;
        }
        .title-cell {
            width: 50%;
            text-align: center;
            background-color: #f8fafc;
        }
        .doc-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
            text-transform: uppercase;
        }
        .doc-subtitle {
            font-size: 8pt;
            color: #64748b;
            margin-top: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-cell {
            width: 25%;
            font-size: 8.5pt;
            background-color: #ffffff;
            line-height: 1.4;
        }
        .info-row {
            margin-bottom: 3px;
        }
        .info-label {
            font-weight: bold;
            color: #475569;
        }
        .section-header {
            background-color: #f0fdf4;
            border-left: 4px solid #39A900;
            padding: 6px 12px;
            margin-top: 20px;
            margin-bottom: 12px;
        }
        .section-title {
            color: #166534;
            font-size: 11pt;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .meta-table th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 10px;
            text-align: left;
            border: 1px solid #e2e8f0;
            font-weight: 700;
        }
        .meta-table td {
            padding: 8px 10px;
            font-size: 9.5pt;
            border: 1px solid #e2e8f0;
            color: #1e293b;
        }
        .content-box {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 15px;
            font-size: 10pt;
            line-height: 1.6;
            margin-bottom: 20px;
            color: #334155;
            text-align: justify;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            font-size: 8pt;
            font-weight: bold;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .badge-vigente {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }
        .badge-obsoleto {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .badge-borrador {
            background-color: #fef9c3;
            color: #854d0e;
            border: 1px solid #fde047;
        }
        .history-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-top: 10px;
        }
        .history-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: bold;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        .history-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 30px;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 7.5pt;
            color: #94a3b8;
            text-align: center;
        }
        .watermark {
            position: fixed;
            top: 40%;
            left: 10%;
            width: 80%;
            text-align: center;
            font-size: 50pt;
            font-weight: 800;
            color: rgba(226, 232, 240, 0.45);
            text-transform: uppercase;
            transform: rotate(-30deg);
            z-index: -1000;
        }
    </style>
</head>
<body>

    @php
        $estadoStr = strtolower($documento->estado instanceof \BackedEnum ? $documento->estado->value : (string) $documento->estado);
        $verNum = $versionActual->numero_version ?? '1.0';
        $fechaPub = $documento->fecha_publicacion ? \Carbon\Carbon::parse($documento->fecha_publicacion)->format('d/m/Y') : ($documento->creado_en ? \Carbon\Carbon::parse($documento->creado_en)->format('d/m/Y') : date('d/m/Y'));
        $proximaRev = $documento->fecha_proxima_revision ? \Carbon\Carbon::parse($documento->fecha_proxima_revision)->format('d/m/Y') : \Carbon\Carbon::now()->addYear()->format('d/m/Y');
    @endphp

    <div class="watermark">
        {{ $estadoStr === 'obsoleto' ? 'DOCUMENTO OBSOLETO' : 'DOCUMENTO CONTROLADO' }}
    </div>

    <!-- Official Header Table -->
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                <div class="sena-logo-text">SENA</div>
                <div class="sena-sub-text">Sistema de Gestión de la Calidad</div>
            </td>
            <td class="title-cell">
                <div class="doc-subtitle">SISTEMA INTEGRADO DE GESTIÓN Y AUTOCONTROL</div>
                <h1 class="doc-title">{{ $documento->nombre }}</h1>
            </td>
            <td class="info-cell">
                <div class="info-row"><span class="info-label">Código:</span> {{ $documento->codigo }}</div>
                <div class="info-row"><span class="info-label">Versión:</span> {{ $verNum }}</div>
                <div class="info-row"><span class="info-label">Fecha Vigencia:</span> {{ $fechaPub }}</div>
                <div class="info-row"><span class="info-label">Página:</span> 1 de 1</div>
            </td>
        </tr>
    </table>

    <!-- Ficha de Metadatos -->
    <div class="section-header">
        <h2 class="section-title">1. Identificación y Control del Documento</h2>
    </div>

    <table class="meta-table">
        <tr>
            <th>Proceso</th>
            <td>{{ $documento->proceso->nombre ?? 'Gestión Estratégica' }} ({{ $documento->proceso->codigo ?? 'GE' }})</td>
            <th>Área Responsable</th>
            <td>{{ $documento->area->nombre ?? 'Dirección General' }}</td>
        </tr>
        <tr>
            <th>Tipo de Documento</th>
            <td>{{ $documento->tipoDoc->nombre ?? 'Manual / Procedimiento' }}</td>
            <th>Estado de Vigencia</th>
            <td>
                @if($estadoStr === 'vigente')
                    <span class="badge badge-vigente">Vigente (Oficial)</span>
                @elseif($estadoStr === 'obsoleto')
                    <span class="badge badge-obsoleto">Obsoleto (Archivado)</span>
                @else
                    <span class="badge badge-borrador">{{ ucfirst($estadoStr) }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Elaborado / Gestionado Por</th>
            <td>{{ $documento->responsable->nombre_completo ?? ($documento->responsable->nombre_usuario ?? 'Responsable Institucional') }}</td>
            <th>Próxima Revisión</th>
            <td>{{ $proximaRev }}</td>
        </tr>
    </table>

    <!-- Contenido y Alcance -->
    <div class="section-header">
        <h2 class="section-title">2. Objeto y Alcance Institucional</h2>
    </div>

    <div class="content-box">
        <p><strong>Descripción y Objeto:</strong></p>
        <p>{{ $documento->descripcion ?: 'El presente documento describe los lineamientos, metodologías y criterios estandarizados aprobados en el marco del Sistema Integrado de Gestión y Autocontrol del SENA, orientados a garantizar la calidad, trazabilidad y oportunidad en la prestación de los servicios formativos y administrativos del Centro de Formación.' }}</p>

        <p><strong>Directriz de Aplicabilidad:</strong></p>
        <p>Este documento es de estricto cumplimiento para todo el personal, instructores, aprendices y contratistas vinculados al proceso de {{ $documento->proceso->nombre ?? 'Gestión Institucional' }}. Toda copia no registrada ni descargada directamente desde el Listado Maestro oficial se considera Copia No Controlada.</p>
    </div>

    <!-- Historial de Versiones -->
    <div class="section-header">
        <h2 class="section-title">3. Control de Versiones y Trazabilidad de Cambios</h2>
    </div>

    <table class="history-table">
        <thead>
            <tr>
                <th style="width: 12%;">Versión</th>
                <th style="width: 18%;">Fecha Entrada</th>
                <th style="width: 18%;">Estado</th>
                <th style="width: 32%;">Descripción del Cambio</th>
                <th style="width: 20%;">Autorizado Por</th>
            </tr>
        </thead>
        <tbody>
            @forelse($documento->versiones as $v)
                <tr>
                    <td><strong>V{{ $v->numero_version }}</strong></td>
                    <td>{{ $v->fecha_publicacion ? \Carbon\Carbon::parse($v->fecha_publicacion)->format('d/m/Y') : ($v->creado_en ? \Carbon\Carbon::parse($v->creado_en)->format('d/m/Y') : '-') }}</td>
                    <td>
                        <span class="badge {{ $v->estado === 'vigente' ? 'badge-vigente' : ($v->estado === 'obsoleto' ? 'badge-obsoleto' : 'badge-borrador') }}">
                            {{ strtoupper($v->estado) }}
                        </span>
                    </td>
                    <td>{{ $v->descripcion_cambio ?: 'Aprobación y publicación formal en el SGC.' }}</td>
                    <td>{{ $v->publicador->nombre_completo ?? ($v->creador->nombre_completo ?? 'Responsable de Calidad') }}</td>
                </tr>
            @empty
                <tr>
                    <td><strong>V{{ $verNum }}</strong></td>
                    <td>{{ $fechaPub }}</td>
                    <td><span class="badge badge-vigente">VIGENTE</span></td>
                    <td>Versión inicial oficial registrada y aprobada.</td>
                    <td>Responsable de Calidad SGC</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        SENA • Sistema de Gestión de la Calidad (SGC) • Centro de Formación Agroindustrial La Angostura • Documento Oficial Controlado
    </div>

</body>
</html>
