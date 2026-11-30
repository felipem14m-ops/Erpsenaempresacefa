@props([
    'estado' => null,
    'version' => null,
    'pill' => true,
])

<span {{ $attributes->merge(['class' => 'badge ' . ($pill ? 'rounded-pill ' : '') . $badgeClass]) }}>
    <i class="{{ $icono }} me-1" aria-hidden="true"></i>{{ $etiqueta }}@if($version) <span class="ms-1 fw-normal opacity-75">(V{{ $version }})</span>@endif{{ $slot }}
</span>
