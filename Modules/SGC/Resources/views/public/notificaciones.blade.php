@extends('sgc::layouts.master')

@section('title', 'Notificaciones del Sistema - SGC')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0 py-2 small">
            <li class="breadcrumb-item"><a href="{{ route('sgc.dashboard') }}" class="text-decoration-none text-muted">SGC</a></li>
            <li class="breadcrumb-item active text-dark fw-bold" aria-current="page">Centro de Notificaciones</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1" style="font-family: 'Outfit', sans-serif;">Centro de Notificaciones</h1>
            <p class="text-muted small mb-0">Historial completo de alertas, radicaciones y resoluciones recibidas.</p>
        </div>
        <button type="button" class="btn btn-outline-success rounded-3 px-3 py-2 fw-semibold" style="font-size: 13px;" onclick="marcarTodasNotificacionesLeidas()">
            <i class="fas fa-check-double me-1"></i> Marcar todas como leídas
        </button>
    </div>

    <!-- ======= FLASH ALERTS ======= -->
    @include('sgc::partials.flash-alerts')

    <div class="card border rounded-4 bg-white shadow-xs overflow-hidden">
        <div class="list-group list-group-flush">
            @forelse($notificaciones as $n)
                @php
                    $bgClass = $n->leida ? 'bg-white' : 'bg-light';
                    $fwClass = $n->leida ? 'fw-normal' : 'fw-bold';
                @endphp
                <div class="list-group-item px-4 py-3 border-bottom {{ $bgClass }} d-flex align-items-center justify-content-between gap-3 transition-all">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 38px; height: 38px; background-color: rgba(46, 111, 64,0.1); color: {{ $n->icon_color }}; font-size: 15px;">
                            <i class="{{ $n->icon_class }}"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <strong class="text-dark {{ $fwClass }}" style="font-size: 14px;">{{ $n->titulo }}</strong>
                                @if(!$n->leida)
                                    <span class="badge rounded-pill bg-danger" style="font-size: 10px;">Nueva</span>
                                @endif
                            </div>
                            <p class="text-secondary mb-1" style="font-size: 13px;">{{ $n->mensaje }}</p>
                            <small class="text-muted" style="font-size: 11px;">
                                <i class="far fa-clock me-1"></i> {{ $n->tiempo_relativo }}
                            </small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if($n->url_destino)
                            <a href="{{ $n->url_destino }}" class="btn btn-sm btn-outline-primary rounded-3 px-3 py-1.5" style="font-size: 12px;" onclick="event.preventDefault(); clickNotificacion({{ $n->id }}, this.href)">
                                Ver Detalle
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="far fa-bell-slash fs-1 d-block mb-3 text-secondary opacity-50"></i>
                    <h5 class="fw-bold">No tienes notificaciones</h5>
                    <p class="small mb-0">Cuando se produzcan novedades en tus solicitudes o revisiones documentales, las verás aquí.</p>
                </div>
            @endforelse
        </div>

        @if($notificaciones->hasPages())
            <div class="card-footer bg-white border-top p-3 d-flex justify-content-center">
                {{ $notificaciones->links('sgc::layouts.partials.pagination') }}
            </div>
        @endif
    </div>
</div>
@endsection
