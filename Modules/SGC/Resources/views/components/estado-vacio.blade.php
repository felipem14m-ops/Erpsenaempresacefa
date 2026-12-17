{{-- Estado vacío: <x-sgc::estado-vacio icono="fa-inbox" titulo="Sin resultados" texto="..."> acciones </x-sgc::estado-vacio> --}}
@props(['icono' => 'fa-inbox', 'titulo', 'texto' => null])
<div {{ $attributes->class('ds-vacio') }}>
    <span class="ds-vacio-icono"><i class="fas {{ $icono }}"></i></span>
    <strong class="ds-vacio-titulo">{{ $titulo }}</strong>
    @if($texto)<p class="ds-vacio-texto">{{ $texto }}</p>@endif
    @if(trim($slot) !== '')<div class="ds-vacio-acciones">{{ $slot }}</div>@endif
</div>
