@extends('sgc::layouts.app')

@section('title', 'SGC • Gestión de Solicitudes Documentales')

@section('content')
<div class="container-fluid px-0">

    <!-- ======= PAGE HEADER ======= -->
    <x-sgc::encabezado-pagina titulo="Gestión de Solicitudes Documentales" subtitulo="Administre y controle el ciclo de aprobación de formatos, guías y procedimientos." icono="fa-file-circle-check"></x-sgc::encabezado-pagina>

    <!-- ======= FLASH MESSAGES ======= -->
    @include('sgc::layouts.partials.alertas')

    {{-- Resumen de la bandeja: cada indicador filtra el listado por su estado --}}
    @php $estadoActual = request('estado'); @endphp
    <x-sgc::grupo-indicadores>
        <x-sgc::indicador etiqueta="Radicadas" :valor="$resumen['radicada'] ?? 0" icono="fa-inbox" tono="azul"
            ayuda="Nuevas, sin iniciar revisión" :url="route('sgc.solicitudes.index', ['estado' => 'radicada'])" :activo="$estadoActual === 'radicada'" />
        <x-sgc::indicador etiqueta="En revisión" :valor="$resumen['en_revision'] ?? 0" icono="fa-magnifying-glass" tono="ambar"
            ayuda="Esperando tu dictamen" :url="route('sgc.solicitudes.index', ['estado' => 'en_revision'])" :activo="$estadoActual === 'en_revision'" />
        <x-sgc::indicador etiqueta="Aprobadas" :valor="$resumen['aprobada'] ?? 0" icono="fa-circle-check" tono="verde"
            ayuda="Publicadas en el listado maestro" :url="route('sgc.solicitudes.index', ['estado' => 'aprobada'])" :activo="$estadoActual === 'aprobada'" />
        <x-sgc::indicador etiqueta="Con observaciones" :valor="$resumen['rechazada'] ?? 0" icono="fa-comment-dots" tono="rojo"
            ayuda="Devueltas al líder" :url="route('sgc.solicitudes.index', ['estado' => 'rechazada'])" :activo="$estadoActual === 'rechazada'" />
    </x-sgc::grupo-indicadores>

    {{-- ======= SEARCH AND FILTER BAR ======= --}}
    <div class="card border rounded-4 bg-white shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('sgc.solicitudes.index') }}" class="row g-2 align-items-center">

            {{-- Search Bar --}}
            <div class="col-12 col-md-6 col-lg-7">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted ps-3 ds-border-line">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           class="form-control bg-light border-start-0 ps-2 ds-fs-base ds-border-line"
                           placeholder="Buscar solicitudes por número, solicitante, justificación o tema..."
                          >
                </div>
            </div>

            {{-- HU-07 E6: Filtro por Tipo de Solicitud --}}
            <div class="col-12 col-md-3 col-lg-2">
                <select name="tipo" class="form-select bg-light ds-fs-base" onchange="this.form.submit()" title="Filtrar por tipo de solicitud">
                    <option value="all" {{ request('tipo') == 'all' || !request('tipo') ? 'selected' : '' }}>Tipo: Todos</option>
                    <option value="creacion"     {{ request('tipo') == 'creacion'     ? 'selected' : '' }}>Creación</option>
                    <option value="modificacion" {{ request('tipo') == 'modificacion' ? 'selected' : '' }}>Modificación</option>
                    <option value="eliminacion"  {{ request('tipo') == 'eliminacion'  ? 'selected' : '' }}>Eliminación</option>
                </select>
            </div>

            {{-- Filtro por Estado --}}
            <div class="col-12 col-md-3 col-lg-3">
                <select name="estado" class="form-select bg-light ds-fs-base" onchange="this.form.submit()">
                    <option value="all" {{ request('estado') == 'all' || !request('estado') ? 'selected' : '' }}>Estado: Todos</option>
                    <option value="radicada"    {{ request('estado') == 'radicada'    ? 'selected' : '' }}>Radicada</option>
                    <option value="en_revision" {{ request('estado') == 'en_revision' ? 'selected' : '' }}>En revisión</option>
                    <option value="aprobada"    {{ request('estado') == 'aprobada'    ? 'selected' : '' }}>Aprobada</option>
                    <option value="rechazada"   {{ request('estado') == 'rechazada'   ? 'selected' : '' }}>Rechazada</option>
                </select>
            </div>

        </form>
    </div>

    <!-- ======= SOLICITUDES TABLE CONTAINER ======= -->
    <div class="card border rounded-4 bg-white shadow-sm overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 ds-fs-base">
                <thead class="table-light">
                    <tr class="text-muted text-uppercase ds-fs-xs ds-track">
                        <th class="border-0 ps-4 py-3">Número</th>
                        <th class="border-0 py-3 fw-bold text-dark text-uppercase ds-fs-sm ds-track">TIPO DE TRÁMITE</th>
                        <th class="border-0 py-3">Solicitante</th>
                        <th class="border-0 py-3">Área</th>
                        <th class="border-0 py-3">Fecha Radicación</th>
                        <th class="border-0 py-3 fw-bold text-dark text-uppercase ds-fs-sm ds-track">ESTADO</th>
                        <th class="border-0 pe-4 py-3 text-end fw-bold text-dark text-uppercase ds-fs-sm ds-track">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($solicitudes as $sol)
                        <tr>
                            <!-- 1. Número -->
                            <td class="ps-4 py-3">
                                @if($sol->estaActiva() && auth()->user()->can('resolver', $sol))
                                    <a href="{{ route('sgc.solicitudes.evaluar', $sol->id) }}" class="text-decoration-none" title="Revisar Solicitud">
                                        <span class="sgc-code-badge">{{ $sol->numero }}</span>
                                    </a>
                                @else
                                    <a href="{{ route('sgc.solicitudes.show', $sol->id) }}" class="text-decoration-none" title="Ver Detalle de la Solicitud">
                                        <span class="sgc-code-badge">{{ $sol->numero }}</span>
                                    </a>
                                @endif
                            </td>

                            <!-- 2. Tipo (Imagen 4) -->
                            <td class="py-3">
                                @if($sol->tipo)
                                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="{{ $sol->tipo->badgeStyle() }}; font-size: 12px;">
                                        <i class="{{ $sol->tipo->icono() }} me-1.5"></i> {{ $sol->tipo->etiqueta() }}
                                    </span>
                                @else
                                    <span class="badge rounded-pill px-2.5 py-1 bg-light text-secondary border fw-semibold">
                                        N/A
                                    </span>
                                @endif
                            </td>

                            <!-- 3. Solicitante -->
                            <td class="py-3 text-dark fw-medium">
                                {{ $sol->solicitante->nombre_completo ?? ($sol->solicitante->nombre_usuario ?? 'Líder de Área') }}
                            </td>

                            <!-- 4. Área -->
                            <td class="py-3 text-secondary">
                                {{ $sol->area->nombre ?? ($sol->documento->area->nombre ?? 'General') }}
                            </td>

                            <!-- 5. Fecha Radicación (Diseño idéntico a imagen: Fecha en negrita + hora) -->
                            <td class="py-3">
                                @php
                                    $fRad = $sol->fecha_radicacion ?: ($sol->creado_en ?: now());
                                    $mesesEn = ['Jan'=>'Ene', 'Feb'=>'Feb', 'Mar'=>'Mar', 'Apr'=>'Abr', 'May'=>'May', 'Jun'=>'Jun', 'Jul'=>'Jul', 'Aug'=>'Ago', 'Sep'=>'Sep', 'Oct'=>'Oct', 'Nov'=>'Nov', 'Dec'=>'Dic'];
                                    $mesRad = $mesesEn[$fRad->format('M')] ?? $fRad->format('M');
                                    $fechaRadFormato = $fRad->format('d') . '-' . $mesRad . '-' . $fRad->format('Y');
                                @endphp
                                <div class="lh-1">
                                    <strong class="text-dark d-block ds-fs-base">
                                        {{ $fechaRadFormato }}
                                    </strong>
                                    <small class="text-muted d-block mt-1 ds-fs-xs">
                                        {{ $fRad->format('h:i A') }}
                                    </small>
                                </div>
                            </td>

                            <!-- 6. Estado -->
                            <td class="py-3">
                                @if($sol->estado)
                                    <span class="badge rounded-pill px-2.5 py-1 {{ $sol->estado->badgeClass() }} fw-semibold ds-fs-xs">
                                        <i class="{{ $sol->estado->icono() }} me-1"></i> {{ $sol->estado->etiqueta() }}
                                    </span>
                                @else
                                    <span class="badge rounded-pill px-2.5 py-1 bg-light text-secondary border fw-semibold ds-fs-xs">
                                        N/A
                                    </span>
                                @endif
                            </td>

                            <!-- 7. Acciones (Solo iconos sin texto, idéntico a GestionDocumentos.blade.php) -->
                            <td class="pe-4 py-3 text-end">
                                <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                    <!-- Descargar Borrador Adjunto (si adjuntó archivo) -->
                                    @if($sol->adjunto_ruta)
                                        <a href="{{ route('sgc.solicitudes.download-adjunto', $sol->id) }}" 
                                           class="btn btn-sm btn-outline-success rounded-2 d-inline-flex align-items-center justify-content-center ds-sq-32" 
                                           
                                           title="Descargar Borrador Adjunto">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" class="bi bi-download" viewBox="0 0 16 16">
                                                <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/>
                                                <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/>
                                            </svg>
                                        </a>
                                    @endif

                                    @if($sol->estaActiva() && auth()->user()->can('resolver', $sol))
                                        <a href="{{ route('sgc.solicitudes.evaluar', $sol->id) }}" 
                                           class="btn btn-sm btn-outline-success rounded-2 d-inline-flex align-items-center justify-content-center ds-sq-32" 
                                           
                                           title="Revisar solicitud y dictaminar trámite">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" class="bi bi-check2-circle" viewBox="0 0 16 16">
                                                <path d="M2.5 8a5.5 5.5 0 0 1 8.25-4.764.5.5 0 0 0 .5-.866A6.5 6.5 0 1 0 14.5 8a.5.5 0 0 0-1 0 5.5 5.5 0 1 1-11 0"/>
                                                <path d="M15.354 3.354a.5.5 0 0 0-.708-.708L8 9.293 5.354 6.646a.5.5 0 1 0-.708.708l3 3a.5.5 0 0 0 .708 0z"/>
                                            </svg>
                                        </a>
                                    @endif
                                    <a href="{{ route('sgc.solicitudes.show', $sol->id) }}" 
                                       class="btn btn-sm btn-outline-secondary rounded-2 d-inline-flex align-items-center justify-content-center ds-sq-32" 
                                       
                                       title="Ver Detalle de la Solicitud">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" class="bi bi-eye" viewBox="0 0 16 16">
                                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-0">
                                <x-sgc::estado-vacio icono="fa-file-circle-xmark" titulo="No se encontraron solicitudes" texto="No hay trámites documentales que coincidan con los filtros seleccionados." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Card Footer with Pagination -->
        <div class="card-footer bg-white border-top px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small">
                Mostrando {{ $solicitudes->firstItem() ?? 0 }} - {{ $solicitudes->lastItem() ?? 0 }} de {{ $solicitudes->total() }} registros
            </div>
            <div>
                {{ $solicitudes->links('sgc::layouts.partials.paginacion') }}
            </div>
        </div>
    </div>

</div>
@endsection
