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
                <a href="{{ route('sgc.lider_area.solicitudes.index', ['abrir_modal' => 1]) }}" class="btn text-white rounded-3 px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2 shadow-sm" style="background-color: #2E6F40; border: none; font-size: 13.5px;">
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
                                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #EAF2EC; color: #2E6F40;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-text-left" viewBox="0 0 16 16">
                                            <path fill-rule="evenodd" d="M2 12.5a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5m0-3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5m0-3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5m0-3a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5"/>
                                        </svg>
                                    </div>
                                    <div class="overflow-hidden">
                                        <span class="fw-bold d-block text-success" style="font-size: 11.5px; color: #2E6F40 !important;">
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
                    <button type="submit" class="btn btn-sgc-primary w-100 fw-semibold rounded-3" style="height: 38px;">
                        <i class="fas fa-search me-1"></i> Buscar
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
                                <span class="sgc-code-badge">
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
                                <span class="sgc-version-badge">
                                    V.{{ $verNum }}
                                </span>
                            </td>

                            <!-- Fecha Vigencia -->
                            <td class="py-3 text-muted" style="font-size: 13px;">
                                {{ $fechaPub }}
                            </td>

                            <!-- Estado: Siempre Vigente (Imagen 2) -->
                            <td class="py-3 text-center">
                                <span class="badge badge-sgc-vigente rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 12px;">
                                    <i class="fas fa-circle-check me-1"></i> Vigente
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
                <div id="detailDocContenido"></div>
            </div>

            <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-between align-items-center">
                <span class="small text-muted" id="modalFooterInfo">Documento oficial aprobado para consulta institucional.</span>
                <button type="button" class="btn btn-secondary px-4 rounded-3" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    async function openDetailModal(docId, initialTab = 'tab-meta') {
        const url = `{{ route('sgc.documentos.show', ['id' => '__ID__', 'vista' => 'lider']) }}`.replace('__ID__', docId);

        try {
            const detalle = await sgcCargarDetalle(
                url,
                document.getElementById('detailDocContenido'),
                document.getElementById(`${initialTab}-tab`)
            );
            if (!detalle) return;

            document.getElementById('detail_header_title').textContent = detalle.dataset.titulo;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailDoc')).show();
        } catch (err) {
            console.error('Error cargando detalle del documento:', err);
            Swal.fire({
                icon: 'error',
                title: 'No se pudo cargar el documento',
                text: 'Actualice la página e intente nuevamente.',
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#2E6F40'
            });
        }
    }
</script>
@endpush
@endsection
