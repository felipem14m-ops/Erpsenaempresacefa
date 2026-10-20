@extends('sgc::layouts.master')

@section('title', 'SGC • Dashboard Líder de Área')

@section('content')
<!-- Header Title & Action Button -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">
            Bienvenido, {{ Auth::user()->nombre_completo ?? (Auth::user()->nombre_usuario ?? 'Líder de Área') }}
        </h2>
        <p class="text-secondary small mb-0" style="font-size: 13.5px;">
            Radica y gestiona los procedimientos, manuales y formatos de tu unidad de formación.
        </p>
    </div>

    <div>
        <a href="{{ route('sgc.lider_area.solicitudes.index') }}?abrir_modal=1" class="btn text-white rounded-3 px-3.5 py-2 fw-semibold d-inline-flex align-items-center gap-2 shadow-xs" style="background-color: #39A900; border: none; font-size: 14px;">
            <i class="fas fa-plus-circle"></i>
            <span>Radicar Nueva Solicitud</span>
        </a>
    </div>
</div>

<!-- ======= FLASH ALERTS ======= -->
@include('sgc::partials.flash-alerts')

<!-- 4 Stat Cards Grid -->
<div class="row g-3 mb-4">
    <!-- Stat 1: Documentos de mi Área -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('sgc.documentosVigentes.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100" style="transition: transform 0.2s ease;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #f0fdf4; color: #16a34a; border: 1px solid #dcfce7;">
                        <i class="fas fa-folder-closed fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Documentos de mi Área</div>
                        <div class="fs-3 fw-bold text-dark lh-1 my-1" style="font-family: 'Outfit', sans-serif;">{{ $metricDocumentosArea ?? 0 }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Procedimientos vigentes</small>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Stat 2: Solicitudes en Trámite -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('sgc.lider_area.solicitudes.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100" style="transition: transform 0.2s ease;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #fefce8; color: #ca8a04; border: 1px solid #fef08a;">
                        <i class="fas fa-paper-plane fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Solicitudes en Trámite</div>
                        <div class="fs-3 fw-bold text-dark lh-1 my-1" style="font-family: 'Outfit', sans-serif;">{{ $metricSolicitudesTramite ?? 0 }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">En revisión por Calidad</small>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Stat 3: Formatos Oficiales -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('sgc.documentosVigentes.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100" style="transition: transform 0.2s ease;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #ebf5ff; color: #2563eb; border: 1px solid #dbeafe;">
                        <i class="fas fa-file-excel fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Formatos Oficiales</div>
                        <div class="fs-3 fw-bold text-dark lh-1 my-1" style="font-family: 'Outfit', sans-serif;">{{ $metricFormatos ?? 0 }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Plantillas descargables</small>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Stat 4: Solicitudes Aprobadas -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #fdf2f8; color: #db2777; border: 1px solid #fce7f3;">
                    <i class="fas fa-circle-check fs-5"></i>
                </div>
                <div>
                    <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Solicitudes Aprobadas</div>
                    <div class="fs-3 fw-bold text-dark lh-1 my-1" style="font-family: 'Outfit', sans-serif;">{{ $metricSolicitudesAprobadas ?? 0 }}</div>
                    <small class="text-muted" style="font-size: 11.5px;">Histórico total</small>
                </div>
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
                <a href="{{ route('sgc.lider_area.solicitudes.index') }}" class="text-decoration-none fw-semibold small" style="color: #39A900;">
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
                                    <a href="{{ route('sgc.lider_area.solicitudes.show', $sol->id) }}" class="text-decoration-none" style="color: #39A900;">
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
                        <div class="rounded-circle mt-1 flex-shrink-0" style="width: 10px; height: 10px; background-color: #39A900; box-shadow: 0 0 0 3px rgba(57, 169, 0, 0.2);"></div>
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
