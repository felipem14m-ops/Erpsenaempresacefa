@extends('sgc::layouts.master')

@section('title', 'SGC • Solicitud ' . $solicitud->numero)

@section('content')
<div class="container-fluid px-0">

    <!-- ======= HEADER TITLE & ACTION ======= -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <h2 class="fw-bold text-dark mb-0" style="font-size: 26px; font-family: 'Outfit', sans-serif; letter-spacing: -0.5px;">
                    Solicitud {{ $solicitud->numero }}
                </h2>

                <!-- Status Badge -->
                @if($solicitud->estado === 'aprobada')
                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="background-color: #f0fdf4; color: #16a34a; font-size: 12.5px; border: 1px solid #dcfce7;">
                        <i class="fas fa-circle-check me-1"></i> Aprobada
                    </span>
                @elseif($solicitud->estado === 'radicada')
                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="background-color: #f1f5f9; color: #475569; font-size: 12.5px; border: 1px solid #cbd5e1;">
                        <i class="fas fa-clock me-1"></i> Radicada
                    </span>
                @elseif($solicitud->estado === 'en_revision')
                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="background-color: #fefce8; color: #ca8a04; font-size: 12.5px; border: 1px solid #fef08a;">
                        <i class="fas fa-spinner fa-spin me-1"></i> En revisión
                    </span>
                @elseif(in_array($solicitud->estado, ['rechazada', 'devuelta', 'cancelada']))
                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="background-color: #fef2f2; color: #ef4444; font-size: 12.5px; border: 1px solid #fee2e2;">
                        <i class="fas fa-circle-xmark me-1"></i> Con Observaciones
                    </span>
                @else
                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold bg-light text-secondary border">
                        {{ ucfirst($solicitud->estado) }}
                    </span>
                @endif
            </div>
            <p class="text-secondary small mb-0 mt-1" style="font-size: 13.5px;">
                Supervisión, evaluación y dictamen de trámite documental institucional.
            </p>
        </div>

        <div>
            <a href="{{ route('sgc.admin.solicitudes.index') }}" class="btn btn-white border rounded-3 px-3 py-2 fw-semibold text-secondary d-inline-flex align-items-center gap-2 shadow-2xs" style="background-color: #ffffff; font-size: 13.5px;">
                <i class="fas fa-arrow-left"></i>
                <span>Volver al Listado</span>
            </a>
        </div>
    </div>

    <!-- ======= FLASH ALERTS ======= -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border shadow-2xs p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background-color: #f0fdf4; color: #16a34a; border: 1px solid #dcfce7;">
                <i class="fas fa-circle-check fs-5"></i>
            </div>
            <div class="flex-grow-1">
                <strong class="d-block text-dark" style="font-size: 13.5px;">Operación Exitosa</strong>
                <span class="text-secondary small">{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show rounded-4 border shadow-2xs p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background-color: #fffbeb; color: #d97706; border: 1px solid #fef3c7;">
                <i class="fas fa-circle-exclamation fs-5"></i>
            </div>
            <div class="flex-grow-1">
                <strong class="d-block text-dark" style="font-size: 13.5px;">Notificación</strong>
                <span class="text-secondary small">{{ session('warning') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- ======= MAIN 2-COLUMN DETAIL GRID ======= -->
    <div class="row g-4 align-items-start">

        <!-- ======= LEFT COLUMN: INFORMACIÓN Y DICTAMEN DE LA SOLICITUD ======= -->
        <div class="col-12 col-lg-8">
            <div class="card border rounded-4 bg-white shadow-2xs p-4 mb-4">
                
                <h5 class="fw-bold text-dark mb-4" style="font-size: 17px; font-family: 'Outfit', sans-serif;">
                    Información de la Solicitud
                </h5>

                <!-- 2-Row Metadata Grid -->
                <div class="row g-4 mb-4">
                    <!-- Row 1 -->
                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1" style="font-size: 11.5px;">Número</small>
                        <span class="fw-bold text-dark font-monospace d-block" style="font-size: 14.5px;">
                            {{ $solicitud->numero }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-4">
                        <small class="text-muted fw-semibold d-block mb-1" style="font-size: 11.5px;">Tipo de Solicitud</small>
                        <span class="fw-bold text-dark text-capitalize d-block" style="font-size: 14.5px;">
                            {{ $solicitud->tipo }}
                        </span>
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
                        <span class="fw-bold d-block" style="color: #007832; font-size: 14px;">
                            {{ $solicitud->documento->codigo }} — {{ $solicitud->documento->nombre }}
                        </span>
                    @else
                        <span class="fw-bold d-block" style="color: #007832; font-size: 14px;">
                            {{ $solicitud->nombre_propuesto ?: ($solicitud->tipoDoc->nombre ?? 'Documento nuevo a crear') }}
                        </span>
                    @endif
                </div>

                <!-- Justificación de la Solicitud Box -->
                <div class="rounded-3 p-3 mb-4" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                    <small class="text-muted fw-medium d-block mb-1" style="font-size: 11.5px;">Justificación de la Solicitud</small>
                    <p class="text-secondary mb-0" style="font-size: 13.5px; line-height: 1.6; white-space: pre-wrap;">{{ $solicitud->justificacion }}</p>
                </div>

                <!-- Si el usuario puede evaluar y dictaminar la solicitud -->
                @can('resolver', $solicitud)
                    <div class="border rounded-4 p-4 mt-3" style="background-color: #f8fafc; border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="rounded-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background-color: #eaf8ea; color: #39A900;">
                                <i class="fas fa-gavel"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-0 fs-6" style="font-family: 'Outfit', sans-serif;">
                                Dictamen de Aprobación (Administrador)
                            </h5>
                        </div>

                        <form method="POST" id="formDictamenAdmin">
                            @csrf
                            <div class="mb-3">
                                <label for="observaciones_admin" class="form-label small fw-semibold text-secondary mb-1" style="font-size: 12.5px;">
                                    Observaciones / Motivo de Resolución <span class="text-danger">*</span>
                                </label>
                                <textarea name="observaciones" 
                                          id="observaciones_admin" 
                                          rows="4" 
                                          class="form-control rounded-3 p-3 bg-white border" 
                                          style="font-size: 13.5px;" 
                                          placeholder="Escriba las observaciones técnicas o comentarios de validación para el solicitante..." 
                                          required>{{ old('observaciones', $solicitud->observaciones_resp) }}</textarea>
                            </div>

                            <!-- Botones de Acción -->
                            <div class="d-flex justify-content-end align-items-center gap-3 pt-2">
                                <button type="submit" 
                                        formaction="{{ route('sgc.solicitudes.rechazar', $solicitud->id) }}" 
                                        class="btn rounded-3 px-4 py-2 fw-bold" 
                                        style="border: 1.5px solid #ef4444; color: #ef4444; background: #ffffff; font-size: 14px;"
                                        onclick="return confirm('¿Está seguro de rechazar la solicitud {{ $solicitud->numero }} con las observaciones indicadas?');">
                                    <i class="fas fa-ban me-1"></i> Rechazar Solicitud
                                </button>

                                <button type="submit" 
                                        formaction="{{ route('sgc.solicitudes.aprobar', $solicitud->id) }}" 
                                        class="btn text-white rounded-3 px-4 py-2 fw-bold shadow-xs" 
                                        style="background-color: #39A900; border: none; font-size: 14px;"
                                        onclick="return confirm('¿Está seguro de aprobar la solicitud {{ $solicitud->numero }}? El documento oficial se publicará automáticamente en el Listado Maestro.');">
                                    <i class="fas fa-check-circle me-1"></i> Aprobar y Publicar
                                </button>
                            </div>
                        </form>
                    </div>
                @else
                    <!-- Si ya fue dictaminada: Card de Dictamen -->
                    <div class="rounded-3 p-3" style="background-color: {{ $solicitud->estado === 'aprobada' ? '#f0faf0' : '#fff1f2' }}; border: 1px solid {{ $solicitud->estado === 'aprobada' ? '#c8e6c9' : 'rgba(239, 68, 68, 0.35)' }};">
                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                            <strong style="color: {{ $solicitud->estado === 'aprobada' ? '#007832' : '#b91c1c' }}; font-size: 13.5px;">
                                {{ $solicitud->estado === 'aprobada' ? 'Respuesta de Aprobación' : 'Dictamen / Observaciones de Rechazo' }}
                            </strong>
                            <small class="text-muted" style="font-size: 11.5px;">
                                Resuelto el: {{ $solicitud->fecha_resolucion ? $solicitud->fecha_resolucion->translatedFormat('d-M-Y') : ($solicitud->actualizado_en ? $solicitud->actualizado_en->translatedFormat('d-M-Y') : now()->translatedFormat('d-M-Y')) }}
                            </small>
                        </div>
                        <p class="text-dark mb-0" style="font-size: 13px; line-height: 1.55;">
                            {{ $solicitud->observaciones_resp ?: 'Solicitud procesada y validada en el marco normativo institucional del SGC.' }}
                        </p>
                    </div>
                @endcan

            </div>
        </div>

        <!-- ======= RIGHT COLUMN: BORRADOR ADJUNTO ======= -->
        <div class="col-12 col-lg-4">
            <div class="card border rounded-4 bg-white shadow-2xs p-4">
                
                <h5 class="fw-bold text-dark mb-1" style="font-size: 17px; font-family: 'Outfit', sans-serif;">
                    Borrador Adjunto
                </h5>
                <p class="text-muted small mb-4" style="font-size: 12.5px;">
                    Documento soporte cargado en la radicación
                </p>

                @if($solicitud->adjunto_ruta)
                    @php
                        $ext = strtoupper(pathinfo($solicitud->adjunto_ruta, PATHINFO_EXTENSION));
                        $filename = basename($solicitud->adjunto_ruta);
                    @endphp
                    <div class="border rounded-3 p-3 d-flex align-items-center justify-content-between bg-white" style="border-color: #e2e8f0;">
                        <div class="d-flex align-items-center gap-3 overflow-hidden me-2" style="min-width: 0;">
                            <!-- Doc Icon -->
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px; background-color: #f0fdf4; color: #16a34a; border: 1px solid #dcfce7;">
                                <i class="fas fa-file-lines fs-5"></i>
                            </div>

                            <!-- File Details -->
                            <div class="text-truncate" style="min-width: 0;">
                                <strong class="text-dark d-block text-truncate" style="font-size: 13px;" title="{{ $filename }}">
                                    {{ $filename }}
                                </strong>
                                <small class="text-muted" style="font-size: 11px;">
                                    Archivo {{ $ext }} · Borrador
                                </small>
                            </div>
                        </div>

                        <!-- Download Button -->
                        <a href="{{ route('sgc.solicitudes.download-adjunto', $solicitud->id) }}" class="btn btn-light btn-sm border rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;" title="Descargar Borrador">
                            <i class="fas fa-download text-secondary"></i>
                        </a>
                    </div>
                @else
                    <div class="border rounded-3 p-4 text-center text-muted small" style="background-color: #f8fafc; border-style: dashed !important; border-color: #cbd5e1;">
                        <i class="fas fa-file-circle-xmark fs-4 text-muted mb-2 d-block"></i>
                        No se adjuntó archivo borrador para esta solicitud.
                    </div>
                @endif

            </div>
        </div>

    </div>

</div>
@endsection
