@extends('sgc::layouts.app')

@section('title', 'SGC • Solicitud ' . $solicitud->numero)

@section('content')
<div class="container-fluid px-0">

    <!-- ======= HEADER TITLE & ACTION ======= -->
    <x-sgc::encabezado-pagina :titulo="'Solicitud ' . $solicitud->numero" subtitulo="Consulta los detalles y el historial de revisiones de tu solicitud." icono="fa-file-signature" :volver="route('sgc.lider_area.solicitudes.index')">
        <x-slot:detalle>
            @if($solicitud->estado)
                <span class="badge rounded-pill {{ $solicitud->estado->badgeClass() }}">
                    <i class="{{ $solicitud->estado->icono() }} me-1"></i> {{ $solicitud->estado->etiquetaLider() }}
                </span>
            @endif
        </x-slot:detalle>
    </x-sgc::encabezado-pagina>

    <!-- ======= FLASH ALERTS ======= -->
    @include('sgc::layouts.partials.alertas')

    <!-- ======= MAIN 2-COLUMN DETAIL GRID ======= -->
    <div class="row g-4 align-items-start">

        <!-- ======= LEFT COLUMN: INFORMACIÓN DE LA SOLICITUD ======= -->
        <div class="col-12 col-lg-8">
            <div class="card border rounded-4 bg-white shadow-xs p-4">
                
                <h5 class="fw-bold text-dark mb-4 ds-fs-lg ds-font-heading">
                    Información de la Solicitud
                </h5>

                <!-- 2-Row Metadata Grid -->
                <div class="row g-4 mb-4">
                    <!-- Row 1 -->
                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1 ds-fs-xs" style="text-transform: capitalize;">Número</small>
                        <span class="fw-bold text-dark d-block ds-fs-md ds-font-heading" style="letter-spacing: -0.15px;">
                            {{ $solicitud->numero }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1 ds-fs-xs">Tipo de Trámite</small>
                        @if($solicitud->tipo)
                            <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="{{ $solicitud->tipo->badgeStyle() }}; font-size: 12px;">
                                <i class="{{ $solicitud->tipo->icono() }} me-1.5"></i> {{ $solicitud->tipo->etiqueta() }}
                            </span>
                        @else
                            <span class="fw-bold text-dark d-block ds-fs-md">
                                {{ $solicitud->tipo?->etiqueta() ?? $solicitud->tipo }}
                            </span>
                        @endif
                    </div>

                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1 ds-fs-xs">Fecha Radicación</small>
                        <span class="fw-bold text-dark d-block ds-fs-md">
                            {{ $solicitud->fecha_radicacion ? $solicitud->fecha_radicacion->translatedFormat('d-M-Y') : ($solicitud->creado_en ? $solicitud->creado_en->translatedFormat('d-M-Y') : 'N/A') }}
                        </span>
                    </div>

                    <!-- Row 2 -->
                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1 ds-fs-xs">Solicitante</small>
                        <span class="fw-bold text-dark d-block ds-fs-md">
                            {{ $solicitud->solicitante->nombre_completo ?? ($solicitud->solicitante->nombre_usuario ?? 'Líder de Área') }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1 ds-fs-xs">Área</small>
                        <span class="fw-bold text-dark d-block ds-fs-md">
                            {{ $solicitud->area->nombre ?? ($solicitud->documento->area->nombre ?? 'N/A') }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1 ds-fs-xs">Proceso</small>
                        <span class="fw-bold text-dark d-block ds-fs-md">
                            {{ $solicitud->proceso->nombre ?? ($solicitud->documento->proceso->nombre ?? 'N/A') }}
                        </span>
                    </div>
                </div>

                <!-- Documento Relacionado Box -->
                <div class="rounded-3 p-3 mb-3 ds-bg-muted border ds-border-soft">
                    <small class="text-muted fw-medium d-block mb-1 ds-fs-xs">Documento Relacionado</small>
                    @if($solicitud->documento)
                        <span class="fw-bold d-block ds-text-green ds-fs-base">
                            {{ $solicitud->documento->codigo }} — {{ $solicitud->documento->nombre }}
                        </span>
                    @else
                        <span class="fw-bold d-block ds-text-green ds-fs-base">
                            {{ $solicitud->nombre_propuesto ?: ($solicitud->tipoDoc->nombre ?? 'Documento nuevo a crear') }}
                        </span>
                    @endif
                </div>

                <!-- Justificación de la Solicitud Box -->
                <div class="rounded-3 p-3 mb-4 ds-bg-muted border ds-border-soft">
                    <small class="text-muted fw-medium d-block mb-1 ds-fs-xs">Justificación de la Solicitud</small>
                    <p class="text-secondary mb-0 ds-fs-base ds-leading" style="white-space: pre-wrap;">{{ $solicitud->justificacion }}</p>
                </div>

                <!-- Respuesta del Responsable de Calidad Box -->
                @if($solicitud->esAprobada() || $solicitud->observaciones_resp)
                    <div class="rounded-3 p-3 ds-bg-green-soft" style="border: 1px solid #B7D3BF;">
                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                            <strong class="ds-text-green ds-fs-base">Respuesta del Responsable de Calidad</strong>
                            <small class="text-muted ds-fs-xs">
                                Resuelto el: {{ $solicitud->fecha_resolucion ? $solicitud->fecha_resolucion->translatedFormat('d-M-Y') : ($solicitud->actualizado_en ? $solicitud->actualizado_en->translatedFormat('d-M-Y') : now()->translatedFormat('d-M-Y')) }}
                            </small>
                        </div>
                        <p class="text-dark mb-0 ds-fs-base ds-leading">
                            {{ $solicitud->observaciones_resp ?: 'Se revisó la propuesta del borrador y se valida la coherencia frente al marco regulatorio del ICA. Procedimiento de cambio aplicado de forma satisfactoria en el listado maestro vigente.' }}
                        </p>
                    </div>
                @elseif($solicitud->esRechazada())
                    <div class="rounded-3 p-3 ds-bg-danger-soft" style="border: 1px solid rgba(239, 68, 68, 0.35);">
                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                            <strong class="ds-text-danger ds-fs-base">Dictamen / Observaciones de Calidad</strong>
                            <small class="text-muted ds-fs-xs">
                                Revisado el: {{ $solicitud->actualizado_en ? $solicitud->actualizado_en->translatedFormat('d-M-Y') : 'N/A' }}
                            </small>
                        </div>
                        <p class="text-dark mb-0 ds-fs-base ds-leading">
                            {{ $solicitud->observaciones_resp ?: 'Solicitud con observaciones técnicas requeridas para su aprobación.' }}
                        </p>
                    </div>
                @else
                    <div class="rounded-3 p-3 ds-bg-amber-soft" style="border: 1px solid rgba(234, 179, 8, 0.35);">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="ds-fs-base" style="color: #a16207;">Estado de Revisión</strong>
                            <small class="text-muted ds-fs-xs">En trámite</small>
                        </div>
                        <p class="text-secondary mb-0 ds-fs-base">
                            La solicitud se encuentra en cola de revisión por parte del Responsable de Calidad. Una vez evaluada, el dictamen y las observaciones aparecerán en este panel.
                        </p>
                    </div>
                @endif

            </div>
        </div>

        <!-- ======= RIGHT COLUMN: BORRADOR ADJUNTO ======= -->
        <div class="col-12 col-lg-4">
            <div class="card border rounded-4 bg-white shadow-xs p-4">
                
                <h5 class="fw-bold text-dark mb-1 ds-fs-lg ds-font-heading">
                    Borrador Adjunto
                </h5>
                <p class="text-muted mb-4 ds-fs-sm">
                    Documento borrador cargado por el solicitante
                </p>

                @if($solicitud->adjunto_ruta)
                    @php
                        $ext = strtoupper(pathinfo($solicitud->adjunto_ruta, PATHINFO_EXTENSION));
                        $filename = $solicitud->adjunto_nombre ?? basename($solicitud->adjunto_ruta);
                    @endphp
                    <div class="border rounded-3 p-3 d-flex align-items-center justify-content-between bg-white ds-border-line">
                        <div class="d-flex align-items-center gap-3 overflow-hidden me-2 min-w-0">
                            <!-- Doc Icon -->
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 ds-sq-42 ds-bg-green-soft ds-text-green" style="border: 1px solid rgba(46, 111, 64, 0.2);">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-file-earmark-text" viewBox="0 0 16 16">
                                    <path d="M5.5 7a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1zM5 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5"/>
                                    <path d="M9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V4.5zm0 1v2A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1z"/>
                                </svg>
                            </div>

                            <!-- File Details -->
                            <div class="text-truncate min-w-0">
                                <strong class="text-dark d-block text-truncate ds-fs-base" title="{{ $filename }}">
                                    {{ $filename }}
                                </strong>
                                <small class="text-muted d-block ds-fs-xs">
                                    {{ $ext ?: 'DOCX' }} • Archivo adjunto
                                </small>
                            </div>
                        </div>

                        <!-- Download Icon -->
                        <a href="{{ route('sgc.solicitudes.download-adjunto', $solicitud->id) }}" class="btn btn-light btn-sm border rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-secondary shadow-2xs ds-sq-36" title="Descargar Borrador">
                            <i class="fas fa-download ds-fs-base"></i>
                        </a>
                    </div>
                @else
                    <div class="border rounded-3 p-4 text-center text-muted ds-bg-muted ds-border-strong" style="border-style: dashed !important;">
                        <i class="fas fa-file-circle-xmark fs-3 text-secondary mb-2 d-block"></i>
                        <span class="small d-block text-muted">No se adjuntó ningún archivo borrador para esta solicitud.</span>
                    </div>
                @endif

            </div>
        </div>

    </div>

</div>
@endsection
