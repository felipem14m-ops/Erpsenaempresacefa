@props([
    'estado' => null,
    'version' => null,
    'pill' => true,
])

<span {{ $attributes->merge(['class' => 'badge ' . ($pill ? 'rounded-pill ' : '') . $badgeClass]) }}>
    <i class="{{ $icono }} me-1" aria-hidden="true"></i>{{ $etiqueta }}@if($version) <span class="ms-1 fw-normal opacity-75">(V{{ $version }})</span>@endif{{ $slot }}
</span>

@once
<style>
    .badge-sgc-vigente {
        background-color: #d1fae5 !important;
        color: #047857 !important;
        border: 1px solid #a7f3d0 !important;
    }
    .badge-sgc-vigente i {
        color: #10b981 !important;
    }
    .badge-sgc-en-revision {
        background-color: #eff6ff !important;
        color: #1d4ed8 !important;
        border: 1px solid rgba(29, 78, 216, 0.2) !important;
    }
    .badge-sgc-borrador {
        background-color: #fef3c7 !important;
        color: #b45309 !important;
        border: 1px solid rgba(245, 158, 11, 0.2) !important;
    }
    .badge-sgc-obsoleto {
        background-color: #f1f5f9 !important;
        color: #64748b !important;
        border: 1px solid #e2e8f0 !important;
    }
    .badge-sgc-sin-estado {
        background-color: #f8f9fa !important;
        color: #6c757d !important;
        border: 1px solid #dee2e6 !important;
    }
</style>
@endonce
