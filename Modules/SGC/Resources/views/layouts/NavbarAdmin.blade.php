<!-- ======= TOP NAVBAR (AdminLTE & Bootstrap Header) ======= -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light border-bottom px-3 d-flex justify-content-between align-items-center" style="height: 60px; z-index: 1030;">
    <!-- Left navbar links -->
    <ul class="navbar-nav align-items-center">
        <li class="nav-item">
            <button type="button" class="nav-link border-0 bg-transparent text-secondary rounded-3 p-2 d-flex align-items-center justify-content-center" id="pushmenu-toggle-btn" aria-controls="sgc-menu" aria-expanded="true" aria-label="Menú lateral" title="Contraer / Expandir menú" style="width: 38px; height: 38px; transition: background-color 0.2s;">
                <i class="fas fa-bars fs-5"></i>
            </button>
        </li>
        <li class="nav-item d-flex align-items-center ms-2">
            <a href="{{ route('sgc.index') }}" class="text-decoration-none d-flex align-items-center gap-2">
                <strong class="fs-6 fw-extrabold" style="font-family: 'Outfit', sans-serif; font-weight: 800; background: linear-gradient(135deg, rgba(0, 23, 36, 0.95) 0%, rgba(0, 77, 32, 0.92) 50%, rgba(46, 111, 64, 0.96) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">SGC</strong>
                <span class="mx-1 text-secondary opacity-50">|</span>
                <span class="text-muted small d-none d-sm-inline" style="font-family: 'Plus Jakarta Sans', sans-serif;">Sistema de Gestión de Calidad</span>
            </a>
        </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ms-auto align-items-center gap-2 gap-sm-3">
        <!-- Quick Link back to ERP Root Portal -->
        <li class="nav-item d-none d-md-block">
            <a href="{{ route('home') }}" class="btn btn-sm sgc-portal-link rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-1.5" title="Volver al Portal ERP Principal">
                <i class="fas fa-arrow-left text-muted" style="font-size: 11px;"></i>
                <span style="font-size: 12.5px; font-weight: 600;">Portal ERP</span>
            </a>
        </li>

        <!-- Interactive Notifications Dropdown -->
        <li class="nav-item dropdown">
            <a class="btn sgc-notif-btn rounded-circle position-relative p-2 d-flex align-items-center justify-content-center" 
               href="javascript:void(0)" 
               id="navbarNotificacionesDropdown" 
               role="button" 
               data-bs-toggle="dropdown" 
               aria-expanded="false" 
               title="Notificaciones del Sistema">
                <i class="far fa-bell fs-6"></i>
                <span id="notif-badge-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm d-none" style="font-size: 10px; padding: 3px 6px;">
                    0
                </span>
            </a>

            <!-- Dropdown Menu -->
            <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-0 mt-2" 
                 aria-labelledby="navbarNotificacionesDropdown" 
                 style="width: 340px; max-width: 90vw; overflow: hidden; z-index: 1050;">
                
                <!-- Dropdown Header -->
                <div class="d-flex justify-content-between align-items-center px-3 py-2.5 bg-light border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-bell" style="color: var(--sgc-green) !important;"></i>
                        <span class="fw-bold text-dark" style="font-size: 13px;">Notificaciones</span>
                    </div>
                    <button type="button" class="btn btn-link text-decoration-none p-0 text-muted" style="font-size: 11px;" onclick="marcarTodasNotificacionesLeidas()">
                        Marcar todas leídas
                    </button>
                </div>

                <!-- Dropdown Notification List Container -->
                <div id="notif-dropdown-list" style="max-height: 320px; overflow-y: auto;">
                    <div class="text-center py-4 text-muted small">
                        <div class="spinner-border spinner-border-sm text-success" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                    </div>
                </div>

                <!-- Dropdown Footer -->
                @php
                    $user = auth()->user();
                    $isAdminUserNotif = $user && ($user->rol_id == 1 || $user->hasSuperAdmin() || str_contains(strtolower($user->rol->nombre ?? ''), 'admin'));
                    $isLiderUserNotif = $user && ($user->rol_id == 3 || str_contains(strtolower($user->rol->nombre ?? ''), 'lider'));
                    
                    if ($isAdminUserNotif) {
                        $solicitudesRoute = route('sgc.admin.solicitudes.index');
                        $solicitudesText = 'Ver Centro de Solicitudes';
                    } elseif ($isLiderUserNotif) {
                        $solicitudesRoute = route('sgc.lider_area.solicitudes.index');
                        $solicitudesText = 'Ver Mis Solicitudes';
                    } else {
                        $solicitudesRoute = route('sgc.solicitudes.index');
                        $solicitudesText = 'Ver Solicitudes a Evaluar';
                    }
                @endphp
                <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-top">
                    <a href="{{ route('sgc.notificaciones.todas') }}" class="text-decoration-none text-muted small" style="font-size: 11px;">
                        Ver todas
                    </a>
                    <a href="{{ $solicitudesRoute }}" class="text-decoration-none fw-bold" style="font-size: 11.5px; color: var(--sgc-green);">
                        {{ $solicitudesText }} <i class="fas fa-chevron-right ms-1" style="font-size: 9px;"></i>
                    </a>
                </div>
            </div>
        </li>

        <!-- User Profile Dropdown (Alinged with ERP Raiz Standard) -->
        <li class="nav-item dropdown">
            <button class="btn btn-sm p-1 ps-2 pe-2.5 rounded-pill d-flex align-items-center gap-2 sgc-user-dropdown-btn dropdown-toggle border-0" 
                    type="button" 
                    id="userProfileDropdown" 
                    data-bs-toggle="dropdown" 
                    aria-expanded="false"
                    title="Opciones de Cuenta">
                <div class="sgc-user-avatar rounded-circle d-flex align-items-center justify-content-center shadow-xs">
                    {{ Auth::user()->initials ?? 'SE' }}
                </div>
                <div class="text-start d-none d-sm-block pe-1 lh-1">
                    <span class="fw-bold d-block text-dark" style="font-size: 13px;">
                        {{ Str::limit(Auth::user()->full_name ?? 'Usuario SGC', 18) }}
                    </span>
                    <span class="badge sgc-role-badge mt-0.5">
                        {{ Auth::user()->primary_role ?? 'Usuario' }}
                    </span>
                </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2 mt-2 sgc-profile-menu" aria-labelledby="userProfileDropdown" style="min-width: 250px;">
                <li class="p-2.5 border-bottom mb-1">
                    <div class="fw-bold text-dark" style="font-size: 13.5px;">{{ Auth::user()->full_name ?? 'Usuario SGC' }}</div>
                    <small class="text-muted d-block text-truncate" style="font-size: 11.5px;">{{ Auth::user()->correo ?? Auth::user()->email ?? '' }}</small>
                    <div class="mt-1.5">
                        <span class="badge sgc-role-badge-pill">
                            <i class="fas fa-user-shield me-1"></i> {{ Auth::user()->primary_role ?? 'Usuario' }}
                        </span>
                    </div>
                </li>
                <li>
                    <a class="dropdown-item py-2 px-2.5 rounded-3 fw-semibold d-flex align-items-center gap-2 sgc-dropdown-item" href="{{ route('home') }}">
                        <i class="fas fa-th-large text-primary" style="font-size: 14px;"></i>
                        <span style="font-size: 13px;">Portal ERP Principal</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-2 px-2.5 rounded-3 fw-semibold d-flex align-items-center gap-2 sgc-dropdown-item" href="{{ route('sgc.index') }}">
                        <i class="fas fa-shield-halved" style="color: var(--sgc-green); font-size: 14px;"></i>
                        <span style="font-size: 13px;">Módulo SGC (Inicio)</span>
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1 opacity-50"></li>
                <li>
                    <a class="dropdown-item py-2 px-2.5 rounded-3 fw-semibold text-danger d-flex align-items-center gap-2 sgc-dropdown-item-logout" href="{{ route('logout') }}">
                        <i class="fas fa-sign-out-alt" style="font-size: 14px;"></i>
                        <span style="font-size: 13px;">Cerrar Sesión</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Direct Quick Logout Button (Top-Right Navbar) -->
        <li class="nav-item">
            <a href="{{ route('logout') }}" class="btn btn-sm sgc-navbar-logout-btn" title="Cerrar Sesión de la Plataforma">
                <i class="fas fa-arrow-right-from-bracket"></i>
                <span class="d-none d-lg-inline ms-1">Salir</span>
            </a>
        </li>
    </ul>
</nav>

<!-- JavaScript para Notificaciones en Tiempo Real -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        cargarNotificaciones();

        // Polling cada 30 segundos (se pausa si la pestaña está oculta)
        setInterval(function () {
            if (!document.hidden) {
                cargarNotificaciones();
            }
        }, 30000);

        const notifBtn = document.getElementById('navbarNotificacionesDropdown');
        if (notifBtn) {
            notifBtn.addEventListener('click', cargarNotificaciones);
        }
    });

    function cargarNotificaciones() {
        const badge = document.getElementById('notif-badge-count');
        const listContainer = document.getElementById('notif-dropdown-list');

        fetch('{{ route("sgc.notificaciones.resumen") }}')
            .then(res => res.json())
            .then(data => {
                const unread = data.unread_count || 0;
                if (unread > 0) {
                    badge.innerText = unread > 9 ? '9+' : unread;
                    badge.classList.remove('d-none');
                } else {
                    badge.classList.add('d-none');
                }

                if (!listContainer) return;

                if (!data.notificaciones || data.notificaciones.length === 0) {
                    listContainer.innerHTML = `
                        <div class="text-center py-4 text-muted px-3">
                            <i class="far fa-bell-slash fs-4 d-block mb-1 text-secondary opacity-50"></i>
                            <span class="small d-block">No tienes notificaciones pendientes</span>
                        </div>
                    `;
                    return;
                }

                let html = '<div class="list-group list-group-flush">';
                sgcEscapar(data.notificaciones).forEach(n => {
                    const bgClass = n.leida ? 'bg-white' : 'bg-light';
                    const fwClass = n.leida ? 'fw-normal' : 'fw-bold';
                    html += `
                        <a href="javascript:void(0)" data-url="${n.url}" onclick="clickNotificacion(${n.id}, this.dataset.url)" class="list-group-item list-group-item-action px-3 py-2.5 border-bottom ${bgClass} d-flex align-items-start gap-2.5 transition-all">
                            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 28px; height: 28px; background-color: rgba(46, 111, 64,0.1); color: ${n.icon_color || '#2E6F40'}; font-size: 12px;">
                                <i class="${n.icon_class || 'fas fa-bell'}"></i>
                            </div>
                            <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                <div class="d-flex justify-content-between align-items-center mb-0.5">
                                    <strong class="text-dark text-truncate d-block ${fwClass}" style="font-size: 12px;">${n.titulo}</strong>
                                    <small class="text-muted ms-1 flex-shrink-0" style="font-size: 10px;">${n.tiempo}</small>
                                </div>
                                <p class="text-muted mb-0 text-truncate" style="font-size: 11px;" title="${n.mensaje}">
                                    ${n.mensaje}
                                </p>
                            </div>
                        </a>
                    `;
                });
                html += '</div>';
                listContainer.innerHTML = html;
            })
            .catch(() => {});
    }

    function clickNotificacion(id, url) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        fetch(`{{ url('sgc/notificaciones') }}/${id}/leer`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        }).finally(() => {
            if (url && url !== 'javascript:void(0)') {
                window.SGC ? window.SGC.visitar(url) : (window.location.href = url);
            } else {
                cargarNotificaciones();
            }
        });
    }

    function marcarTodasNotificacionesLeidas() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        fetch('{{ route("sgc.notificaciones.leer-todas") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        }).finally(() => {
            cargarNotificaciones();
        });
    }
</script>

