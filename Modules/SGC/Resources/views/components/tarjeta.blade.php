{{--
    Tarjeta contenedora.
    <x-sgc::tarjeta titulo="Listado" subtitulo="..." :compacta="true">
        ...contenido...
        <x-slot:acciones> botones del encabezado </x-slot:acciones>
        <x-slot:pie> paginación u otras acciones </x-slot:pie>
    </x-sgc::tarjeta>
    compacta: sin relleno interno (para tablas que llegan al borde).
--}}
@props(['titulo' => null, 'subtitulo' => null, 'compacta' => false, 'icono' => null])
<section {{ $attributes->class(['ds-tarjeta', 'ds-tarjeta-compacta' => $compacta]) }}>
    @if($titulo || isset($acciones))
        <div class="ds-tarjeta-cabecera">
            <div class="ds-tarjeta-titulos">
                @if($icono)<span class="ds-tarjeta-icono"><i class="fas {{ $icono }}"></i></span>@endif
                <div class="min-w-0">
                    @if($titulo)<h2 class="ds-tarjeta-titulo">{{ $titulo }}</h2>@endif
                    @if($subtitulo)<p class="ds-tarjeta-subtitulo">{{ $subtitulo }}</p>@endif
                </div>
            </div>
            @isset($acciones)<div class="ds-tarjeta-acciones">{{ $acciones }}</div>@endisset
        </div>
    @endif
    <div class="ds-tarjeta-cuerpo">{{ $slot }}</div>
    @isset($pie)<div class="ds-tarjeta-pie">{{ $pie }}</div>@endisset
</section>
