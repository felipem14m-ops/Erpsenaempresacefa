@extends('sgc::layouts.master')

@section('title', 'SGC • Dashboard Responsable de Calidad')

@section('content')
<div class="container-fluid px-0">

    <!-- ======= SALUDO + TARJETAS VERDES ======= -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            @include('sgc::partials.dashboard.hero', [
                'panel' => 'Panel del Responsable de Calidad',
                'acento' => 'Revisa y aprueba con calma',
                'texto' => 'Consola de aprobación y revisión de las solicitudes y documentos del Sistema de Gestión de Calidad.',
                'acciones' => [
                    [route('sgc.solicitudes.index'), 'fa-file-circle-check', 'Revisar solicitudes', 'principal' => true],
                    [route('sgc.versiones.index'), 'fa-code-branch', 'Ver versiones'],
                ],
            ])
        </div>
        <div class="col-12 col-lg-4">
            <div class="sgc-feature-stack">
                @include('sgc::partials.dashboard.feature', [
                    'url' => route('sgc.solicitudes.index'), 'etiqueta' => 'Solicitudes pendientes', 'icono' => 'fa-clock-rotate-left',
                    'valor' => $metricPendientes ?? 0, 'boton' => 'Revisar', 'texto' => 'Radicadas o en revisión, requieren tu aprobación.',
                ])
                @include('sgc::partials.dashboard.feature', [
                    'url' => route('sgc.documentos.index'), 'etiqueta' => 'Documentos por vencer', 'icono' => 'fa-calendar-check',
                    'valor' => $metricProximosVencer ?? 0, 'boton' => 'Ver documentos', 'suave' => true,
                    'texto' => 'Vigentes con revisión programada en los próximos 30 días.',
                ])
            </div>
        </div>
    </div>

    <!-- ======= FLASH ALERTS ======= -->
    @include('sgc::partials.flash-alerts')

    <!-- ======= TARJETAS DE CIFRAS ======= -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6">
            @include('sgc::partials.dashboard.kpi', [
                'url' => route('sgc.documentos.index'), 'icono' => 'fa-list-check', 'tono' => '',
                'valor' => $metricVigentes ?? 0, 'etiqueta' => 'Documentos vigentes', 'ayuda' => 'Listado maestro activo',
            ])
        </div>
        <div class="col-12 col-sm-6">
            @include('sgc::partials.dashboard.kpi', [
                'url' => route('sgc.versiones.index'), 'icono' => 'fa-code-branch', 'tono' => 'is-navy',
                'valor' => $metricVersionesHoy ?? 0, 'etiqueta' => 'Versiones de hoy', 'ayuda' => 'Publicadas hoy',
            ])
        </div>
    </div>

    <!-- ======= BOTTOM 2-COLUMN SECTION ======= -->
    <div class="row g-4 align-items-stretch">
        
        <!-- ======= LEFT COLUMN: SOLICITUDES PENDIENTES DE APROBACIÓN ======= -->
        <div class="col-12 col-lg-7">
            <div class="card border rounded-4 bg-white shadow-xs h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <!-- Card Header -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0" style="font-size: 16px; font-family: 'Outfit', sans-serif;">
                            Solicitudes Pendientes de Aprobación
                        </h5>
                        <a href="{{ route('sgc.solicitudes.index') }}" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: #2E6F40; font-size: 13px;">
                            <span>Ver todas</span>
                            <span>→</span>
                        </a>
                    </div>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                            <thead class="table-light">
                                <tr class="text-secondary text-uppercase fw-bold" style="font-size: 11.5px; letter-spacing: 0.5px;">
                                    <th class="border-0 ps-3 py-2.5">Número</th>
                                    <th class="border-0 py-2.5">Tipo</th>
                                    <th class="border-0 py-2.5">Solicitante</th>
                                    <th class="border-0 py-2.5">Fecha</th>
                                    <th class="border-0 pe-3 py-2.5 text-end">Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($solicitudes ?? [] as $sol)
                                    <tr>
                                        <td class="ps-3 py-3 fw-bold font-monospace">
                                            <a href="{{ route('sgc.solicitudes.evaluar', $sol->id) }}" class="text-decoration-none" title="Evaluar solicitud">
                                                <span class="sgc-code-badge">{{ $sol->numero }}</span>
                                            </a>
                                        </td>
                                        <td class="py-3">
                                            @if($sol->tipo)
                                                <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="{{ $sol->tipo->badgeStyle() }}; font-size: 11.5px;">
                                                    <i class="{{ $sol->tipo->icono() }} me-1"></i> {{ $sol->tipo->etiqueta() }}
                                                </span>
                                            @else
                                                <span class="text-muted small">N/A</span>
                                            @endif
                                        </td>
                                        <td class="py-3 text-dark fw-medium text-truncate" style="max-width: 180px;" title="{{ $sol->solicitante->nombre_completo ?? ($sol->solicitante->nombre_usuario ?? 'Líder de Área') }}">
                                            {{ $sol->solicitante->nombre_completo ?? ($sol->solicitante->nombre_usuario ?? 'Líder de Área') }}
                                        </td>
                                        <td class="py-3">
                                            @php
                                                $fRad = $sol->fecha_radicacion ?: ($sol->creado_en ?: now());
                                                $mesesEn = ['Jan'=>'Ene', 'Feb'=>'Feb', 'Mar'=>'Mar', 'Apr'=>'Abr', 'May'=>'May', 'Jun'=>'Jun', 'Jul'=>'Jul', 'Aug'=>'Ago', 'Sep'=>'Sep', 'Oct'=>'Oct', 'Nov'=>'Nov', 'Dec'=>'Dic'];
                                                $mesRad = $mesesEn[$fRad->format('M')] ?? $fRad->format('M');
                                                $fechaRadFormato = $fRad->format('d') . '-' . $mesRad . '-' . $fRad->format('Y');
                                            @endphp
                                            <strong class="text-dark d-block" style="font-size: 12.5px;">{{ $fechaRadFormato }}</strong>
                                        </td>
                                        <td class="pe-3 py-3 text-end">
                                            @if($sol->estado)
                                                <span class="badge rounded-pill px-2.5 py-1 {{ $sol->estado->badgeClass() }} fw-semibold" style="font-size: 11px;">
                                                    <i class="{{ $sol->estado->icono() }} me-1"></i> {{ $sol->estado->etiqueta() }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted small">
                                            No hay solicitudes pendientes de aprobación en este momento.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======= RIGHT COLUMN: ACTIVIDAD RECIENTE (BITÁCORA) ======= -->
        <div class="col-12 col-lg-5">
            <div class="card border rounded-4 bg-white shadow-2xs h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <!-- Card Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold text-dark mb-0" style="font-size: 16px; font-family: 'Outfit', sans-serif;">
                            Actividad Reciente (Bitácora)
                        </h5>
                        <a href="{{ route('sgc.trazabilidad.index') }}" class="text-secondary small" title="Ver bitácora completa">
                            <i class="fas fa-arrow-up-right-from-square"></i>
                        </a>
                    </div>

                    <!-- Timeline Items -->
                    <div class="position-relative ps-3">
                        @forelse($bitacora ?? [] as $bit)
                            <div class="position-relative pb-4 ps-3" style="border-left: 1.5px solid #e2e8f0;">
                                <span class="position-absolute" style="left: -5px; top: 3px; width: 8px; height: 8px; background-color: #2E6F40; border-radius: 50%;"></span>
                                <div class="d-flex flex-column">
                                    <p class="mb-1 text-dark" style="font-size: 13.5px; line-height: 1.45;">
                                        <strong>{{ $bit->usuario->nombre_completo ?? ($bit->usuario->nombre_usuario ?? 'Usuario') }}</strong>: {{ $bit->descripcion ?? $bit->accion }}
                                    </p>
                                    <small class="text-muted" style="font-size: 11.5px;">{{ $bit->creado_en ? $bit->creado_en->diffForHumans() : 'Reciente' }}</small>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">
                                Sin eventos recientes en la bitácora.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
