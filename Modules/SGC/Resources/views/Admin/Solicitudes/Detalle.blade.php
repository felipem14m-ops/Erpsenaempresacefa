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
                @if($solicitud->estado)
                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold {{ $solicitud->estado->badgeClass() }}" style="font-size: 12.5px;">
                        <i class="{{ $solicitud->estado->icono() }} me-1"></i> {{ $solicitud->estado->etiqueta() }}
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
    @include('sgc::partials.flash-alerts')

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
                        <span class="fw-bold text-dark d-block" style="font-size: 14.5px;">
                            {{ $solicitud->tipo?->etiqueta() ?? $solicitud->tipo }}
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

                <!-- Si el usuario puede evaluar y dictaminar la solicitud -->
                @can('resolver', $solicitud)
                    <!-- Evaluation Form (Approve or Reject with observations) — mismo diseño que Resp. Calidad -->
                    <form method="POST" id="formDictamenAdmin">
                        @csrf

                        <div class="mb-4">
                            <label class="form-label text-muted fw-medium mb-1" style="font-size: 12px;">
                                Observaciones del Dictamen (Administrador)
                            </label>
                            <textarea name="observaciones"
                                      id="observaciones_admin"
                                      class="form-control rounded-3 p-3 bg-white border"
                                      style="font-size: 13.5px; border-color: #e2e8f0;"
                                      rows="4"
                                      placeholder="Escriba observaciones o motivos de rechazo/aprobación..."
                                      required>{{ old('observaciones', $solicitud->observaciones_resp) }}</textarea>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-end align-items-center gap-3 pt-2">
                            <!-- Rechazar — SweetAlert intercepta el click desde el bloque de scripts -->
                            <button type="button"
                                    data-accion="rechazar"
                                    data-formaction="{{ route('sgc.solicitudes.rechazar', $solicitud->id) }}"
                                    class="btn rounded-3 px-4 py-2 fw-bold btn-dictamen-admin"
                                    style="border: 1.5px solid #ef4444; color: #ef4444; background: #ffffff; font-size: 14px;">
                                Rechazar Solicitud
                            </button>

                            <!-- Aprobar — SweetAlert intercepta el click desde el bloque de scripts -->
                            <button type="button"
                                    data-accion="aprobar"
                                    data-formaction="{{ route('sgc.solicitudes.aprobar', $solicitud->id) }}"
                                    class="btn text-white rounded-3 px-4 py-2 fw-bold shadow-xs btn-dictamen-admin"
                                    style="background-color: #2E6F40; border: none; font-size: 14px;">
                                Aprobar y Publicar
                            </button>
                        </div>
                    </form>
                @else
                    <!-- Si ya fue dictaminada: Card de Dictamen -->
                    <div class="rounded-3 p-3" style="background-color: {{ $solicitud->estado === 'aprobada' ? '#EAF2EC' : '#fff1f2' }}; border: 1px solid {{ $solicitud->estado === 'aprobada' ? '#B7D3BF' : 'rgba(239, 68, 68, 0.35)' }};">
                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                            <strong style="color: {{ $solicitud->estado === 'aprobada' ? '#2E6F40' : '#b91c1c' }}; font-size: 13.5px;">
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
                        $filename = $solicitud->adjunto_nombre ?? basename($solicitud->adjunto_ruta);
                    @endphp
                    <div class="border rounded-3 p-3 d-flex align-items-center justify-content-between bg-white" style="border-color: #e2e8f0;">
                        <div class="d-flex align-items-center gap-3 overflow-hidden me-2" style="min-width: 0;">
                            <!-- Doc Icon -->
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px; background-color: #EAF2EC; color: #2E6F40; border: 1px solid #EAF2EC;">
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

{{-- ======= SWEETALERT2: CONFIRMACIONES CONTEXTUALES POR TIPO DE SOLICITUD (Admin) ======= --}}
@push('scripts')
<script>
(function () {
    // ── Datos inyectados desde Blade ──────────────────────────────────────────
    const tipoSolicitud   = "{{ $solicitud->tipo?->value ?? '' }}";   // creacion | modificacion | eliminacion
    const numeroSolicitud = "{{ $solicitud->numero }}";
    const formId          = 'formDictamenAdmin';

    // ── Paleta estandarizada (espeja TipoSolicitud.php) ──────────────────────
    const COLORES = {
        creacion    : '#1A2B4C',
        modificacion: '#d97706',
        eliminacion : '#dc2626',
        rechazo     : '#ef4444',
        cancelar    : '#6b7280',
    };

    // ── Configuraciones SweetAlert por tipo × acción ─────────────────────────
    const swConfig = {
        creacion: {
            aprobar: {
                icon : 'question',
                title: '¿Publicar en Listado Maestro?',
                html : 'El documento <strong>' + numeroSolicitud + '</strong> será publicado como '
                     + '<strong>nuevo registro</strong> en el Listado Maestro del SGC.'
                     + '<br><small class="text-muted mt-1 d-block">Esta acción no se puede deshacer.</small>',
                confirmButtonColor: COLORES.creacion,
                confirmButtonText : '<i class="fas fa-upload me-1"></i> Sí, publicar',
                iconColor         : COLORES.creacion,
            },
            rechazar: {
                icon : 'warning',
                title: '¿Rechazar solicitud?',
                html : 'La solicitud <strong>' + numeroSolicitud + '</strong> quedará '
                     + '<strong>rechazada</strong> con las observaciones indicadas.'
                     + '<br><small class="text-muted mt-1 d-block">El solicitante será notificado del resultado.</small>',
                confirmButtonColor: COLORES.rechazo,
                confirmButtonText : '<i class="fas fa-ban me-1"></i> Sí, rechazar',
                iconColor         : COLORES.rechazo,
            },
        },
        modificacion: {
            aprobar: {
                icon : 'question',
                title: '¿Publicar versión actualizada?',
                html : 'Se publicará la nueva versión del documento <strong>' + numeroSolicitud + '</strong> '
                     + 'en el Listado Maestro y la versión actual quedará marcada como '
                     + '<strong style="color:#dc2626">Obsoleta</strong>.'
                     + '<br><small class="text-muted mt-1 d-block">Esta acción no se puede deshacer.</small>',
                confirmButtonColor: COLORES.modificacion,
                confirmButtonText : '<i class="fas fa-rotate me-1"></i> Sí, publicar y obsoletar',
                iconColor         : COLORES.modificacion,
            },
            rechazar: {
                icon : 'warning',
                title: '¿Rechazar solicitud?',
                html : 'La solicitud <strong>' + numeroSolicitud + '</strong> quedará '
                     + '<strong>rechazada</strong> con las observaciones indicadas.'
                     + '<br><small class="text-muted mt-1 d-block">El solicitante será notificado del resultado.</small>',
                confirmButtonColor: COLORES.rechazo,
                confirmButtonText : '<i class="fas fa-ban me-1"></i> Sí, rechazar',
                iconColor         : COLORES.rechazo,
            },
        },
        eliminacion: {
            aprobar: {
                icon : 'warning',
                title: '¿Obsoletar el documento?',
                html : 'El documento asociado a la solicitud <strong>' + numeroSolicitud + '</strong> '
                     + 'será marcado como <strong style="color:#dc2626">Obsoleto</strong> '
                     + 'y retirado del Listado Maestro vigente.'
                     + '<br><small class="text-muted mt-1 d-block">Esta acción no se puede deshacer.</small>',
                confirmButtonColor: COLORES.eliminacion,
                confirmButtonText : '<i class="fas fa-trash-can me-1"></i> Sí, obsoletar',
                iconColor         : COLORES.eliminacion,
            },
            rechazar: {
                icon : 'warning',
                title: '¿Rechazar solicitud?',
                html : 'La solicitud <strong>' + numeroSolicitud + '</strong> quedará '
                     + '<strong>rechazada</strong> con las observaciones indicadas.'
                     + '<br><small class="text-muted mt-1 d-block">El solicitante será notificado del resultado.</small>',
                confirmButtonColor: COLORES.rechazo,
                confirmButtonText : '<i class="fas fa-ban me-1"></i> Sí, rechazar',
                iconColor         : COLORES.rechazo,
            },
        },
    };

    // ── Interceptar clicks de los botones de dictamen ─────────────────────────
    document.querySelectorAll('.btn-dictamen-admin').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const accion     = this.dataset.accion;         // 'aprobar' | 'rechazar'
            const formAction = this.dataset.formaction;

            // Obtener configuración según tipo de solicitud y acción
            const cfg = (swConfig[tipoSolicitud] && swConfig[tipoSolicitud][accion])
                ? swConfig[tipoSolicitud][accion]
                : {
                    icon : 'question',
                    title: '¿Confirmar acción?',
                    html : '¿Desea continuar con esta acción sobre la solicitud <strong>' + numeroSolicitud + '</strong>?',
                    confirmButtonColor: '#2E6F40',
                    confirmButtonText : 'Sí, continuar',
                };

            Swal.fire({
                icon             : cfg.icon,
                title            : cfg.title,
                html             : cfg.html,
                iconColor        : cfg.iconColor ?? cfg.confirmButtonColor,
                confirmButtonColor: cfg.confirmButtonColor,
                confirmButtonText: cfg.confirmButtonText,
                showCancelButton : true,
                cancelButtonText : '<i class="fas fa-times me-1"></i> Cancelar',
                cancelButtonColor: COLORES.cancelar,
                reverseButtons   : true,
                focusCancel      : true,
                customClass      : {
                    confirmButton: 'px-4',
                    cancelButton : 'px-4',
                },
            }).then(function (result) {
                if (result.isConfirmed) {
                    const form = document.getElementById(formId);
                    if (form) {
                        form.action = formAction;
                        form.submit();
                    }
                }
            });
        });
    });
})();
</script>
@endpush
