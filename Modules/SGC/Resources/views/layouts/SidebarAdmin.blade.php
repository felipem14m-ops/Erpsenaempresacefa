<!-- ======= MAIN SIDEBAR ADMIN (AdminLTE & Bootstrap) ======= -->
<aside id="sgc-menu" class="main-sidebar elevation-1">
    
    <!-- Brand Logo Header with Official SENA Logo & Typography -->
    <a href="{{ route('sgc.index') }}" class="brand-link">
        <!-- SENA Official Logo -->
        <img src="{{ asset('modules/sgc/img/Logo.png') }}" alt="Logo SENA" class="img-fluid brand-image flex-shrink-0">
        
        <!-- Elegant Translucent Divider -->
        <div class="border-end mx-1 flex-shrink-0 brand-divider"></div>
        
        <!-- Brand Typography -->
        <div class="brand-text d-flex flex-column justify-content-center lh-1 flex-grow-1">
            <div class="d-flex align-items-center gap-1 lh-1 text-truncate">
                <span class="sgc-logo-title flex-shrink-0">SGC</span>
                <span class="sgc-logo-subtitle text-truncate">• SENA EMPRESA</span>
            </div>
            <small class="text-truncate mt-1 d-block opacity-75">
                Gestión de Calidad • CFA La Angostura
            </small>
        </div>
    </a>

    <!-- Sidebar Container -->
    <div class="sidebar p-0 d-flex flex-column justify-content-between" style="min-height: calc(100vh - 60px);">
        <div style="overflow-x: hidden; width: 100%;">
            <!-- Center Institutional Pill Badge -->
            <div class="sidebar-badge-container">
                <div class="sgc-sidebar-badge">
                    <span class="pulse-dot"></span>
                    <small class="text-truncate">
                        Regional Huila • CFA La Angostura
                    </small>
                </div>
            </div>

            <!-- Sidebar Navigation Menu -->
            <nav class="mt-2 px-3" style="overflow-x: hidden; width: 100%;">
                <ul class="nav nav-pills nav-sidebar flex-column gap-1" data-widget="treeview" role="menu" data-accordion="false" style="overflow-x: hidden; width: 100%;">
                    
                    <!-- 1. Inicio / Dashboard -->
                    @php
                        $isAdminInicioActive = request()->routeIs('sgc.admin.dashboard') || request()->routeIs('sgc.dashboard');
                    @endphp
                    <li class="nav-item">
                        <a href="{{ route('sgc.admin.dashboard') }}" class="nav-link d-flex align-items-center gap-3 {{ $isAdminInicioActive ? 'active' : '' }}" title="Inicio">
                            <i class="nav-icon fas fa-house"></i>
                            <p class="mb-0 text-truncate">Inicio</p>
                        </a>
                    </li>

                    <!-- 2. Gestión de Usuarios -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'gestionar_usuarios')))
                        @php
                            $isUsuariosActive = request()->routeIs('sgc.usuarios.*');
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.usuarios.index') }}" class="nav-link d-flex align-items-center gap-3 {{ $isUsuariosActive ? 'active' : '' }}" title="Usuarios">
                                <i class="nav-icon fas fa-users-gear"></i>
                                <p class="mb-0 text-truncate">Usuarios</p>
                            </a>
                        </li>
                    @endif

                    <!-- 2.1. Roles y Permisos SGC -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'gestionar_roles_permisos')))
                        @php
                            $isRolesActive = request()->routeIs('sgc.roles-permisos.*');
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.roles-permisos.index') }}" class="nav-link d-flex align-items-center gap-3 {{ $isRolesActive ? 'active' : '' }}" title="Roles y Permisos">
                                <i class="nav-icon fas fa-shield-halved"></i>
                                <p class="mb-0 text-truncate">Roles y Permisos</p>
                            </a>
                        </li>
                    @endif

                    <!-- 2.2. Solicitudes SGC -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'gestionar_roles_permisos') || auth()->user()->tieneAccesoModulo('SGC', 'consultar_solicitud')))
                        @php
                            $isSolicitudesAdminActive = request()->routeIs('sgc.admin.solicitudes.*') || request()->routeIs('sgc.solicitudes.evaluar') || request()->routeIs('sgc.solicitudes.show');
                            $adminPendingSolicitudes = \Modules\SGC\Models\Solicitud::whereIn('estado', ['radicada', 'en_revision'])->count();
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.admin.solicitudes.index') }}" class="nav-link d-flex align-items-center justify-content-between gap-2 {{ $isSolicitudesAdminActive ? 'active' : '' }}" title="Solicitudes">
                                <div class="d-flex align-items-center gap-3 overflow-hidden">
                                    <i class="nav-icon fas fa-file-circle-check"></i>
                                    <p class="mb-0 text-truncate">Solicitudes</p>
                                </div>
                                @if($adminPendingSolicitudes > 0)
                                    <span class="badge rounded-pill bg-warning text-dark px-2 py-0.5" style="font-size: 10px;">{{ $adminPendingSolicitudes }}</span>
                                @endif
                            </a>
                        </li>
                    @endif

                    <!-- 3. Documentos -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'consultar_documento')))
                        @php
                            $isDocsAdminActive = request()->routeIs('sgc.documentos.*');
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.documentos.index') }}" class="nav-link d-flex align-items-center gap-3 {{ $isDocsAdminActive ? 'active' : '' }}" title="Documentos">
                                <i class="nav-icon fas fa-file-lines"></i>
                                <p class="mb-0 text-truncate">Documentos</p>
                            </a>
                        </li>
                    @endif

                    <!-- 3.1. Estructura Documental (Procesos, Áreas, Tipos) -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'gestionar_estructura_documental')))
                        @php
                            $isEstructuraAdminActive = request()->routeIs('sgc.estructura-documental.*') || request()->routeIs('sgc.procesos.*') || request()->routeIs('sgc.areas.*') || request()->routeIs('sgc.tipos-documento.*');
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.estructura-documental.index') }}" class="nav-link d-flex align-items-center gap-3 {{ $isEstructuraAdminActive ? 'active' : '' }}" title="Estructura Documental">
                                <i class="nav-icon fas fa-folder-tree"></i>
                                <p class="mb-0 text-truncate">Estructura Documental</p>
                            </a>
                        </li>
                    @endif

                    <!-- 5. Versiones -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'gestionar_versiones')))
                        @php
                            $isVersionesActive = request()->routeIs('sgc.versiones.*');
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.versiones.index') }}" class="nav-link d-flex align-items-center gap-3 {{ $isVersionesActive ? 'active' : '' }}" title="Versiones">
                                <i class="nav-icon fas fa-code-fork"></i>
                                <p class="mb-0 text-truncate">Versiones</p>
                            </a>
                        </li>
                    @endif

                    <!-- 6. Trazabilidad -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'ver_trazabilidad')))
                        @php
                            $isTrazabilidadActive = request()->routeIs('sgc.trazabilidad.*');
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.trazabilidad.index') }}" class="nav-link d-flex align-items-center gap-3 {{ $isTrazabilidadActive ? 'active' : '' }}" title="Trazabilidad">
                                <i class="nav-icon fas fa-chart-line"></i>
                                <p class="mb-0 text-truncate">Trazabilidad</p>
                            </a>
                        </li>
                    @endif

                    <!-- 7. Reportes -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'ver_reportes')))
                        @php
                            $isReportesActive = request()->routeIs('sgc.reportes.*');
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.reportes.index') }}" class="nav-link d-flex align-items-center gap-3 {{ $isReportesActive ? 'active' : '' }}" title="Reportes">
                                <i class="nav-icon fas fa-clock-rotate-left"></i>
                                <p class="mb-0 text-truncate">Reportes</p>
                            </a>
                        </li>
                    @endif

                </ul>
            </nav>
        </div>

        <!-- Sidebar Bottom: Logout -->
        <div class="p-3 border-top mt-auto sidebar-logout-container" style="overflow: hidden; width: 100%;">
            <a href="{{ route('logout') }}" class="text-decoration-none fw-semibold d-flex align-items-center gap-2 px-2 py-1.5 rounded-2" title="Cerrar Sesión" style="width: 100%; overflow: hidden;">
                <i class="fas fa-arrow-right-from-bracket flex-shrink-0"></i>
                <span class="text-truncate">Cerrar Sesión</span>
            </a>
        </div>
    </div>

</aside>
