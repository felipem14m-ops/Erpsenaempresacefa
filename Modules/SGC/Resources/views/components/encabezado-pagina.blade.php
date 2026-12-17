{{--
    Encabezado estándar de cada pantalla.
    <x-sgc::encabezado-pagina titulo="Gestión de usuarios" subtitulo="..." icono="fa-users" :volver="route('...')">
        <x-slot:detalle> insignias o datos junto al título (opcional) </x-slot:detalle>
        <x-slot:acciones> botones </x-slot:acciones>
    </x-sgc::encabezado-pagina>
--}}
@props(['titulo', 'subtitulo' => null, 'icono' => null, 'volver' => null])
<header {{ $attributes->class('ds-pagina') }}>
    <div class="ds-pagina-principal">
        @if($volver)
            <a href="{{ $volver }}" class="ds-pagina-volver" aria-label="Volver" title="Volver"><i class="fas fa-arrow-left"></i></a>
        @endif
        @if($icono)
            <span class="ds-pagina-icono" aria-hidden="true"><i class="fas {{ $icono }}"></i></span>
        @endif
        <div class="min-w-0">
            <div class="ds-pagina-linea">
                <h1 class="ds-pagina-titulo">{{ $titulo }}</h1>
                {{ $detalle ?? '' }}
            </div>
            @if($subtitulo)<p class="ds-pagina-subtitulo">{{ $subtitulo }}</p>@endif
        </div>
    </div>
    @isset($acciones)
        <div class="ds-pagina-acciones">{{ $acciones }}</div>
    @endisset
</header>
