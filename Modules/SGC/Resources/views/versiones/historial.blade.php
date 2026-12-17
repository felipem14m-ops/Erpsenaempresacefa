@extends('sgc::layouts.app')

@section('title', 'SGC • Historial de Cambios de Documento')

@section('content')
<div class="container-fluid px-0">

    <!-- ======= HEADER TITLE & NAVIGATION ======= -->
    <x-sgc::encabezado-pagina titulo="Historial de Cambios de Documento" subtitulo="Consulte la trazabilidad de modificaciones, actualizaciones y estados de cada versión documental." icono="fa-clock-rotate-left">
        <x-slot:acciones>
            <!-- Selector de Documento Rápido -->
            <form method="GET" action="{{ route('sgc.versiones.historial-view') }}" class="d-inline-block">
            <select name="documento_id" class="form-select form-select-sm bg-white border shadow-xs rounded-3 fw-semibold text-dark ds-fs-sm" style="height: 38px; min-width: 220px;" onchange="window.location.href='{{ url('sgc/versiones/historial') }}/' + this.value">
            @foreach($documentosList as $docItem)
            <option value="{{ $docItem->id }}" {{ ($documento && $documento->id == $docItem->id) ? 'selected' : '' }}>
            {{ $docItem->codigo }} — {{ Str::limit($docItem->nombre, 30) }}
            </option>
            @endforeach
            </select>
            </form>
    
            <!-- Botón Volver a Versiones -->
            <a href="{{ route('sgc.versiones.index') }}"
            class="btn btn-outline-secondary bg-white px-3 py-2 d-inline-flex align-items-center gap-2"
            style="height: 38px;"
            title="Volver a la tabla de versiones">
            <i class="fas fa-arrow-left"></i>
            <span>Volver</span>
            </a>
        </x-slot:acciones>
    </x-sgc::encabezado-pagina>

    <!-- ======= FLASH ALERTS ======= -->
    @include('sgc::layouts.partials.alertas')

    @if($documento)
        @php
            $verVigente = $documento->versionActual->numero_version ?? ($documento->versionVigente->numero_version ?? '1.0');
            $fechaEntrada = $documento->fecha_publicacion 
                ? $documento->fecha_publicacion->format('d-M-Y') 
                : ($documento->creado_en ? $documento->creado_en->format('d-M-Y') : date('d-M-Y'));
            
            // Reemplazo de meses en español
            $mesesEn = ['Jan'=>'Ene', 'Feb'=>'Feb', 'Mar'=>'Mar', 'Apr'=>'Abr', 'May'=>'May', 'Jun'=>'Jun', 'Jul'=>'Jul', 'Aug'=>'Ago', 'Sep'=>'Sep', 'Oct'=>'Oct', 'Nov'=>'Nov', 'Dec'=>'Dic'];
            foreach($mesesEn as $en => $es) {
                $fechaEntrada = str_replace($en, $es, $fechaEntrada);
            }

            $responsableNombre = $documento->responsable->nombre_completo 
                ?? ($documento->responsable->nombre_usuario ?? 'Responsable Institucional');
        @endphp

        <!-- ======= CARD SUPERIOR: METADATOS DEL DOCUMENTO ======= -->
        <div class="card border rounded-4 bg-white shadow-sm p-4 mb-4 ds-border-line">
            <!-- Fila Superior: Código, Título y Badge de Vigencia -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-3 border-bottom ds-border-soft">
                <div class="d-flex align-items-center gap-2.5 flex-wrap">
                    <span class="sgc-code-badge ds-fs-base" style="padding: 5px 10px;">
                        {{ $documento->codigo }}
                    </span>
                    <h3 class="fw-bold text-dark mb-0 ds-fs-xl ds-font-heading">
                        {{ $documento->nombre }}
                    </h3>
                </div>

                <div>
                    <x-sgc::insignia-estado :estado="$documento->estado" :version="$verVigente" class="px-3 py-1.5 fw-bold ds-fs-base" />
                </div>
            </div>

            <!-- Fila Inferior: 4 Columnas de Clasificación Institucional -->
            <div class="row g-3">
                <!-- 1. Proceso -->
                <div class="col-12 col-sm-6 col-md-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1 ds-fs-2xs ds-track">
                        PROCESO
                    </small>
                    <strong class="text-dark d-block ds-fs-md fw-bold">
                        {{ $documento->proceso->nombre ?? 'Calidad y Control' }}
                    </strong>
                </div>

                <!-- 2. Tipo de Documento -->
                <div class="col-12 col-sm-6 col-md-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1 ds-fs-2xs ds-track">
                        TIPO DE DOCUMENTO
                    </small>
                    <strong class="text-dark d-block ds-fs-md fw-bold">
                        {{ $documento->tipoDoc->nombre ?? 'Procedimiento' }}
                    </strong>
                </div>

                <!-- 3. Responsable de Revisión -->
                <div class="col-12 col-sm-6 col-md-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1 ds-fs-2xs ds-track">
                        RESPONSABLE DE REVISIÓN
                    </small>
                    <strong class="text-dark d-block ds-fs-md fw-bold">
                        {{ $responsableNombre }}
                    </strong>
                </div>

                <!-- 4. Fecha Entrada Vigencia -->
                <div class="col-12 col-sm-6 col-md-3">
                    <small class="text-uppercase text-muted fw-bold d-block mb-1 ds-fs-2xs ds-track">
                        FECHA ENTRADA VIGENCIA
                    </small>
                    <strong class="text-dark d-block ds-fs-md fw-bold">
                        {{ $fechaEntrada }}
                    </strong>
                </div>
            </div>
        </div>

        <!-- ======= CARD PRINCIPAL: LÍNEA DE TIEMPO / HISTORIAL DE CAMBIOS ======= -->
        <div class="card border rounded-4 bg-white shadow-sm p-4 mb-4 ds-border-line">
            
            <!-- Barra de Filtros del Historial -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-4 mb-4 border-bottom ds-border-soft">
                <form method="GET" action="{{ route('sgc.versiones.historial-view', $documento->id) }}" class="d-flex flex-wrap align-items-center gap-2 w-100" id="formFiltroHistorial">
                    
                    <span class="fw-bold text-dark me-1 ds-fs-base">
                        Filtrar historial:
                    </span>

                    <!-- Selector Tipo de Cambio -->
                    <div class="position-relative">
                        <select name="tipo_cambio" class="form-select form-select-sm bg-white border rounded-3 px-3 py-1.5 fw-semibold text-dark shadow-xs ds-fs-base" style="min-width: 190px;" onchange="this.form.submit()">
                            <option value="all" {{ ($tipoCambio === 'all' || empty($tipoCambio)) ? 'selected' : '' }}>Tipo de Cambio: Todos</option>
                            <option value="estado" {{ $tipoCambio === 'estado' ? 'selected' : '' }}>Cambio de estado</option>
                            <option value="correccion" {{ $tipoCambio === 'correccion' ? 'selected' : '' }}>Corrección</option>
                            <option value="contenido" {{ $tipoCambio === 'contenido' ? 'selected' : '' }}>Actualización de contenido</option>
                            <option value="inicial" {{ $tipoCambio === 'inicial' ? 'selected' : '' }}>Creación inicial</option>
                        </select>
                    </div>

                    <!-- Selector Rango de Fechas / Display -->
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 border rounded-3 bg-white text-muted shadow-xs ds-fs-base ds-pointer" title="Período de auditoría histórico">
                        <i class="far fa-calendar-alt text-secondary"></i>
                        <span>15-Oct-2021 a 15-Ene-2024</span>
                    </div>

                    @if($tipoCambio !== 'all' && !empty($tipoCambio))
                        <a href="{{ route('sgc.versiones.historial-view', $documento->id) }}" class="btn btn-sm btn-outline-secondary sgc-btn-limpiar ms-auto"><i class="fas fa-rotate-left"></i> Limpiar filtros</a>
                    @endif
                </form>
            </div>

            <!-- Estructura de Línea de Tiempo Vertical Exacta del Mockup -->
            <div class="timeline-container position-relative px-2 py-1">
                @forelse($timelineEvents as $event)
                    @php
                        // Estilos de los puntos según el tipo de cambio
                        $dotColorClass = match($event['dot_color']) {
                            'green' => 'background-color: #2E6F40; border: 3px solid #ffffff; box-shadow: 0 0 0 1.5px #B7D3BF;',
                            'orange' => 'background-color: #f97316; border: 3px solid #ffffff; box-shadow: 0 0 0 1.5px #fdba74;',
                            'blue' => 'background-color: #1A2B4C; border: 3px solid #ffffff; box-shadow: 0 0 0 1.5px #BCC8DC;',
                            default => 'background-color: #2E6F40; border: 3px solid #ffffff; box-shadow: 0 0 0 1.5px #B7D3BF;'
                        };
                    @endphp

                    <div class="timeline-item position-relative mb-4 ps-4 pb-1">
                        <!-- Punto Conector de la Línea -->
                        <div class="timeline-dot position-absolute rounded-circle" style="{{ $dotColorClass }} width: 14px; height: 14px; left: 0px; top: 4px; z-index: 2;"></div>

                        <!-- Encabezado del Evento: Versión + Badge + Fecha a la derecha -->
                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <strong class="text-dark fw-bold ds-fs-md ds-font-heading">
                                    {{ $event['version_label'] }}
                                </strong>
                                <span class="badge px-2 py-0.5 fw-semibold" style="background-color: {{ $event['badge_bg'] }}; color: {{ $event['badge_text'] }}; font-size: 11.5px; border-radius: 6px;">
                                    {{ $event['tipo_badge'] }}
                                </span>
                                @isset($event['estado'])
                                    <span class="badge bg-light text-dark border" data-estado-version="{{ $event['estado'] }}">{{ $event['estado'] }}</span>
                                @endisset
                            </div>

                            <span class="text-muted ds-fs-sm">
                                {{ $event['fecha_hora'] }}
                            </span>
                        </div>

                        <!-- Línea de Autoría: Por: Nombre (Rol) -->
                        <div class="text-secondary fw-semibold mb-1 ds-fs-base ds-text-slate">
                            {{ $event['autor'] }}
                        </div>

                        <!-- Cuerpo de la Descripción / Modificaciones -->
                        <p class="mb-0 text-muted ds-fs-base ds-leading ds-text-muted">
                            {{ $event['descripcion'] }}
                        </p>

                        <!-- Botón de Descarga si existe archivo de versión -->
                        @if(isset($event['download_url']) && $event['download_url'] !== '#')
                            <div class="mt-2">
                                <a href="{{ $event['download_url'] }}" class="btn btn-sm btn-light border text-secondary px-2.5 py-1 d-inline-flex align-items-center gap-1.5">
                                    <i class="fas fa-file-arrow-down text-success"></i>
                                    <span>Descargar adjunto ({{ $event['archivo_formato'] ?? 'PDF' }})</span>
                                </a>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-timeline fs-2 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No se encontraron eventos para los criterios seleccionados.</p>
                    </div>
                @endforelse
            </div>

        </div>

    @else
        <!-- Alerta si no hay documentos -->
        <div class="card border rounded-4 bg-white shadow-sm p-5 text-center">
            <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 ds-bg-muted ds-text-subtle" style="width: 60px; height: 60px;">
                <i class="fas fa-folder-open fs-3"></i>
            </div>
            <h5 class="fw-bold text-dark mb-1">No hay documentos registrados</h5>
            <p class="text-muted small mb-3">Registre un documento en el Listado Maestro para consultar su historial de versiones.</p>
            <a href="{{ route('sgc.documentos.index') }}" class="btn btn-sgc-primary px-3 py-2 mx-auto" style="width: fit-content;">
                Ir a Listado Maestro
            </a>
        </div>
    @endif

</div>
@endsection
