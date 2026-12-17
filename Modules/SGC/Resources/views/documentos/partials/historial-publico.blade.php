{{-- El controlador solo envía versiones vigentes. --}}
@foreach($documento['versiones'] as $version)
    @php
        $numero = ltrim((string) $version['numero_version'], 'vV.') ?: '1.0';
    @endphp
    <div class="timeline-v-item {{ $loop->last ? 'timeline-v-item-last' : '' }}" data-categorias="{{ implode(' ', $version['categorias']) }}">
        <div class="timeline-v-dot"></div>
        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge-version-pill">V.{{ $numero }}</span>
                @include('sgc::documentos.partials.estado-vigente')
                <strong class="timeline-v-item-title">Versión {{ $numero }}</strong>
                <span class="timeline-v-badge-tipo">{{ $version['tipo_badge'] }}</span>
            </div>
            <span class="text-muted small">{{ $version['fecha_publicacion_formatted'] }}</span>
        </div>
        <div class="timeline-v-author">{{ $version['autor_label'] }}</div>
        <p class="timeline-v-desc">{{ $version['descripcion_cambio'] }}</p>
        <div>
            <a href="{{ $version['download_url'] }}" download="{{ $version['archivo_nombre'] }}" class="btn-timeline-download" title="Descargar documento oficial en PDF: {{ $version['archivo_nombre'] }}">
                <i class="fas fa-file-pdf text-danger"></i>
                <span>Descargar PDF Oficial</span>
            </a>
        </div>
    </div>
@endforeach
@include('sgc::documentos.partials.historial-vacio', ['oculto' => count($documento['versiones']) > 0])
