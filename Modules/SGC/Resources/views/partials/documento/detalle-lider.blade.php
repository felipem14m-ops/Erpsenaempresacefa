<div class="tab-content" data-historial data-titulo="{{ $documento->codigo }} — {{ $documento->nombre }}">
    <!-- Tab 1: Metadatos -->
    <div class="tab-pane fade" id="tab-meta" role="tabpanel">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Código</small>
                    <span class="fw-bold fs-6 font-monospace" style="color: #2E6F40;">{{ $documento->codigo }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Estado</small>
                    <span class="fw-bold fs-6 text-success">{{ mb_strtoupper($documento->estado_label) }}</span>
                </div>
            </div>
            <div class="col-12">
                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Nombre del Documento</small>
                    <span class="fw-bold text-dark fs-6">{{ $documento->nombre }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Proceso</small>
                    <span class="fw-semibold text-dark">{{ $documento->proceso?->nombre ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Área</small>
                    <span class="fw-semibold text-dark">{{ $documento->area?->nombre ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Tipo Documental</small>
                    <span class="fw-semibold text-dark">{{ $documento->tipoDoc?->nombre ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Funcionario Responsable</small>
                    <span class="fw-semibold text-dark">{{ $documento->responsable?->nombre_completo ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="col-12">
                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">Descripción / Objeto</small>
                    <p class="mb-0 text-dark small">{{ $documento->descripcion ?: 'Sin descripción adicional.' }}</p>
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
                    <span class="badge px-2.5 py-1.5 fw-bold" style="background-color: #EAF2EC; color: #2E6F40; border: 1px solid #B7D3BF; font-size: 12.5px; border-radius: 6px;">{{ $documento->codigo }}</span>
                    <h6 class="fw-bold text-dark mb-0 font-heading" style="font-size: 16px;">{{ $documento->nombre }}</h6>
                </div>
                <div>
                    <span class="badge px-3 py-1.5 fw-bold" style="background-color: #EAF2EC; color: #2E6F40; border: 1px solid #B7D3BF; font-size: 12.5px; border-radius: 20px;">{{ $documento->estado_label }} (V{{ ($documento->versionVigente ?? $documento->versionActual)?->numero_version ?? '1.0' }})</span>
                </div>
            </div>

            <div class="row g-2 text-start">
                <div class="col-6 col-sm-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">PROCESO</small>
                    <strong class="text-dark d-block text-truncate" style="font-size: 13px;">{{ $documento->proceso?->nombre ?? 'N/A' }}</strong>
                </div>
                <div class="col-6 col-sm-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">TIPO DE DOCUMENTO</small>
                    <strong class="text-dark d-block text-truncate" style="font-size: 13px;">{{ $documento->tipoDoc?->nombre ?? 'N/A' }}</strong>
                </div>
                <div class="col-6 col-sm-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">RESPONSABLE</small>
                    <strong class="text-dark d-block text-truncate" style="font-size: 13px;">{{ $documento->responsable?->nombre_completo ?? 'N/A' }}</strong>
                </div>
                <div class="col-6 col-sm-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">FECHA PUBLICACIÓN</small>
                    <strong class="text-dark d-block text-truncate" style="font-size: 13px;">{{ ($documento->fecha_publicacion ?? $documento->creado_en)?->format('Y-m-d') ?? '-' }}</strong>
                </div>
            </div>
        </div>

        <!-- Timeline Vertical de Versiones -->
        <div class="card border rounded-4 bg-white p-3.5 shadow-xs" style="border-color: #e2e8f0 !important;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="badge bg-secondary-subtle text-secondary px-2.5 py-1 fw-bold">{{ $documento->versiones->count() }} {{ $documento->versiones->count() === 1 ? 'Versión' : 'Versiones' }}</span>
                <div class="d-flex align-items-center gap-2">
                    <label class="small text-muted fw-semibold mb-0">Filtrar:</label>
                    <select id="detailVersionTypeFilter" class="form-select form-select-sm" style="width: auto; font-size: 12px;" onchange="sgcFiltrarHistorial(this)">
                        <option value="all">Todas</option>
                        <option value="inicial">Creación inicial</option>
                        <option value="contenido">Actualización</option>
                    </select>
                </div>
            </div>

            <div class="timeline-v-container">
                @include('sgc::partials.documento.historial-lider')
            </div>
        </div>
    </div>
</div>
