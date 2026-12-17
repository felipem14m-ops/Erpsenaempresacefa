@extends('sgc::layouts.app')

@section('title', 'Notificaciones del Sistema - SGC')

@section('content')
@php $sinLeer = $notificaciones->getCollection()->where('leida', false)->count(); @endphp

<x-sgc::encabezado-pagina titulo="Centro de notificaciones" subtitulo="Historial de radicaciones, revisiones y dictámenes relacionados con tu trabajo en el SGC." icono="fa-bell">
    <x-slot:acciones>
        <button type="button" class="btn btn-outline-secondary" onclick="marcarTodasNotificacionesLeidas()" @disabled($sinLeer === 0)>
            <i class="fas fa-check-double"></i> Marcar todas como leídas
        </button>
    </x-slot:acciones>
</x-sgc::encabezado-pagina>

@include('sgc::layouts.partials.alertas')

<x-sgc::tarjeta :compacta="true" titulo="Todas las notificaciones"
    :subtitulo="$notificaciones->total() . ' en total' . ($sinLeer ? ' · ' . $sinLeer . ' sin leer en esta página' : '')">
    <div class="ds-notificaciones">
        @forelse($notificaciones as $n)
            <article class="sgc-notif-item {{ $n->leida ? '' : 'is-unread' }}">
                <span class="sgc-notif-item-icon" style="--ni-color: {{ $n->icon_color }}"><i class="{{ $n->icon_class }}"></i></span>
                <div class="sgc-notif-item-body">
                    <span class="sgc-notif-item-top">
                        <strong>{{ $n->titulo }}</strong>
                        <time><i class="far fa-clock me-1"></i>{{ $n->tiempo_relativo }}</time>
                    </span>
                    <p class="ds-notificacion-mensaje">{{ $n->mensaje }}</p>
                </div>
                @if($n->url_destino)
                    <a href="{{ $n->url_destino }}" class="btn btn-sm btn-outline-secondary flex-shrink-0"
                       onclick="event.preventDefault(); clickNotificacion({{ $n->id }}, this.href)">
                        Ver detalle <i class="fas fa-arrow-right"></i>
                    </a>
                @endif
            </article>
        @empty
            <x-sgc::estado-vacio icono="fa-bell-slash" titulo="No tienes notificaciones"
                texto="Cuando haya novedades en tus solicitudes o revisiones documentales, aparecerán aquí." />
        @endforelse
    </div>

    @if($notificaciones->hasPages())
        <x-slot:pie>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="ds-fs-sm ds-text-muted">Mostrando {{ $notificaciones->firstItem() }}–{{ $notificaciones->lastItem() }} de {{ $notificaciones->total() }}</span>
                {{ $notificaciones->links('sgc::layouts.partials.paginacion') }}
            </div>
        </x-slot:pie>
    @endif
</x-sgc::tarjeta>
@endsection
