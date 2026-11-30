@extends('sgc::layouts.master')

@section('title', 'SGC • Dashboard Administrador')

@section('content')

<!-- ======= SALUDO + TARJETAS VERDES ======= -->
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-8">
        @include('sgc::partials.dashboard.hero', [
            'panel' => 'Panel del Administrador',
            'acento' => 'Tu sistema de calidad empieza aquí',
            'texto' => 'Supervisa documentos, solicitudes y usuarios del Sistema de Gestión de Calidad desde un solo lugar.',
            'acciones' => [
                [route('sgc.admin.solicitudes.index'), 'fa-file-circle-check', 'Gestionar solicitudes', 'principal' => true],
                [route('sgc.documentos.index'), 'fa-file-lines', 'Ver documentos'],
            ],
        ])
    </div>
    <div class="col-12 col-lg-4">
        <div class="sgc-feature-stack">
            @include('sgc::partials.dashboard.feature', [
                'url' => route('sgc.admin.solicitudes.index'), 'etiqueta' => 'Solicitudes pendientes', 'icono' => 'fa-clock-rotate-left',
                'valor' => $metricPendientes ?? 0, 'boton' => 'Revisar', 'texto' => 'Radicadas o en revisión, esperando tu dictamen.',
            ])
            @include('sgc::partials.dashboard.feature', [
                'url' => route('sgc.documentos.index'), 'etiqueta' => 'Revisión próxima', 'icono' => 'fa-calendar-check',
                'valor' => $metricProximosVencer ?? 0, 'boton' => 'Ver documentos', 'suave' => true,
                'texto' => 'Documentos vigentes que deben revisarse en los próximos 30 días.',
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
            'url' => route('sgc.documentos.index'), 'icono' => 'fa-list-check', 'tono' => '',
            'valor' => $metricVigentes ?? 0, 'etiqueta' => 'Documentos vigentes', 'ayuda' => 'Listado maestro activo',
        ])
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        @include('sgc::partials.dashboard.kpi', [
            'url' => route('sgc.usuarios.index'), 'icono' => 'fa-users', 'tono' => 'is-blue',
            'valor' => $metricUsuarios ?? 0, 'etiqueta' => 'Usuarios del sistema', 'ayuda' => 'Cuentas registradas',
        ])
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        @include('sgc::partials.dashboard.kpi', [
            'url' => route('sgc.roles-permisos.index'), 'icono' => 'fa-shield-halved', 'tono' => 'is-navy',
            'valor' => $metricRoles ?? 3, 'etiqueta' => 'Roles y permisos', 'ayuda' => 'Matriz de seguridad SGC',
        ])
    </div>
</div>

<!-- Bottom 2-Column Section -->
<div class="row g-4">
    <!-- Left Column: Solicitudes Recientes (Table) -->
    <div class="col-12 col-lg-8">
        <div class="card border rounded-4 bg-white shadow-2xs h-100 overflow-hidden">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-dark mb-0 fs-6" style="font-family: 'Outfit', sans-serif;">Solicitudes Documentales Recientes</h5>
                <a href="{{ route('sgc.admin.solicitudes.index') }}" class="text-decoration-none fw-semibold small" style="color: #2E6F40;">
                    Ver todas <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive p-3">
                <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                    <thead class="table-light">
                        <tr class="text-secondary text-uppercase fw-bold" style="font-size: 11.5px; letter-spacing: 0.5px;">
                            <th class="border-0 ps-3 py-3">Número</th>
                            <th class="border-0 py-3">Tipo</th>
                            <th class="border-0 py-3">Solicitante</th>
                            <th class="border-0 py-3">Área</th>
                            <th class="border-0 pe-3 py-3 text-end">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($solicitudes ?? [] as $sol)
                            <tr>
                                <td class="ps-3 fw-bold font-monospace">
                                    <a href="{{ route('sgc.solicitudes.evaluar', $sol->id) }}" class="text-decoration-none" style="color: #2E6F40;" title="Revisar Solicitud">
                                        {{ $sol->numero }}
                                    </a>
                                </td>
                                <td class="text-secondary small">{{ $sol->tipo?->etiqueta() ?? $sol->tipo }}</td>
                                <td class="text-dark fw-medium">{{ $sol->solicitante->nombre_completo ?? ($sol->solicitante->nombre_usuario ?? 'Líder de Área') }}</td>
                                <td class="text-muted small">{{ $sol->area->nombre ?? ($sol->documento->area->nombre ?? 'General') }}</td>
                                <td class="pe-3 text-end">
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
                                    No hay solicitudes recientes registradas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Actividad Reciente (Bitácora) -->
    <div class="col-12 col-lg-4">
        <div class="card border rounded-4 bg-white shadow-2xs h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-dark mb-0 fs-6" style="font-family: 'Outfit', sans-serif;">Actividad Reciente (Bitácora)</h5>
                <a href="{{ route('sgc.trazabilidad.index') }}" class="text-secondary small" title="Ver bitácora completa">
                    <i class="fas fa-arrow-up-right-from-square"></i>
                </a>
            </div>

            <div class="card-body p-4 pt-2 d-flex flex-column gap-3">
                @forelse($bitacora ?? [] as $bit)
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle mt-1 flex-shrink-0" style="width: 10px; height: 10px; background-color: #2E6F40; box-shadow: 0 0 0 3px rgba(46, 111, 64, 0.2);"></div>
                        <div>
                            <p class="mb-0 text-dark small" style="line-height: 1.4;">
                                <strong>{{ $bit->usuario->nombre_completo ?? ($bit->usuario->nombre_usuario ?? 'Usuario') }}</strong>: {{ $bit->descripcion ?? $bit->accion }}
                            </p>
                            <small class="text-muted" style="font-size: 11px;">{{ $bit->creado_en ? $bit->creado_en->diffForHumans() : 'Reciente' }}</small>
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
@endsection
