{{--
    Tarjeta verde destacada. Parámetros: $url, $etiqueta, $icono, $valor, $boton, $texto, $suave (bool, verde claro).
--}}
<a href="{{ $url }}" class="sgc-feature{{ !empty($suave) ? ' is-soft' : '' }}">
    <div class="sgc-feature-head">
        <span class="sgc-feature-label">{{ $etiqueta }}</span>
        <span class="sgc-feature-icon"><i class="fas {{ $icono }}"></i></span>
    </div>
    <div>
        <div class="sgc-feature-row">
            <span class="sgc-feature-value">{{ $valor }}</span>
            <span class="sgc-feature-link">{{ $boton }} <i class="fas fa-arrow-right"></i></span>
        </div>
        <div class="sgc-feature-text">{{ $texto }}</div>
    </div>
</a>
