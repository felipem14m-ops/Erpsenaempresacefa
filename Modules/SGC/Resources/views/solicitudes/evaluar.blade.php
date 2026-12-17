@extends('sgc::layouts.app')

@section('title', 'SGC • Revisión Solicitud ' . $solicitud->numero)

@section('content')
<div class="container-fluid px-0">

    @php
        $userRolName = strtolower(auth()->user()->rol->nombre ?? '');
        $isAdmin = auth()->check() && (auth()->user()->rol_id == 1 || auth()->user()->hasSuperAdmin() || str_contains($userRolName, 'admin'));
        $volverUrl = $isAdmin ? route('sgc.admin.solicitudes.index') : route('sgc.solicitudes.index');
    @endphp

    <!-- ======= PAGE HEADER ======= -->
    <x-sgc::encabezado-pagina :titulo="'Revisión de la solicitud ' . $solicitud->numero" subtitulo="Revisa la justificación, los datos técnicos y el borrador antes de emitir el dictamen." icono="fa-file-signature" :volver="$volverUrl">
        <x-slot:detalle>
            @if($solicitud->estado)
                <span class="badge rounded-pill {{ $solicitud->estado->badgeClass() }}">
                    <i class="{{ $solicitud->estado->icono() }} me-1"></i> {{ $solicitud->estado->etiqueta() }}
                </span>
            @endif
        </x-slot:detalle>
    </x-sgc::encabezado-pagina>

    <!-- ======= FLASH MESSAGES ======= -->
    @include('sgc::layouts.partials.alertas')

    {{-- ======= HU-07 E7: BANNER DE SOLICITUD YA DICTAMINADA (transición no permitida) ======= --}}
    @if($solicitud->estaResuelta())
        <div class="alert alert-warning alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-start gap-3" role="alert">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 ds-sq-40 ds-bg-amber-soft ds-text-amber">
                <i class="fas fa-lock fs-5"></i>
            </div>
            <div class="flex-grow-1">
                <strong class="d-block text-dark ds-fs-base ds-font-heading">
                    Solicitud ya dictaminada &mdash; No se pueden saltar estados
                </strong>
                <span class="text-secondary small d-block mt-1">
                    Esta solicitud fue resuelta el
                    <strong>{{ $solicitud->fecha_resolucion ? $solicitud->fecha_resolucion->translatedFormat('d-M-Y') : $solicitud->actualizado_en?->translatedFormat('d-M-Y') }}</strong>
                    con estado
                    @if($solicitud->estado)
                        <span class="badge rounded-pill px-2.5 py-1 {{ $solicitud->estado->badgeClass() }} fw-semibold ds-fs-xs">
                            <i class="{{ $solicitud->estado->icono() }} me-1"></i> {{ $solicitud->estado->etiqueta() }}
                        </span>
                    @endif.
                    Las transiciones permitidas son: <em>Radicada &rarr; En Revisi&oacute;n &rarr; Aprobada / Rechazada</em>.
                    El formulario de dictamen est&aacute; deshabilitado para esta solicitud.
                </span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- ======= MAIN 2-COLUMN EVALUATION GRID ======= --}}
    <div class="row g-4 align-items-start">
        
        <!-- ======= LEFT COLUMN: DETALLES Y DICTAMEN ======= -->
        <div class="col-12 col-lg-8">
            <div class="card border rounded-4 bg-white shadow-xs p-4">
                
                <h5 class="fw-bold text-dark mb-4 ds-fs-lg ds-font-heading">
                    Detalles de la Solicitud {{ $solicitud->numero }}
                </h5>

                <!-- Metadata Grid (2 Columns x 3 Rows) -->
                <div class="row g-4 mb-4">
                    <!-- Row 1 -->
                    <div class="col-12 col-sm-6">
                        <small class="text-muted fw-bold d-block mb-1 ds-fs-xs ds-track text-uppercase">
                            Tipo de Solicitud
                        </small>
                        <span class="fw-bold text-dark d-block ds-fs-md">
                            {{ $solicitud->tipo?->etiqueta() ?? ($solicitud->tipo?->value ?? '') }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-6">
                        <small class="text-muted fw-bold d-block mb-1 ds-fs-xs ds-track text-uppercase">
                            Solicitante
                        </small>
                        <span class="fw-bold text-dark d-block ds-fs-md">
                            {{ $solicitud->solicitante->nombre_completo ?? ($solicitud->solicitante->nombre_usuario ?? 'No registrado') }}
                        </span>
                    </div>

                    <!-- Row 2 -->
                    <div class="col-12 col-sm-6">
                        <small class="text-muted fw-bold d-block mb-1 ds-fs-xs ds-track text-uppercase">
                            Área
                        </small>
                        <span class="fw-bold text-dark d-block ds-fs-md">
                            {{ $solicitud->area->nombre ?? ($solicitud->documento->area->nombre ?? 'Agroindustrial') }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-6">
                        <small class="text-muted fw-bold d-block mb-1 ds-fs-xs ds-track text-uppercase">
                            Proceso
                        </small>
                        <span class="fw-bold text-dark d-block ds-fs-md">
                            {{ $solicitud->proceso->nombre ?? ($solicitud->documento->proceso->nombre ?? 'Calidad') }}
                        </span>
                    </div>

                    <!-- Row 3 -->
                    <div class="col-12 col-sm-6">
                        <small class="text-muted fw-bold d-block mb-1 ds-fs-xs ds-track text-uppercase">
                            Fecha Radicación
                        </small>
                        <span class="fw-bold text-dark d-block ds-fs-md">
                            {{ $solicitud->fecha_radicacion ? $solicitud->fecha_radicacion->translatedFormat('d-M-Y') : ($solicitud->creado_en ? $solicitud->creado_en->translatedFormat('d-M-Y') : '18-Ene-2024') }}
                        </span>
                    </div>

                    <div class="col-12 col-sm-6">
                        <small class="text-muted fw-bold d-block mb-1 ds-fs-xs ds-track text-uppercase">
                            Estado Actual
                        </small>
                        <div>
                            @if($solicitud->estado)
                                <span class="badge rounded-pill px-2.5 py-1 {{ $solicitud->estado->badgeClass() }} fw-semibold ds-fs-sm">
                                    <i class="{{ $solicitud->estado->icono() }} me-1"></i> {{ $solicitud->estado->etiqueta() }}
                                </span>
                            @endif
                        </div>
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

                @can('resolver', $solicitud)
                    <!-- Evaluation Form (Approve or Reject with observations) -->
                    <form method="POST" id="formEvaluacionSolicitud">
                        @csrf
                        
                        <div class="mb-4">
                            <label class="form-label text-muted fw-medium mb-1 ds-fs-sm">
                                Observaciones del Dictamen {{ $isAdmin ? '(Administrador)' : '(Responsable de Calidad)' }}
                            </label>
                            <textarea name="observaciones" 
                                      id="input_observaciones" 
                                      class="form-control rounded-3 p-3 bg-white border ds-fs-base ds-border-line" 
                                      
                                      rows="4" 
                                      placeholder="Escriba observaciones o motivos de rechazo/aprobación...">{{ old('observaciones', $solicitud->observaciones_resp) }}</textarea>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-end align-items-center gap-3 pt-2">
                            <!-- Enviar a Revisión Button (si está radicada) -->
                            @if($solicitud->esRadicada())
                                <button type="submit" 
                                        formaction="{{ route('sgc.solicitudes.enviar-revision', $solicitud->id) }}" 
                                        class="btn rounded-3 px-3 py-2 fw-bold ds-text-amber bg-white ds-fs-base" 
                                        style="border: 1.5px solid #d97706;">
                                    <i class="fas fa-clock-rotate-left me-1"></i> Enviar a Revisión
                                </button>
                            @endif

                            <!-- Reject Button — SweetAlert intercepta el click desde el bloque de scripts -->
                            <button type="button" 
                                    data-accion="rechazar"
                                    data-formaction="{{ route('sgc.solicitudes.rechazar', $solicitud->id) }}"
                                    class="btn rounded-3 px-4 py-2 fw-bold btn-dictamen ds-text-danger bg-white ds-fs-base" 
                                    style="border: 1.5px solid #ef4444;">
                                Rechazar Solicitud
                            </button>

                            <!-- Approve Button — SweetAlert intercepta el click desde el bloque de scripts -->
                            <button type="button" 
                                    data-accion="aprobar"
                                    data-formaction="{{ route('sgc.solicitudes.aprobar', $solicitud->id) }}"
                                    class="btn text-white rounded-3 px-4 py-2 fw-bold shadow-xs btn-dictamen ds-fs-base" 
                                    style="background-color: #2E6F40; border: none;">
                                Aprobar Solicitud
                            </button>
                        </div>

                    </form>
                @else
                    <!-- Si ya fue dictaminada o el usuario no está asignado: Panel de Solo Lectura -->
                    @if(!empty($solicitud->observaciones_resp))
                        <div class="rounded-3 p-3 mt-3" style="background-color: {{ $solicitud->esAprobada() ? '#EAF2EC' : '#fff1f2' }}; border: 1px solid {{ $solicitud->esAprobada() ? '#B7D3BF' : 'rgba(239, 68, 68, 0.35)' }};">
                            <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                                <strong style="color: {{ $solicitud->esAprobada() ? '#2E6F40' : '#b91c1c' }}; font-size: 13.5px;">
                                    {{ $solicitud->esAprobada() ? 'Respuesta de Aprobación' : 'Dictamen / Observaciones de Rechazo' }}
                                </strong>
                                <small class="text-muted ds-fs-xs">
                                    Resuelto el: {{ $solicitud->fecha_resolucion ? $solicitud->fecha_resolucion->translatedFormat('d-M-Y') : ($solicitud->actualizado_en ? $solicitud->actualizado_en->translatedFormat('d-M-Y') : now()->translatedFormat('d-M-Y')) }}
                                </small>
                            </div>
                            <p class="text-dark mb-0 ds-fs-base ds-leading">
                                {{ $solicitud->observaciones_resp }}
                            </p>
                        </div>
                    @endif
                @endcan

            </div>
        </div>

        <!-- ======= RIGHT COLUMN: BORRADOR ADJUNTO ======= -->
        <div class="col-12 col-lg-4">
            <div class="card border rounded-4 bg-white shadow-xs p-4">
                
                <h5 class="fw-bold text-dark mb-3 ds-fs-lg ds-font-heading">
                    Borrador Adjunto
                </h5>

                @if($solicitud->adjunto_ruta)
                    @php
                        $adjuntoName = $solicitud->adjunto_nombre
                            ?? basename($solicitud->adjunto_ruta);
                        $ext = strtoupper(pathinfo($adjuntoName, PATHINFO_EXTENSION));
                    @endphp
                    <div class="border rounded-3 p-3 d-flex align-items-center justify-content-between bg-white ds-border-line">
                        <div class="d-flex align-items-center gap-3 overflow-hidden me-2 min-w-0">
                            <!-- Doc Icon -->
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 ds-sq-42 ds-bg-green-soft ds-text-green" style="border: 1px solid #EAF2EC;">
                                <i class="fas fa-file-lines fs-5"></i>
                            </div>
                            <!-- File Details -->
                            <div class="text-truncate min-w-0">
                                <strong class="text-dark d-block text-truncate ds-fs-base" title="{{ $adjuntoName }}">
                                    {{ $adjuntoName }}
                                </strong>
                                <small class="text-muted ds-fs-xs">
                                    Archivo {{ $ext }} · Borrador
                                </small>
                            </div>
                        </div>
                        <!-- Download Button -->
                        <a href="{{ route('sgc.solicitudes.download-adjunto', $solicitud->id) }}" class="btn btn-light btn-sm border rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 ds-sq-36" title="Descargar Borrador">
                            <i class="fas fa-download text-secondary"></i>
                        </a>
                    </div>
                @else
                    <div class="border rounded-3 p-4 text-center text-muted small ds-bg-muted ds-border-strong" style="border-style: dashed !important;">
                        <i class="fas fa-file-circle-xmark fs-4 text-muted mb-2 d-block"></i>
                        No se adjuntó archivo borrador para esta solicitud.
                    </div>
                @endif

            </div>
        </div>

    </div>

</div>
@endsection

{{-- ======= SWEETALERT2: CONFIRMACIONES CONTEXTUALES POR TIPO DE SOLICITUD ======= --}}
@push('scripts')
<script>
(function () {
    // ── Datos inyectados desde Blade ──────────────────────────────────────────
    const tipoSolicitud   = "{{ $solicitud->tipo?->value ?? '' }}";   // creacion | modificacion | eliminacion
    const numeroSolicitud = "{{ $solicitud->numero }}";
    const formId          = 'formEvaluacionSolicitud';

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
                     + '<strong class="ds-text-danger">Obsoleta</strong>.'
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
                     + 'será marcado como <strong class="ds-text-danger">Obsoleto</strong> '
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
    document.querySelectorAll('.btn-dictamen').forEach(function (btn) {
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
