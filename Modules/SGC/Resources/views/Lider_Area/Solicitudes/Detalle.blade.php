@extends('sgc::layouts.master')

@section('title', 'SGC • Solicitud ' . $solicitud->numero)

@section('content')
<div class="container-fluid px-0">

    <!-- ======= HEADER TITLE & ACTION ======= -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <h2 class="fw-bold text-dark mb-0" style="font-size: 26px; font-family: 'Outfit', sans-serif;">
                    Solicitud {{ $solicitud->numero }}
                </h2>

                <!-- Status Badge -->
                @if($solicitud->estado)
                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold {{ $solicitud->estado->badgeClass() }}" style="font-size: 12.5px;">
                        <i class="{{ $solicitud->estado->icono() }} me-1"></i> {{ $solicitud->estado->etiquetaLider() }}
                    </span>
                @endif
            </div>
            <p class="text-muted small mb-0 mt-1" style="font-size: 13.5px;">
                Consulte los detalles y el historial de revisiones de la solicitud.
            </p>
        </div>

        <div>
            <a href="{{ route('sgc.lider_area.solicitudes.index') }}" class="btn btn-white border rounded-3 px-3 py-2 fw-semibold text-secondary d-inline-flex align-items-center gap-2 shadow-xs" style="background-color: #ffffff; font-size: 13.5px;">
                <i class="fas fa-arrow-left"></i>
                <span>Volver al Listado</span>
            </a>
        </div>
    </div>

    <!-- ======= FLASH ALERTS ======= -->
    @include('sgc::partials.flash-alerts')

    <!-- ======= MAIN 2-COLUMN DETAIL GRID ======= -->
    <div class="row g-4 align-items-start">

        <!-- ======= LEFT COLUMN: INFORMACIÓN DE LA SOLICITUD ======= -->
        <div class="col-12 col-lg-8">
            <div class="card border rounded-4 bg-white shadow-xs p-4">
                
                <h5 class="fw-bold text-dark mb-4" style="font-size: 17px; font-family: 'Outfit', sans-serif;">
                    Información de la Solicitud
                </h5>

                <!-- 2-Row Metadata Grid -->
                <div class="row g-4 mb-4">
                    <!-- Row 1 -->
                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1" style="font-size: 11.5px; text-transform: capitalize;">Número</small>
                        <span class="fw-bold text-dark d-block" style="font-size: 14.5px; font-family: 'Outfit', 'Inter', -apple-system, sans-serif; letter-spacing: -0.15px;">
                            {{ $solicitud->numero }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1" style="font-size: 11.5px;">Tipo de Trámite</small>
                        @if($solicitud->tipo)
                            <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="{{ $solicitud->tipo->badgeStyle() }}; font-size: 12px;">
                                <i class="{{ $solicitud->tipo->icono() }} me-1.5"></i> {{ $solicitud->tipo->etiqueta() }}
                            </span>
                        @else
                            <span class="fw-bold text-dark d-block" style="font-size: 14.5px;">
                                {{ $solicitud->tipo?->etiqueta() ?? $solicitud->tipo }}
                            </span>
                        @endif
                    </div>

                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1" style="font-size: 11.5px;">Fecha Radicación</small>
                        <span class="fw-bold text-dark d-block" style="font-size: 14.5px;">
                            {{ $solicitud->fecha_radicacion ? $solicitud->fecha_radicacion->translatedFormat('d-M-Y') : ($solicitud->creado_en ? $solicitud->creado_en->translatedFormat('d-M-Y') : 'N/A') }}
                        </span>
                    </div>

                    <!-- Row 2 -->
                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1" style="font-size: 11.5px;">Solicitante</small>
                        <span class="fw-bold text-dark d-block" style="font-size: 14.5px;">
                            {{ $solicitud->solicitante->nombre_completo ?? ($solicitud->solicitante->nombre_usuario ?? 'Líder de Área') }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1" style="font-size: 11.5px;">Área</small>
                        <span class="fw-bold text-dark d-block" style="font-size: 14.5px;">
                            {{ $solicitud->area->nombre ?? ($solicitud->documento->area->nombre ?? 'N/A') }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1" style="font-size: 11.5px;">Proceso</small>
                        <span class="fw-bold text-dark d-block" style="font-size: 14.5px;">
                            {{ $solicitud->proceso->nombre ?? ($solicitud->documento->proceso->nombre ?? 'N/A') }}
                        </span>
                    </div>
                </div>

                <!-- Documento Relacionado Box -->
                <div class="rounded-3 p-3 mb-3" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted fw-medium d-block mb-1" style="font-size: 11.5px;">Documento Relacionado</small>
                    @if($solicitud->documento)
                        <span class="fw-bold d-block" style="color: #2E6F40; font-size: 14px;">
                            {{ $solicitud->documento->codigo }} — {{ $solicitud->documento->nombre }}
                        </span>
                    @else
                        <span class="fw-bold d-block" style="color: #2E6F40; font-size: 14px;">
                            {{ $solicitud->nombre_propuesto ?: ($solicitud->tipoDoc->nombre ?? 'Documento nuevo a crear') }}
                        </span>
                    @endif
                </div>

                <!-- Justificación de la Solicitud Box -->
                <div class="rounded-3 p-3 mb-4" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted fw-medium d-block mb-1" style="font-size: 11.5px;">Justificación de la Solicitud</small>
                    <p class="text-secondary mb-0" style="font-size: 13.5px; line-height: 1.6; white-space: pre-wrap;">{{ $solicitud->justificacion }}</p>
                </div>

                <!-- Respuesta del Responsable de Calidad Box -->
                @if($solicitud->esAprobada() || $solicitud->observaciones_resp)
                    <div class="rounded-3 p-3" style="background-color: #EAF2EC; border: 1px solid #B7D3BF;">
                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                            <strong style="color: #2E6F40; font-size: 13.5px;">Respuesta del Responsable de Calidad</strong>
                            <small class="text-muted" style="font-size: 11.5px;">
                                Resuelto el: {{ $solicitud->fecha_resolucion ? $solicitud->fecha_resolucion->translatedFormat('d-M-Y') : ($solicitud->actualizado_en ? $solicitud->actualizado_en->translatedFormat('d-M-Y') : now()->translatedFormat('d-M-Y')) }}
                            </small>
                        </div>
                        <p class="text-dark mb-0" style="font-size: 13px; line-height: 1.55;">
                            {{ $solicitud->observaciones_resp ?: 'Se revisó la propuesta del borrador y se valida la coherencia frente al marco regulatorio del ICA. Procedimiento de cambio aplicado de forma satisfactoria en el listado maestro vigente.' }}
                        </p>
                    </div>
                @elseif($solicitud->esRechazada())
                    <div class="rounded-3 p-3" style="background-color: #fff1f2; border: 1px solid rgba(239, 68, 68, 0.35);">
                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                            <strong style="color: #b91c1c; font-size: 13.5px;">Dictamen / Observaciones de Calidad</strong>
                            <small class="text-muted" style="font-size: 11.5px;">
                                Revisado el: {{ $solicitud->actualizado_en ? $solicitud->actualizado_en->translatedFormat('d-M-Y') : 'N/A' }}
                            </small>
                        </div>
                        <p class="text-dark mb-0" style="font-size: 13px; line-height: 1.55;">
                            {{ $solicitud->observaciones_resp ?: 'Solicitud con observaciones técnicas requeridas para su aprobación.' }}
                        </p>
                    </div>
                @else
                    <div class="rounded-3 p-3" style="background-color: #fef9e7; border: 1px solid rgba(234, 179, 8, 0.35);">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong style="color: #a16207; font-size: 13.5px;">Estado de Revisión</strong>
                            <small class="text-muted" style="font-size: 11.5px;">En trámite</small>
                        </div>
                        <p class="text-secondary small mb-0" style="font-size: 13px;">
                            La solicitud se encuentra en cola de revisión por parte del Responsable de Calidad. Una vez evaluada, el dictamen y las observaciones aparecerán en este panel.
                        </p>
                    </div>
                @endif

            </div>
        </div>

        <!-- ======= RIGHT COLUMN: BORRADOR ADJUNTO ======= -->
        <div class="col-12 col-lg-4">
            <div class="card border rounded-4 bg-white shadow-xs p-4">
                
                <h5 class="fw-bold text-dark mb-1" style="font-size: 17px; font-family: 'Outfit', sans-serif;">
                    Borrador Adjunto
                </h5>
                <p class="text-muted small mb-4" style="font-size: 12.5px;">
                    Documento borrador cargado por el solicitante
                </p>

                @if($solicitud->adjunto_ruta)
                    @php
                        $ext = strtoupper(pathinfo($solicitud->adjunto_ruta, PATHINFO_EXTENSION));
                        $filename = $solicitud->adjunto_nombre ?? basename($solicitud->adjunto_ruta);
                    @endphp
                    <div class="border rounded-3 p-3 d-flex align-items-center justify-content-between bg-white" style="border-color: #e2e8f0;">
                        <div class="d-flex align-items-center gap-3 overflow-hidden me-2" style="min-width: 0;">
                            <!-- Doc Icon -->
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px; background-color: #EAF2EC; color: #2E6F40; border: 1px solid rgba(46, 111, 64, 0.2);">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-file-earmark-text" viewBox="0 0 16 16">
                                    <path d="M5.5 7a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1zM5 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5"/>
                                    <path d="M9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V4.5zm0 1v2A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1z"/>
                                </svg>
                            </div>

                            <!-- File Details -->
                            <div class="text-truncate" style="min-width: 0;">
                                <strong class="text-dark d-block text-truncate" style="font-size: 13px;" title="{{ $filename }}">
                                    {{ $filename }}
                                </strong>
                                <small class="text-muted d-block" style="font-size: 11px;">
                                    {{ $ext ?: 'DOCX' }} • Archivo adjunto
                                </small>
                            </div>
                        </div>

                        <!-- Download Icon -->
                        <a href="{{ route('sgc.solicitudes.download-adjunto', $solicitud->id) }}" class="btn btn-light btn-sm border rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-secondary shadow-2xs" style="width: 36px; height: 36px;" title="Descargar Borrador">
                            <i class="fas fa-download" style="font-size: 13px;"></i>
                        </a>
                    </div>
                @else
                    <div class="border rounded-3 p-4 text-center text-muted" style="background-color: #f8fafc; border-style: dashed !important; border-color: #cbd5e1;">
                        <i class="fas fa-file-circle-xmark fs-3 text-secondary mb-2 d-block"></i>
                        <span class="small d-block text-muted">No se adjuntó ningún archivo borrador para esta solicitud.</span>
                    </div>
                @endif

            </div>
        </div>

    </div>

</div>
@endsection
