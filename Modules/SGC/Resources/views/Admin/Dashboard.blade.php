@extends('sgc::layouts.master')

@section('title', 'SGC • Dashboard Administrador')

@section('content')
<!-- Header Title & Action Button -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">
            Bienvenido, {{ Auth::user()->full_name ?? 'Administrador' }}
        </h2>
        <p class="text-secondary small mb-0" style="font-size: 13.5px;">
            Panel principal de control y supervisión integral del Sistema de Gestión de Calidad (SGC).
        </p>
    </div>

    <div>
        <a href="{{ route('sgc.admin.solicitudes.index') }}" class="btn text-white rounded-3 px-3.5 py-2 fw-semibold d-inline-flex align-items-center gap-2 shadow-xs" style="background-color: #39A900; border: none; font-size: 14px;">
            <i class="fas fa-file-circle-check fs-6"></i>
            <span>Gestionar Solicitudes</span>
        </a>
    </div>
</div>

<!-- 4 Metrics Stat Cards Grid -->
<div class="row g-3 mb-4">
    <!-- Stat 1: Documentos Vigentes -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('sgc.documentos.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100 stat-hover-card" style="transition: transform 0.2s ease;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #f0fdf4; color: #16a34a; border: 1px solid #dcfce7;">
                        <i class="fas fa-list-check fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Documentos Vigentes</div>
                        <div class="fs-3 fw-bold text-dark lh-1 my-1" style="font-family: 'Outfit', sans-serif;">{{ $metricVigentes ?? 0 }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Listado maestro activo</small>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Stat 2: Solicitudes Pendientes -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('sgc.admin.solicitudes.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100 stat-hover-card" style="transition: transform 0.2s ease;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #fefce8; color: #ca8a04; border: 1px solid #fef08a;">
                        <i class="fas fa-clock-rotate-left fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Solicitudes Pendientes</div>
                        <div class="fs-3 fw-bold text-dark lh-1 my-1" style="font-family: 'Outfit', sans-serif;">{{ $metricPendientes ?? 0 }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Requieren dictamen</small>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Stat 3: Usuarios Activos (Link to Users index) -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('sgc.usuarios.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100 stat-hover-card" style="transition: transform 0.2s ease;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #ebf5ff; color: #2563eb; border: 1px solid #dbeafe;">
                        <i class="fas fa-users fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Usuarios del Sistema</div>
                        <div class="fs-3 fw-bold text-dark lh-1 my-1" style="font-family: 'Outfit', sans-serif;">{{ $metricUsuarios ?? 0 }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Cuentas registradas</small>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Stat 4: Roles y Permisos (Link to Roles) -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('sgc.roles-permisos.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100 stat-hover-card" style="transition: transform 0.2s ease;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #fdf2f8; color: #db2777; border: 1px solid #fce7f3;">
                        <i class="fas fa-shield-halved fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Roles & Permisos</div>
                        <div class="fs-3 fw-bold text-dark lh-1 my-1" style="font-family: 'Outfit', sans-serif;">{{ \App\Models\Rol::count() ?: 3 }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Matriz de seguridad SGC</small>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Bottom 2-Column Section -->
<div class="row g-4">
    <!-- Left Column: Solicitudes Recientes (Table) -->
    <div class="col-12 col-lg-8">
        <div class="card border rounded-4 bg-white shadow-2xs h-100 overflow-hidden">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-dark mb-0 fs-6" style="font-family: 'Outfit', sans-serif;">Solicitudes Documentales Recientes</h5>
                <a href="{{ route('sgc.admin.solicitudes.index') }}" class="text-decoration-none fw-semibold small" style="color: #39A900;">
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
                                    <a href="{{ route('sgc.admin.solicitudes.show', $sol->id) }}" class="text-decoration-none" style="color: #39A900;">
                                        {{ $sol->numero }}
                                    </a>
                                </td>
                                <td class="text-secondary small text-capitalize">{{ $sol->tipo }}</td>
                                <td class="text-dark fw-medium">{{ $sol->solicitante->nombre_completo ?? ($sol->solicitante->nombre_usuario ?? 'Líder de Área') }}</td>
                                <td class="text-muted small">{{ $sol->area->nombre ?? ($sol->documento->area->nombre ?? 'General') }}</td>
                                <td class="pe-3 text-end">
                                    @if($sol->estado === 'radicada')
                                        <span class="badge rounded-pill px-2.5 py-1 text-secondary bg-light border fw-semibold" style="font-size: 11px;">Radicada</span>
                                    @elseif($sol->estado === 'en_revision')
                                        <span class="badge rounded-pill px-2.5 py-1 text-warning-emphasis bg-warning-subtle fw-semibold" style="font-size: 11px;">En revisión</span>
                                    @elseif($sol->estado === 'aprobada')
                                        <span class="badge rounded-pill px-2.5 py-1 text-success bg-success-subtle fw-semibold" style="font-size: 11px;">Aprobada</span>
                                    @else
                                        <span class="badge rounded-pill px-2.5 py-1 text-danger bg-danger-subtle fw-semibold" style="font-size: 11px;">Con Observaciones</span>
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
                        <div class="rounded-circle mt-1 flex-shrink-0" style="width: 10px; height: 10px; background-color: #39A900; box-shadow: 0 0 0 3px rgba(57, 169, 0, 0.2);"></div>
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
