<div class="tab-content" data-historial data-titulo="{{ $documento->codigo }} — {{ $documento->nombre }}">
    <!-- Tab 1: Metadatos -->
    <div class="tab-pane fade" id="tab-meta" role="tabpanel">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3 ds-bg-muted border ds-border-soft">
                    <small class="text-muted d-block fw-semibold mb-1 ds-fs-xs">Código</small>
                    <span class="fw-bold fs-6 font-monospace ds-text-green">{{ $documento->codigo }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 ds-bg-muted border ds-border-soft">
                    <small class="text-muted d-block fw-semibold mb-1 ds-fs-xs">Estado</small>
                    <span class="fw-bold fs-6 text-dark">{{ mb_strtoupper($documento->estado_label) }}</span>
                </div>
            </div>
            <div class="col-12">
                <div class="p-3 rounded-3 ds-bg-muted border ds-border-soft">
                    <small class="text-muted d-block fw-semibold mb-1 ds-fs-xs">Nombre del Documento</small>
                    <span class="fw-bold text-dark fs-6">{{ $documento->nombre }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 ds-bg-muted border ds-border-soft">
                    <small class="text-muted d-block fw-semibold mb-1 ds-fs-xs">Proceso</small>
                    <span class="fw-semibold text-dark">{{ $documento->proceso?->nombre ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 ds-bg-muted border ds-border-soft">
                    <small class="text-muted d-block fw-semibold mb-1 ds-fs-xs">Área</small>
                    <span class="fw-semibold text-dark">{{ $documento->area?->nombre ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 ds-bg-muted border ds-border-soft">
                    <small class="text-muted d-block fw-semibold mb-1 ds-fs-xs">Tipo Documental</small>
                    <span class="fw-semibold text-dark">{{ $documento->tipoDoc?->nombre ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 ds-bg-muted border ds-border-soft">
                    <small class="text-muted d-block fw-semibold mb-1 ds-fs-xs">Funcionario Responsable</small>
                    <span class="fw-semibold text-dark">{{ $documento->responsable?->nombre_completo ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="col-12">
                <div class="p-3 rounded-3 ds-bg-muted border ds-border-soft">
                    <small class="text-muted d-block fw-semibold mb-1 ds-fs-xs">Descripción / Objeto</small>
                    <p class="mb-0 text-dark small">{{ $documento->descripcion ?: 'Sin descripción adicional.' }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 2: Historial de Versiones (Línea de tiempo) -->
    <div class="tab-pane fade" id="tab-versiones" role="tabpanel">
        <!-- Card Mini-Resumen Superior -->
        <div class="card border rounded-4 bg-white p-3.5 mb-3 shadow-xs ds-border-line">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2.5 mb-2.5 border-bottom ds-border-soft">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge px-2.5 py-1.5 fw-bold ds-bg-green-soft ds-text-green ds-fs-sm" style="border: 1px solid #B7D3BF; border-radius: 6px;">{{ $documento->codigo }}</span>
                    <h6 class="fw-bold text-dark mb-0 font-heading ds-fs-md">{{ $documento->nombre }}</h6>
                </div>
                <div>
                    <span class="badge px-3 py-1.5 fw-bold ds-bg-green-soft ds-text-green ds-fs-sm" style="border: 1px solid #B7D3BF; border-radius: 20px;">{{ $documento->estado_label }} (V{{ ($documento->versionVigente ?? $documento->versionActual)?->numero_version ?? '1.0' }})</span>
                </div>
            </div>

            <div class="row g-2 text-start">
                <div class="col-6 col-sm-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1 ds-fs-2xs ds-track">PROCESO</small>
                    <strong class="text-dark d-block text-truncate ds-fs-base">{{ $documento->proceso?->nombre ?? 'N/A' }}</strong>
                </div>
                <div class="col-6 col-sm-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1 ds-fs-2xs ds-track">TIPO DE DOCUMENTO</small>
                    <strong class="text-dark d-block text-truncate ds-fs-base">{{ $documento->tipoDoc?->nombre ?? 'N/A' }}</strong>
                </div>
                <div class="col-6 col-sm-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1 ds-fs-2xs ds-track">RESPONSABLE DE REVISIÓN</small>
                    <strong class="text-dark d-block text-truncate ds-fs-base">{{ $documento->responsable?->nombre_completo ?? 'N/A' }}</strong>
                </div>
                <div class="col-6 col-sm-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1 ds-fs-2xs ds-track">FECHA ENTRADA VIGENCIA</small>
                    <strong class="text-dark d-block text-truncate ds-fs-base">{{ ($documento->fecha_publicacion ?? $documento->creado_en)?->format('Y-m-d') ?? '-' }}</strong>
                </div>
            </div>
        </div>

        <!-- Card Timeline Vertical -->
        <div class="card border rounded-4 bg-white p-3.5 shadow-xs ds-border-line">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom ds-border-soft">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-bold text-dark ds-fs-base">Filtrar historial:</span>
                    <select id="detailVersionTypeFilter" class="form-select form-select-sm bg-white border rounded-3 px-2.5 py-1.5 fw-semibold text-dark shadow-xs ds-fs-sm" style="width: auto; min-width: 180px;" onchange="sgcFiltrarHistorial(this)">
                        <option value="all">Tipo de Cambio: Todos</option>
                        <option value="inicial">Creación inicial</option>
                        <option value="contenido">Actualización de contenido</option>
                        <option value="estado">Cambio de estado</option>
                        <option value="correccion">Corrección</option>
                    </select>
                    <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1.5 border rounded-3 bg-white text-muted shadow-xs ds-fs-sm">
                        <i class="far fa-calendar-alt text-secondary"></i>
                        <span>Historial completo</span>
                    </div>
                </div>
                <span class="badge bg-light text-muted border rounded-pill px-2.5 py-1 ds-fs-xs">{{ $documento->versiones->count() }} {{ $documento->versiones->count() === 1 ? 'Versión' : 'Versiones' }}</span>
            </div>

            <div class="timeline-v-container position-relative px-2 py-1">
                @include('sgc::documentos.partials.historial-admin')
            </div>
        </div>
    </div>
</div>
