@extends('sgc::layouts.app')

@section('title', 'SGC • Historial de Reportes')

@section('content')
<x-sgc::encabezado-pagina titulo="Historial de Reportes" subtitulo="Reportes generados, del más reciente al más antiguo." icono="fa-file-lines">
    <x-slot:acciones>
        <a href="{{ route('sgc.reportes.index') }}" class="btn btn-outline-secondary px-3 py-2">
        <i class="fas fa-arrow-left me-1"></i> Volver a Reportes
        </a>
    </x-slot:acciones>
</x-sgc::encabezado-pagina>

@include('sgc::layouts.partials.alertas')

<div class="card border rounded-4 bg-white shadow-sm overflow-hidden mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 ds-fs-base">
            <thead class="table-light">
                <tr>
                    <th class="ps-4 py-3">Fecha</th>
                    <th class="py-3">Tipo</th>
                    <th class="py-3">Formato</th>
                    <th class="py-3">Filtros</th>
                    <th class="py-3">Usuario</th>
                    <th class="py-3">Resultado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($historial as $reporte)
                    @php
                        $filtros = collect($reporte->filtros)->except(['tipo', 'formato'])
                            ->filter(fn ($valor) => $valor !== null && $valor !== '');
                    @endphp
                    <tr>
                        <td class="ps-4 text-nowrap">{{ $reporte->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ \Modules\SGC\Enums\TipoReporte::tryFrom($reporte->tipo)?->etiqueta() ?? $reporte->tipo }}</td>
                        <td>{{ strtoupper($reporte->formato) }}</td>
                        <td>
                            @forelse($filtros as $nombre => $valor)
                                <span class="badge bg-light text-dark border">{{ str_replace('_', ' ', $nombre) }}: {{ $valor }}</span>
                            @empty
                                <span class="text-muted">Sin filtros</span>
                            @endforelse
                        </td>
                        <td>{{ $reporte->generador?->full_name ?? 'Sin usuario' }}</td>
                        <td>{{ ucfirst($reporte->resultado) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-0">
    <x-sgc::estado-vacio icono="fa-inbox" titulo="Aún no se han generado reportes." />
</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white border-top px-4 py-3">
        {{ $historial->links('sgc::layouts.partials.paginacion') }}
    </div>
</div>
@endsection
