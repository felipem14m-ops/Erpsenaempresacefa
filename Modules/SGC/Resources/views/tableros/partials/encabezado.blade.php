{{--
    Encabezado de los tableros. Parámetros:
    $rol (etiqueta del rol), $icono, $titulo, $texto, $acciones (lista de ['url', 'icono', 'texto', 'principal' => bool]).
--}}
@php
    $dsHora = now('America/Bogota')->hour;
    $dsSaludo = $dsHora < 12 ? 'Buenos días' : ($dsHora < 19 ? 'Buenas tardes' : 'Buenas noches');
    $dsNombre = Auth::user()->nombre_completo ?? (Auth::user()->nombre_usuario ?? '');
    $dsPrimer = \Illuminate\Support\Str::of($dsNombre)->trim()->explode(' ')->first();
    $dsFecha = \Illuminate\Support\Str::ucfirst(now('America/Bogota')->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY'));
@endphp
<header class="dsh-head">
    <div class="dsh-head-main">
        <div class="dsh-head-meta">
            <span class="dsh-role"><i class="fas {{ $icono }}"></i> {{ $rol }}</span>
            <span class="dsh-date"><i class="far fa-calendar"></i> {{ $dsFecha }}</span>
        </div>
        <h1 class="dsh-title">{{ $dsSaludo }}{{ $dsPrimer ? ', ' . $dsPrimer : '' }}</h1>
        <p class="dsh-text">{{ $texto }}</p>
    </div>
    <div class="dsh-head-actions">
        @foreach($acciones ?? [] as $a)
            <a href="{{ $a[0] }}" class="btn {{ !empty($a['principal']) ? 'btn-sgc-primary' : 'btn-outline-secondary' }}">
                <i class="fas {{ $a[1] }}"></i> {{ $a[2] }}
            </a>
        @endforeach
    </div>
</header>
