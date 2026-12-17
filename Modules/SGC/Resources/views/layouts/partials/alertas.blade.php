{{-- Flash Alerts Globales para Vistas SGC (Ubicación: Debajo del encabezado / botones de acción) --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 ds-sq-38 ds-bg-green-soft ds-text-green">
            <i class="fas fa-circle-check fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark ds-fs-base">Operación Exitosa</strong>
            <span class="text-secondary small">{{ session('success') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 ds-sq-38 ds-bg-danger-soft ds-text-danger">
            <i class="fas fa-triangle-exclamation fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark ds-fs-base">Atención / Error</strong>
            <span class="text-secondary small">{{ session('error') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 ds-sq-38 ds-bg-amber-soft ds-text-amber">
            <i class="fas fa-circle-exclamation fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark ds-fs-base">Notificación / Advertencia</strong>
            <span class="text-secondary small">{{ session('warning') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('info'))
    <div class="alert alert-info alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 ds-sq-38 ds-bg-navy-soft ds-text-navy">
            <i class="fas fa-circle-info fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark ds-fs-base">Información</strong>
            <span class="text-secondary small">{{ session('info') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-start gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5 ds-sq-38 ds-bg-danger-soft ds-text-danger">
            <i class="fas fa-triangle-exclamation fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark mb-1 ds-fs-base">Corrige los siguientes inconvenientes:</strong>
            <ul class="mb-0 small text-secondary ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
