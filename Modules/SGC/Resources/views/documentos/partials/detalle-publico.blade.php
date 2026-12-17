<div class="tab-content" data-historial data-titulo="{{ $documento['codigo'] }} — {{ $documento['nombre'] }}" data-descarga="{{ $documento['download_url'] }}" data-archivo="{{ $documento['std_filename'] }}">

    <!-- TAB 1: METADATOS (Diseño con tarjetas suaves) -->
    <div class="tab-pane fade" id="tab-meta-pane" role="tabpanel">
        <div class="row g-3">
            <!-- Código -->
            <div class="col-md-6">
                <div class="modal-info-card">
                    <small class="modal-meta-label">Código</small>
                    <span class="modal-meta-code-val">{{ $documento['codigo'] }}</span>
                </div>
            </div>
            <!-- Estado -->
            <div class="col-md-6">
                <div class="modal-info-card">
                    <small class="modal-meta-label">Estado</small>
                    <span class="fw-bold fs-6 text-dark">@include('sgc::documentos.partials.estado-vigente')</span>
                </div>
            </div>
            <!-- Nombre del Documento -->
            <div class="col-12">
                <div class="modal-info-card">
                    <small class="modal-meta-label">Nombre del Documento</small>
                    <span class="modal-meta-title-val">{{ $documento['nombre'] }}</span>
                </div>
            </div>
            <!-- Proceso -->
            <div class="col-md-6">
                <div class="modal-info-card">
                    <small class="modal-meta-label">Proceso</small>
                    <span class="modal-meta-text-val">{{ $documento['proceso'] }}</span>
                </div>
            </div>
            <!-- Área -->
            <div class="col-md-6">
                <div class="modal-info-card">
                    <small class="modal-meta-label">Área</small>
                    <span class="modal-meta-text-val">{{ $documento['area'] }}</span>
                </div>
            </div>
            <!-- Tipo Documental -->
            <div class="col-md-6">
                <div class="modal-info-card">
                    <small class="modal-meta-label">Tipo Documental</small>
                    <span class="modal-meta-text-val">{{ $documento['tipo_doc'] }}</span>
                </div>
            </div>
            <!-- Funcionario Responsable -->
            <div class="col-md-6">
                <div class="modal-info-card">
                    <small class="modal-meta-label">Funcionario Responsable</small>
                    <span class="modal-meta-text-val">{{ $documento['responsable'] }}</span>
                </div>
            </div>
            <!-- Descripción / Objeto -->
            <div class="col-12">
                <div class="modal-info-card">
                    <small class="modal-meta-label">Descripción / Objeto</small>
                    <p class="modal-meta-desc-val">{{ $documento['descripcion'] }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: HISTORIAL DE VERSIONES (Línea de tiempo institucional) -->
    <div class="tab-pane fade" id="tab-versiones-pane" role="tabpanel">

        <!-- CARD SUPERIOR: Mini-resumen de metadatos del documento -->
        <div class="card modal-timeline-topcard">
            <!-- Fila superior: Código, Título y Badge de Vigencia -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2.5 mb-2.5 border-bottom">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="modal-timeline-badge-code">{{ $documento['codigo'] }}</span>
                    <h6 class="modal-meta-title-val mb-0">{{ $documento['nombre'] }}</h6>
                </div>
                <div>
                    <span class="badge-status-vigente">
                        @include('sgc::documentos.partials.estado-vigente')
                        <span class="badge-version-pill">{{ $documento['version_publica'] }}</span>
                    </span>
                </div>
            </div>

            <!-- Fila de 4 columnas institucionales -->
            <div class="row g-2 text-start">
                <div class="col-6 col-sm-3">
                    <small class="modal-timeline-col-label">PROCESO</small>
                    <strong class="modal-timeline-col-val text-truncate">{{ $documento['proceso'] }}</strong>
                </div>
                <div class="col-6 col-sm-3">
                    <small class="modal-timeline-col-label">TIPO DE DOCUMENTO</small>
                    <strong class="modal-timeline-col-val text-truncate">{{ $documento['tipo_doc'] }}</strong>
                </div>
                <div class="col-6 col-sm-3">
                    <small class="modal-timeline-col-label">RESPONSABLE DE REVISIÓN</small>
                    <strong class="modal-timeline-col-val text-truncate">{{ $documento['responsable'] }}</strong>
                </div>
                <div class="col-6 col-sm-3">
                    <small class="modal-timeline-col-label">FECHA ENTRADA VIGENCIA</small>
                    <strong class="modal-timeline-col-val text-truncate">{{ $documento['fecha_vigencia'] }}</strong>
                </div>
            </div>
        </div>

        <!-- CARD PRINCIPAL: FILTRO Y LÍNEA DE TIEMPO VERTICAL -->
        <div class="card modal-timeline-maincard">
            <!-- Barra de Filtros -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-bold text-dark small">Filtrar historial:</span>
                    <select id="modalVersionTypeFilter" class="form-select form-select-sm modal-filter-select" onchange="sgcFiltrarHistorial(this)">
                        <option value="all">Tipo de Cambio: Todos</option>
                        <option value="inicial">Creación inicial</option>
                        <option value="contenido">Actualización de contenido</option>
                        <option value="estado">Cambio de estado</option>
                        <option value="correccion">Corrección</option>
                    </select>
                    <div class="modal-filter-badge">
                        <i class="far fa-calendar-alt text-secondary"></i>
                        <span id="modalTimelineDateRange">Historial completo</span>
                    </div>
                </div>
                <span class="badge bg-light text-muted border rounded-pill px-2.5 py-1" class="fs-8">{{ count($documento['versiones']) }} {{ count($documento['versiones']) === 1 ? 'Versión' : 'Versiones' }}</span>
            </div>

            <!-- Contenedor del Timeline Vertical -->
            <div class="timeline-v-container position-relative px-2 py-1">
                @include('sgc::documentos.partials.historial-publico')
            </div>
        </div>

    </div>

</div>
