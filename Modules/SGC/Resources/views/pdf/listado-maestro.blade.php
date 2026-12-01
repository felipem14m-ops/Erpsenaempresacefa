@extends('sgc::pdf.layout')

@section('titulo', 'Listado Maestro de Documentos Vigentes')

@section('estilos')
    .marca { position: fixed; top: 32%; left: 0; width: 100%; text-align: center; font-size: 30pt; font-weight: bold; color: #00304D; opacity: 0.07; transform: rotate(-22deg); z-index: 1000; }
@endsection

@section('ficha')
    <strong>Código:</strong> SGC-LM-001<br>
    <strong>Emisión:</strong> {{ $fechaHora }}<br>
    <strong>Estado:</strong> Control Oficial Vigente
@endsection

@section('pie', 'Toda versión impresa es una copia no controlada.')

@section('contenido')
    <div class="marca">LISTADO MAESTRO OFICIAL<br>COPIA NO CONTROLADA</div>

    <table class="indicadores">
        <tr>
            <td><div class="valor">{{ $documentos->count() }}</div><div class="nombre">Documentos vigentes</div></td>
            <td><div class="valor">{{ $procesos->count() }}</div><div class="nombre">Procesos registrados</div></td>
            <td><div class="valor">{{ $procesoFiltro === 'TODOS' ? 'Todos' : $procesoFiltro }}</div><div class="nombre">Proceso consultado</div></td>
        </tr>
    </table>

    {{-- Documentos --}}
    <table class="datos">
        <thead>
            <tr>
                <th style="width: 13%;">CÓDIGO</th>
                <th style="width: 25%;">NOMBRE DEL DOCUMENTO</th>
                <th style="width: 11%;">PROCESO</th>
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
                    $fmtVersion = $doc->version_publica;
                    $dtPub = $doc->fecha_publicacion ?? ($doc->fecha_elaboracion ?? $doc->creado_en);
                    $fPub = $dtPub ? \Carbon\Carbon::parse($dtPub)->format('d/m/Y') : '-';
                @endphp
                <tr>
                    <td><strong>{{ $doc->codigo }}</strong></td>
                    <td><strong>{{ $doc->nombre }}</strong></td>
                    <td>{{ $doc->proceso->nombre ?? 'General' }}</td>
                    <td>{{ $doc->tipoDoc->nombre ?? 'Documento' }}</td>
                    <td class="centrado">{{ $fmtVersion }}</td>
                    <td class="centrado">Vigente</td>
                    <td class="centrado">{{ $fPub }}</td>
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

    <div class="sello">
        <strong>Sello de autenticidad y trazabilidad del SGC</strong><br>
        Código: <span class="codigo">{{ $codigoVerif }}</span><br>
        SHA-256: {{ $hash }}
        <div class="nota">
            Listado emitido por el Sistema de Gestión de Calidad del SENA, {{ config('sgc.reportes.centro') }}.
            La información corresponde a los documentos vigentes en la fecha de emisión.
        </div>
    </div>
@endsection
