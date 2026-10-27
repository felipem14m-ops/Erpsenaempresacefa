<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado Maestro de Documentos Vigentes — SGC SENA</title>
    <style>
        @page {
            margin: 14mm 14mm 16mm 14mm;
            size: letter landscape;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 8.5pt;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            border: 2px solid #39A900;
        }
        .header-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 12px;
            vertical-align: middle;
        }
        .logo-cell {
            width: 22%;
            text-align: center;
            background-color: #ffffff;
        }
        .sena-logo-text {
            color: #39A900;
            font-weight: 800;
            font-size: 22pt;
            letter-spacing: -0.5px;
            margin: 0;
            line-height: 1;
        }
        .sena-sub-text {
            font-size: 7.5pt;
            color: #475569;
            text-transform: uppercase;
            font-weight: bold;
            margin-top: 3px;
            line-height: 1.2;
        }
        .title-cell {
            width: 53%;
            text-align: center;
            background-color: #f8fafc;
        }
        .doc-title {
            font-size: 13pt;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .doc-subtitle {
            font-size: 8pt;
            color: #64748b;
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
        }
        .info-cell {
            width: 25%;
            font-size: 8pt;
            background-color: #ffffff;
            line-height: 1.35;
        }
        .info-row {
            margin-bottom: 2px;
        }
        .info-label {
            font-weight: bold;
            color: #475569;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin-bottom: 12px;
        }
        .kpi-cell {
            border: 1px solid #bbf7d0;
            background-color: #f0fdf4;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 8pt;
            vertical-align: middle;
        }
        .kpi-title {
            color: #166534;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 7pt;
            margin-bottom: 2px;
        }
        .kpi-value {
            font-size: 11pt;
            font-weight: 800;
            color: #0f172a;
        }
        .master-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
            margin-bottom: 14px;
        }
        .master-table thead th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 800;
            font-size: 7.5pt;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 7px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
            vertical-align: middle;
        }
        .master-table tbody td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
            color: #334155;
        }
        .master-table tbody tr:nth-child(even) {
            background-color: #fbfcfd;
        }
        .badge-code {
            display: inline-block;
            background-color: #f0fdf4;
            border: 1px solid #86efac;
            color: #059669;
            font-weight: 700;
            border-radius: 4px;
            padding: 2px 6px;
            font-size: 8pt;
            white-space: nowrap;
        }
        .badge-version {
            display: inline-block;
            background-color: #f0fdf4;
            border: 1px solid #86efac;
            color: #059669;
            font-weight: 700;
            border-radius: 9999px;
            padding: 2px 8px;
            font-size: 7.5pt;
            text-align: center;
            white-space: nowrap;
        }
        .badge-vigente {
            display: inline-block;
            background-color: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-weight: 700;
            border-radius: 9999px;
            padding: 2px 8px;
            font-size: 7.5pt;
            text-align: center;
            white-space: nowrap;
        }
        .security-box {
            border: 1px dashed #86efac;
            background-color: #f0fdf4;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 7pt;
            color: #166534;
            margin-top: 10px;
        }
        .security-hash {
            font-family: 'Courier New', Courier, monospace;
            font-size: 6.5pt;
            color: #0f766e;
        }
        .footer {
            position: fixed;
            bottom: -5px;
            left: 0;
            right: 0;
            height: 20px;
            border-top: 1px solid #cbd5e1;
            padding-top: 3px;
            font-size: 7pt;
            color: #64748b;
            text-align: center;
        }
        .watermark {
            position: fixed;
            top: 35%;
            left: 5%;
            width: 90%;
            text-align: center;
            font-size: 38pt;
            font-weight: 800;
            color: rgba(203, 213, 225, 0.32);
            text-transform: uppercase;
            transform: rotate(-22deg);
            z-index: -1000;
            letter-spacing: 4px;
            pointer-events: none;
        }
    </style>
</head>
<body>

    <div class="watermark">
        LISTADO MAESTRO OFICIAL • COPIA NO CONTROLADA
    </div>

    <!-- Official Header Table -->
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                <div class="sena-logo-text">SENA</div>
                <div class="sena-sub-text">Centro Agroindustrial La Angostura<br>Regional Huila • SGC</div>
            </td>
            <td class="title-cell">
                <div class="doc-subtitle">SISTEMA INTEGRADO DE GESTIÓN Y AUTOCONTROL (SIGA - SGC)</div>
                <h1 class="doc-title">Listado Maestro de Documentos Vigentes</h1>
            </td>
            <td class="info-cell">
                <div class="info-row"><span class="info-label">Código:</span> SGC-LM-001</div>
                <div class="info-row"><span class="info-label">Fecha Emisión:</span> {{ $fechaHora }}</div>
                <div class="info-row"><span class="info-label">Estado:</span> Control Oficial Vigente</div>
            </td>
        </tr>
    </table>

    <!-- Resumen de Métricas KPI -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-cell" style="width: 25%;">
                <div class="kpi-title">Total Documentos Vigentes</div>
                <div class="kpi-value">{{ $documentos->count() }} Activos</div>
            </td>
            <td class="kpi-cell" style="width: 25%;">
                <div class="kpi-title">Procesos Registrados</div>
                <div class="kpi-value">{{ $procesos->count() }} Procesos</div>
            </td>
            <td class="kpi-cell" style="width: 25%;">
                <div class="kpi-title">Filtro de Proceso</div>
                <div class="kpi-value" style="font-size: 10pt; text-overflow: ellipsis; white-space: nowrap; overflow: hidden;">
                    {{ $procesoFiltro === 'TODOS' ? 'Todos los procesos' : $procesoFiltro }}
                </div>
            </td>
            <td class="kpi-cell" style="width: 25%;">
                <div class="kpi-title">Validez Institucional</div>
                <div class="kpi-value" style="font-size: 10pt; color: #16a34a;">&#10003; Oficial SENA</div>
            </td>
        </tr>
    </table>

    <!-- Tabla Principal del Listado Maestro -->
    <table class="master-table">
        <thead>
            <tr>
                <th style="width: 10%;">CÓDIGO</th>
                <th style="width: 25%;">NOMBRE DEL DOCUMENTO</th>
                <th style="width: 14%;">PROCESO</th>
                <th style="width: 12%;">TIPO</th>
                <th style="width: 8%; text-align: center;">VERSIÓN</th>
                <th style="width: 9%; text-align: center;">ESTADO</th>
                <th style="width: 10%; text-align: center;">FECHA VIGENCIA</th>
                <th style="width: 12%;">RESPONSABLE</th>
            </tr>
        </thead>
        <tbody>
            @forelse($documentos as $doc)
                @php
                    $vAct = $doc->versionVigente ?? $doc->versionActual;
                    $rawV = trim((string) ($vAct?->numero_version ?? '1.0'));
                    $cleanV = ltrim($rawV, 'vV.');
                    $fmtVersion = 'V.' . $cleanV;
                    $dtPub = $doc->fecha_publicacion ?? ($doc->fecha_elaboracion ?? $doc->creado_en);
                    $fPub = $dtPub ? \Carbon\Carbon::parse($dtPub)->format('d/m/Y') : '-';
                @endphp
                <tr>
                    <td><span class="badge-code">{{ $doc->codigo }}</span></td>
                    <td><strong>{{ $doc->nombre }}</strong></td>
                    <td>{{ $doc->proceso->nombre ?? 'General' }}</td>
                    <td>{{ $doc->tipoDoc->nombre ?? 'Documento' }}</td>
                    <td style="text-align: center;"><span class="badge-version">{{ $fmtVersion }}</span></td>
                    <td style="text-align: center;"><span class="badge-vigente">&#10003; Vigente</span></td>
                    <td style="text-align: center;">{{ $fPub }}</td>
                    <td>{{ $doc->responsable->nombre_completo ?? ($doc->responsable->nombre_usuario ?? 'Líder de Área') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 20px; color: #64748b;">
                        No se encontraron documentos vigentes registrados en el Listado Maestro oficial.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Sello de Integridad y Seguridad -->
    <div class="security-box">
        <strong>&#128274; Sello de Autenticidad y Trazabilidad Oficial SGC</strong> &bull; 
        <strong>Código:</strong> {{ $codigoVerif }} &bull; 
        <strong>Emisión:</strong> {{ $fechaHora }}<br>
        <strong>Hash Criptográfico SHA-256:</strong> <span class="security-hash">{{ $hash }}</span><br>
        <span style="font-size: 6.5pt; color: #475569;">
            Listado oficial emitido por el Sistema de Gestión de Calidad (SGC) del Servicio Nacional de Aprendizaje - SENA, Centro de Formación Agroindustrial La Angostura. La información contenida refleja el estado de vigencia formal institucional a la fecha de corte. Toda versión física impresa se cataloga como Copia No Controlada.
        </span>
    </div>

    <div class="footer">
        SENA • Sistema de Gestión de la Calidad (SGC) • Centro de Formación Agroindustrial La Angostura • Regional Huila
    </div>

</body>
</html>
