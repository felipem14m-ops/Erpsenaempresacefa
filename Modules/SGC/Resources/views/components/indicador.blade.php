{{--
    Indicador numérico para la parte superior de los módulos.
    <x-sgc::indicador etiqueta="Vigentes" :valor="$total" icono="fa-file" tono="verde" ayuda="..." :url="route('...')" :activo="true" />
    tono: verde | azul | ambar | rojo | gris · activo: resalta el indicador que corresponde al filtro aplicado.
--}}
@props(['etiqueta', 'valor' => 0, 'icono' => 'fa-chart-simple', 'tono' => 'verde', 'ayuda' => null, 'url' => null, 'activo' => false])
@php $etiquetaHtml = $url ? 'a' : 'div'; @endphp
<{{ $etiquetaHtml }} @if($url) href="{{ $url }}" @endif {{ $attributes->class(['ds-indicador', 'is-' . $tono, 'is-activo' => $activo]) }}>
    <span class="ds-indicador-icono"><i class="fas {{ $icono }}"></i></span>
    <span class="ds-indicador-datos">
        <span class="ds-indicador-valor" @if(is_numeric($valor)) data-count="{{ (int) $valor }}" @endif>{{ $valor }}</span>
        <span class="ds-indicador-etiqueta">{{ $etiqueta }}</span>
        @if($ayuda)<span class="ds-indicador-ayuda">{{ $ayuda }}</span>@endif
    </span>
</{{ $etiquetaHtml }}>
