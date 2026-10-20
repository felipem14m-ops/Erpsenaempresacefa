@extends('sgc::layouts.master')

@section('title', 'SGC • Dashboard Responsable de Calidad')

@section('content')
<div class="container-fluid px-0">

    <!-- ======= PAGE HEADER ======= -->
    <div class="mb-4">
        <h2 class="fw-bold text-dark mb-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">
            Bienvenido, {{ Auth::user()->nombre_completo ?? (Auth::user()->nombre_usuario ?? 'Responsable de Calidad') }}
        </h2>
        <p class="text-secondary small mb-0" style="font-size: 13.5px;">
            Consola de aprobación y revisión de solicitudes de calidad.
        </p>
    </div>

    <!-- ======= FLASH ALERTS ======= -->
    @include('sgc::partials.flash-alerts')

    <!-- ======= 4 METRIC KPI CARDS (1 ROW x 4 COLS) ======= -->
    <div class="row g-3 mb-4">
        
        <!-- Card 1: Documentos Vigentes -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-4 p-3.5 bg-white shadow-2xs h-100" style="padding: 18px 20px;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px; background-color: #f0faf0; color: #39A900; border: 1px solid rgba(57, 169, 0, 0.15);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-card-checklist" viewBox="0 0 16 16">
                            <path d="M14.5 3a.5.5 0 0 1 .5.5v9a.5.5 0 0 1-.5.5h-13a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5zm-13-1A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h13a1.5 1.5 0 0 0 1.5-1.5v-9A1.5 1.5 0 0 0 14.5 2z"/>
                            <path d="M7 5.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m-1.496-.854a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 1 1 .708-.708l.146.147 1.146-1.147a.5.5 0 0 1 .708 0M7 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m-1.496-.854a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 1 1 .708-.708l.146.147 1.146-1.147a.5.5 0 0 1 .708 0"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-secondary fw-bold" style="font-size: 10.5px; letter-spacing: 0.6px; text-transform: uppercase;">
                            Documentos Vigentes
                        </div>
                        <div class="fw-bold text-dark lh-1 my-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">
                            {{ $metricVigentes ?? 0 }}
                        </div>
                        <small class="text-muted" style="font-size: 11.5px;">Listado maestro activo</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Solicitudes Pendientes -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-4 p-3.5 bg-white shadow-2xs h-100" style="padding: 18px 20px;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px; background-color: #fff7ed; color: #ea580c; border: 1px solid rgba(234, 88, 12, 0.15);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-file-earmark-plus" viewBox="0 0 16 16">
                            <path d="M8 6.5a.5.5 0 0 1 .5.5v1.5H10a.5.5 0 0 1 0 1H8.5V11a.5.5 0 0 1-1 0V9.5H6a.5.5 0 0 1 0-1h1.5V7a.5.5 0 0 1 .5-.5"/>
                            <path d="M14 4.5V14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2h5.5zm-3 0A1.5 1.5 0 0 1 9.5 3V1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V4.5z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-secondary fw-bold" style="font-size: 10.5px; letter-spacing: 0.6px; text-transform: uppercase;">
                            Solicitudes Pendientes
                        </div>
                        <div class="fw-bold text-dark lh-1 my-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">
                            {{ $metricPendientes ?? 0 }}
                        </div>
                        <small class="text-muted" style="font-size: 11.5px;">Requieren su aprobación</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Documentos por Vencer -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-4 p-3.5 bg-white shadow-2xs h-100" style="padding: 18px 20px;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px; background-color: #fef2f2; color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.15);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-exclamation-triangle" viewBox="0 0 16 16">
                            <path d="M7.938 2.016A.13.13 0 0 1 8.002 2a.13.13 0 0 1 .063.016.15.15 0 0 1 .054.057l6.857 11.667c.036.06.035.124.002.183a.2.2 0 0 1-.054.06.1.1 0 0 1-.066.017H1.146a.1.1 0 0 1-.066-.017.2.2 0 0 1-.054-.06.18.18 0 0 1 .002-.183L7.884 2.073a.15.15 0 0 1 .054-.057m1.044-.45a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767z"/>
                            <path d="M7.002 12a1 1 0 1 1 2 0 1 1 0 0 1-2 0M7.1 5.995a.905.905 0 1 1 1.8 0l-.35 3.507a.552.552 0 0 1-1.1 0z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-secondary fw-bold" style="font-size: 10.5px; letter-spacing: 0.6px; text-transform: uppercase;">
                            Documentos por Vencer
                        </div>
                        <div class="fw-bold text-dark lh-1 my-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">
                            {{ $metricProximosVencer ?? 0 }}
                        </div>
                        <small class="text-muted" style="font-size: 11.5px;">Revisión próxima 30 días</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4: Versiones de Hoy -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-4 p-3.5 bg-white shadow-2xs h-100" style="padding: 18px 20px;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px; background-color: #f0f9ff; color: #0284c7; border: 1px solid rgba(2, 132, 199, 0.15);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-bezier2" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M1 2.5A1.5 1.5 0 0 1 2.5 1h1A1.5 1.5 0 0 1 5 2.5h4.141a2.5 2.5 0 0 0 2.41 1.94 2.5 2.5 0 0 0 2.41-1.94H13.5A1.5 1.5 0 0 1 15 2.5v1A1.5 1.5 0 0 1 13.5 5h-1.05a2.5 2.5 0 0 0-2.41-1.94 2.5 2.5 0 0 0-2.41 1.94H5A1.5 1.5 0 0 1 3.5 5h-1A1.5 1.5 0 0 1 1 3.5zM2.5 2a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm10 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-secondary fw-bold" style="font-size: 10.5px; letter-spacing: 0.6px; text-transform: uppercase;">
                            Versiones de Hoy
                        </div>
                        <div class="fw-bold text-dark lh-1 my-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">
                            {{ $metricVersionesHoy ?? 0 }}
                        </div>
                        <small class="text-muted" style="font-size: 11.5px;">Actualizadas hoy</small>
                    </div>
                </div>
            </div>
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
                        <a href="{{ route('sgc.solicitudes.index') }}" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: #39A900; font-size: 13px;">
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
                                            <a href="{{ route('sgc.solicitudes.evaluar', $sol->id) }}" class="text-decoration-none" style="color: #39A900;" title="Evaluar solicitud">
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
                                <span class="position-absolute" style="left: -5px; top: 3px; width: 8px; height: 8px; background-color: #39A900; border-radius: 50%;"></span>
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
