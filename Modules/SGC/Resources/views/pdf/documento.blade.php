<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $documento->codigo }} — {{ $documento->nombre }}</title>
    <style>
        @page {
            margin: 18mm 15mm 20mm 15mm;
            size: letter portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 10pt;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            border: 2px solid #39A900;
        }
        .header-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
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
            font-size: 19pt;
            letter-spacing: -0.5px;
            margin: 0;
            line-height: 1.1;
        }
        .sena-sub-text {
            font-size: 7pt;
            color: #475569;
            text-transform: uppercase;
            font-weight: bold;
            margin-top: 3px;
            line-height: 1.2;
        }
        .title-cell {
            width: 48%;
            text-align: center;
            background-color: #f8fafc;
        }
        .doc-title {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
            text-transform: uppercase;
            line-height: 1.25;
        }
        .doc-subtitle {
            font-size: 7.5pt;
            color: #64748b;
            margin-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .info-cell {
            width: 27%;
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
        .section-header {
            background-color: #f0fdf4;
            border-left: 4px solid #39A900;
            padding: 5px 10px;
            margin-top: 14px;
            margin-bottom: 8px;
        }
        .section-title {
            color: #166534;
            font-size: 9.5pt;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .meta-table th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 6px 8px;
            text-align: left;
            border: 1px solid #e2e8f0;
            font-weight: 700;
            width: 20%;
        }
        .meta-table td {
            padding: 6px 8px;
            font-size: 8.5pt;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            width: 30%;
        }
        .content-box {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 10px 14px;
            font-size: 9pt;
            line-height: 1.5;
            margin-bottom: 12px;
            color: #334155;
            text-align: justify;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            font-size: 7.5pt;
            font-weight: bold;
            border-radius: 9999px;
            text-transform: uppercase;
        }
        .badge-vigente {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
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
            font-size: 8pt;
            margin-top: 6px;
            margin-bottom: 12px;
        }
        .history-table th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: bold;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
            text-transform: uppercase;
            font-size: 7.5pt;
            letter-spacing: 0.3px;
        }
        .history-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 14px;
        }
        .signatures-table td {
            width: 33.33%;
            border: 1px solid #cbd5e1;
            padding: 8px;
            vertical-align: top;
            font-size: 8pt;
            background-color: #ffffff;
        }
        .sig-role {
            font-weight: bold;
            color: #166534;
            text-transform: uppercase;
            font-size: 7.5pt;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .sig-name {
            font-weight: 700;
            color: #0f172a;
            font-size: 8.5pt;
            margin-bottom: 2px;
        }
        .sig-cargo {
            color: #64748b;
            font-size: 7.5pt;
            line-height: 1.3;
        }
        .sig-space {
            height: 25px;
        }
        .security-box {
            border: 1px dashed #86efac;
            background-color: #f0fdf4;
            padding: 8px 12px;
            border-radius: 4px;
            margin-top: 10px;
            margin-bottom: 15px;
            font-size: 7.5pt;
            color: #166534;
        }
        .security-title {
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }
        .security-hash {
            font-family: 'Courier New', Courier, monospace;
            font-size: 7pt;
            color: #0f766e;
            word-break: break-all;
        }
        .footer {
            position: fixed;
            bottom: -5px;
            left: 0;
            right: 0;
            height: 25px;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 7pt;
            color: #64748b;
            text-align: center;
        }
        .watermark {
            position: fixed;
            top: 38%;
            left: 5%;
            width: 90%;
            text-align: center;
            font-size: 42pt;
            font-weight: 800;
            color: rgba(203, 213, 225, 0.35);
            text-transform: uppercase;
            transform: rotate(-30deg);
            z-index: -1000;
            letter-spacing: 4px;
            pointer-events: none;
        }
    </style>
</head>
<body>

    @php
        $estadoVal = $documento->estado instanceof \BackedEnum ? $documento->estado->value : (string) $documento->estado;
        $estadoStr = strtolower($estadoVal);
        
        $vActual = $versionActual ?? ($documento->versionVigente ?? $documento->versionActual);
        $rawVer = trim((string) ($vActual?->numero_version ?? '1.0'));
        $cleanVer = ltrim($rawVer, 'vV.');
        $dispVersion = 'V.' . $cleanVer;
        
        $dtPub = $documento->fecha_publicacion ?? ($documento->fecha_elaboracion ?? $documento->creado_en);
        $fechaPub = $dtPub ? \Carbon\Carbon::parse($dtPub)->format('d/m/Y') : date('d/m/Y');
        
        $proximaRev = $documento->fecha_proxima_revision 
            ? \Carbon\Carbon::parse($documento->fecha_proxima_revision)->format('d/m/Y') 
            : \Carbon\Carbon::now()->addYear()->format('d/m/Y');
            
        $docHash = $hash ?? hash('sha256', "{$documento->codigo}|{$documento->nombre}|{$cleanVer}");
        $docVerif = $codigoVerif ?? ('SGC-VERIF-' . strtoupper(substr($docHash, 0, 8)));
        $docEmision = $fechaHoraEmision ?? now()->timezone('America/Bogota')->format('d/m/Y h:i A');
    @endphp

    <div class="watermark">
        {{ $estadoStr === 'obsoleto' ? 'DOCUMENTO OBSOLETO' : 'DOCUMENTO CONTROLADO' }}
    </div>

    <!-- Encabezado Institucional Oficial SENA -->
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                <div class="sena-logo-text">SENA</div>
                <div class="sena-sub-text">Centro Agroindustrial La Angostura<br>Regional Huila • SGC</div>
            </td>
            <td class="title-cell">
                <div class="doc-subtitle">SISTEMA INTEGRADO DE GESTIÓN Y AUTOCONTROL</div>
                <h1 class="doc-title">{{ $documento->nombre }}</h1>
            </td>
            <td class="info-cell">
                <div class="info-row"><span class="info-label">Código:</span> {{ $documento->codigo }}</div>
                <div class="info-row"><span class="info-label">Versión:</span> {{ $dispVersion }}</div>
                <div class="info-row"><span class="info-label">Fecha Emisión:</span> {{ $fechaPub }}</div>
                <div class="info-row"><span class="info-label">Estado:</span> {{ ucfirst($estadoStr) }}</div>
            </td>
        </tr>
    </table>

    <!-- Sección 1: Ficha de Metadatos y Control Documental -->
    <div class="section-header">
        <h2 class="section-title">1. Identificación y Control del Documento</h2>
    </div>

    <table class="meta-table">
        <tr>
            <th>Proceso Institucional</th>
            <td>{{ $documento->proceso->nombre ?? 'Gestión Estratégica' }} ({{ $documento->proceso->codigo ?? 'GE' }})</td>
            <th>Área Responsable</th>
            <td>{{ $documento->area->nombre ?? 'Dirección / Calidad' }}</td>
        </tr>
        <tr>
            <th>Tipo de Documento</th>
            <td>{{ $documento->tipoDoc->nombre ?? 'Guía / Procedimiento' }}</td>
            <th>Estado de Vigencia</th>
            <td>
                @if($estadoStr === 'vigente')
                    <span class="badge badge-vigente">&#10003; Vigente (Oficial)</span>
                @elseif($estadoStr === 'obsoleto')
                    <span class="badge badge-obsoleto">Obsoleto (Archivado)</span>
                @else
                    <span class="badge badge-borrador">{{ ucfirst($estadoStr) }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Responsable Asignado</th>
            <td>{{ $documento->responsable->nombre_completo ?? ($documento->responsable->nombre_usuario ?? 'Responsable Institucional') }}</td>
            <th>Próxima Revisión</th>
            <td>{{ $proximaRev }}</td>
        </tr>
    </table>

    <!-- Sección 2: Objeto y Alcance Institucional -->
    <div class="section-header">
        <h2 class="section-title">2. Objeto, Alcance y Directriz de Cumplimiento</h2>
    </div>

    <div class="content-box">
        <p style="margin-top: 0; margin-bottom: 6px;"><strong>Objeto y Propósito Institucional:</strong></p>
        <p style="margin-top: 0; margin-bottom: 10px;">{{ $documento->descripcion ?: 'El presente documento establece las directrices, lineamientos técnicos y criterios estandarizados aprobados en el marco del Sistema de Gestión de la Calidad del Centro de Formación Agroindustrial La Angostura, orientados a asegurar la trazabilidad, oportunidad y excelencia en los procesos formativos y administrativos.' }}</p>

        <p style="margin-bottom: 4px;"><strong>Directriz de Obligatoriedad y Control Documental:</strong></p>
        <p style="margin-bottom: 0;">Este documento oficial es de obligatorio cumplimiento para todo el personal, instructores, aprendices y contratistas vinculados al proceso de <strong>{{ $documento->proceso->nombre ?? 'Gestión Institucional' }}</strong>. Toda impresión física o descarga que no haya sido validada en el Listado Maestro oficial se considerará formalmente como <em>Copia No Controlada</em>.</p>
    </div>

    <!-- Sección 3: Historial de Versiones -->
    <div class="section-header">
        <h2 class="section-title">3. Control de Versiones y Trazabilidad Histórica</h2>
    </div>

    <table class="history-table">
        <thead>
            <tr>
                <th style="width: 12%;">Versión</th>
                <th style="width: 16%;">Fecha Emisión</th>
                <th style="width: 16%;">Estado</th>
                <th style="width: 36%;">Descripción / Justificación del Cambio</th>
                <th style="width: 20%;">Autorizado Por</th>
            </tr>
        </thead>
        <tbody>
            @forelse($documento->versiones as $v)
                @php
                    $vEstadoVal = $v->estado instanceof \BackedEnum ? $v->estado->value : (string) $v->estado;
                    $vEstadoStr = strtolower($vEstadoVal);
                    $vNum = trim((string) $v->numero_version);
                    $vClean = ltrim($vNum, 'vV.');
                    $vDate = $v->fecha_publicacion ? \Carbon\Carbon::parse($v->fecha_publicacion)->format('d/m/Y') : ($v->creado_en ? \Carbon\Carbon::parse($v->creado_en)->format('d/m/Y') : '-');
                @endphp
                <tr>
                    <td><strong>V.{{ $vClean }}</strong></td>
                    <td>{{ $vDate }}</td>
                    <td>
                        <span class="badge {{ $vEstadoStr === 'vigente' ? 'badge-vigente' : ($vEstadoStr === 'obsoleto' ? 'badge-obsoleto' : 'badge-borrador') }}">
                            {{ strtoupper($vEstadoStr) }}
                        </span>
                    </td>
                    <td>{{ $v->descripcion_cambio ?: 'Aprobación y publicación formal en el Listado Maestro del SGC.' }}</td>
                    <td>{{ $v->publicador->nombre_completo ?? ($v->creador->nombre_completo ?? 'Responsable de Calidad') }}</td>
                </tr>
            @empty
                <tr>
                    <td><strong>{{ $dispVersion }}</strong></td>
                    <td>{{ $fechaPub }}</td>
                    <td><span class="badge badge-vigente">VIGENTE</span></td>
                    <td>Versión inicial aprobada y registrada en el Listado Maestro oficial.</td>
                    <td>Responsable de Calidad SGC</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Sección 4: Cuadro de Firmas y Responsabilidades -->
    <div class="section-header">
        <h2 class="section-title">4. Responsabilidades Institucionales y Aprobación</h2>
    </div>

    <table class="signatures-table">
        <tr>
            <td>
                <div class="sig-role">Elaboró</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $documento->responsable->nombre_completo ?? ($documento->responsable->nombre_usuario ?? 'Líder de Proceso') }}</div>
                <div class="sig-cargo">Líder / Responsable de Proceso<br>{{ $documento->area->nombre ?? 'Centro Agroindustrial' }}</div>
            </td>
            <td>
                <div class="sig-role">Revisó</div>
                <div class="sig-space"></div>
                <div class="sig-name">Comité Técnico SGC</div>
                <div class="sig-cargo">Equipo de Gestión de Calidad<br>SENA La Angostura</div>
            </td>
            <td>
                <div class="sig-role">Aprobó</div>
                <div class="sig-space"></div>
                <div class="sig-name">Responsable de Calidad</div>
                <div class="sig-cargo">Coordinación SGC / Subdirección<br>Centro de Formación Agroindustrial</div>
            </td>
        </tr>
    </table>

    <!-- Sección 5: Sello de Seguridad y Control de Integridad -->
    <div class="security-box">
        <div class="security-title">&#128274; Sello de Autenticidad y Control Criptográfico SGC</div>
        <div><strong>Código de Verificación:</strong> {{ $docVerif }} &nbsp;|&nbsp; <strong>Fecha y Hora de Emisión:</strong> {{ $docEmision }}</div>
        <div><strong>Hash SHA-256:</strong> <span class="security-hash">{{ $docHash }}</span></div>
        <div style="margin-top: 3px; font-size: 7pt; color: #475569;">
            Documento electrónico generado por el Sistema de Gestión de Calidad (SGC) del SENA Centro de Formación Agroindustrial La Angostura. La autenticidad y estado de vigencia pueden validarse públicamente en el Listado Maestro institucional.
        </div>
    </div>

    <div class="footer">
        SENA • Sistema de Gestión de la Calidad (SGC) • Centro de Formación Agroindustrial La Angostura • Regional Huila
    </div>

</body>
</html>
