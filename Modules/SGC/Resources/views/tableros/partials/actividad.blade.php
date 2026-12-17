{{-- Actividad reciente de la bitácora. Parámetro: $bitacora --}}
<section class="dsh-card h-100">
    <div class="dsh-card-head">
        <div>
            <h2 class="dsh-card-title">Actividad reciente</h2>
            <p class="dsh-card-sub">Últimos movimientos registrados en la bitácora</p>
        </div>
        <a href="{{ route('sgc.trazabilidad.index') }}" class="dsh-link">Bitácora <i class="fas fa-arrow-right"></i></a>
    </div>
    <ol class="dsh-feed">
        @forelse($bitacora ?? [] as $bit)
            @php $dsUsr = $bit->usuario->nombre_completo ?? ($bit->usuario->nombre_usuario ?? 'Usuario'); @endphp
            <li>
                <span class="dsh-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($dsUsr, 0, 1)) }}</span>
                <div class="dsh-feed-body">
                    <p><strong>{{ $dsUsr }}</strong> {{ $bit->descripcion ?? $bit->accion }}</p>
                    <time>{{ $bit->creado_en ? $bit->creado_en->locale('es')->diffForHumans() : 'Reciente' }}</time>
                </div>
            </li>
        @empty
            <li class="dsh-empty"><i class="fas fa-wave-square"></i> Sin eventos recientes en la bitácora.</li>
        @endforelse
    </ol>
</section>
