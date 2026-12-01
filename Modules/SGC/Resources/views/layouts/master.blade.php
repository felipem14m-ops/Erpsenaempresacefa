<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SGC • Sistema de Gestión de Calidad') | SENA Empresa</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('general/assets/img/cefaempresa.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Sora:wght@400;600;700;800&family=Inter:wght@400;500;600;700;800&family=Source+Sans+Pro:wght@300;400;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    
    <!-- AdminLTE 3 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <!-- SGC Global Modular CSS (Design System Palette) -->
    <link rel="stylesheet" href="{{ asset('modules/sgc/css/app.css') }}?v={{ file_exists(public_path('modules/sgc/css/app.css')) ? filemtime(public_path('modules/sgc/css/app.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('modules/sgc/css/ui.css') }}?v={{ filemtime(public_path('modules/sgc/css/ui.css')) }}">
    <!-- Tema verde claro (saludo, tarjetas, barra lateral clara). Quitar esta línea para volver al diseño anterior. -->
    <link rel="stylesheet" href="{{ asset('modules/sgc/css/theme-verde.css') }}?v={{ filemtime(public_path('modules/sgc/css/theme-verde.css')) }}">
    @stack('styles')
</head>

<body class="hold-transition layout-fixed sgc-body">
    <script>
        // Se aplica antes de mostrar la página para que el menú no parpadee al cargar.
        try {
            document.body.classList.toggle('sidebar-collapse', localStorage.getItem('sgc_sidebar_collapsed') === 'true');
        } catch (e) { /* Sin almacenamiento, el menú inicia abierto. */ }
    </script>

    <div class="wrapper">

        <!-- Mobile Backdrop Overlay -->
        <div class="sidebar-backdrop"></div>

        <!-- ======= NAVBAR ======= -->
        @include('sgc::layouts.NavbarAdmin')

        <!-- ======= DYNAMIC SIDEBAR ======= -->
        @php
            $userRolName = strtolower(auth()->user()->rol->nombre ?? '');
            $isLider = request()->routeIs('sgc.lider_area.*') || (auth()->check() && (auth()->user()->rol_id == 3 || str_contains($userRolName, 'lider')));
            $isCalidad = request()->routeIs('sgc.resp_calidad.*') || (auth()->check() && (auth()->user()->rol_id == 2 || str_contains($userRolName, 'calidad') || str_contains($userRolName, 'responsable')));
        @endphp

        @if($isLider)
            @include('sgc::layouts.SidebarLider')
        @elseif($isCalidad)
            @include('sgc::layouts.SidebarRespCalidad')
        @else
            @include('sgc::layouts.SidebarAdmin')
        @endif

        <!-- ======= MAIN CONTENT WRAPPER ======= -->
        <div class="content-wrapper p-4 p-lg-5" tabindex="-1">



            {{-- HU-08 E4: Banner de sesión expirada (error 419 CSRF) --}}
            {{-- Laravel redirige a la página anterior con el mensaje 'session_expired' cuando el CSRF token es inválido --}}
            @if(session('session_expired') || (isset($exception) && method_exists($exception, 'getStatusCode') && $exception->getStatusCode() === 419))
                <div class="alert alert-warning alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center" role="alert"
                     style="background-color: #fffbeb; border-left: 5px solid #f59e0b !important;">
                    <div class="rounded-circle p-2 me-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 36px; height: 36px; background-color: #fef3c7; color: #d97706;">
                        <i class="fas fa-clock-rotate-left"></i>
                    </div>
                    <div class="flex-grow-1">
                        <strong class="d-block text-dark" style="font-size: 13.5px;">Sesi&oacute;n expirada</strong>
                        <span class="text-dark small">
                            Su sesi&oacute;n expir&oacute; por inactividad. Por favor,
                            <a href="{{ route('login') }}" class="fw-bold text-warning">inicie sesi&oacute;n nuevamente</a>
                            para continuar trabajando en el SGC.
                        </span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- Injected Page Content -->
            @yield('content')

        </div>

    </div>

    <!-- REQUIRED SCRIPTS -->
    @include('sgc::partials.scripts-comunes')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Menú lateral: en escritorio alterna entre completo y solo iconos; en móvil se abre y se cierra.
        // El botón no usa el widget "pushmenu" para que AdminLTE no cambie también su estado.
        (function () {
            const body = document.body;
            const boton = document.getElementById('pushmenu-toggle-btn');
            const movil = window.matchMedia('(max-width: 991.98px)');

            function actualizarBoton() {
                const abierto = movil.matches
                    ? body.classList.contains('sidebar-open')
                    : !body.classList.contains('sidebar-collapse');
                boton.setAttribute('aria-expanded', String(abierto));
            }

            function cerrarEnMovil() {
                body.classList.remove('sidebar-open');
            }

            boton.addEventListener('click', function () {
                if (movil.matches) {
                    body.classList.toggle('sidebar-open');
                    return;
                }

                const contraido = body.classList.toggle('sidebar-collapse');
                try {
                    localStorage.setItem('sgc_sidebar_collapsed', String(contraido));
                } catch (e) { /* El menú funciona aunque no se pueda guardar la preferencia. */ }
            });

            document.querySelector('.sidebar-backdrop').addEventListener('click', cerrarEnMovil);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && body.classList.contains('sidebar-open')) {
                    cerrarEnMovil();
                    boton.focus();
                }
            });
            movil.addEventListener('change', function () {
                cerrarEnMovil();
                actualizarBoton();
            });

            // La navegación fluida también cierra el menú, por eso se observa la clase.
            new MutationObserver(actualizarBoton).observe(body, { attributes: true, attributeFilter: ['class'] });
            actualizarBoton();
        })();
    </script>

    <script>
        /**
         * HU-08 E4: Interceptor global para respuestas 419 (CSRF Token Expirado) en peticiones AJAX/fetch.
         * Muestra un SweetAlert2 claro al usuario con instrucciones para re-autenticarse.
         *
         * HU-08 E6: Interceptor global para respuestas 403 (Acceso denegado por rol).
         * Informa al usuario que no tiene permisos para la acción intentada.
         */
        $(document).ajaxError(function (event, jqXHR) {
            if (jqXHR.status === 419) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Sesión expirada',
                    html: 'Su sesión expiró por inactividad.<br>Por favor <strong>inicie sesión nuevamente</strong> para continuar.',
                    confirmButtonText: 'Iniciar sesión',
                    confirmButtonColor: '#2E6F40',
                    showCancelButton: true,
                    cancelButtonText: 'Cancelar',
                    cancelButtonColor: '#e2e8f0',
                }).then(function (result) {
                    if (result.isConfirmed) {
                        window.location.href = '{{ route("login") }}';
                    }
                });
            } else if (jqXHR.status === 403) {
                Swal.fire({
                    icon: 'error',
                    title: 'Acceso denegado',
                    html: 'No tiene los permisos necesarios para realizar esta acción.<br>Contacte al Administrador del SGC si cree que esto es un error.',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#2E6F40',
                });
            }
        });
    </script>

    <!-- Resultado de la última acción, para mostrar errores sin cerrar los formularios -->
    <script type="application/json" id="sgc-estado">@json(['errores' => isset($errors) ? (object) $errors->getMessages() : (object) [], 'error' => session('error')])</script>

    <div id="sgc-page-scripts">
        @stack('scripts')
    </div>

    <script src="{{ asset('modules/sgc/js/fluid.js') }}?v={{ filemtime(public_path('modules/sgc/js/fluid.js')) }}"></script>
</body>
</html>
