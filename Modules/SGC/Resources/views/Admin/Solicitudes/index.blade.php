@extends('sgc::layouts.master')

@section('title', 'SGC • Gestión y Aprobación de Solicitudes Documentales')

@section('content')
<div class="container-fluid px-0">

    <!-- ======= HEADER TITLE & ACTION BUTTON ======= -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1" style="font-size: 26px; font-family: 'Outfit', sans-serif; letter-spacing: -0.5px;">
                Gestión y Aprobación de Solicitudes Documentales
            </h2>
            <p class="text-secondary small mb-0" style="font-size: 13.5px;">
                Supervise, evalúe, apruebe o rechace solicitudes documentales del SGC y radique nuevos trámites oficiales.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn text-white rounded-3 px-3.5 py-2 fw-semibold d-inline-flex align-items-center gap-2 shadow-xs" style="background-color: #2E6F40; border: none; font-size: 14px;" data-bs-toggle="modal" data-bs-target="#modalNuevaSolicitudAdmin">
                <span>+ Radicar Nueva Solicitud</span>
            </button>
        </div>
    </div>

    <!-- ======= FLASH ALERTS ======= -->
    @include('sgc::partials.flash-alerts')

    <!-- ======= 4 METRIC STAT CARDS GRID ======= -->
    <div class="row g-3 mb-4">
        <!-- Stat 1: Total Solicitudes -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100 stat-hover-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;">
                        <i class="fas fa-file-lines fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Total Solicitudes</div>
                        <div class="fw-bolder text-dark lh-1 my-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">{{ $totalRadicadas }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Radicados en el sistema</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stat 2: En Trámite / Pendientes -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100 stat-hover-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #fefce8; color: #ca8a04; border: 1px solid #fef08a;">
                        <i class="fas fa-clock-rotate-left fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Pendientes Dictamen</div>
                        <div class="fw-bolder text-dark lh-1 my-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">{{ $enTramite }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Radicadas y en revisión</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stat 3: Aprobadas / Publicadas -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100 stat-hover-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #EAF2EC; color: #2E6F40; border: 1px solid #EAF2EC;">
                        <i class="fas fa-circle-check fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Aprobadas</div>
                        <div class="fw-bolder text-dark lh-1 my-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">{{ $aprobadas }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Publicadas en Listado Maestro</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stat 4: Con Observaciones / Rechazadas -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-4 p-3 bg-white shadow-2xs h-100 stat-hover-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #fef2f2; color: #ef4444; border: 1px solid #fee2e2;">
                        <i class="fas fa-triangle-exclamation fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Con Observaciones</div>
                        <div class="fw-bolder text-dark lh-1 my-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">{{ $rechazadas }}</div>
                        <small class="text-muted" style="font-size: 11.5px;">Rechazadas / Devueltas</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ======= SEARCH AND FILTERS BAR ======= -->
    <div class="card border rounded-4 bg-white shadow-2xs p-3 mb-4">
        <form method="GET" action="{{ route('sgc.admin.solicitudes.index') }}">
            <!-- Search row -->
            <div class="row g-2 mb-3">
                <div class="col-12 col-md-10 col-lg-10">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted ps-3">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control bg-light border-start-0 ps-0" placeholder="Buscar por código de radicado (SOL-...), solicitante, documento, área o justificación...">
                    </div>
                </div>
                <div class="col-12 col-md-2 col-lg-2">
                    <button type="submit" class="btn text-white w-100 fw-semibold rounded-3 shadow-xs" style="background-color: #2E6F40; border: none;">
                        <i class="fas fa-filter me-1"></i> Filtrar
                    </button>
                </div>
            </div>

            <!-- Filters dropdown row -->
            <div class="row g-2">
                <div class="col-12 col-sm-6 col-md-2">
                    <select name="origen" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="all" {{ request('origen') == 'all' || !request('origen') ? 'selected' : '' }}>Alcance: Todas</option>
                        <option value="mis_solicitudes" {{ request('origen') == 'mis_solicitudes' ? 'selected' : '' }}>Mis Radicados</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                    <select name="tipo" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="all" {{ request('tipo') == 'all' || !request('tipo') ? 'selected' : '' }}>Tipo: Todos</option>
                        <option value="creacion" {{ request('tipo') == 'creacion' ? 'selected' : '' }}>Creación</option>
                        <option value="modificacion" {{ request('tipo') == 'modificacion' ? 'selected' : '' }}>Modificación</option>
                        <option value="eliminacion" {{ request('tipo') == 'eliminacion' ? 'selected' : '' }}>Eliminación</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                    <select name="estado" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="all" {{ request('estado') == 'all' || !request('estado') ? 'selected' : '' }}>Estado: Todos</option>
                        <option value="radicada" {{ request('estado') == 'radicada' ? 'selected' : '' }}>Radicada</option>
                        <option value="en_revision" {{ request('estado') == 'en_revision' ? 'selected' : '' }}>En revisión</option>
                        <option value="aprobada" {{ request('estado') == 'aprobada' ? 'selected' : '' }}>Aprobada</option>
                        <option value="rechazada" {{ request('estado') == 'rechazada' ? 'selected' : '' }}>Con observaciones</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <select name="proceso_id" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="all" {{ request('proceso_id') == 'all' || !request('proceso_id') ? 'selected' : '' }}>Proceso: Todos</option>
                        @foreach($procesos as $proc)
                            <option value="{{ $proc->id }}" {{ request('proceso_id') == $proc->id ? 'selected' : '' }}>
                                {{ $proc->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <select name="area_id" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="all" {{ request('area_id') == 'all' || !request('area_id') ? 'selected' : '' }}>Área: Todas</option>
                        @foreach($areas as $ar)
                            <option value="{{ $ar->id }}" {{ request('area_id') == $ar->id ? 'selected' : '' }}>
                                {{ $ar->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row g-3 mt-0">
                <div class="col-12 col-sm-6 col-md-3">
                    <label for="fecha_desde" class="form-label small text-muted mb-1">Radicada desde</label>
                    <input type="date" id="fecha_desde" name="fecha_desde" value="{{ request('fecha_desde') }}" class="form-control bg-light" onchange="this.form.submit()">
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <label for="fecha_hasta" class="form-label small text-muted mb-1">Radicada hasta</label>
                    <input type="date" id="fecha_hasta" name="fecha_hasta" value="{{ request('fecha_hasta') }}" class="form-control bg-light" onchange="this.form.submit()">
                </div>
            </div>

            @if(request()->hasAny(['search', 'tipo', 'estado', 'proceso_id', 'area_id', 'origen', 'fecha_desde', 'fecha_hasta']))
                <div class="mt-2 text-end">
                    <a href="{{ route('sgc.admin.solicitudes.index') }}" class="btn btn-sm btn-link text-muted text-decoration-none">
                        <i class="fas fa-rotate-left me-1"></i> Limpiar filtros
                    </a>
                </div>
            @endif
        </form>
    </div>

    <!-- ======= LISTADO DE SOLICITUDES (TABLA) ======= -->
    <div class="card border rounded-4 bg-white shadow-2xs overflow-hidden mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-dark mb-0 fs-6" style="font-family: 'Outfit', sans-serif;">Listado General de Solicitudes</h5>
            <span class="badge bg-light text-secondary border px-2.5 py-1.5 fw-bold">
                {{ $solicitudes->total() }} Solicitud(es)
            </span>
        </div>

        <div class="table-responsive p-3">
            <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead class="table-light">
                    <tr class="text-secondary text-uppercase fw-bold" style="font-size: 11.5px; letter-spacing: 0.5px;">
                        <th class="border-0 ps-3 py-3">Radicado / Fecha</th>
                        <th class="border-0 py-3 fw-bold text-dark text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">TIPO DE TRÁMITE</th>
                        <th class="border-0 py-3">Solicitante / Área</th>
                        <th class="border-0 py-3">Documento / Proceso</th>
                        <th class="border-0 py-3">Justificación</th>
                        <th class="border-0 py-3 fw-bold text-dark text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">ESTADO</th>
                        <th class="border-0 pe-3 py-3 text-end fw-bold text-dark text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($solicitudes as $sol)
                        <tr>
                            <!-- 1. Radicado / Fecha -->
                            <td class="ps-3 py-3">
                                @php
                                    $fRad = $sol->fecha_radicacion ?: ($sol->creado_en ?: now());
                                    $mesesEn = ['Jan'=>'Ene', 'Feb'=>'Feb', 'Mar'=>'Mar', 'Apr'=>'Abr', 'May'=>'May', 'Jun'=>'Jun', 'Jul'=>'Jul', 'Aug'=>'Ago', 'Sep'=>'Sep', 'Oct'=>'Oct', 'Nov'=>'Nov', 'Dec'=>'Dic'];
                                    $mesRad = $mesesEn[$fRad->format('M')] ?? $fRad->format('M');
                                    $fechaRadFormato = $fRad->format('d') . '-' . $mesRad . '-' . $fRad->format('Y');
                                @endphp
                                @if($sol->estaActiva() && auth()->user()->can('resolver', $sol))
                                    <a href="{{ route('sgc.solicitudes.evaluar', $sol->id) }}" class="fw-bold d-block text-decoration-none font-monospace" style="color: #2E6F40; font-size: 13.5px;" title="Revisar Solicitud">
                                        {{ $sol->numero }}
                                    </a>
                                @else
                                    <a href="{{ route('sgc.solicitudes.show', $sol->id) }}" class="fw-bold d-block text-decoration-none font-monospace" style="color: #2E6F40; font-size: 13.5px;" title="Ver Detalle de la Solicitud">
                                        {{ $sol->numero }}
                                    </a>
                                @endif
                                <div class="d-flex align-items-center gap-1.5 mt-0.5">
                                    <strong class="text-dark" style="font-size: 12px;">{{ $fechaRadFormato }}</strong>
                                    <small class="text-muted" style="font-size: 11px;">{{ $fRad->format('h:i A') }}</small>
                                </div>
                            </td>

                            <!-- 2. Tipo de Trámite (Imagen 4) -->
                            <td class="py-3">
                                @if($sol->tipo)
                                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="{{ $sol->tipo->badgeStyle() }}; font-size: 12px;">
                                        <i class="{{ $sol->tipo->icono() }} me-1.5"></i> {{ $sol->tipo->etiqueta() }}
                                    </span>
                                @else
                                    <span class="badge rounded-pill px-2.5 py-1 bg-light text-secondary border fw-semibold">
                                        N/A
                                    </span>
                                @endif
                            </td>

                            <!-- 3. Solicitante / Área -->
                            <td class="py-3">
                                <div class="fw-bold text-dark text-truncate" style="max-width: 220px;" title="{{ $sol->solicitante->nombre_completo ?? ($sol->solicitante->nombre_usuario ?? 'Líder de Área') }}">
                                    {{ $sol->solicitante->nombre_completo ?? ($sol->solicitante->nombre_usuario ?? 'Líder de Área') }}
                                </div>
                                <small class="text-muted d-block" style="font-size: 11px;">
                                    <i class="fas fa-building me-1 opacity-75"></i>{{ $sol->area->nombre ?? ($sol->documento->area->nombre ?? 'General') }}
                                </small>
                            </td>

                            <!-- 4. Documento / Proceso -->
                            <td class="py-3">
                                @if($sol->documento)
                                    <div class="fw-bold text-dark text-truncate" style="max-width: 240px;" title="{{ $sol->documento->nombre }}">
                                        <span class="sgc-code-badge me-1">{{ $sol->documento->codigo }}</span>
                                        {{ $sol->documento->nombre }}
                                    </div>
                                    <small class="text-muted d-block" style="font-size: 11px;">
                                        {{ $sol->proceso->nombre ?? ($sol->documento->proceso->nombre ?? '') }}
                                    </small>
                                @else
                                    <div class="fw-bold text-dark text-truncate" style="max-width: 240px;" title="{{ $sol->nombre_propuesto }}">
                                        {{ $sol->nombre_propuesto ?: ($sol->tipoDoc->nombre ?? 'Documento sin título') }}
                                    </div>
                                    <small class="text-muted d-block" style="font-size: 11px;">
                                        {{ $sol->proceso->nombre ?? 'Sin proceso asignado' }}
                                    </small>
                                @endif
                            </td>

                            <!-- 5. Justificación -->
                            <td class="py-3" style="max-width: 200px;">
                                <span class="d-inline-block text-truncate text-secondary" style="max-width: 190px;" title="{{ $sol->justificacion }}">
                                    {{ $sol->justificacion }}
                                </span>
                            </td>

                            <!-- 6. Estado -->
                            <td class="py-3">
                                @if($sol->estado)
                                    <span class="badge rounded-pill px-2.5 py-1 {{ $sol->estado->badgeClass() }} fw-semibold" style="font-size: 11.5px;">
                                        <i class="{{ $sol->estado->icono() }} me-1"></i> {{ $sol->estado->etiqueta() }}
                                    </span>
                                @else
                                    <span class="badge rounded-pill px-2.5 py-1 bg-light text-secondary border fw-semibold">
                                        N/A
                                    </span>
                                @endif
                            </td>

                            <!-- 7. Acciones (Solo iconos sin texto, idéntico a GestionDocumentos.blade.php) -->
                            <td class="pe-3 py-3 text-end">
                                <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                    <!-- Descargar Borrador Adjunto (si adjuntó archivo) -->
                                    @if($sol->adjunto_ruta)
                                        <a href="{{ route('sgc.solicitudes.download-adjunto', $sol->id) }}" 
                                           class="btn btn-sm btn-outline-success rounded-2 d-inline-flex align-items-center justify-content-center" 
                                           style="width: 32px; height: 32px;" 
                                           title="Descargar Borrador Adjunto">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" class="bi bi-download" viewBox="0 0 16 16">
                                                <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/>
                                                <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/>
                                            </svg>
                                        </a>
                                    @endif

                                    @if($sol->estaActiva() && auth()->user()->can('resolver', $sol))
                                        <a href="{{ route('sgc.solicitudes.evaluar', $sol->id) }}" 
                                           class="btn btn-sm btn-outline-success rounded-2 d-inline-flex align-items-center justify-content-center" 
                                           style="width: 32px; height: 32px;" 
                                           title="Evaluar y Dictaminar Solicitud">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" class="bi bi-check2-circle" viewBox="0 0 16 16">
                                                <path d="M2.5 8a5.5 5.5 0 0 1 8.25-4.764.5.5 0 0 0 .5-.866A6.5 6.5 0 1 0 14.5 8a.5.5 0 0 0-1 0 5.5 5.5 0 1 1-11 0"/>
                                                <path d="M15.354 3.354a.5.5 0 0 0-.708-.708L8 9.293 5.354 6.646a.5.5 0 1 0-.708.708l3 3a.5.5 0 0 0 .708 0z"/>
                                            </svg>
                                        </a>
                                    @endif
                                    <a href="{{ route('sgc.solicitudes.show', $sol->id) }}" 
                                       class="btn btn-sm btn-outline-secondary rounded-2 d-inline-flex align-items-center justify-content-center" 
                                       style="width: 32px; height: 32px;" 
                                       title="Ver Detalles de la Solicitud">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" class="bi bi-eye" viewBox="0 0 16 16">
                                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                                                    
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <div class="d-flex flex-column align-items-center justify-content-center py-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px; background-color: #f1f5f9; color: #94a3b8;">
                                        <i class="fas fa-inbox fs-4"></i>
                                    </div>
                                    <strong class="text-dark fs-6 mb-1">No se encontraron solicitudes</strong>
                                    <p class="text-muted small mb-3">No hay solicitudes documentales que coincidan con los criterios o filtros seleccionados.</p>
                                    <button type="button" class="btn text-white btn-sm rounded-3 px-3 py-2 fw-semibold" style="background-color: #2E6F40;" data-bs-toggle="modal" data-bs-target="#modalNuevaSolicitudAdmin">
                                        <i class="fas fa-plus me-1"></i> Radicar Nueva Solicitud
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Card Footer with Pagination -->
        <div class="card-footer bg-white border-top px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small">
                Mostrando {{ $solicitudes->firstItem() ?? 0 }} - {{ $solicitudes->lastItem() ?? 0 }} de {{ $solicitudes->total() }} registros
            </div>
            <div>
                {{ $solicitudes->links('sgc::layouts.partials.pagination') }}
            </div>
        </div>
    </div>

</div>

<!-- ======= MODAL RADICAR NUEVA SOLICITUD ======= -->
<div class="modal fade" id="modalNuevaSolicitudAdmin" tabindex="-1" aria-labelledby="modalNuevaSolicitudAdminLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-bottom px-4 py-3 bg-white">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background-color: #EAF2EC; color: #2E6F40; border: 1px solid #EAF2EC;">
                        <i class="fas fa-file-circle-plus"></i>
                    </div>
                    <h5 class="modal-title fw-bold text-dark mb-0 fs-6" id="modalNuevaSolicitudAdminLabel" style="font-family: 'Outfit', sans-serif;">
                        Radicar Nueva Solicitud Documental
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="{{ route('sgc.solicitudes.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="modal-body p-4 bg-white">
                    <!-- 1. Tipo de Solicitud -->
                    <div class="row g-3 align-items-center mb-4">
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary mb-2" style="font-size: 13px;">
                                Tipo de Solicitud <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="form-check d-flex align-items-center gap-2 m-0">
                                    <input class="form-check-input" type="radio" name="tipo" id="admin_tipo_creacion" value="creacion" checked onchange="toggleFormAdminFields()" style="cursor: pointer; width: 18px; height: 18px; accent-color: #2E6F40;">
                                    <label class="form-check-label fw-semibold text-dark" for="admin_tipo_creacion" style="cursor: pointer; font-size: 13.5px;">
                                        Creación
                                    </label>
                                </div>
                                <div class="form-check d-flex align-items-center gap-2 m-0">
                                    <input class="form-check-input" type="radio" name="tipo" id="admin_tipo_modificacion" value="modificacion" onchange="toggleFormAdminFields()" style="cursor: pointer; width: 18px; height: 18px; accent-color: #2E6F40;">
                                    <label class="form-check-label fw-semibold text-dark" for="admin_tipo_modificacion" style="cursor: pointer; font-size: 13.5px;">
                                        Modificación
                                    </label>
                                </div>
                                <div class="form-check d-flex align-items-center gap-2 m-0">
                                    <input class="form-check-input" type="radio" name="tipo" id="admin_tipo_eliminacion" value="eliminacion" onchange="toggleFormAdminFields()" style="cursor: pointer; width: 18px; height: 18px; accent-color: #2E6F40;">
                                    <label class="form-check-label fw-semibold text-dark" for="admin_tipo_eliminacion" style="cursor: pointer; font-size: 13.5px;">
                                        Eliminación
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Selección de Documento Existente (Visible para Modificación y Eliminación) -->
                    <div class="mb-3 d-none" id="admin_wrapper_documento_existente">
                        <label for="admin_documento_id" class="form-label text-secondary fw-bold small text-uppercase" style="font-size: 11px;">
                            DOCUMENTO A MODIFICAR / ELIMINAR <span class="text-danger">*</span>
                        </label>
                        <select name="documento_id" id="admin_documento_id" class="form-select rounded-3 py-2" onchange="autoFillAdminDocDetails(this)">
                            <option value="">-- Seleccione un documento vigente --</option>
                            @foreach($documentos as $d)
                                <option value="{{ $d->id }}" 
                                        data-proceso="{{ $d->proceso_id }}"
                                        data-area="{{ $d->area_id }}"
                                        data-tipodoc="{{ $d->tipo_doc_id }}">
                                    {{ $d->codigo }} — {{ $d->nombre }} (v{{ $d->versionActual->numero_version ?? '1.0' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- 3. Campos para Creación de Documento -->
                    <div id="admin_wrapper_creacion">
                        <div class="mb-3">
                            <label for="admin_nombre_propuesto" class="form-label text-secondary fw-bold small text-uppercase" style="font-size: 11px;">
                                NOMBRE PROPUESTO DEL DOCUMENTO <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="nombre_propuesto" id="admin_nombre_propuesto" class="form-control rounded-3 py-2" placeholder="Ej: Instructivo de Almacenamiento Seguro de Insumos">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-4">
                                <label for="admin_tipo_doc_id" class="form-label text-secondary fw-bold small text-uppercase" style="font-size: 11px;">
                                    TIPO DE DOCUMENTO <span class="text-danger">*</span>
                                </label>
                                <select name="tipo_doc_id" id="admin_tipo_doc_id" class="form-select rounded-3 py-2">
                                    <option value="">-- Seleccione --</option>
                                    @foreach($tiposDoc as $td)
                                        <option value="{{ $td->id }}">{{ $td->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="admin_proceso_id" class="form-label text-secondary fw-bold small text-uppercase" style="font-size: 11px;">
                                    PROCESO <span class="text-danger">*</span>
                                </label>
                                <select name="proceso_id" id="admin_proceso_id" class="form-select rounded-3 py-2">
                                    <option value="">-- Seleccione --</option>
                                    @foreach($procesos as $p)
                                        <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="admin_area_id" class="form-label text-secondary fw-bold small text-uppercase" style="font-size: 11px;">
                                    ÁREA <span class="text-danger">*</span>
                                </label>
                                <select name="area_id" id="admin_area_id" class="form-select rounded-3 py-2">
                                    <option value="">-- Seleccione --</option>
                                    @foreach($areas as $a)
                                        <option value="{{ $a->id }}">{{ $a->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Justificación -->
                    <div class="mb-3">
                        <label for="admin_justificacion" class="form-label text-secondary fw-bold small text-uppercase" style="font-size: 11px;">
                            JUSTIFICACIÓN Y MOTIVO DE LA SOLICITUD <span class="text-danger">*</span>
                        </label>
                        <textarea name="justificacion" id="admin_justificacion" rows="3" class="form-control rounded-3 py-2" placeholder="Explique detalladamente la necesidad institucional o marco técnico que motiva este trámite..." required></textarea>
                    </div>

                    <!-- 5. Borrador Adjunto -->
                    <div class="mb-2" id="admin_wrapper_adjunto">
                        <label for="admin_adjunto" class="form-label text-secondary fw-bold small text-uppercase" style="font-size: 11px;">
                            DOCUMENTO BORRADOR ADJUNTO (.PDF, .DOCX, .XLSX)
                        </label>
                        <input type="file" name="adjunto" id="admin_adjunto" class="form-control rounded-3 py-2" accept=".pdf,.doc,.docx,.xls,.xlsx">
                        <small class="text-muted" style="font-size: 11px;">Cargue la propuesta en archivo digital para facilitar la revisión del Responsable de Calidad.</small>
                    </div>
                </div>

                <div class="modal-footer border-top px-4 py-3 bg-light">
                    <button type="button" class="btn btn-light border rounded-3 px-3 py-2 text-secondary fw-medium" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn text-white rounded-3 px-4 py-2 fw-bold shadow-xs" style="background-color: #2E6F40; border: none;">
                        <i class="fas fa-paper-plane me-1"></i> Radicar Solicitud
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function toggleFormAdminFields() {
        const isCreacion = document.getElementById('admin_tipo_creacion').checked;
        const isModificacion = document.getElementById('admin_tipo_modificacion').checked;
        const isEliminacion = document.getElementById('admin_tipo_eliminacion').checked;

        const wrapperDocExistente = document.getElementById('admin_wrapper_documento_existente');
        const wrapperCreacion = document.getElementById('admin_wrapper_creacion');
        const wrapperAdjunto = document.getElementById('admin_wrapper_adjunto');

        if (isCreacion) {
            wrapperDocExistente.classList.add('d-none');
            wrapperCreacion.classList.remove('d-none');
            wrapperAdjunto.classList.remove('d-none');
            document.getElementById('admin_nombre_propuesto').required = true;
            document.getElementById('admin_documento_id').required = false;
        } else {
            wrapperDocExistente.classList.remove('d-none');
            wrapperCreacion.classList.add('d-none');
            document.getElementById('admin_nombre_propuesto').required = false;
            document.getElementById('admin_documento_id').required = true;

            if (isEliminacion) {
                wrapperAdjunto.classList.add('d-none');
            } else {
                wrapperAdjunto.classList.remove('d-none');
            }
        }
    }

    function autoFillAdminDocDetails(selectEl) {
        const selectedOption = selectEl.options[selectEl.selectedIndex];
        if (!selectedOption.value) return;

        const procesoId = selectedOption.getAttribute('data-proceso');
        const areaId = selectedOption.getAttribute('data-area');
        const tipoDocId = selectedOption.getAttribute('data-tipodoc');

        if (procesoId) document.getElementById('admin_proceso_id').value = procesoId;
        if (areaId) document.getElementById('admin_area_id').value = areaId;
        if (tipoDocId) document.getElementById('admin_tipo_doc_id').value = tipoDocId;
    }
</script>
@endpush
@endsection
