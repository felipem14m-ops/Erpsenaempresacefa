{{--
    Saludo principal de los dashboards (tema verde).
    Parámetros: $panel (texto de la etiqueta), $acento (segunda línea del título en verde),
    $texto (descripción), $acciones (lista de ['url', 'icono', 'texto', 'principal' => bool]).
--}}
@php
    $sgcHora = now('America/Bogota')->hour;
    $sgcSaludo = $sgcHora < 12 ? 'Buenos días' : ($sgcHora < 19 ? 'Buenas tardes' : 'Buenas noches');
    $sgcNombre = Auth::user()->nombre_completo ?? (Auth::user()->nombre_usuario ?? '');
    $sgcPrimerNombre = \Illuminate\Support\Str::of($sgcNombre)->trim()->explode(' ')->first();
@endphp
<section class="sgc-hero">
    <span class="sgc-hero-eyebrow"><i class="fas fa-leaf"></i> {{ $panel }}</span>
    <h1 class="sgc-hero-title">
        {{ $sgcSaludo }}{{ $sgcPrimerNombre ? ', ' . $sgcPrimerNombre : '' }}.
        <span class="sgc-hero-accent">{{ $acento }}</span>
    </h1>
    <p class="sgc-hero-text">{{ $texto }}</p>
    <div class="sgc-hero-actions">
        @foreach($acciones ?? [] as $accion)
            <a href="{{ $accion[0] }}" class="btn {{ !empty($accion['principal']) ? 'btn-sgc-primary' : 'btn-light' }}">
                <i class="fas {{ $accion[1] }}"></i> {{ $accion[2] }}
            </a>
        @endforeach
    </div>
</section>
