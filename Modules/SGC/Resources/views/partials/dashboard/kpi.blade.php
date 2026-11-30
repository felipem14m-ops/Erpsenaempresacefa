{{--
    Tarjeta de cifra. Parámetros: $url (opcional), $icono, $tono ('', 'is-blue', 'is-navy', 'is-amber', 'is-rose'),
    $valor, $etiqueta, $ayuda.
--}}
@php $sgcKpiTag = !empty($url) ? 'a' : 'div'; @endphp
<{{ $sgcKpiTag }} @if(!empty($url)) href="{{ $url }}" @endif class="sgc-kpi">
    <div class="sgc-kpi-top">
        <span class="sgc-kpi-icon {{ $tono ?? '' }}"><i class="fas {{ $icono }}"></i></span>
        @if(!empty($url))<i class="fas fa-arrow-up-right-from-square sgc-kpi-arrow"></i>@endif
    </div>
    <div class="sgc-kpi-value">{{ $valor }}</div>
    <div class="sgc-kpi-label">{{ $etiqueta }}</div>
    <div class="sgc-kpi-hint">{{ $ayuda }}</div>
</{{ $sgcKpiTag }}>
