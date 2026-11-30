@extends('sgc::layouts.master')

@section('title', 'SGC • Dashboard Líder de Área')

@section('content')
<!-- ======= SALUDO + TARJETAS VERDES ======= -->
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-8">
        @include('sgc::partials.dashboard.hero', [
            'panel' => 'Panel del Líder de Área',
            'acento' => 'Tu área de calidad, al día',
            'texto' => 'Radica y gestiona los procedimientos, manuales y formatos de tu unidad de formación.',
            'acciones' => [
                [route('sgc.lider_area.solicitudes.index') . '?abrir_modal=1', 'fa-plus-circle', 'Radicar nueva solicitud', 'principal' => true],
                [route('sgc.documentosVigentes.index'), 'fa-folder-open', 'Documentos vigentes'],
            ],
        ])
    </div>
    <div class="col-12 col-lg-4">
        <div class="sgc-feature-stack">
            @include('sgc::partials.dashboard.feature', [
                'url' => route('sgc.lider_area.solicitudes.index'), 'etiqueta' => 'Solicitudes en trámite', 'icono' => 'fa-paper-plane',
                'valor' => $metricSolicitudesTramite ?? 0, 'boton' => 'Ver trámites', 'texto' => 'Tus solicitudes en revisión por Calidad.',
            ])
            @include('sgc::partials.dashboard.feature', [
                'url' => route('sgc.documentosVigentes.index'), 'etiqueta' => 'Documentos de mi área', 'icono' => 'fa-folder-closed',
                'valor' => $metricDocumentosArea ?? 0, 'boton' => 'Ver documentos', 'suave' => true,
                'texto' => 'Procedimientos y documentos vigentes de tu unidad.',
            ])
        </div>
    </div>
</div>

<!-- ======= FLASH ALERTS ======= -->
@include('sgc::partials.flash-alerts')

<!-- ======= TARJETAS DE CIFRAS ======= -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-4">
        @include('sgc::partials.dashboard.kpi', [
            'url' => route('sgc.documentosVigentes.index'), 'icono' => 'fa-file-excel', 'tono' => 'is-navy',
            'valor' => $metricFormatos ?? 0, 'etiqueta' => 'Formatos oficiales', 'ayuda' => 'Plantillas descargables',
        ])
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        @include('sgc::partials.dashboard.kpi', [
            'url' => route('sgc.lider_area.solicitudes.index'), 'icono' => 'fa-circle-check', 'tono' => '',
            'valor' => $metricSolicitudesAprobadas ?? 0, 'etiqueta' => 'Solicitudes aprobadas', 'ayuda' => 'Histórico total',
        ])
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        @include('sgc::partials.dashboard.kpi', [
            'url' => route('sgc.lider_area.solicitudes.index'), 'icono' => 'fa-circle-xmark', 'tono' => 'is-rose',
            'valor' => $metricSolicitudesRechazadas ?? 0, 'etiqueta' => 'Solicitudes rechazadas', 'ayuda' => 'Histórico total',
        ])
    </div>
</div>

<!-- ======= DOCUMENTOS VIGENTES DE MI ÁREA ======= -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold mb-0 fs-6" style="font-family: 'Outfit', sans-serif;">Documentos vigentes de mi área</h5>
                <a href="{{ route('sgc.documentosVigentes.index') }}" class="text-decoration-none fw-semibold small" style="color: var(--sgc-green);">
                    Ver todos <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="d-flex flex-column">
                @forelse($documentosArea as $documento)
                    <a href="{{ route('sgc.documentos.download', $documento->id) }}" target="_blank" class="text-decoration-none small py-1" style="color: var(--sgc-navy);">
                        <span class="sgc-code-badge me-1">{{ $documento->codigo }}</span> {{ $documento->nombre }}
                    </a>
                @empty
                    <span class="text-muted small">No hay documentos vigentes para tu área.</span>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Bottom 2-Column Section -->
<div class="row g-4">
    <!-- Left Column: Solicitudes Radicadas Recientes -->
    <div class="col-12 col-lg-8">
        <div class="card border rounded-4 bg-white shadow-2xs h-100 overflow-hidden">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-dark mb-0 fs-6" style="font-family: 'Outfit', sans-serif;">Mis Solicitudes Radicadas</h5>
                <a href="{{ route('sgc.lider_area.solicitudes.index') }}" class="text-decoration-none fw-semibold small" style="color: #2E6F40;">
                    Ver historial <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="table-responsive p-3">
                <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                    <thead class="table-light">
                        <tr class="text-secondary text-uppercase fw-bold" style="font-size: 11.5px; letter-spacing: 0.5px;">
                            <th class="border-0 ps-3 py-3">Radicado</th>
                            <th class="border-0 py-3">Tipo</th>
                            <th class="border-0 py-3">Documento</th>
                            <th class="border-0 pe-3 py-3 text-end">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($solicitudes ?? [] as $sol)
                            <tr>
                                <td class="ps-3 fw-bold font-monospace">
                                    <a href="{{ route('sgc.lider_area.solicitudes.show', $sol->id) }}" class="text-decoration-none" style="color: #2E6F40;">
                                        {{ $sol->numero }}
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
                                <td class="py-3 text-dark fw-medium text-truncate" style="max-width: 280px;" title="{{ $sol->documento ? $sol->documento->nombre : ($sol->nombre_propuesto ?: 'Documento nuevo') }}">
                                    {{ $sol->documento ? $sol->documento->nombre : ($sol->nombre_propuesto ?: 'Documento nuevo') }}
                                </td>
                                <td class="pe-3 py-3 text-end">
                                    @if($sol->estado)
                                        <span class="badge rounded-pill px-2.5 py-1 {{ $sol->estado->badgeClass() }} fw-semibold" style="font-size: 11px;">
                                            <i class="{{ $sol->estado->icono() }} me-1"></i> {{ $sol->estado->etiquetaLider() }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted small">
                                    No has radicado solicitudes recientemente.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Novedades de mi Área -->
    <div class="col-12 col-lg-4">
        <div class="card border rounded-4 bg-white shadow-2xs h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-dark mb-0 fs-6" style="font-family: 'Outfit', sans-serif;">Novedades del SGC</h5>
                <a href="{{ route('sgc.notificaciones.todas') }}" class="text-secondary small" title="Ver todas las notificaciones">
                    <i class="fas fa-bell"></i>
                </a>
            </div>
            <div class="card-body p-4 pt-2 d-flex flex-column gap-3">
                @forelse($novedades ?? [] as $nov)
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle mt-1 flex-shrink-0" style="width: 10px; height: 10px; background-color: #2E6F40; box-shadow: 0 0 0 3px rgba(46, 111, 64, 0.2);"></div>
                        <div>
                            <p class="mb-0 text-dark small" style="line-height: 1.4;">
                                <strong>{{ $nov->titulo }}</strong>: {{ $nov->mensaje }}
                            </p>
                            <small class="text-muted" style="font-size: 11px;">{{ $nov->creado_en ? $nov->creado_en->diffForHumans() : 'Reciente' }}</small>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted small">
                        Sin novedades recientes en este momento.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
