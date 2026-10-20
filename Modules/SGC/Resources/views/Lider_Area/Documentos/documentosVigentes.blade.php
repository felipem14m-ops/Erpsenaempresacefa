@extends('sgc::layouts.master')

@section('title', 'SGC • Documentos Vigentes — Listado Maestro')

@section('content')
<div class="container-fluid px-0">

    <!-- ======= HEADER TITLE & ACTION BUTTON ======= -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1" style="font-size: 26px; font-family: 'Outfit', sans-serif;">Documentos Vigentes — Listado Maestro</h2>
            <p class="text-muted small mb-0" style="font-size: 13.5px;">Consulte o descargue los documentos oficiales y procedimientos vigentes del Centro Agroindustrial.</p>
        </div>

        <div>
            @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'crear_solicitud')))
                <a href="{{ route('sgc.lider_area.solicitudes.index', ['abrir_modal' => 1]) }}" class="btn text-white rounded-3 px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2 shadow-sm" style="background-color: #39A900; border: none; font-size: 13.5px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-plus-circle" viewBox="0 0 16 16">
                        <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
                        <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/>
                    </svg>
                    <span>+ Radicar Solicitud</span>
                </a>
            @endif
        </div>
    </div>

    <!-- ======= FLASH ALERTS ======= -->
    @include('sgc::partials.flash-alerts')

    <!-- ======= TOP CARDS: DOCUMENTOS FRECUENTES ======= -->
    <div class="mb-4">
        <div class="text-uppercase text-secondary fw-bold mb-3 d-flex align-items-center gap-2" style="font-size: 11.5px; letter-spacing: 0.6px;">
            <i class="fas fa-fire text-warning"></i>
            <span>Documentos Frecuentes</span>
        </div>
        <div class="row g-3">
            @forelse($frecuentes as $frecItem)
                @if($frecItem)
                    @php
                        $versionActual = $frecItem->versionActual->numero_version ?? '1.0';
                    @endphp
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card border rounded-4 bg-white shadow-sm p-3 h-100 transition-hover" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3 overflow-hidden">
                                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #eaf8ea; color: #16a34a;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-text-left" viewBox="0 0 16 16">
                                            <path fill-rule="evenodd" d="M2 12.5a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5m0-3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5m0-3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5m0-3a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5"/>
                                        </svg>
                                    </div>
                                    <div class="overflow-hidden">
                                        <span class="fw-bold d-block text-success" style="font-size: 11.5px; color: #16a34a !important;">
                                            {{ $frecItem->codigo }} • V.{{ $versionActual }}
                                        </span>
                                        <span class="fw-bold text-dark d-block text-truncate" style="font-size: 13.5px; max-width: 220px;" title="{{ $frecItem->nombre }}">
                                            {{ $frecItem->nombre }}
                                        </span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center flex-shrink-0">
                                    <!-- Botón Descarga Protegida Únicamente (Imagen 5) -->
                                    <a href="{{ route('sgc.documentos.download', $frecItem->id) }}" target="_blank" class="btn btn-sm btn-light text-secondary rounded-3 border-0 p-2 d-flex align-items-center justify-content-center shadow-xs" title="Descargar documento oficial" style="background-color: #f8fafc; width: 36px; height: 36px;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-download text-secondary" viewBox="0 0 16 16">
                                            <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/>
                                            <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @empty
                <div class="col-12">
                    <div class="p-3 bg-white rounded-4 border text-center text-muted small shadow-xs">
                        No hay documentos frecuentes registrados aún. Al consultar o descargar documentos aparecerán aquí.
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <!-- ======= SEARCH AND FILTERS BAR ======= -->
    <div class="card border rounded-4 bg-white shadow-sm p-3 mb-4" style="border-color: #e2e8f0 !important;">
        <form method="GET" action="{{ route('sgc.documentosVigentes.index') }}">
            <!-- Search row -->
            <div class="row g-2 mb-3">
                <div class="col-12 col-md-10 col-lg-10">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted ps-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" class="bi bi-search" viewBox="0 0 16 16">
                                <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/>
                            </svg>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control bg-light border-start-0 ps-0" placeholder="Buscar por código, nombre o palabra clave...">
                    </div>
                </div>
                <div class="col-12 col-md-2 col-lg-2">
                    <button type="submit" class="btn text-white w-100 fw-semibold rounded-3" style="background-color: #39A900; border: none; height: 38px;">
                        Buscar
                    </button>
                </div>
            </div>

            <!-- Filters dropdown row -->
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-4 col-lg-4">
                    <select name="proceso_id" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="all" {{ request('proceso_id') == 'all' || !request('proceso_id') ? 'selected' : '' }}>Proceso: Todos</option>
                        @foreach($procesos as $procItem)
                            <option value="{{ $procItem->id }}" {{ request('proceso_id') == $procItem->id ? 'selected' : '' }}>
                                {{ $procItem->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-4">
                    <select name="area_id" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="all" {{ request('area_id') == 'all' || !request('area_id') ? 'selected' : '' }}>Área: Todas</option>
                        @foreach($areas as $areaItem)
                            <option value="{{ $areaItem->id }}" {{ request('area_id') == $areaItem->id ? 'selected' : '' }}>
                                {{ $areaItem->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-4">
                    <select name="tipo_doc_id" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="all" {{ request('tipo_doc_id') == 'all' || !request('tipo_doc_id') ? 'selected' : '' }}>Tipo Documental: Todos</option>
                        @foreach($tiposDoc as $tipoItem)
                            <option value="{{ $tipoItem->id }}" {{ request('tipo_doc_id') == $tipoItem->id ? 'selected' : '' }}>
                                {{ $tipoItem->nombre }} ({{ $tipoItem->codigo }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(request()->hasAny(['search', 'proceso_id', 'area_id', 'tipo_doc_id']))
                    <div class="col-12 text-end pt-1">
                        <a href="{{ route('sgc.documentosVigentes.index') }}" class="text-danger small text-decoration-none fw-bold">
                            <i class="fas fa-filter-circle-xmark me-1"></i>Limpiar filtros de búsqueda
                        </a>
                    </div>
                @endif
            </div>
        </form>
    </div>

    <!-- ======= MAIN DATA TABLE CARD ======= -->
    <div class="card border rounded-4 bg-white shadow-sm overflow-hidden mb-4" style="border-color: #e2e8f0 !important;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead class="table-light">
                    <tr class="text-muted text-uppercase" style="font-size: 12px; letter-spacing: 0.4px;">
                        <th class="border-0 ps-4 py-3">Código</th>
                        <th class="border-0 py-3">Nombre del Documento</th>
                        <th class="border-0 py-3">Proceso / Área</th>
                        <th class="border-0 py-3">Tipo</th>
                        <th class="border-0 py-3 text-center fw-bold text-dark text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">VERSIÓN</th>
                        <th class="border-0 py-3">Fecha Vigencia</th>
                        <th class="border-0 py-3 text-center fw-bold text-dark text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">ESTADO</th>
                        <th class="border-0 pe-4 py-3 text-center fw-bold text-dark text-uppercase" style="width: 140px; font-size: 12px; letter-spacing: 0.5px;">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documentos as $docItem)
                        @php
                            $verNum = $docItem->versionActual->numero_version ?? '1.0';
                            $fechaPub = $docItem->fecha_publicacion ? \Carbon\Carbon::parse($docItem->fecha_publicacion)->translatedFormat('d-M-Y') : (\Carbon\Carbon::parse($docItem->creado_en)->translatedFormat('d-M-Y'));
                        @endphp
                        <tr>
                            <!-- Código (Badge verde institucional) -->
                            <td class="ps-4 py-3">
                                <span class="badge px-2 py-0.5 fw-bold font-monospace" style="background-color: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-size: 11.5px;">
                                    {{ $docItem->codigo }}
                                </span>
                            </td>

                            <!-- Nombre y Detalle -->
                            <td class="py-3">
                                <span class="fw-bold text-dark d-block" style="font-size: 13.5px;">{{ $docItem->nombre }}</span>
                                @if($docItem->descripcion)
                                    <small class="text-muted d-block text-truncate" style="max-width: 280px; font-size: 11.5px;" title="{{ $docItem->descripcion }}">
                                        {{ $docItem->descripcion }}
                                    </small>
                                @endif
                            </td>

                            <!-- Proceso / Área -->
                            <td class="py-3">
                                <span class="text-dark fw-medium d-block">{{ $docItem->proceso->nombre ?? 'N/A' }}</span>
                                @if($docItem->area)
                                    <small class="text-muted" style="font-size: 11.5px;">{{ $docItem->area->nombre }}</small>
                                @endif
                            </td>

                            <!-- Tipo Documental -->
                            <td class="py-3 text-muted">
                                <span class="badge bg-light text-secondary border px-2 py-1" style="font-size: 11.5px;">
                                    {{ $docItem->tipoDoc->codigo ?? 'DOC' }}
                                </span>
                            </td>

                            <!-- Versión (Imagen 1) -->
                            <td class="py-3 text-center">
                                <span class="badge px-2.5 py-1 fw-bold rounded-pill" style="background-color: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-size: 12px;">
                                    V.{{ $verNum }}
                                </span>
                            </td>

                            <!-- Fecha Vigencia -->
                            <td class="py-3 text-muted" style="font-size: 13px;">
                                {{ $fechaPub }}
                            </td>

                            <!-- Estado: Siempre Vigente (Imagen 2) -->
                            <td class="py-3 text-center">
                                <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="background-color: #d1fae5; color: #047857; border: 1px solid #a7f3d0; font-size: 12px;">
                                    <i class="fas fa-circle-check me-1" style="color: #10b981;"></i> Vigente
                                </span>
                            </td>

                            <!-- Acciones (Solo iconos sin texto, idéntico a GestionDocumentos.blade.php) -->
                            <td class="pe-4 py-3 text-center">
                                <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                    <!-- Historial de Cambios y Versiones -->
                                    <button type="button" class="btn btn-sm btn-outline-success rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Historial de Cambios y Versiones" onclick="openDetailModal({{ $docItem->id }}, 'tab-versiones')">
                                        <i class="fas fa-timeline" style="font-size: 13px;"></i>
                                    </button>

                                    <!-- Ver Detalle / Historial / Trazabilidad (Ojo SVG) -->
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Ver Detalle y Trazabilidad" onclick="openDetailModal({{ $docItem->id }}, 'tab-meta')">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" class="bi bi-eye" viewBox="0 0 16 16">
                                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                                        </svg>
                                    </button>

                                    <!-- Descargar Archivo (Descarga SVG) -->
                                    <a href="{{ route('sgc.documentos.download', $docItem->id) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Descargar o visualizar Documento">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" class="bi bi-download" viewBox="0 0 16 16">
                                            <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/>
                                            <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="text-muted">
                                    <div class="mb-2">
                                        <i class="fas fa-folder-open text-secondary opacity-50" style="font-size: 38px;"></i>
                                    </div>
                                    <h6 class="fw-bold text-dark mb-1">No se encontraron documentos vigentes</h6>
                                    <p class="small text-muted mb-0">No hay documentos que coincidan con los criterios de búsqueda seleccionados.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginador Estandarizado (igual a Solicitudes del líder) -->
        <div class="card-footer bg-white border-top px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small">
                Mostrando {{ $documentos->firstItem() ?? 0 }} - {{ $documentos->lastItem() ?? 0 }} de {{ $documentos->total() }} registros
            </div>
            <div>
                {{ $documentos->links('sgc::layouts.partials.pagination') }}
            </div>
        </div>
    </div>

</div>

<!-- ======= MODAL: DETALLE Y CONTROL DE VERSIONES ======= -->
<div class="modal fade" id="modalDetailDoc" tabindex="-1" aria-labelledby="modalDetailDocLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between" style="border-color: #eef2f6 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 p-2 bg-white border text-secondary shadow-xs d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; border-color: #e2e8f0 !important; background-color: #f8fafc !important;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-file-earmark-text text-dark" viewBox="0 0 16 16">
                            <path d="M5.5 7a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1zM5 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5"/>
                            <path d="M9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V4.5zm0 1v2A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1z"/>
                        </svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0 fs-6 font-heading" id="detail_header_title">Detalle del Documento</h5>
                        <p class="text-muted small mb-0" id="detail_header_subtitle" style="font-size: 12.5px;">Metadatos e historial de versiones</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <!-- Modal Subheader Tabs -->
            <div class="bg-white border-bottom px-4 pt-1" style="border-color: #eef2f6 !important;">
                <ul class="nav nav-tabs border-0" id="detailDocTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold text-dark border-0 border-bottom border-success border-3 pb-2.5 px-3" id="tab-meta-tab" data-bs-toggle="tab" data-bs-target="#tab-meta" type="button" role="tab" style="font-size: 14px;">Metadatos</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold text-muted border-0 pb-2.5 px-3" id="tab-versiones-tab" data-bs-toggle="tab" data-bs-target="#tab-versiones" type="button" role="tab" style="font-size: 14px;">Historial de Versiones</button>
                    </li>
                </ul>
            </div>

            <div class="modal-body px-4 py-4" style="background-color: #ffffff; min-height: 380px;">
                <div class="tab-content" id="detailDocTabsContent">
                    <!-- Tab 1: Metadatos -->
                    <div class="tab-pane fade show active" id="tab-meta" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Código</small>
                                    <span class="fw-bold fs-6 font-monospace" id="detail_codigo" style="color: #39A900;">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Estado</small>
                                    <span class="fw-bold fs-6 text-success" id="detail_estado">VIGENTE</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Nombre del Documento</small>
                                    <span class="fw-bold text-dark fs-6" id="detail_nombre">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Proceso</small>
                                    <span class="fw-semibold text-dark" id="detail_proceso">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Área</small>
                                    <span class="fw-semibold text-dark" id="detail_area">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Tipo Documental</small>
                                    <span class="fw-semibold text-dark" id="detail_tipo">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Funcionario Responsable</small>
                                    <span class="fw-semibold text-dark" id="detail_responsable">-</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Descripción / Objeto</small>
                                    <p class="mb-0 text-dark small" id="detail_descripcion">-</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Historial de Versiones -->
                    <div class="tab-pane fade" id="tab-versiones" role="tabpanel">
                        <!-- Mini-Resumen Superior -->
                        <div class="card border rounded-4 bg-white p-3 mb-3 shadow-xs" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2.5 mb-2.5 border-bottom" style="border-color: #f1f5f9 !important;">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge px-2.5 py-1.5 fw-bold" style="background-color: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-size: 12.5px; border-radius: 6px;" id="detail_timeline_badge_codigo">
                                        -
                                    </span>
                                    <h6 class="fw-bold text-dark mb-0 font-heading" style="font-size: 16px;" id="detail_timeline_doc_nombre">
                                        -
                                    </h6>
                                </div>
                                <div>
                                    <span class="badge px-3 py-1.5 fw-bold" style="background-color: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-size: 12.5px; border-radius: 20px;" id="detail_timeline_vigente_badge">
                                        Vigente
                                    </span>
                                </div>
                            </div>

                            <div class="row g-2 text-start">
                                <div class="col-6 col-sm-3">
                                    <small class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">PROCESO</small>
                                    <strong class="text-dark d-block text-truncate" style="font-size: 13px;" id="detail_timeline_proceso">-</strong>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <small class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">TIPO DE DOCUMENTO</small>
                                    <strong class="text-dark d-block text-truncate" style="font-size: 13px;" id="detail_timeline_tipo">-</strong>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <small class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">RESPONSABLE</small>
                                    <strong class="text-dark d-block text-truncate" style="font-size: 13px;" id="detail_timeline_responsable">-</strong>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <small class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">FECHA PUBLICACIÓN</small>
                                    <strong class="text-dark d-block text-truncate" style="font-size: 13px;" id="detail_timeline_fecha">-</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Timeline Vertical de Versiones -->
                        <div class="card border rounded-4 bg-white p-3.5 shadow-xs" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-secondary-subtle text-secondary px-2.5 py-1 fw-bold" id="detailTimelineCountBadge">0 Versiones</span>
                                <div class="d-flex align-items-center gap-2">
                                    <label class="small text-muted fw-semibold mb-0">Filtrar:</label>
                                    <select id="detailVersionTypeFilter" class="form-select form-select-sm" style="width: auto; font-size: 12px;" onchange="filterAdminModalTimeline()">
                                        <option value="all">Todas</option>
                                        <option value="inicial">Creación inicial</option>
                                        <option value="contenido">Actualización</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="timeline-v-container" id="detail_versiones_timeline">
                                <!-- Se renderiza dinámicamente vía JavaScript -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-between align-items-center">
                <span class="small text-muted" id="modalFooterInfo">Documento oficial aprobado para consulta institucional.</span>
                <button type="button" class="btn btn-secondary px-4 rounded-3" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .transition-hover {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .transition-hover:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06) !important;
    }

    .timeline-v-container {
        position: relative;
        padding-top: 6px;
    }

    .timeline-v-container::before {
        content: '';
        position: absolute;
        top: 10px;
        bottom: 10px;
        left: 17px;
        width: 2px;
        background-color: #e2e8f0;
        z-index: 1;
    }

    .timeline-v-item {
        position: relative;
        padding-left: 36px;
        padding-bottom: 24px;
    }

    .timeline-v-item-last {
        padding-bottom: 6px;
    }

    .timeline-v-dot {
        position: absolute;
        width: 14px;
        height: 14px;
        left: 11px;
        top: 4px;
        border-radius: 50%;
        background-color: #22c55e;
        border: 3px solid #ffffff;
        box-shadow: 0 0 0 1.5px #86efac;
        z-index: 2;
    }

    .timeline-v-dot-obsolete {
        background-color: #94a3b8 !important;
        box-shadow: 0 0 0 1.5px #cbd5e1 !important;
    }

    .btn-timeline-download {
        background-color: #ffffff;
        color: #15803d;
        border: 1.2px solid #bbf7d0;
        font-weight: 600;
        font-size: 12px;
        padding: 5px 12px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .btn-timeline-download:hover {
        background-color: #f0fdf4;
        color: #166534;
        border-color: #86efac;
    }
</style>
@endpush

@push('scripts')
<script>
    let currentDocVersions = [];
    let currentDocObj = null;

    function openDetailModal(docId, initialTab = 'tab-meta') {
        // Seleccionar y activar el tab correspondiente
        const tabBtn = document.getElementById(initialTab === 'tab-versiones' ? 'tab-versiones-tab' : 'tab-meta-tab');
        if (tabBtn) {
            const tab = new bootstrap.Tab(tabBtn);
            tab.show();
        }

        const filterSelect = document.getElementById('detailVersionTypeFilter');
        if (filterSelect) filterSelect.value = 'all';

        fetch('/sgc/documentos/' + docId, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const doc = data.documento;
                currentDocObj = doc;
                currentDocVersions = doc.versiones || [];

                document.getElementById('detail_header_title').innerText = doc.codigo + ' — ' + doc.nombre;
                document.getElementById('detail_header_subtitle').innerText = 'Metadatos e historial de versiones';

                // Tab 1: Metadatos
                document.getElementById('detail_codigo').innerText = doc.codigo;
                document.getElementById('detail_nombre').innerText = doc.nombre;
                document.getElementById('detail_estado').innerText = (doc.estado || 'Vigente').toUpperCase();
                document.getElementById('detail_proceso').innerText = doc.proceso ? doc.proceso.nombre : 'N/A';
                document.getElementById('detail_area').innerText = doc.area ? doc.area.nombre : 'N/A';
                document.getElementById('detail_tipo').innerText = doc.tipo_doc ? doc.tipo_doc.nombre : 'N/A';
                document.getElementById('detail_responsable').innerText = doc.responsable ? doc.responsable.nombre_completo : 'N/A';
                document.getElementById('detail_descripcion').innerText = doc.descripcion || 'Sin descripción adicional.';

                // Tab 2: Resumen
                document.getElementById('detail_timeline_badge_codigo').innerText = doc.codigo;
                document.getElementById('detail_timeline_doc_nombre').innerText = doc.nombre;
                const verActual = doc.version_actual ? doc.version_actual.numero_version : (currentDocVersions.length > 0 ? currentDocVersions[0].numero_version : '1.0');
                document.getElementById('detail_timeline_vigente_badge').innerText = 'Vigente (V' + verActual + ')';
                document.getElementById('detail_timeline_proceso').innerText = doc.proceso ? doc.proceso.nombre : 'N/A';
                document.getElementById('detail_timeline_tipo').innerText = doc.tipo_doc ? doc.tipo_doc.nombre : 'N/A';
                document.getElementById('detail_timeline_responsable').innerText = doc.responsable ? doc.responsable.nombre_completo : 'N/A';
                document.getElementById('detail_timeline_fecha').innerText = doc.fecha_publicacion ? doc.fecha_publicacion.substring(0, 10) : (doc.creado_en ? doc.creado_en.substring(0, 10) : '-');

                // Contador
                const countBadge = document.getElementById('detailTimelineCountBadge');
                if (countBadge) {
                    countBadge.innerText = currentDocVersions.length + (currentDocVersions.length === 1 ? ' Versión' : ' Versiones');
                }

                // Render Timeline
                renderTimelineList(currentDocVersions, 'all', doc);

                var modal = new bootstrap.Modal(document.getElementById('modalDetailDoc'));
                modal.show();
            }
        })
        .catch(err => {
            console.error('Error cargando detalle del documento:', err);
        });
    }

    function renderTimelineList(versions, filterType, doc) {
        const container = document.getElementById('detail_versiones_timeline');
        if (!container) return;

        const filtered = versions.filter(v => {
            if (filterType === 'all') return true;
            const tb = (v.tipo_cambio || v.descripcion_cambio || '').toLowerCase();
            if (filterType === 'inicial') return tb.includes('inicial') || tb.includes('creación') || tb.includes('creacion') || v.numero_version == '1.0' || v.numero_version == '1';
            if (filterType === 'contenido') return tb.includes('contenido') || tb.includes('actualización') || tb.includes('actualizacion');
            return true;
        });

        if (filtered.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-filter-circle-xmark fs-3 text-secondary opacity-50 mb-2 d-block"></i>
                    <span class="small">No se encontraron versiones para el filtro seleccionado.</span>
                </div>
            `;
            return;
        }

        let html = '';
        filtered.forEach((v, idx) => {
            const isLast = idx === filtered.length - 1;
            const formato = (v.archivo_formato || 'PDF').toUpperCase();
            const autorNom = v.creador ? (v.creador.nombre_completo || v.creador.nombre_usuario) : 'Responsable de Calidad';
            const fechaStr = v.fecha_publicacion ? v.fecha_publicacion.substring(0, 10) : (v.creado_en ? v.creado_en.substring(0, 10) : '-');
            const isVigente = (v.estado === 'vigente');
            const dotClass = isVigente ? '' : 'timeline-v-dot-obsolete';
            const statusBadge = isVigente 
                ? '<span class="badge px-2 py-0.5 fw-semibold" style="background-color: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-size: 11px; border-radius: 6px;">Vigente</span>'
                : '<span class="badge px-2 py-0.5 fw-semibold bg-light text-muted border" style="font-size: 11px; border-radius: 6px;">Obsoleta</span>';

            html += `
                <div class="timeline-v-item ${isLast ? 'timeline-v-item-last' : ''}">
                    <div class="timeline-v-dot ${dotClass}"></div>
                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <strong class="text-dark fw-bold font-heading" style="font-size: 14.5px;">
                                Versión ${v.numero_version}
                            </strong>
                            ${statusBadge}
                        </div>
                        <span class="text-muted" style="font-size: 12px;">
                            ${fechaStr}
                        </span>
                    </div>
                    <div class="text-secondary fw-semibold mb-1" style="font-size: 12.5px;">
                        Por: ${autorNom}
                    </div>
                    <p class="mb-2 text-muted" style="font-size: 13px; line-height: 1.5;">
                        ${v.descripcion_cambio || 'Registro de versión documental.'}
                    </p>
                    <div>
                        ${isVigente ? `
                            <a href="/sgc/public/versiones/${v.id}/download" class="btn-timeline-download" title="Descargar archivo">
                                <i class="fas fa-file-arrow-down text-success"></i>
                                <span>Descargar adjunto (${formato})</span>
                            </a>
                        ` : `
                            <span class="text-muted small fst-italic">
                                <i class="fas fa-archive me-1"></i> Versión archivada (HU-06.3: consulta informativa)
                            </span>
                        `}
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
    }

    function filterAdminModalTimeline() {
        const filterVal = document.getElementById('detailVersionTypeFilter').value;
        renderTimelineList(currentDocVersions, filterVal, currentDocObj);
    }
</script>
@endpush
@endsection
