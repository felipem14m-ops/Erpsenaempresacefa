@extends('sgc::layouts.app')

@section('title', 'SGC • Dashboard Administrador')

@section('content')
@php
    $dsDocTotal = array_sum($docsPorEstado ?? []);
    $dsSolTotal = array_sum($solPorEstado ?? []);
    $dsDocEstados = [
        'vigente' => ['Vigentes', 'green'], 'en_revision' => ['En revisión', 'amber'],
        'borrador' => ['Borradores', 'navy'], 'obsoleto' => ['Obsoletos', 'slate'],
    ];
    $dsSolEstados = [
        'radicada' => ['Radicadas', 'navy'], 'en_revision' => ['En revisión', 'amber'],
        'aprobada' => ['Aprobadas', 'green'], 'rechazada' => ['Rechazadas', 'rose'],
    ];
    $dsMaxArea = max(1, (int) (($docsPorArea ?? collect())->max('vigentes_count') ?? 1));
@endphp
<div class="dsh">

    @include('sgc::tableros.partials.encabezado', [
        'rol' => 'Administrador del sistema', 'icono' => 'fa-shield-halved',
        'texto' => 'Gobierna la estructura documental, los usuarios y los permisos, y vigila la salud del Sistema de Gestión de Calidad.',
        'acciones' => [
            [route('sgc.documentos.index'), 'fa-file-circle-plus', 'Gestionar documentos', 'principal' => true],
            [route('sgc.reportes.index'), 'fa-chart-column', 'Reportes'],
        ],
    ])

    @include('sgc::layouts.partials.alertas')

    {{-- Indicadores clave --}}
    <div class="dsh-stats">
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Documentos vigentes', 'valor' => $metricVigentes ?? 0, 'icono' => 'fa-file-shield', 'tono' => 'green',
            'url' => route('sgc.documentos.index'),
            'progreso' => $dsDocTotal ? round(($metricVigentes ?? 0) * 100 / $dsDocTotal) : 0,
            'ayuda' => ($dsDocTotal ? round(($metricVigentes ?? 0) * 100 / $dsDocTotal) : 0) . '% del listado maestro',
        ])
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Solicitudes en trámite', 'valor' => $metricPendientes ?? 0, 'icono' => 'fa-inbox', 'tono' => 'amber',
            'url' => route('sgc.admin.solicitudes.index'), 'ayuda' => 'Radicadas o en revisión',
        ])
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Revisiones próximas', 'valor' => $metricProximosVencer ?? 0, 'icono' => 'fa-calendar-day',
            'tono' => ($metricVencidos ?? 0) > 0 ? 'rose' : 'navy', 'alerta' => ($metricVencidos ?? 0) > 0,
            'url' => route('sgc.documentos.index'),
            'ayuda' => ($metricVencidos ?? 0) > 0 ? ($metricVencidos . ' vencida(s) sin revisar') : 'Próximos 30 días',
        ])
        @include('sgc::tableros.partials.stat', [
            'etiqueta' => 'Usuarios activos', 'valor' => $metricUsuarios ?? 0, 'icono' => 'fa-users', 'tono' => 'slate',
            'url' => route('sgc.usuarios.index'),
            'progreso' => ($metricUsuariosTotal ?? 0) ? round(($metricUsuarios ?? 0) * 100 / $metricUsuariosTotal) : 0,
            'ayuda' => 'De ' . ($metricUsuariosTotal ?? 0) . ' cuentas · ' . ($metricRoles ?? 0) . ' roles',
        ])
    </div>

    {{-- Salud del sistema --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-8">
            <section class="dsh-card h-100">
                <div class="dsh-card-head">
                    <div>
                        <h2 class="dsh-card-title">Estado del sistema documental</h2>
                        <p class="dsh-card-sub">Distribución de documentos y del flujo de solicitudes</p>
                    </div>
                </div>
                <div class="row g-4">
                    <div class="col-12 col-md-6">
                        <div class="dsh-dist-head"><span>Documentos</span><strong>{{ $dsDocTotal }}</strong></div>
                        <div class="dsh-stack" role="img" aria-label="Distribución de documentos por estado">
                            @foreach($dsDocEstados as $k => [$lbl, $tono])
                                @if(($docsPorEstado[$k] ?? 0) > 0)
                                    <span class="is-{{ $tono }}" style="flex: {{ $docsPorEstado[$k] }}" title="{{ $lbl }}: {{ $docsPorEstado[$k] }}"></span>
                                @endif
                            @endforeach
                        </div>
                        <ul class="dsh-legend">
                            @foreach($dsDocEstados as $k => [$lbl, $tono])
                                <li><span class="dsh-dot is-{{ $tono }}"></span>{{ $lbl }}<strong>{{ $docsPorEstado[$k] ?? 0 }}</strong></li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="dsh-dist-head"><span>Solicitudes</span><strong>{{ $dsSolTotal }}</strong></div>
                        <div class="dsh-stack" role="img" aria-label="Distribución de solicitudes por estado">
                            @foreach($dsSolEstados as $k => [$lbl, $tono])
                                @if(($solPorEstado[$k] ?? 0) > 0)
                                    <span class="is-{{ $tono }}" style="flex: {{ $solPorEstado[$k] }}" title="{{ $lbl }}: {{ $solPorEstado[$k] }}"></span>
                                @endif
                            @endforeach
                        </div>
                        <ul class="dsh-legend">
                            @foreach($dsSolEstados as $k => [$lbl, $tono])
                                <li><span class="dsh-dot is-{{ $tono }}"></span>{{ $lbl }}<strong>{{ $solPorEstado[$k] ?? 0 }}</strong></li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="dsh-divider"></div>

                <div class="dsh-dist-head"><span>Documentos vigentes por área</span></div>
                <ul class="dsh-bars">
                    @forelse($docsPorArea ?? [] as $area)
                        <li>
                            <span class="dsh-bars-label" title="{{ $area->nombre }}">{{ $area->nombre }}</span>
                            <span class="dsh-bars-track"><span style="width: {{ round($area->vigentes_count * 100 / $dsMaxArea) }}%"></span></span>
                            <strong>{{ $area->vigentes_count }}</strong>
                        </li>
                    @empty
                        <li class="dsh-empty"><i class="fas fa-sitemap"></i> Aún no hay documentos vigentes asociados a áreas.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <div class="col-12 col-xl-4">
            <section class="dsh-card h-100">
                <div class="dsh-card-head">
                    <div>
                        <h2 class="dsh-card-title">Administración</h2>
                        <p class="dsh-card-sub">Accesos de configuración del SGC</p>
                    </div>
                </div>
                <nav class="dsh-shortcuts">
                    <a href="{{ route('sgc.estructura-documental.index') }}">
                        <span class="dsh-shortcut-icon is-green"><i class="fas fa-sitemap"></i></span>
                        <span><strong>Estructura documental</strong><small>Procesos, áreas y tipos de documento</small></span>
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <a href="{{ route('sgc.usuarios.index') }}">
                        <span class="dsh-shortcut-icon is-navy"><i class="fas fa-user-gear"></i></span>
                        <span><strong>Usuarios</strong><small>Cuentas y estado de acceso</small></span>
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <a href="{{ route('sgc.roles-permisos.index') }}">
                        <span class="dsh-shortcut-icon is-slate"><i class="fas fa-shield-halved"></i></span>
                        <span><strong>Roles y permisos</strong><small>Matriz de seguridad del módulo</small></span>
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <a href="{{ route('sgc.versiones.index') }}">
                        <span class="dsh-shortcut-icon is-amber"><i class="fas fa-code-branch"></i></span>
                        <span><strong>Control de versiones</strong><small>Historial de publicaciones</small></span>
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <a href="{{ route('sgc.trazabilidad.index') }}">
                        <span class="dsh-shortcut-icon is-rose"><i class="fas fa-fingerprint"></i></span>
                        <span><strong>Trazabilidad</strong><small>Auditoría de acciones</small></span>
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </nav>
            </section>
        </div>
    </div>

    {{-- Operación --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-8">
            <section class="dsh-card h-100">
                <div class="dsh-card-head">
                    <div>
                        <h2 class="dsh-card-title">Solicitudes recientes</h2>
                        <p class="dsh-card-sub">Últimos trámites radicados en el sistema</p>
                    </div>
                    <a href="{{ route('sgc.admin.solicitudes.index') }}" class="dsh-link">Ver todas <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table dsh-table align-middle mb-0">
                        <thead>
                            <tr><th>Número</th><th>Trámite</th><th>Solicitante</th><th>Radicación</th><th class="text-end">Estado</th></tr>
                        </thead>
                        <tbody>
                            @forelse($solicitudes ?? [] as $sol)
                                @php $dsF = $sol->fecha_radicacion ?: $sol->creado_en; @endphp
                                <tr>
                                    <td><a href="{{ route('sgc.admin.solicitudes.show', $sol->id) }}" class="dsh-code">{{ $sol->numero }}</a></td>
                                    <td>
                                        <div class="dsh-cell-main">{{ $sol->tipo?->etiqueta() ?? 'N/A' }}</div>
                                        <div class="dsh-cell-sub text-truncate" style="max-width: 220px;">{{ $sol->documento->nombre ?? ($sol->nombre_propuesto ?? '—') }}</div>
                                    </td>
                                    <td class="text-truncate" style="max-width: 170px;">{{ $sol->solicitante->nombre_completo ?? ($sol->solicitante->nombre_usuario ?? '—') }}</td>
                                    <td class="text-nowrap">{{ $dsF ? $dsF->format('d/m/Y') : '—' }}</td>
                                    <td class="text-end">@include('sgc::tableros.partials.estado-solicitud', ['estado' => $sol->estado])</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="dsh-empty text-center">No hay solicitudes registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-4">
            @include('sgc::tableros.partials.revisiones', ['proximosVencer' => $proximosVencer ?? collect()])
        </div>
    </div>

    @include('sgc::tableros.partials.actividad', ['bitacora' => $bitacora ?? collect()])
</div>
@endsection
