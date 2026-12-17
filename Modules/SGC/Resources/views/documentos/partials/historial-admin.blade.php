@foreach($documento->versiones as $version)
    <div class="timeline-v-item {{ $loop->last ? 'timeline-v-item-last' : '' }}" data-categorias="{{ implode(' ', $version->categoriasCambio()) }}">
        <div class="timeline-v-dot"></div>
        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <strong class="text-dark fw-bold font-heading ds-fs-md">Versión {{ $version->numero_version }}</strong>
                <span class="sgc-version-badge">{{ in_array($version->numero_version, ['1', '1.0'], true) ? 'Creación inicial' : 'Actualización de contenido' }}</span>
            </div>
            <span class="text-muted ds-fs-sm">{{ ($version->fecha_publicacion ?? $version->creado_en)?->format('Y-m-d') ?? '-' }}</span>
        </div>
        <div class="text-secondary fw-semibold mb-1 ds-fs-base ds-text-slate">
            Por: {{ $version->creador?->nombre_completo ?: ($version->creador?->nombre_usuario ?: 'No registrado') }} (Resp. Calidad)
        </div>
        <p class="mb-2 text-muted ds-fs-base ds-leading ds-text-muted">{{ $version->descripcion_cambio ?: 'Sin descripción' }}</p>
        @if(auth()->user()->tieneAccesoModulo('SGC', 'gestionar_versiones'))
            <div>
                <a href="{{ route('sgc.versiones.download', $version->id) }}" class="btn-timeline-download" title="Descargar archivo">
                    <i class="fas fa-file-arrow-down text-success"></i>
                    <span>Descargar adjunto ({{ strtoupper($version->archivo_formato ?: 'PDF') }})</span>
                </a>
            </div>
        @endif
    </div>
@endforeach
@include('sgc::documentos.partials.historial-vacio', ['oculto' => $documento->versiones->isNotEmpty()])
