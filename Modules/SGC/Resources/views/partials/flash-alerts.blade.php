{{-- Flash Alerts Globales para Vistas SGC (Ubicación: Debajo del encabezado / botones de acción) --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background-color: #EAF2EC; color: #2E6F40;">
            <i class="fas fa-circle-check fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark" style="font-size: 13.5px;">Operación Exitosa</strong>
            <span class="text-secondary small">{{ session('success') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background-color: #ffebee; color: #ef4444;">
            <i class="fas fa-triangle-exclamation fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark" style="font-size: 13.5px;">Atención / Error</strong>
            <span class="text-secondary small">{{ session('error') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background-color: #fef9e7; color: #d97706;">
            <i class="fas fa-circle-exclamation fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark" style="font-size: 13.5px;">Notificación / Advertencia</strong>
            <span class="text-secondary small">{{ session('warning') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('info'))
    <div class="alert alert-info alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-center gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background-color: #EDF1F7; color: #1A2B4C;">
            <i class="fas fa-circle-info fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark" style="font-size: 13.5px;">Información</strong>
            <span class="text-secondary small">{{ session('info') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show rounded-4 border shadow-sm p-3 mb-4 bg-white d-flex align-items-start gap-3" role="alert">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5" style="width: 38px; height: 38px; background-color: #ffebee; color: #ef4444;">
            <i class="fas fa-triangle-exclamation fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <strong class="d-block text-dark mb-1" style="font-size: 13.5px;">Corrige los siguientes inconvenientes:</strong>
            <ul class="mb-0 small text-secondary ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
