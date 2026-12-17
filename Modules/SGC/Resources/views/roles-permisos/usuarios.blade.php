@extends('sgc::layouts.app')

@section('title', 'SGC • Usuarios con Acceso por Rol')

@section('content')
<!-- Header Title & Actions -->
<x-sgc::encabezado-pagina titulo="Usuarios con Acceso a SGC" subtitulo="Listado de funcionarios que cuentan con permisos autorizados en el Sistema de Gestión de Calidad." icono="fa-user-shield">
    <x-slot:acciones>
        <a href="{{ route('sgc.roles-permisos.index') }}" class="btn btn-outline-secondary px-3 py-2 d-inline-flex align-items-center gap-2">
        <i class="fas fa-arrow-left"></i>
        <span>Volver a Matriz de Permisos</span>
        </a>
    </x-slot:acciones>
</x-sgc::encabezado-pagina>

<!-- ======= FLASH ALERTS ======= -->
@include('sgc::layouts.partials.alertas')

<!-- Table Card -->
<div class="card border rounded-4 bg-white shadow-sm overflow-hidden mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 ds-fs-base">
            <thead class="table-light">
                <tr class="text-muted text-uppercase ds-fs-xs ds-track">
                    <th class="border-0 ps-4 py-3">Nombre Completo</th>
                    <th class="border-0 py-3">Usuario</th>
                    <th class="border-0 py-3">Correo Institucional</th>
                    <th class="border-0 py-3">Rol Asignado</th>
                    <th class="border-0 py-3 text-center">Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usuarios as $user)
                    <tr>
                        <td class="ps-4 py-3 fw-bold text-dark">
                            {{ $user->nombre_completo ?? $user->full_name }}
                        </td>
                        <td class="py-3 text-muted">
                            {{ $user->nombre_usuario }}
                        </td>
                        <td class="py-3 text-muted">
                            {{ $user->correo }}
                        </td>
                        <td class="py-3">
                            <span class="badge rounded-2 px-2 py-1 fw-semibold bg-success-subtle text-success border border-success-subtle">
                                {{ $user->rol->nombre ?? 'Sin Rol' }}
                            </span>
                        </td>
                        <td class="py-3 text-center">
                            <span class="badge rounded-pill px-2 py-1 {{ $user->activo ? 'bg-success text-white' : 'bg-secondary text-white' }}">
                                {{ $user->activo ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-0">
                            <x-sgc::estado-vacio icono="fa-users-slash" titulo="No hay usuarios con roles vinculados a permisos de SGC actualmente." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Card Footer with Pagination -->
    <div class="card-footer bg-white border-top px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="text-muted small">
            Mostrando {{ $usuarios->firstItem() ?? 0 }}-{{ $usuarios->lastItem() ?? 0 }} de {{ $usuarios->total() }} usuarios con acceso
        </div>
        <div>
            {{ $usuarios->links('sgc::layouts.partials.paginacion') }}
        </div>
    </div>
</div>
@endsection
