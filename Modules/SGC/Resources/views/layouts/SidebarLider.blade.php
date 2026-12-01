<!-- ======= MAIN SIDEBAR LÍDER DE ÁREA (AdminLTE & Bootstrap) ======= -->
<aside id="sgc-menu" class="main-sidebar elevation-1">
    
    <!-- Brand Logo Header with Official SENA Logo & Typography (Identical to Admin) -->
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
                    
                    <!-- 1. Inicio / Dashboard Líder -->
                    @php
                        $isInicioActive = request()->routeIs('sgc.lider_area.dashboard');
                    @endphp
                    <li class="nav-item">
                        <a href="{{ route('sgc.lider_area.dashboard') }}" 
                           class="nav-link d-flex align-items-center gap-3 {{ $isInicioActive ? 'active' : '' }}" 
                           title="Inicio">
                            <i class="nav-icon fas fa-house"></i>
                            <p class="mb-0 text-truncate">Inicio</p>
                        </a>
                    </li>

                    <!-- 2. Solicitudes -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'crear_solicitud') || auth()->user()->tieneAccesoModulo('SGC', 'consultar_solicitud')))
                        @php
                            $isHistorialActive = request()->routeIs('sgc.lider_area.solicitudes.*');
                            $liderPendingCount = auth()->check() ? \Modules\SGC\Models\Solicitud::where('solicitado_por', auth()->id())->whereIn('estado', ['radicada', 'en_revision'])->count() : 0;
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.lider_area.solicitudes.index') }}" 
                               class="nav-link d-flex align-items-center justify-content-between gap-2 {{ $isHistorialActive ? 'active' : '' }}" 
                               title="Solicitudes">
                                <div class="d-flex align-items-center gap-3 overflow-hidden">
                                    <i class="nav-icon fas fa-file-circle-check"></i>
                                    <p class="mb-0 text-truncate">Solicitudes</p>
                                </div>
                                @if($liderPendingCount > 0)
                                    <span class="badge rounded-pill bg-warning text-dark px-2 py-0.5" style="font-size: 10px;">{{ $liderPendingCount }}</span>
                                @endif
                            </a>
                        </li>
                    @endif

                    <!-- 3. Documentos -->
                    @if(auth()->check() && (auth()->user()->hasSuperAdmin() || auth()->user()->tieneAccesoModulo('SGC', 'consultar_documento')))
                        @php
                            $isDocsActive = request()->routeIs('sgc.documentosVigentes.*') || (request()->routeIs('sgc.documentos.*') && !request()->has('tipo_doc_id'));
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route('sgc.documentosVigentes.index') }}" 
                               class="nav-link d-flex align-items-center gap-3 {{ $isDocsActive ? 'active' : '' }}" 
                               title="Documentos">
                                <i class="nav-icon fas fa-folder-open"></i>
                                <p class="mb-0 text-truncate">Documentos</p>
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
