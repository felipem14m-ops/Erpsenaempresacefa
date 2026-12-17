{{--
    Indicador. Parámetros: $etiqueta, $valor, $icono, $tono ('green'|'navy'|'amber'|'rose'|'slate'),
    $ayuda (opcional), $url (opcional), $progreso (0-100, opcional), $alerta (bool, opcional).
--}}
@php $dsTag = !empty($url) ? 'a' : 'div'; @endphp
<{{ $dsTag }} @if(!empty($url)) href="{{ $url }}" @endif class="dsh-stat is-{{ $tono ?? 'green' }}{{ !empty($alerta) ? ' has-alert' : '' }}">
    <div class="dsh-stat-top">
        <span class="dsh-stat-label">{{ $etiqueta }}</span>
        <span class="dsh-stat-icon"><i class="fas {{ $icono }}"></i></span>
    </div>
    <div class="dsh-stat-value" data-count="{{ (int) $valor }}">{{ $valor }}</div>
    @isset($progreso)
        <div class="dsh-stat-bar"><span style="width: {{ max(0, min(100, (int) $progreso)) }}%"></span></div>
    @endisset
    @if(!empty($ayuda))
        <div class="dsh-stat-hint">{{ $ayuda }}</div>
    @endif
</{{ $dsTag }}>
