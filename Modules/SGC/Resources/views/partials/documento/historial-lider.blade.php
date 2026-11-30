@foreach($documento->versiones as $version)
    @php
        $esVigente = $version->estado === \Modules\SGC\Enums\EstadoDocumento::VIGENTE;
    @endphp
    <div class="timeline-v-item {{ $loop->last ? 'timeline-v-item-last' : '' }}" data-categorias="{{ implode(' ', $version->categoriasCambio()) }}">
        <div class="timeline-v-dot {{ $esVigente ? '' : 'timeline-v-dot-obsolete' }}"></div>
        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <strong class="text-dark fw-bold font-heading" style="font-size: 14.5px;">Versión {{ $version->numero_version }}</strong>
                @if($esVigente)
                    <span class="badge px-2 py-0.5 fw-semibold" style="background-color: #EAF2EC; color: #2E6F40; border: 1px solid #B7D3BF; font-size: 11px; border-radius: 6px;">Vigente</span>
                @else
                    <span class="badge px-2 py-0.5 fw-semibold bg-light text-muted border" style="font-size: 11px; border-radius: 6px;">{{ $version->estado_label }}</span>
                @endif
            </div>
            <span class="text-muted" style="font-size: 12px;">{{ ($version->fecha_publicacion ?? $version->creado_en)?->format('Y-m-d') ?? '-' }}</span>
        </div>
        <div class="text-secondary fw-semibold mb-1" style="font-size: 12.5px;">
            Por: {{ $version->creador?->nombre_completo ?: ($version->creador?->nombre_usuario ?: 'No registrado') }}
        </div>
        <p class="mb-2 text-muted" style="font-size: 13px; line-height: 1.5;">{{ $version->descripcion_cambio ?: 'Registro de versión documental.' }}</p>
        <div>
            @if($esVigente)
                <a href="{{ route('sgc.public.version.download', $version->id) }}" class="btn-timeline-download" title="Descargar archivo">
                    <i class="fas fa-file-arrow-down text-success"></i>
                    <span>Descargar adjunto ({{ strtoupper($version->archivo_formato ?: 'PDF') }})</span>
                </a>
            @else
                <span class="text-muted small fst-italic">
                    <i class="fas fa-archive me-1"></i> Versión no vigente (HU-06.3: consulta informativa)
                </span>
            @endif
        </div>
    </div>
@endforeach
@include('sgc::partials.documento.historial-vacio', ['oculto' => $documento->versiones->isNotEmpty()])
