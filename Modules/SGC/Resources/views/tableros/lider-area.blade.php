@extends('sgc::layouts.app')

@section('title', 'SGC • Dashboard Líder de Área')

@section('content')
@php
    $dsTotal = $metricSolicitudesTotal ?? 0;
    $dsPasos = ['radicada' => 'Radicada', 'en_revision' => 'En revisión', 'resuelta' => 'Dictamen'];
@endphp
<div class="dsh">

    @include('sgc::tableros.partials.encabezado', [
        'rol' => 'Líder de Área', 'icono' => 'fa-people-group',
        'texto' => 'Radica solicitudes de creación, modificación o eliminación de documentos y sigue cada trámite hasta su dictamen.',
        'acciones' => [
            [route('sgc.lider_area.solicitudes.index') . '?abrir_modal=1', 'fa-plus', 'Radicar solicitud', 'principal' => true],
            [route('sgc.documentosVigentes.index'), 'fa-folder-open', 'Documentos vigentes'],
        ],
    ])

    @include('sgc::layouts.partials.alertas')

    <div class="dsh-stats">
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Solicitudes en trámite', 'valor' => $metricSolicitudesTramite ?? 0, 'icono' => 'fa-paper-plane', 'tono' => 'amber',
            'url' => route('sgc.lider_area.solicitudes.index'), 'ayuda' => 'Esperando dictamen de Calidad',
        ])
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Solicitudes aprobadas', 'valor' => $metricSolicitudesAprobadas ?? 0, 'icono' => 'fa-circle-check', 'tono' => 'green',
            'url' => route('sgc.lider_area.solicitudes.index'),
            'progreso' => $dsTotal ? round(($metricSolicitudesAprobadas ?? 0) * 100 / $dsTotal) : 0,
            'ayuda' => ($dsTotal ? round(($metricSolicitudesAprobadas ?? 0) * 100 / $dsTotal) : 0) . '% de tus ' . $dsTotal . ' solicitudes',
        ])
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Solicitudes rechazadas', 'valor' => $metricSolicitudesRechazadas ?? 0, 'icono' => 'fa-comment-dots', 'tono' => 'rose',
            'url' => route('sgc.lider_area.solicitudes.index'), 'ayuda' => 'Con observaciones para ajustar',
        ])
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Formatos oficiales', 'valor' => $metricFormatos ?? 0, 'icono' => 'fa-file-arrow-down', 'tono' => 'navy',
            'url' => route('sgc.documentosVigentes.index'), 'ayuda' => 'Plantillas listas para descargar',
        ])
    </div>

    <div class="row g-4">
        {{-- Seguimiento de trámites --}}
        <div class="col-12 col-xl-8">
            <section class="dsh-card h-100">
                <div class="dsh-card-head">
                    <div>
                        <h2 class="dsh-card-title">Seguimiento de mis solicitudes</h2>
                        <p class="dsh-card-sub">En qué etapa del flujo de aprobación está cada trámite</p>
                    </div>
                    <a href="{{ route('sgc.lider_area.solicitudes.index') }}" class="dsh-link">Ver todas <i class="fas fa-arrow-right"></i></a>
                </div>
                <ul class="dsh-track">
                    @forelse($solicitudes ?? [] as $sol)
                        @php
                            $dsEst = $sol->estado?->value;
                            $dsNivel = match ($dsEst) { 'radicada' => 1, 'en_revision' => 2, default => 3 };
                            $dsF = $sol->fecha_radicacion ?: $sol->creado_en;
                        @endphp
                        <li>
                            <a href="{{ route('sgc.lider_area.solicitudes.show', $sol->id) }}" class="dsh-track-item">
                                <div class="dsh-track-head">
                                    <div class="dsh-track-title">
                                        <span class="dsh-code">{{ $sol->numero }}</span>
                                        <strong class="text-truncate">{{ $sol->tipo?->etiqueta() }} · {{ $sol->documento->nombre ?? ($sol->nombre_propuesto ?? 'Sin nombre') }}</strong>
                                    </div>
                                    @include('sgc::tableros.partials.estado-solicitud', ['estado' => $sol->estado, 'lider' => true])
                                </div>
                                <ol class="dsh-steps is-{{ $dsEst }}">
                                    @foreach($dsPasos as $paso => $lbl)
                                        <li class="{{ $loop->iteration < $dsNivel ? 'is-done' : ($loop->iteration === $dsNivel ? 'is-current' : '') }}">
                                            <span></span>{{ $paso === 'resuelta' && $dsNivel === 3 ? ($sol->estado?->etiquetaLider() ?? $lbl) : $lbl }}
                                        </li>
                                    @endforeach
                                </ol>
                                <span class="dsh-cell-sub"><i class="far fa-calendar"></i> Radicada el {{ $dsF ? $dsF->format('d/m/Y') : '—' }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="dsh-empty dsh-empty-lg">
                            <span class="dsh-empty-icon"><i class="fas fa-paper-plane"></i></span>
                            <strong>Aún no has radicado solicitudes</strong>
                            <span>Cuando necesites crear o actualizar un documento, radica tu primera solicitud.</span>
                            <a href="{{ route('sgc.lider_area.solicitudes.index') }}?abrir_modal=1" class="btn btn-sgc-primary mt-2"><i class="fas fa-plus"></i> Radicar solicitud</a>
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>

        <div class="col-12 col-xl-4 d-flex flex-column gap-4">
            {{-- Novedades --}}
            <section class="dsh-card">
                <div class="dsh-card-head">
                    <div>
                        <h2 class="dsh-card-title">Novedades</h2>
                        <p class="dsh-card-sub">Respuestas de Calidad a tus trámites</p>
                    </div>
                    <a href="{{ route('sgc.notificaciones.todas') }}" class="dsh-link">Todas <i class="fas fa-arrow-right"></i></a>
                </div>
                <ol class="dsh-feed">
                    @forelse($novedades ?? [] as $nov)
                        <li>
                            <span class="dsh-avatar is-soft"><i class="fas fa-bell"></i></span>
                            <div class="dsh-feed-body">
                                <p><strong>{{ $nov->titulo }}</strong> {{ $nov->mensaje }}</p>
                                <time>{{ $nov->creado_en ? $nov->creado_en->locale('es')->diffForHumans() : 'Reciente' }}</time>
                            </div>
                        </li>
                    @empty
                        <li class="dsh-empty"><i class="far fa-bell-slash"></i> Sin novedades recientes.</li>
                    @endforelse
                </ol>
            </section>

            {{-- Cómo funciona --}}
            <section class="dsh-card dsh-card-soft">
                <h2 class="dsh-card-title mb-3">¿Cómo avanza un trámite?</h2>
                <ol class="dsh-howto">
                    <li><strong>Radicas</strong> la solicitud con su justificación y el archivo.</li>
                    <li><strong>Calidad la revisa</strong> y emite un dictamen.</li>
                    <li>Si se aprueba, <strong>se publica la nueva versión</strong> en el listado maestro.</li>
                </ol>
            </section>
        </div>
    </div>
</div>
@endsection
