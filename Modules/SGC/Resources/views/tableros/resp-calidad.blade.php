@extends('sgc::layouts.app')

@section('title', 'SGC • Dashboard Responsable de Calidad')

@section('content')
@php
    $dsResueltas = ($metricAprobadasMes ?? 0) + ($metricRechazadasMes ?? 0);
    $dsTasa = $dsResueltas ? round(($metricAprobadasMes ?? 0) * 100 / $dsResueltas) : 0;
    $dsMes = \Illuminate\Support\Str::ucfirst(now()->locale('es')->isoFormat('MMMM'));
@endphp
<div class="dsh">

    @include('sgc::tableros.partials.encabezado', [
        'rol' => 'Responsable de Calidad', 'icono' => 'fa-clipboard-check',
        'texto' => 'Evalúa las solicitudes de los líderes, publica las versiones aprobadas y mantén al día las revisiones del listado maestro.',
        'acciones' => [
            [route('sgc.solicitudes.index'), 'fa-file-circle-check', 'Evaluar solicitudes', 'principal' => true],
            [route('sgc.versiones.index'), 'fa-code-branch', 'Versiones'],
        ],
    ])

    @include('sgc::layouts.partials.alertas')

    <div class="dsh-stats">
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Por evaluar', 'valor' => $metricPendientes ?? 0, 'icono' => 'fa-inbox', 'tono' => 'amber',
            'url' => route('sgc.solicitudes.index'), 'alerta' => ($metricPendientes ?? 0) > 0,
            'ayuda' => ($metricRadicadas ?? 0) . ' radicadas · ' . ($metricEnRevision ?? 0) . ' en revisión',
        ])
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Revisiones próximas', 'valor' => $metricProximosVencer ?? 0, 'icono' => 'fa-calendar-day', 'tono' => 'navy',
            'url' => route('sgc.documentos.index'), 'ayuda' => 'Documentos a revisar en 30 días',
        ])
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Versiones publicadas hoy', 'valor' => $metricVersionesHoy ?? 0, 'icono' => 'fa-code-branch', 'tono' => 'slate',
            'url' => route('sgc.versiones.index'), 'ayuda' => 'Control de cambios del día',
        ])
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Documentos vigentes', 'valor' => $metricVigentes ?? 0, 'icono' => 'fa-file-shield', 'tono' => 'green',
            'url' => route('sgc.documentos.index'), 'ayuda' => 'Listado maestro activo',
        ])
    </div>

    <div class="row g-4 mb-4">
        {{-- Bandeja de trabajo --}}
        <div class="col-12 col-xl-8">
            <section class="dsh-card h-100">
                <div class="dsh-card-head">
                    <div>
                        <h2 class="dsh-card-title">Bandeja de evaluación</h2>
                        <p class="dsh-card-sub">Ordenada por antigüedad: atiende primero lo que más espera</p>
                    </div>
                    <a href="{{ route('sgc.solicitudes.index') }}" class="dsh-link">Ver bandeja <i class="fas fa-arrow-right"></i></a>
                </div>
                <ul class="dsh-queue">
                    @forelse($solicitudes ?? [] as $sol)
                        @php
                            $dsF = $sol->fecha_radicacion ?: $sol->creado_en;
                            $dsEspera = $dsF ? (int) $dsF->copy()->startOfDay()->diffInDays(today()) : 0;
                            $dsTono = $dsEspera >= 10 ? 'rose' : ($dsEspera >= 5 ? 'amber' : 'green');
                        @endphp
                        <li>
                            <span class="dsh-queue-type is-{{ $sol->tipo?->value ?? 'creacion' }}" title="{{ $sol->tipo?->etiqueta() }}">
                                <i class="{{ $sol->tipo?->icono() ?? 'fas fa-file' }}"></i>
                            </span>
                            <div class="dsh-queue-body">
                                <div class="dsh-queue-top">
                                    <span class="dsh-code">{{ $sol->numero }}</span>
                                    @include('sgc::tableros.partials.estado-solicitud', ['estado' => $sol->estado])
                                </div>
                                <strong class="text-truncate" title="{{ $sol->documento->nombre ?? $sol->nombre_propuesto }}">
                                    {{ $sol->tipo?->etiqueta() }} · {{ $sol->documento->nombre ?? ($sol->nombre_propuesto ?? 'Sin nombre') }}
                                </strong>
                                <span class="dsh-cell-sub">
                                    <i class="far fa-user"></i> {{ $sol->solicitante->nombre_completo ?? ($sol->solicitante->nombre_usuario ?? 'Líder de área') }}
                                    @if($sol->area) · {{ $sol->area->nombre }} @endif
                                </span>
                            </div>
                            <div class="dsh-queue-side">
                                <span class="dsh-pill is-{{ $dsTono }}">{{ $dsEspera === 0 ? 'Hoy' : $dsEspera . ' d esperando' }}</span>
                                <a href="{{ route('sgc.solicitudes.evaluar', $sol->id) }}" class="btn btn-sm btn-sgc-primary px-3">Evaluar</a>
                            </div>
                        </li>
                    @empty
                        <li class="dsh-empty dsh-empty-lg">
                            <span class="dsh-empty-icon"><i class="fas fa-check-double"></i></span>
                            <strong>Bandeja al día</strong>
                            <span>No hay solicitudes pendientes de evaluación.</span>
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>

        {{-- Desempeño del mes --}}
        <div class="col-12 col-xl-4">
            <section class="dsh-card h-100">
                <div class="dsh-card-head">
                    <div>
                        <h2 class="dsh-card-title">Dictámenes de {{ $dsMes }}</h2>
                        <p class="dsh-card-sub">Solicitudes resueltas este mes</p>
                    </div>
                </div>
                <div class="dsh-ring-wrap">
                    <div class="dsh-ring" style="--p: {{ $dsTasa }}">
                        <div><strong>{{ $dsTasa }}%</strong><span>aprobación</span></div>
                    </div>
                </div>
                <ul class="dsh-legend dsh-legend-col">
                    <li><span class="dsh-dot is-green"></span>Aprobadas<strong>{{ $metricAprobadasMes ?? 0 }}</strong></li>
                    <li><span class="dsh-dot is-rose"></span>Con observaciones<strong>{{ $metricRechazadasMes ?? 0 }}</strong></li>
                    <li><span class="dsh-dot is-slate"></span>Total resueltas<strong>{{ $dsResueltas }}</strong></li>
                </ul>
            </section>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-6 col-xl-4">
            @include('sgc::tableros.partials.revisiones', ['proximosVencer' => $proximosVencer ?? collect()])
        </div>
        <div class="col-12 col-lg-6 col-xl-4">
            <section class="dsh-card h-100">
                <div class="dsh-card-head">
                    <div>
                        <h2 class="dsh-card-title">Últimas publicaciones</h2>
                        <p class="dsh-card-sub">Versiones liberadas recientemente</p>
                    </div>
                    <a href="{{ route('sgc.versiones.index') }}" class="dsh-link">Versiones <i class="fas fa-arrow-right"></i></a>
                </div>
                <ul class="dsh-list">
                    @forelse($versionesRecientes ?? [] as $ver)
                        <li>
                            <span class="dsh-version">v{{ $ver->numero_version }}</span>
                            <div class="dsh-list-body">
                                <strong title="{{ $ver->documento->nombre ?? '' }}">{{ $ver->documento->nombre ?? 'Documento' }}</strong>
                                <span>{{ $ver->documento->codigo ?? '' }} · {{ $ver->fecha_publicacion->locale('es')->diffForHumans() }}</span>
                            </div>
                        </li>
                    @empty
                        <li class="dsh-empty"><i class="fas fa-code-branch"></i> Aún no hay versiones publicadas.</li>
                    @endforelse
                </ul>
            </section>
        </div>
        <div class="col-12 col-xl-4">
            @include('sgc::tableros.partials.actividad', ['bitacora' => $bitacora ?? collect()])
        </div>
    </div>
</div>
@endsection
