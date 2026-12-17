{{-- Título de sección dentro de un formulario: <x-sgc::seccion-formulario titulo="Datos personales" icono="fa-id-card" ayuda="..." /> --}}
@props(['titulo', 'icono' => null, 'ayuda' => null])
<div {{ $attributes->class('ds-seccion') }}>
    @if($icono)<span class="ds-seccion-icono"><i class="fas {{ $icono }}"></i></span>@endif
    <div>
        <h3 class="ds-seccion-titulo">{{ $titulo }}</h3>
        @if($ayuda)<p class="ds-seccion-ayuda">{{ $ayuda }}</p>@endif
    </div>
</div>
