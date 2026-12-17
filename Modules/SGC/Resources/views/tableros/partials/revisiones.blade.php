{{-- Documentos vigentes vencidos o por revisar. Parámetro: $proximosVencer --}}
<section class="dsh-card h-100">
    <div class="dsh-card-head">
        <div>
            <h2 class="dsh-card-title">Revisiones programadas</h2>
            <p class="dsh-card-sub">Vencidas o en los próximos 30 días</p>
        </div>
        <a href="{{ route('sgc.documentos.index') }}" class="dsh-link">Documentos <i class="fas fa-arrow-right"></i></a>
    </div>
    <ul class="dsh-list">
        @forelse($proximosVencer ?? [] as $doc)
            @php
                $dsDias = (int) today()->diffInDays($doc->fecha_proxima_revision, false);
                $dsTono = $dsDias < 0 ? 'rose' : ($dsDias <= 7 ? 'amber' : 'green');
                $dsTexto = $dsDias < 0 ? 'Vencido hace ' . abs($dsDias) . ' d' : ($dsDias === 0 ? 'Vence hoy' : 'En ' . $dsDias . ' d');
            @endphp
            <li>
                <span class="dsh-code">{{ $doc->codigo }}</span>
                <div class="dsh-list-body">
                    <strong title="{{ $doc->nombre }}">{{ $doc->nombre }}</strong>
                    <span>{{ $doc->area->nombre ?? 'Sin área' }} · {{ $doc->fecha_proxima_revision->format('d/m/Y') }}</span>
                </div>
                <span class="dsh-pill is-{{ $dsTono }}">{{ $dsTexto }}</span>
            </li>
        @empty
            <li class="dsh-empty"><i class="fas fa-calendar-check"></i> No hay revisiones pendientes en los próximos 30 días.</li>
        @endforelse
    </ul>
</section>
