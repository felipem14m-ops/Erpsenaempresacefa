{{--
    Barra de filtros (consulta automática con autofiltro.js).
    <x-sgc::barra-filtros :accion="route('...')" :limpiar="$hayFiltros ? route('...') : null"> campos en .col-* </x-sgc::barra-filtros>
--}}
@props(['accion', 'limpiar' => null])
<form method="GET" action="{{ $accion }}" {{ $attributes->class('ds-filtros') }} role="search">
    <div class="row g-3 align-items-end">
        {{ $slot }}
        <div class="col-auto">
            <button type="submit" class="btn btn-sgc-primary sgc-btn-filtrar"><i class="fas fa-filter"></i> Filtrar</button>
        </div>
    </div>
    @if($limpiar)
        <div class="ds-filtros-pie">
            <a href="{{ $limpiar }}" class="btn btn-sm btn-outline-secondary sgc-btn-limpiar"><i class="fas fa-rotate-left"></i> Limpiar filtros</a>
        </div>
    @endif
</form>
