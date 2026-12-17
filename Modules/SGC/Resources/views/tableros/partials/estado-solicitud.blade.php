{{-- Insignia de estado de solicitud. Parámetros: $estado (EstadoSolicitud|null), $lider (bool) --}}
@if($estado)
    <span class="dsh-badge is-{{ $estado->value }}">
        <span class="dsh-dot"></span>{{ !empty($lider) ? $estado->etiquetaLider() : $estado->etiqueta() }}
    </span>
@endif
