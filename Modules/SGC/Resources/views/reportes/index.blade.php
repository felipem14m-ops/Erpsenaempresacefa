@extends('sgc::layouts.app')

@section('title', 'Consola de Reportes SGC • SENA')

@section('content')
<div class="container-fluid px-0">

    {{-- PAGE HEADER --}}
    <x-sgc::encabezado-pagina titulo="Consola de Reportes SGC" subtitulo="Genere reportes del estado documental, solicitudes e indicadores. Los PDF de auditoría incluyen sello de integridad." icono="fa-chart-column"></x-sgc::encabezado-pagina>

    {{-- FLASH ALERTS --}}
    @include('sgc::layouts.partials.alertas')

    {{-- KPI CARDS --}}
    <x-sgc::grupo-indicadores>
        <x-sgc::indicador etiqueta="Total documentos" :valor="$totalDocumentos" icono="fa-file-lines" tono="azul" />
        <x-sgc::indicador etiqueta="Próximos a vencer" :valor="$docsPorVencer" icono="fa-triangle-exclamation" tono="ambar" />
        <x-sgc::indicador etiqueta="Solicitudes del mes" :valor="$solicitudesMes" icono="fa-file-circle-plus" tono="azul" />
        <x-sgc::indicador etiqueta="Historial de reportes" valor="Ver" ayuda="Reportes generados anteriormente" icono="fa-clock-rotate-left" tono="azul" :url="route('sgc.reportes.historial')" />
    </x-sgc::grupo-indicadores>

    <div class="row g-4">
        {{-- PANEL DE CONFIGURACIÓN DE REPORTE --}}
        <div class="col-12 col-lg-4">
            <div class="card border rounded-4 shadow-sm h-100">
                <div class="card-header bg-white border-bottom px-4 py-3 rounded-top-4">
                    <h5 class="fw-bold mb-0 ds-font-heading">
                        <i class="fas fa-sliders me-2 text-success"></i>Configurar Reporte
                    </h5>
                </div>
                <div class="card-body px-4">

                    {{-- SELECTOR TIPO DE REPORTE --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-uppercase text-muted" for="tipo_reporte">Tipo de Reporte</label>
                        <div class="row g-2" id="tipos-reporte-grid">
                            @foreach($tipos as $tipo)
                            <div class="col-12">
                                <div class="tipo-card border rounded-3 p-3 cursor-pointer {{ $loop->first ? 'selected' : '' }} ds-pointer"
                                     data-tipo="{{ $tipo->value }}"
                                     data-requiere-periodo="{{ $tipo->requierePeriodo() ? 'true' : 'false' }}"
                                     data-formatos="{{ json_encode(array_map(fn($f) => $f->value, $tipo->formatosPermitidos())) }}"
                                     style="transition: .15s;">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="{{ $tipo->icono() }} ds-text-green" style="width: 18px; text-align: center;"></i>
                                        <div>
                                            <div class="fw-semibold ds-fs-base">{{ $tipo->etiqueta() }}</div>
                                            <div class="text-muted ds-fs-xs">{{ $tipo->descripcion() }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <input type="hidden" id="tipo_reporte_input" value="{{ $tipos[0]->value }}">
                    </div>

                    <hr class="my-3">

                    {{-- FILTROS DINÁMICOS --}}
                    <div id="filtros-container">
                        {{-- Período de análisis --}}
                        <div class="mb-3 filtro-periodo" id="bloque-periodo">
                            <label class="form-label fw-semibold small text-uppercase text-muted">Período de Análisis</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small" for="desde">Desde</label>
                                    <input type="date" class="form-control form-control-sm" id="desde" name="desde"
                                           value="{{ $fechaInicioDefecto }}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small" for="hasta">Hasta</label>
                                    <input type="date" class="form-control form-control-sm" id="hasta" name="hasta"
                                           value="{{ $fechaFinDefecto }}">
                                </div>
                            </div>
                        </div>

                        {{-- Filtros opcionales --}}
                        <div class="mb-3 filtro-opcional">
                            <label class="form-label fw-semibold small text-uppercase text-muted" for="proceso_id">Proceso</label>
                            <select class="form-select form-select-sm" id="proceso_id" name="proceso_id">
                                <option value="">Todos los procesos</option>
                                @foreach($procesos as $p)
                                    <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3 filtro-opcional" id="bloque-area">
                            <label class="form-label fw-semibold small text-uppercase text-muted" for="area_id">Área</label>
                            <select class="form-select form-select-sm" id="area_id" name="area_id">
                                <option value="">Todas las áreas</option>
                                @foreach($areas as $a)
                                    <option value="{{ $a->id }}">{{ $a->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3 filtro-opcional" id="bloque-tipo-doc">
                            <label class="form-label fw-semibold small text-uppercase text-muted" for="tipo_doc_id">Tipo Documental</label>
                            <select class="form-select form-select-sm" id="tipo_doc_id" name="tipo_doc_id">
                                <option value="">Todos los tipos</option>
                                @foreach($tiposDoc as $td)
                                    <option value="{{ $td->id }}">{{ $td->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <hr class="my-3">

                    {{-- ACCIONES --}}
                    <div class="d-grid gap-2">
                        <button type="button" id="btn-generar" class="btn btn-success">
                            <i class="fas fa-play me-2"></i>Generar Vista Previa
                        </button>
                        <div class="row g-2" id="botones-exportar" style="display:none!important;">
                            <div class="col" id="col-export-pdf">
                                <button type="button" id="btn-export-pdf" class="btn btn-outline-danger w-100 btn-sm">
                                    <i class="fas fa-file-pdf me-1"></i>Exportar PDF
                                </button>
                            </div>
                            <div class="col" id="col-export-excel">
                                <button type="button" id="btn-export-excel" class="btn btn-outline-success w-100 btn-sm">
                                    <i class="fas fa-file-excel me-1"></i>Exportar Excel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- PANEL DE VISTA PREVIA --}}
        <div class="col-12 col-lg-8">
            <div class="card border rounded-4 shadow-sm h-100">
                <div class="card-header bg-white border-bottom px-4 py-3 rounded-top-4 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold mb-0 ds-font-heading" id="titulo-resultado">
                        <i class="fas fa-table me-2 text-success"></i>Vista Previa
                    </h5>
                    <span class="badge bg-light text-dark border" id="badge-total" style="display:none;"></span>
                </div>
                <div class="card-body px-4">

                    {{-- Estado cargando --}}
                    <div id="estado-cargando" style="display:none;" class="text-center py-5">
                        <div class="spinner-border text-success" role="status"></div>
                        <p class="mt-3 text-muted">Generando reporte…</p>
                    </div>

                    {{-- Estado vacío inicial --}}
                    <div id="estado-inicial" class="text-center py-5">
                        <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Configure los filtros y pulse <strong>Generar Vista Previa</strong>.</p>
                    </div>

                    {{-- Estado sin datos --}}
                    <div id="estado-sin-datos" style="display:none;" class="alert alert-warning">
                        <i class="fas fa-info-circle me-2"></i>
                        No se encontraron registros para los filtros aplicados.
                    </div>

                    {{-- Estado error --}}
                    <div id="estado-error" style="display:none;" class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <span id="mensaje-error">Ocurrió un error al generar el reporte. Intenta de nuevo o contacta al administrador.</span>
                    </div>

                    {{-- Indicadores resumen --}}
                    <div id="bloque-indicadores" style="display:none;" class="mb-3">
                        <div id="indicadores-contenido" class="row g-2 mb-3"></div>
                    </div>

                    {{-- Tabla de resultados --}}
                    <div id="tabla-resultados" style="display:none; overflow-x:auto;"></div>

                </div>
            </div>
        </div>
    </div>

</div>

{{-- Formulario oculto para exportación (envía los mismos filtros) --}}
<form id="form-exportar" method="POST" action="{{ route('sgc.reportes.exportar') }}" style="display:none;">
    @csrf
    <input type="hidden" name="tipo_reporte" id="exp_tipo">
    <input type="hidden" name="formato" id="exp_formato">
    <input type="hidden" name="desde" id="exp_desde">
    <input type="hidden" name="hasta" id="exp_hasta">
    <input type="hidden" name="proceso_id" id="exp_proceso">
    <input type="hidden" name="area_id" id="exp_area">
    <input type="hidden" name="tipo_doc_id" id="exp_tipo_doc">
</form>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const tipoInput   = document.getElementById('tipo_reporte_input');
    const btnGenerar  = document.getElementById('btn-generar');
    const botonesExp  = document.getElementById('botones-exportar');
    const botonesExpRow = document.querySelector('#botones-exportar');
    const btnPdf      = document.getElementById('btn-export-pdf');
    const btnExcel      = document.getElementById('btn-export-excel');
    const colExcel      = document.getElementById('col-export-excel');

    // ── Selección de tipo de reporte ──────────────────────────────────────
    document.querySelectorAll('.tipo-card').forEach(card => {
        card.addEventListener('click', () => {
            document.querySelectorAll('.tipo-card').forEach(c => {
                c.classList.remove('selected');
                c.style.borderColor = '';
                c.style.backgroundColor = '';
            });
            card.classList.add('selected');
            card.style.borderColor = '#2E6F40';
            card.style.backgroundColor = '#EAF2EC';

            const tipo = card.dataset.tipo;
            tipoInput.value = tipo;

            // Mostrar/ocultar período según tipo
            const requierePeriodo = card.dataset.requierePeriodo === 'true';
            const bloquePeriodo = document.getElementById('bloque-periodo');
            bloquePeriodo.style.display = requierePeriodo ? '' : '';
            bloquePeriodo.querySelectorAll('input').forEach(i => {
                i.required = requierePeriodo;
            });

            // Mostrar/ocultar botón Excel según formatos permitidos
            const formatos = JSON.parse(card.dataset.formatos || '[]');
            if (colExcel) {
                colExcel.style.display = formatos.includes('xlsx') ? '' : 'none';
            }

            // Ocultar resultados al cambiar tipo
            ocultarResultados();
        });
    });

    // Estilo inicial del primer elemento seleccionado
    const primerSeleccionado = document.querySelector('.tipo-card.selected');
    if (primerSeleccionado) {
        primerSeleccionado.style.borderColor = '#2E6F40';
        primerSeleccionado.style.backgroundColor = '#EAF2EC';
    }

    // ── Generar vista previa ──────────────────────────────────────────────
    btnGenerar.addEventListener('click', generarVistaPrevia);

    async function generarVistaPrevia() {
        const tipo = tipoInput.value;
        if (!tipo) return;

        mostrarCargando();

        const payload = construirPayload('pdf'); // formato requerido para validación; no afecta la vista previa

        try {
            const resp = await fetch('{{ route("sgc.reportes.vista-previa") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const data = await resp.json();

            if (data.success) {
                mostrarResultados(data);
            } else if (data.tipo === 'sin_datos') {
                mostrarSinDatos();
            } else if (data.tipo === 'validacion') {
                mostrarError(Object.values(data.errors).flat().join(' '));
            } else {
                mostrarError(data.message || 'Ocurrió un error al generar el reporte. Intenta de nuevo o contacta al administrador.');
            }
        } catch (e) {
            mostrarError('Ocurrió un error al generar el reporte. Intenta de nuevo o contacta al administrador.');
        }
    }

    // ── Exportación PDF / Excel ─────────────────────────────────────────────
    btnPdf.addEventListener('click', () => exportar('pdf'));
    if (btnExcel) btnExcel.addEventListener('click', () => exportar('xlsx'));

    function exportar(formato) {
        const p = construirPayload(formato);
        document.getElementById('exp_tipo').value    = p.tipo_reporte;
        document.getElementById('exp_formato').value = p.formato;
        document.getElementById('exp_desde').value   = p.desde || '';
        document.getElementById('exp_hasta').value   = p.hasta || '';
        document.getElementById('exp_proceso').value = p.proceso_id || '';
        document.getElementById('exp_area').value    = p.area_id || '';
        document.getElementById('exp_tipo_doc').value = p.tipo_doc_id || '';
        document.getElementById('form-exportar').submit();
    }

    // ── Helpers ───────────────────────────────────────────────────────────
    function construirPayload(formato) {
        return {
            tipo_reporte: tipoInput.value,
            formato:      formato,
            desde:        document.getElementById('desde').value || null,
            hasta:        document.getElementById('hasta').value || null,
            proceso_id:   document.getElementById('proceso_id').value || null,
            area_id:      document.getElementById('area_id').value || null,
            tipo_doc_id:  document.getElementById('tipo_doc_id').value || null,
        };
    }

    function mostrarCargando() {
        hide('estado-inicial'); hide('estado-sin-datos'); hide('estado-error');
        hide('tabla-resultados'); hide('bloque-indicadores');
        show('estado-cargando');
        botonesExpRow.style.setProperty('display', 'none', 'important');
    }

    function mostrarResultados(data) {
        hide('estado-cargando'); hide('estado-inicial');
        hide('estado-sin-datos'); hide('estado-error');

        document.getElementById('titulo-resultado').innerHTML =
            '<i class="fas fa-table me-2 text-success"></i>' + sgcEscapar(data.titulo || 'Resultado');

        const badge = document.getElementById('badge-total');
        badge.textContent = data.totalFilas + ' registros';
        badge.style.display = '';

        // Indicadores
        if (data.indicadores && Object.keys(data.indicadores).length) {
            const cont = document.getElementById('indicadores-contenido');
            cont.innerHTML = '';
            Object.entries(sgcEscapar(data.indicadores)).forEach(([k, v]) => {
                cont.innerHTML += `<div class="col-6 col-md-4 col-xl-3">
                    <div class="bg-light rounded-3 p-2 text-center">
                        <div class="text-muted ds-fs-2xs text-uppercase">${k.replace(/_/g,' ')}</div>
                        <div class="fw-bold ds-fs-md">${v}</div>
                    </div>
                </div>`;
            });
            show('bloque-indicadores');
        }

        document.getElementById('tabla-resultados').innerHTML = data.html || '';
        show('tabla-resultados');

        // Mostrar botones exportar
        botonesExpRow.style.removeProperty('display');
        botonesExpRow.style.display = 'flex';
    }

    function mostrarSinDatos() {
        hide('estado-cargando'); hide('estado-inicial');
        hide('estado-error'); hide('tabla-resultados'); hide('bloque-indicadores');
        show('estado-sin-datos');
        botonesExpRow.style.setProperty('display', 'none', 'important');
    }

    function mostrarError(msg) {
        hide('estado-cargando'); hide('estado-inicial');
        hide('estado-sin-datos'); hide('tabla-resultados'); hide('bloque-indicadores');
        document.getElementById('mensaje-error').textContent = msg;
        show('estado-error');
        botonesExpRow.style.setProperty('display', 'none', 'important');
    }

    function ocultarResultados() {
        hide('tabla-resultados'); hide('bloque-indicadores');
        hide('estado-sin-datos'); hide('estado-error');
        show('estado-inicial');
        document.getElementById('badge-total').style.display = 'none';
        botonesExpRow.style.setProperty('display', 'none', 'important');
    }

    function show(id) { const el = document.getElementById(id); if(el) el.style.display = ''; }
    function hide(id) { const el = document.getElementById(id); if(el) el.style.display = 'none'; }

})();
</script>
@endpush
