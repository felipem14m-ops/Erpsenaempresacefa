<!-- ======= TOP NAVBAR (AdminLTE & Bootstrap Header) ======= -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light border-bottom px-3 d-flex justify-content-between align-items-center" style="height: 60px; z-index: 1030;">
    <!-- Left navbar links -->
    <ul class="navbar-nav align-items-center">
        <li class="nav-item">
            <button type="button" class="nav-link border-0 bg-transparent text-secondary rounded-3 p-2 d-flex align-items-center justify-content-center ds-sq-38" id="pushmenu-toggle-btn" aria-controls="sgc-menu" aria-expanded="true" aria-label="Menú lateral" title="Contraer / Expandir menú" style="transition: background-color 0.2s;">
                <i class="fas fa-bars fs-5"></i>
            </button>
        </li>
        <li class="nav-item d-flex align-items-center ms-2">
            <a href="{{ route('sgc.index') }}" class="text-decoration-none d-flex align-items-center gap-2">
                <strong class="fs-6 fw-extrabold ds-font-heading fw-bolder" style="background: linear-gradient(135deg, rgba(0, 23, 36, 0.95) 0%, rgba(0, 77, 32, 0.92) 50%, rgba(46, 111, 64, 0.96) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">SGC</strong>
                <span class="mx-1 text-secondary opacity-50">|</span>
                <span class="text-muted small d-none d-sm-inline">Sistema de Gestión de Calidad</span>
            </a>
        </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ms-auto align-items-center gap-2 gap-sm-3">
        <!-- Quick Link back to ERP Root Portal -->
        <li class="nav-item d-none d-md-block">
            <a href="{{ route('home') }}" class="btn btn-sm sgc-portal-link px-3 py-1.5 d-inline-flex align-items-center gap-1.5" title="Volver al Portal ERP Principal">
                <i class="fas fa-arrow-left text-muted ds-fs-xs"></i>
                <span class="ds-fs-sm fw-semibold">Portal ERP</span>
            </a>
        </li>

        <!-- Interactive Notifications Dropdown -->
        <li class="nav-item dropdown">
            <button type="button" class="sgc-notif-btn"
               id="navbarNotificacionesDropdown"
               data-bs-toggle="dropdown"
               data-bs-auto-close="outside"
               aria-expanded="false"
               aria-label="Notificaciones"
               title="Notificaciones">
                <svg class="sgc-notif-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                </svg>
                <span id="notif-badge-count" class="sgc-notif-badge d-none" aria-live="polite">0</span>
            </button>

            <!-- Panel de notificaciones -->
            <div class="dropdown-menu dropdown-menu-end sgc-notif-panel p-0" aria-labelledby="navbarNotificacionesDropdown">
                <div class="sgc-notif-head">
                    <div>
                        <h6 class="sgc-notif-title">Notificaciones</h6>
                        <span class="sgc-notif-sub" id="notif-subtitulo">Al día</span>
                    </div>
                    <button type="button" class="sgc-notif-markall" onclick="marcarTodasNotificacionesLeidas()" title="Marcar todas como leídas">
                        <i class="fas fa-check-double"></i><span>Marcar leídas</span>
                    </button>
                </div>

                <div id="notif-dropdown-list" class="sgc-notif-list" data-lenis-prevent>
                    <div class="sgc-notif-item is-loading"><span class="sgc-sk sgc-sk-circulo ds-sq-36" style="flex-basis: 36px;"></span><div class="flex-grow-1"><span class="sgc-sk sgc-sk-linea" style="width:60%"></span><span class="sgc-sk sgc-sk-linea" style="width:85%"></span></div></div>
                    <div class="sgc-notif-item is-loading"><span class="sgc-sk sgc-sk-circulo ds-sq-36" style="flex-basis: 36px;"></span><div class="flex-grow-1"><span class="sgc-sk sgc-sk-linea" style="width:50%"></span><span class="sgc-sk sgc-sk-linea" style="width:75%"></span></div></div>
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
                <div class="sgc-notif-foot">
                    <a href="{{ route('sgc.notificaciones.todas') }}" class="sgc-notif-foot-link">Ver todas</a>
                    <a href="{{ $solicitudesRoute }}" class="sgc-notif-foot-cta">{{ $solicitudesText }} <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </li>

        <!-- User Profile Dropdown (Alinged with ERP Raiz Standard) -->
        <li class="nav-item dropdown">
            <button class="btn btn-sm p-1 ps-2 pe-2.5 d-flex align-items-center gap-2 sgc-user-dropdown-btn dropdown-toggle border-0" 
                    type="button" 
                    id="userProfileDropdown" 
                    data-bs-toggle="dropdown" 
                    aria-expanded="false"
                    title="Opciones de Cuenta">
                <div class="sgc-user-avatar rounded-circle d-flex align-items-center justify-content-center shadow-xs">
                    {{ Auth::user()->initials ?? 'SE' }}
                </div>
                <div class="text-start d-none d-sm-block pe-1 lh-1">
                    <span class="fw-bold d-block text-dark ds-fs-base">
                        {{ Str::limit(Auth::user()->full_name ?? 'Usuario SGC', 18) }}
                    </span>
                    <span class="badge sgc-role-badge mt-0.5">
                        {{ Auth::user()->primary_role ?? 'Usuario' }}
                    </span>
                </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2 mt-2 sgc-profile-menu" aria-labelledby="userProfileDropdown" style="min-width: 250px;">
                <li class="p-2.5 border-bottom mb-1">
                    <div class="fw-bold text-dark ds-fs-base">{{ Auth::user()->full_name ?? 'Usuario SGC' }}</div>
                    <small class="text-muted d-block text-truncate ds-fs-xs">{{ Auth::user()->correo ?? Auth::user()->email ?? '' }}</small>
                    <div class="mt-1.5">
                        <span class="badge sgc-role-badge-pill">
                            <i class="fas fa-user-shield me-1"></i> {{ Auth::user()->primary_role ?? 'Usuario' }}
                        </span>
                    </div>
                </li>
                <li>
                    <a class="dropdown-item py-2 px-2.5 rounded-3 fw-semibold d-flex align-items-center gap-2 sgc-dropdown-item" href="{{ route('home') }}">
                        <i class="fas fa-th-large text-primary ds-fs-base"></i>
                        <span class="ds-fs-base">Portal ERP Principal</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-2 px-2.5 rounded-3 fw-semibold d-flex align-items-center gap-2 sgc-dropdown-item" href="{{ route('sgc.index') }}">
                        <i class="fas fa-shield-halved ds-fs-base" style="color: var(--sgc-green);"></i>
                        <span class="ds-fs-base">Módulo SGC (Inicio)</span>
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1 opacity-50"></li>
                <li>
                    <a class="dropdown-item py-2 px-2.5 rounded-3 fw-semibold text-danger d-flex align-items-center gap-2 sgc-dropdown-item-logout" href="{{ route('logout') }}">
                        <i class="fas fa-sign-out-alt ds-fs-base"></i>
                        <span class="ds-fs-base">Cerrar Sesión</span>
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
        const notifBtnEl = document.getElementById('navbarNotificacionesDropdown');
        const listContainer = document.getElementById('notif-dropdown-list');

        fetch('{{ route("sgc.notificaciones.resumen") }}')
            .then(res => res.json())
            .then(data => {
                const unread = data.unread_count || 0;
                const anterior = Number(badge.dataset.unread || 0);
                badge.dataset.unread = unread;
                if (unread > 0) {
                    badge.innerText = unread > 9 ? '9+' : unread;
                    badge.classList.remove('d-none');
                    if (unread > anterior && notifBtnEl) {
                        notifBtnEl.classList.remove('is-ringing'); void notifBtnEl.offsetWidth;
                        notifBtnEl.classList.add('is-ringing');
                    }
                } else {
                    badge.classList.add('d-none');
                }
                notifBtnEl?.classList.toggle('has-unread', unread > 0);
                const sub = document.getElementById('notif-subtitulo');
                if (sub) sub.textContent = unread > 0 ? (unread === 1 ? '1 sin leer' : unread + ' sin leer') : 'Al día';

                if (!listContainer) return;

                if (!data.notificaciones || data.notificaciones.length === 0) {
                    listContainer.innerHTML = `
                        <div class="sgc-notif-empty">
                            <span class="sgc-notif-empty-icon"><i class="far fa-bell-slash"></i></span>
                            <strong>Todo en orden</strong>
                            <span>No tienes notificaciones pendientes.</span>
                        </div>`;
                    return;
                }

                let html = '';
                sgcEscapar(data.notificaciones).forEach(n => {
                    html += `
                        <a href="javascript:void(0)" data-url="${n.url}" onclick="clickNotificacion(${n.id}, this.dataset.url)" class="sgc-notif-item ${n.leida ? '' : 'is-unread'}">
                            <span class="sgc-notif-item-icon" style="--ni-color: ${n.icon_color || 'var(--sgc-green)'}"><i class="${n.icon_class || 'fas fa-bell'}"></i></span>
                            <span class="sgc-notif-item-body">
                                <span class="sgc-notif-item-top">
                                    <strong title="${n.titulo}">${n.titulo}</strong>
                                    <time>${n.tiempo}</time>
                                </span>
                                <span class="sgc-notif-item-msg" title="${n.mensaje}">${n.mensaje}</span>
                            </span>
                        </a>`;
                });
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

