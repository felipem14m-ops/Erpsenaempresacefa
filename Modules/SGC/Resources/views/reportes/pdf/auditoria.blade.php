@extends('sgc::reportes.pdf.layout')

@section('pie', $firmaPie)

@section('detalle')
    {{-- SECCIÓN 1: DOCUMENTOS VIGENTES --}}
    <div class="seccion">1. Inventario de Documentos Vigentes</div>
    @if(!empty($resultado->metadatos['documentos_vigentes']) && $resultado->metadatos['documentos_vigentes']->isNotEmpty())
    <table class="datos">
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
    <p class="aviso">Sin documentos vigentes en el alcance definido.</p>
    @endif

    {{-- SECCIÓN 2: RESUMEN DE SOLICITUDES --}}
    <div class="seccion">2. Resumen de Solicitudes Documentales</div>
    @if(!empty($resultado->metadatos['resumen_solicitudes']))
    @php $rs = $resultado->metadatos['resumen_solicitudes']; @endphp
    <table class="info">
        <tr>
            <td class="etiqueta">Solicitudes Radicadas</td><td class="centrado">{{ $rs['radicadas'] }}</td>
            <td class="etiqueta">Solicitudes Aprobadas</td><td class="centrado">{{ $rs['aprobadas'] }}</td>
        </tr>
        <tr>
            <td class="etiqueta">Solicitudes Rechazadas</td><td class="centrado">{{ $rs['rechazadas'] }}</td>
            <td class="etiqueta">En Revisión</td><td class="centrado">{{ $rs['en_revision'] }}</td>
        </tr>
    </table>
    @endif

    {{-- Las secciones 3 y 4 empiezan en otra página: DomPDF no repite los títulos
         de una tabla si la página se corta justo después de ellos. --}}
    {{-- SECCIÓN 3: VERSIONES DEL PERÍODO --}}
    <div @class(['seccion', 'salto' => collect($resultado->metadatos['versiones'] ?? [])->isNotEmpty()])>3. Versiones Publicadas / Obsoletizadas en el Período</div>
    @if(!empty($resultado->metadatos['versiones']) && $resultado->metadatos['versiones']->isNotEmpty())
    <table class="datos">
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
    <p class="aviso">Sin versiones publicadas en el período definido.</p>
    @endif

    {{-- SECCIÓN 4: EXTRACTO BITÁCORA SGC --}}
    <div @class(['seccion', 'salto' => collect($resultado->metadatos['bitacora'] ?? [])->isNotEmpty()])>4. Extracto de Bitácora SGC (Evidencia de Trazabilidad)</div>
    @if(!empty($resultado->metadatos['bitacora']) && $resultado->metadatos['bitacora']->isNotEmpty())
    <table class="datos">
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
    <p class="aviso">Sin eventos en la bitácora SGC para el período definido.</p>
    @endif

    <div class="sello">
        <strong>Sello de integridad del sistema</strong><br>
        Código de verificación: <span class="codigo">{{ $codigoVerif }}</span><br>
        SHA-256: {{ $hash }}
        <div class="nota">
            Este sello (HMAC-SHA256) permite verificar la integridad del reporte comparando su código con el
            registrado en el sistema. No es una firma electrónica certificada. Las restricciones de permisos
            del PDF limitan su uso, pero no garantizan por sí solas que no haya sido modificado.
        </div>
    </div>
@endsection
