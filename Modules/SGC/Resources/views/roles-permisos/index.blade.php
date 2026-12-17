@extends('sgc::layouts.app')

@section('title', 'SGC • Gestión de Roles y Permisos')

@section('content')
<div class="container-fluid px-0">

    <!-- ======= HEADER TITLE & ACTION BUTTONS ======= -->
    <x-sgc::encabezado-pagina titulo="Roles y Permisos del SGC" subtitulo="Control de privilegios y matriz de acceso institucional para el Sistema de Gestión de Calidad." icono="fa-shield-halved">
        <x-slot:acciones>
            <!-- Botón Ver Usuarios por Rol -->
            <a href="{{ route('sgc.roles-permisos.usuarios') }}"
            class="btn btn-outline-secondary bg-white px-3 py-2 d-inline-flex align-items-center gap-2 ds-text-slate"
           
            title="Ver usuarios agrupados por rol institucional">
            <i class="fas fa-users text-secondary"></i>
            <span class="d-none d-sm-inline">Usuarios por Rol</span>
            </a>
    
            <!-- Botón Crear Nuevo Permiso SGC -->
            <button type="button"
            class="btn btn-sgc-primary px-3 py-2 d-inline-flex align-items-center gap-2"
    
            data-bs-toggle="modal"
            data-bs-target="#modalCreatePermiso">
            <i class="fas fa-plus"></i><span>Nuevo Permiso</span>
            </button>
        </x-slot:acciones>
    </x-sgc::encabezado-pagina>

    <!-- ======= FLASH ALERTS ======= -->
    @include('sgc::layouts.partials.alertas')

    <!-- ======= 4 METRIC KPI CARDS (Dashboard / Versiones Style) ======= -->
    <x-sgc::grupo-indicadores>
        <x-sgc::indicador etiqueta="Permisos SGC" :valor="$permisos->count()" icono="fa-key" tono="azul" ayuda="Acciones registradas" />
        <x-sgc::indicador etiqueta="Roles del Sistema" :valor="$roles->count()" icono="fa-users-gear" tono="azul" ayuda="Perfiles institucionales" />
        <x-sgc::indicador etiqueta="Asignaciones" :valor="$asignaciones->count()" icono="fa-toggle-on" tono="azul" ayuda="Privilegios activos" />
        <x-sgc::indicador etiqueta="Seguridad" valor="Estricta" icono="fa-shield-halved" tono="gris" ayuda="Bloqueo activo" />
    </x-sgc::grupo-indicadores>

    <!-- ======= LISTADO / MATRIZ EMPRESARIAL DE PERMISOS ======= -->
    <div class="card border rounded-4 bg-white shadow-xs overflow-hidden mb-4">
        <!-- Card Header -->
        <div class="card-header bg-white border-bottom py-3 px-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="fw-bold text-dark mb-0 fs-6 ds-font-heading">
                        Matriz de Asignación de Permisos
                    </h5>
                    <small class="text-muted">
                        Active o desactive el interruptor para modificar los accesos en tiempo real.
                    </small>
                </div>
                
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 260px;">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                        <input type="text" id="filterMatrixInput" class="form-control bg-light border-start-0" placeholder="Buscar permiso o acción...">
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0 text-center ds-fs-base" id="matrixTable">
                <thead class="ds-bg-muted">
                    <tr class="text-muted text-uppercase ds-fs-xs ds-track">
                        <th class="text-start ps-4 py-3" style="min-width: 220px;">Acción / Permiso</th>
                        <th class="text-start py-3" style="min-width: 300px;">Descripción</th>
                        @foreach($roles as $role)
                            @php
                                $isAdmin = ($role->id == 1 || in_array(strtolower($role->slug), ['admin', 'superadmin']));
                            @endphp
                            <th class="py-3 px-3 {{ $isAdmin ? 'bg-light' : '' }}" style="min-width: 140px;">
                                <span class="d-block fw-bold text-dark">{{ $role->nombre }}</span>
                                @if($isAdmin)
                                    <small class="text-muted fw-normal ds-fs-2xs">Acceso Total</small>
                                @endif
                            </th>
                        @endforeach
                        <th class="py-3" style="width: 70px;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($permisos as $permiso)
                        <tr class="permiso-row">
                            <!-- Permiso Acción / Código -->
                            <td class="text-start ps-4 py-3">
                                <span class="badge bg-light text-dark border fw-semibold px-2 py-1 font-monospace ds-fs-sm">
                                    {{ $permiso->accion }}
                                </span>
                            </td>

                            <!-- Permiso Descripción -->
                            <td class="text-start py-3 text-secondary ds-fs-base">
                                {{ $permiso->descripcion ?? 'Sin descripción' }}
                            </td>

                            <!-- Columnas de Roles con Switches Interactivos -->
                            @foreach($roles as $role)
                                @php
                                    $isAdmin = ($role->id == 1 || in_array(strtolower($role->slug), ['admin', 'superadmin']));
                                    $tienePermiso = $asignaciones->contains(function ($item) use ($role, $permiso) {
                                        return $item->rol_id == $role->id && $item->permiso_id == $permiso->id;
                                    });
                                @endphp
                                <td class="py-3 px-3 {{ $isAdmin ? 'bg-light' : '' }}">
                                    @if($isAdmin)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold ds-fs-xs">
                                            <i class="fas fa-check me-1"></i> Total
                                        </span>
                                    @else
                                        <div class="form-check form-switch d-inline-block m-0">
                                            <input class="form-check-input permission-switch ds-pointer ds-fs-md" 
                                                   type="checkbox" 
                                                   role="switch" 
                                                   id="switch_{{ $role->id }}_{{ $permiso->id }}"
                                                   data-rol-id="{{ $role->id }}" 
                                                   data-rol-nombre="{{ $role->nombre }}"
                                                   data-permiso-id="{{ $permiso->id }}"
                                                   data-permiso-accion="{{ $permiso->accion }}"
                                                   {{ $tienePermiso ? 'checked' : '' }} 
                                                  >
                                        </div>
                                    @endif
                                </td>
                            @endforeach

                            <!-- Botón Eliminar Permiso -->
                            <td class="py-3 text-center">
                                <form action="{{ route('sgc.roles-permisos.permisos.destroy', $permiso->id) }}" method="POST" class="d-inline" data-permiso="{{ $permiso->accion }}" onsubmit="return confirm(`¿Está seguro de eliminar el permiso [${this.dataset.permiso}] del SGC?`);">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger border-0 p-1" title="Eliminar permiso">
                                        <i class="fas fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 3 + $roles->count() }}" class="p-0">
                                <x-sgc::estado-vacio icono="fa-shield-halved" titulo="No hay permisos registrados" texto="Aún no se han definido permisos para el módulo SGC." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal: Crear Permiso SGC -->
<div class="modal fade" id="modalCreatePermiso" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border rounded-4 shadow-sm">
            <div class="modal-header bg-light border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark fs-6 mb-0 ds-font-heading">
                    Crear Nuevo Permiso SGC
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('sgc.roles-permisos.permisos.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Acción / Código del Permiso <span class="text-danger">*</span></label>
                        <input type="text" name="accion" class="form-control rounded-3 font-monospace" placeholder="Ej: anular_documento, exportar_auditoria" required>
                        <div class="form-text small text-muted">Use minúsculas y guiones bajos sin espacios.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Descripción</label>
                        <textarea name="descripcion" class="form-control rounded-3" rows="3" placeholder="Explique qué permite realizar este permiso en el SGC..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sgc-primary px-4">Guardar Permiso</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Floating Toast Container for Real-Time AJAX updates -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
    <div id="permissionToast" class="toast align-items-center border-0 shadow-lg text-white" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2 fw-semibold" id="toastMessage">
                <!-- Message dynamically injected -->
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const toastEl = document.getElementById('permissionToast');
    const toastMessage = document.getElementById('toastMessage');
    const bsToast = new bootstrap.Toast(toastEl, { delay: 3000 });

    function showNotification(message, isSuccess = true) {
        toastEl.className = 'toast align-items-center border-0 shadow-lg text-white ' + (isSuccess ? 'bg-success' : 'bg-danger');
        toastMessage.innerHTML = `<i class="fas ${isSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle'} fs-5"></i> <span>${sgcEscapar(message)}</span>`;
        bsToast.show();
    }

    // Buscador en tiempo real
    const searchInput = document.getElementById('filterMatrixInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const term = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('.permiso-row');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }

    // AJAX Toggle en tiempo real
    const switches = document.querySelectorAll('.permission-switch');
    switches.forEach(sw => {
        sw.addEventListener('change', async function() {
            const isChecked = this.checked;
            const rolId = this.dataset.rolId;
            const rolNombre = this.dataset.rolNombre;
            const permisoId = this.dataset.permisoId;
            const permisoAccion = this.dataset.permisoAccion;

            const url = isChecked 
                ? "{{ route('sgc.roles-permisos.asignar') }}" 
                : "{{ route('sgc.roles-permisos.quitar') }}";

            this.disabled = true;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        rol_id: rolId,
                        permiso_id: permisoId
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    showNotification(
                        isChecked 
                            ? `Permiso [${permisoAccion}] concedido a ${rolNombre}`
                            : `Permiso [${permisoAccion}] revocado de ${rolNombre}`,
                        true
                    );
                } else {
                    this.checked = !isChecked;
                    showNotification(data.message || 'Error al actualizar permiso', false);
                }
            } catch (err) {
                console.error(err);
                this.checked = !isChecked;
                showNotification('Error de conexión al actualizar permiso', false);
            } finally {
                this.disabled = false;
            }
        });
    });
});
</script>
@endpush
