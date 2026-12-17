<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title>SGC • Sistema de Gestión de Calidad | SENA Empresa</title>
    <meta name="description" content="Sistema de Gestión de Calidad (SGC) - Plataforma oficial de documentación de calidad del Centro de Formación Agroindustrial La Angostura, SENA Regional Huila.">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('modules/sgc/img/Logo.png') }}">

    <!-- Google Fonts: Outfit (Titulares limpios) & Plus Jakarta Sans (Texto de lectura) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Sora:wght@600;700;800&family=Space+Grotesk:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & FontAwesome Icons -->
    <link href="https://sicefa.com.co/general/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- SGC Core Design System (Official 6-Color Palette & Components) -->
    <link rel="stylesheet" href="{{ asset('modules/sgc/css/base/app.css') }}?v={{ file_exists(public_path('modules/sgc/css/base/app.css')) ? filemtime(public_path('modules/sgc/css/base/app.css')) : time() }}">
    <!-- SGC Welcome Page Stylesheet (Zero Inline CSS) -->
    <link rel="stylesheet" href="{{ asset('modules/sgc/css/pages/welcome.css') }}?v={{ file_exists(public_path('modules/sgc/css/pages/welcome.css')) ? filemtime(public_path('modules/sgc/css/pages/welcome.css')) : time() }}">
    <link rel="stylesheet" href="https://unpkg.com/lenis@1.1.13/dist/lenis.css">
    <link rel="stylesheet" href="{{ asset('modules/sgc/css/effects/motion.css') }}?v={{ filemtime(public_path('modules/sgc/css/effects/motion.css')) }}">
</head>

<body class="sgc-welcome-body">

    <!-- ======= NAVBAR INSTITUCIONAL SGC ======= -->
    <nav class="navbar navbar-expand-xl welcome-navbar">
        <div class="container-fluid px-3 px-xl-5 welcome-nav-container">
            <!-- Brand Logo SENA & SGC -->
            <a class="navbar-brand d-flex align-items-center gap-3 text-decoration-none me-0" href="{{ url('/sgc') }}">
                <img src="{{ asset('modules/sgc/img/Logo.png') }}" alt="Logo SENA" class="welcome-nav-logo">
                <div class="d-none d-sm-block welcome-nav-divider"></div>
                <div class="d-flex flex-column justify-content-center">
                    <div class="d-flex align-items-center gap-2 lh-1">
                        <span class="fw-bold fs-5 sgc-navbar-brand-title">SGC</span>
                        <span class="fw-bold welcome-brand-badge">&bull; SENA EMPRESA</span>
                    </div>
                    <small class="welcome-brand-caption">Gestión de Calidad &bull; CFA La Angostura</small>
                </div>
            </a>

            <!-- Mobile Toggle -->
            <button class="navbar-toggler border-0 shadow-none p-2" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSGC" aria-controls="navbarSGC" aria-expanded="false" aria-label="Toggle navigation">
                <i class="fas fa-bars-staggered text-dark fs-5"></i>
            </button>

            <!-- Navbar Collapse Content -->
            <div class="collapse navbar-collapse" id="navbarSGC">
                <!-- Center Navigation Hub -->
                <div class="mx-auto my-2 my-xl-0 d-flex justify-content-center">
                    <div class="welcome-nav-pill-hub">
                        <a class="welcome-nav-link-item active" href="#inicio">
                            <i class="fas fa-house-chimney"></i>
                            <span>Inicio</span>
                        </a>
                        <a class="welcome-nav-link-item" href="#funcionalidades">
                            <i class="fas fa-layer-group"></i>
                            <span>Funcionalidades</span>
                        </a>
                        <a class="welcome-nav-link-item" href="#listado-maestro">
                            <i class="fas fa-book-bookmark"></i>
                            <span>Listado Maestro</span>
                        </a>
                        <a class="welcome-nav-link-item" href="#roles">
                            <i class="fas fa-users-gear"></i>
                            <span>Roles</span>
                        </a>
                    </div>
                </div>

                <!-- Right Action Zone (ERP Raiz Shared Layout Standard) -->
                <div class="d-flex align-items-center justify-content-center justify-content-xl-end gap-2 pt-2 pt-xl-0">
                    <a href="{{ route('home') }}" class="btn btn-sm sgc-portal-link px-3 py-1.5 d-inline-flex align-items-center gap-1.5" title="Volver al Portal ERP Principal">
                        <i class="fas fa-arrow-left"></i>
                        <span>Portal ERP</span>
                    </a>

                    @auth
                        <!-- User Profile Dropdown (Standard ERP Raiz) -->
                        <div class="dropdown">
                            <button class="btn btn-sm p-1 ps-2 pe-2.5 d-flex align-items-center gap-2 sgc-user-dropdown-btn dropdown-toggle border-0" 
                                    type="button" 
                                    id="welcomeUserDropdown" 
                                    data-bs-toggle="dropdown" 
                                    aria-expanded="false"
                                    title="Opciones de Cuenta">
                                <div class="sgc-user-avatar rounded-circle d-flex align-items-center justify-content-center shadow-xs">
                                    {{ Auth::user()->initials ?? 'SE' }}
                                </div>
                                <div class="text-start d-none d-sm-block pe-1 lh-1">
                                    <span class="fw-bold d-block text-dark small">
                                        {{ Str::limit(Auth::user()->full_name ?? 'Usuario SGC', 18) }}
                                    </span>
                                    <span class="badge sgc-role-badge mt-0.5">
                                        {{ Auth::user()->primary_role ?? 'Usuario' }}
                                    </span>
                                </div>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2 mt-2 sgc-profile-menu" aria-labelledby="welcomeUserDropdown">
                                <li class="p-2.5 border-bottom mb-1">
                                    <div class="fw-bold text-dark fs-7">{{ Auth::user()->full_name ?? 'Usuario SGC' }}</div>
                                    <small class="text-muted d-block text-truncate small">{{ Auth::user()->correo ?? Auth::user()->email ?? '' }}</small>
                                    <div class="mt-1.5">
                                        <span class="badge sgc-role-badge-pill">
                                            <i class="fas fa-user-shield me-1"></i> {{ Auth::user()->primary_role ?? 'Usuario' }}
                                        </span>
                                    </div>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2 px-2.5 rounded-3 fw-semibold d-flex align-items-center gap-2 sgc-dropdown-item" href="{{ route('home') }}">
                                        <i class="fas fa-th-large text-primary fs-7"></i>
                                        <span class="small">Portal ERP Principal</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2 px-2.5 rounded-3 fw-semibold d-flex align-items-center gap-2 sgc-dropdown-item" href="{{ route('sgc.dashboard') }}">
                                        <i class="fas fa-gauge-high text-sena-green fs-7"></i>
                                        <span class="small">Mi Dashboard SGC</span>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1 opacity-50"></li>
                                <li>
                                    <a class="dropdown-item py-2 px-2.5 rounded-3 fw-semibold text-danger d-flex align-items-center gap-2 sgc-dropdown-item-logout" href="{{ route('logout') }}">
                                        <i class="fas fa-sign-out-alt fs-7"></i>
                                        <span class="small">Cerrar Sesión</span>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Direct Quick Logout Button (Top-Right Navbar) -->
                        <a href="{{ route('logout') }}" class="btn btn-sm sgc-navbar-logout-btn" title="Cerrar Sesión de la Plataforma">
                            <i class="fas fa-arrow-right-from-bracket"></i>
                            <span class="d-none d-lg-inline ms-1">Salir</span>
                        </a>
                    @else
                        <a href="{{ route('login', ['redirect' => '/sgc']) }}" class="btn btn-sm btn-sgc-primary text-white rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5">
                            <i class="fas fa-right-to-bracket"></i>
                            <span>Iniciar Sesión</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- ======= MAIN CONTENT ======= -->
    <main>

        <!-- ======= SECCIÓN 1: INICIO (HERO SECTION) ======= -->
        <section id="inicio" class="welcome-hero-section overflow-hidden">
            <div class="section-sgc-container py-lg-4">
                <div class="row align-items-center g-5">
                    
                    <!-- Left Column: Title & Text (Slide-in-Left) -->
                    <div class="col-lg-6 text-center text-lg-start anim-hero-left">
                        <!-- Oficial Badge Pill -->
                        <div class="mb-4">
                            <span class="pill-oficial">
                                <i class="fas fa-circle welcome-hero-badge-dot"></i>
                                PLATAFORMA OFICIAL DE DOCUMENTACIÓN DE CALIDAD
                            </span>
                        </div>

                        <!-- Main Heading with Translucent Effect -->
                        <h1 class="hero-title-main mb-4">
                            <span class="hero-translucent-text">Toda la documentación de calidad de</span> 
                            <span class="text-sena-green-translucent">SENA Empresa</span> 
                            <span class="hero-translucent-text">en un solo lugar</span>
                        </h1>

                        <!-- Subtitle -->
                        <p class="welcome-hero-subtitle text-secondary mb-4 pb-2 leading-relaxed">
                            Bienvenido al Sistema de Gestión de Calidad (SGC) del Centro de Formación Agroindustrial La Angostura. Centralizamos, controlamos y agilizamos el ciclo de vida de los documentos oficiales para aprendices, instructores y líderes de área.
                        </p>

                        <!-- Action Buttons -->
                        <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start gap-3">
                            @auth
                                <a href="{{ route('sgc.dashboard') }}" class="btn-sena-cta-primary">
                                    <span>Ir al Dashboard</span>
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            @else
                                <a href="{{ route('login', ['redirect' => '/sgc']) }}" class="btn-sena-cta-primary">
                                    <span>Iniciar Sesión</span>
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            @endauth

                            <a href="#listado-maestro" class="btn-sena-cta-outline">
                                Explorar Documentos Públicos
                            </a>
                        </div>
                    </div>

                    <!-- Right Column: Hero Visual Mint Canvas with Active Documents (Slide-in-Right) -->
                    <div class="col-lg-6 anim-hero-right">
                        <div class="hero-mint-canvas shadow-sm">
                            
                            <!-- Header Bar inside Mint Canvas -->
                            <div class="d-flex align-items-center justify-content-between mb-3 px-1">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge shadow-sm rounded-pill font-heading fw-bold welcome-hero-mint-badge">
                                        <i class="fas fa-certificate text-success me-1"></i> Documentos Vigentes Oficiales
                                    </span>
                                </div>
                                <span class="badge rounded-pill welcome-hero-mint-counter">
                                    {{ isset($documentosVigentes) ? $documentosVigentes->count() : 0 }} Activos
                                </span>
                            </div>

                            <!-- Scrollable Container of Active Documents -->
                            <div class="hero-docs-scroll">
                                @forelse($documentosVigentes as $idx => $d)
                                    @php
                                        $pNom = $d->proceso->nombre ?? 'General';
                                        $liderNom = $d->responsable->nombre_completo ?? ($d->area->nombre ?? 'Calidad');
                                    @endphp
                                    <div class="hero-floating-card anim-hero-card-{{ ($idx % 4) + 1 }}" onclick="openDocFullModal({{ $d->id }})" title="Ver detalle de {{ $d->nombre }}">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <div class="d-flex align-items-center gap-2 text-truncate me-2">
                                                <i class="far fa-file-lines text-success fs-5 flex-shrink-0"></i>
                                                <span class="hero-floating-card-title text-truncate">{{ $d->nombre }}</span>
                                            </div>
                                            <span class="badge-status-vigente flex-shrink-0">
                                                <svg class="badge-status-icon" width="13" height="13" viewBox="0 0 16 16" fill="currentColor">
                                                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
                                                </svg>
                                                <span>Vigente</span>
                                            </span>
                                        </div>
                                        <div class="hero-card-meta d-flex align-items-center justify-content-between">
                                            <span>Código: <strong class="badge-doc-code py-0 px-1.5">{{ $d->codigo }}</strong></span>
                                            <span>Versión: <span class="badge-version-pill py-0 px-2">{{ $d->version_publica }}</span></span>
                                            <span class="text-truncate hero-card-lider">Líder: {{ $liderNom }}</span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-muted bg-white rounded-4 border">
                                        <i class="fas fa-folder-open fs-3 text-secondary mb-2 d-block"></i>
                                        <span>No hay documentos vigentes publicados aún.</span>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- ======= SECCIÓN 2: FUNCIONALIDADES CLAVE (IMAGE 1) ======= -->
        <section id="funcionalidades" class="py-sgc bg-white overflow-hidden">
            <div class="section-sgc-container">
                
                <!-- Centered Header -->
                <div class="text-center mb-5 pb-2 reveal-from-bottom">
                    <span class="pill-section-tag mb-3">SISTEMA INTELIGENTE</span>
                    <h2 class="display-6 fw-bold font-heading welcome-section-title">
                        Funcionalidades Clave
                    </h2>
                    <p class="welcome-section-subtitle text-muted fs-6 mx-auto mb-0">
                        Herramientas innovadoras diseñadas para el control total de la calidad en nuestra sede agroindustrial
                    </p>
                </div>

                <!-- 6 Cards Grid (3 columns x 2 rows) -->
                <div class="row g-4">
                    <!-- Card 1: Carga de Documentos -->
                    <div class="col-lg-4 col-md-6 col-12 reveal-from-left stagger-delay-1">
                        <div class="func-card-item">
                            <div class="func-icon-square">
                                <i class="bi bi-cloud-arrow-up"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Carga de Documentos</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Registro con metadatos completos y clasificación precisa por proceso.
                            </p>
                        </div>
                    </div>

                    <!-- Card 2: Control de Versiones -->
                    <div class="col-lg-4 col-md-6 col-12 reveal-from-bottom stagger-delay-2">
                        <div class="func-card-item">
                            <div class="func-icon-square">
                                <i class="bi bi-bezier2"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Control de Versiones</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Historial completo con versión vigente única garantizada en tiempo real.
                            </p>
                        </div>
                    </div>

                    <!-- Card 3: Flujo de Aprobación -->
                    <div class="col-lg-4 col-md-6 col-12 reveal-from-right stagger-delay-3">
                        <div class="func-card-item">
                            <div class="func-icon-square">
                                <i class="bi bi-list-check"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Flujo de Aprobación</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Ciclo de vida estructurado: Borrador &rarr; En Revisión &rarr; Vigente &rarr; Obsoleto.
                            </p>
                        </div>
                    </div>

                    <!-- Card 4: Listado Maestro -->
                    <div class="col-lg-4 col-md-6 col-12 reveal-from-left stagger-delay-4">
                        <div class="func-card-item">
                            <div class="func-icon-square">
                                <i class="bi bi-list-task"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Listado Maestro</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Publicación automática organizada por proceso institucional del SENA.
                            </p>
                        </div>
                    </div>

                    <!-- Card 5: Acceso por Roles -->
                    <div class="col-lg-4 col-md-6 col-12 reveal-from-bottom stagger-delay-5">
                        <div class="func-card-item">
                            <div class="func-icon-square">
                                <i class="bi bi-person-lock"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Acceso por Roles</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Permisos diferenciados y seguridad estricta para cada tipo de usuario.
                            </p>
                        </div>
                    </div>

                    <!-- Card 6: Reportes y Trazabilidad -->
                    <div class="col-lg-4 col-md-6 col-12 reveal-from-right stagger-delay-6">
                        <div class="func-card-item">
                            <div class="func-icon-square">
                                <i class="bi bi-bar-chart-line"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Reportes y Trazabilidad</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Seguimiento completo e inalterable de toda actividad documental.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </section>

                <!-- ======= SECCIÓN 3: LISTADO MAESTRO POR ÁREAS ======= -->
        <section id="listado-maestro" class="py-sgc welcome-section-bg-alt overflow-hidden">
            <div class="section-sgc-container">

                <!-- Centered Header -->
                <div class="text-center mb-5 pb-2 reveal-from-bottom">
                    <span class="pill-section-tag mb-3">CONSULTA EN LÍNEA</span>
                    <h2 class="display-6 fw-bold font-heading welcome-section-title">
                        Listado Maestro
                    </h2>
                    <p class="welcome-section-subtitle text-muted fs-6 mx-auto mb-0">
                        Selecciona un Área para consultar y descargar los documentos vigentes del Sistema de Gestión de Calidad
                    </p>
                </div>

                <!-- VISTA 1: Cuadrícula de tarjetas de Área -->
                <div id="sgc-areas-view" class="sgc-areas-view">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                        <span id="sgc-areas-count-label" class="text-muted fs-7">Cargando áreas...</span>
                        <a href="{{ route('sgc.public.listado-maestro.pdf') }}" target="_blank" class="btn-sena-export-master-pdf" title="Descargar Listado Maestro completo en PDF">
                            <i class="fas fa-file-pdf"></i>
                            <span>Descargar Listado Maestro (PDF)</span>
                        </a>
                    </div>
                    <div id="sgc-areas-grid" class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="sgc-docs-loading">
                                <div class="sgc-spinner"></div>
                                <span>Cargando áreas...</span>
                            </div>
                        </div>
                    </div>
                    <div id="sgc-areas-pagination" class="sgc-areas-pagination mt-2"></div>
                </div>

                <!-- VISTA 2: Documentos del Área seleccionada -->
                <div id="sgc-docs-view" class="sgc-docs-view d-none">
                    <div class="sgc-docs-view-header">
                        <button id="sgc-back-btn" class="btn-sgc-back" aria-label="Volver al listado de áreas">
                            <i class="fas fa-arrow-left"></i> Volver
                        </button>
                        <div>
                            <span class="sgc-area-title-badge">
                                <i class="bi bi-building"></i>
                                <span>Área seleccionada</span>
                            </span>
                            <h3 id="sgc-area-title" class="sgc-area-heading mt-1"></h3>
                        </div>
                    </div>
                    <!-- Filtros -->
                    <div class="sgc-docs-filters-bar mb-4">
                        <div class="row g-3 align-items-end">
                            <div class="col-lg-4 col-md-6">
                                <label class="sgc-filter-label" for="sgc-filter-search">Buscar</label>
                                <div class="filter-search-box">
                                    <i class="fas fa-magnifying-glass"></i>
                                    <input type="text" id="sgc-filter-search" class="form-control" placeholder="Código o nombre del documento...">
                                </div>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <label class="sgc-filter-label" for="sgc-filter-proceso">Proceso</label>
                                <select id="sgc-filter-proceso" class="form-select filter-select">
                                    <option value="">Todos los procesos</option>
                                    @foreach($procesos as $proceso)
                                        <option value="{{ $proceso->id }}">{{ $proceso->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <label class="sgc-filter-label" for="sgc-filter-tipo">Tipo Documental</label>
                                <select id="sgc-filter-tipo" class="form-select filter-select">
                                    <option value="">Todos los tipos</option>
                                    @foreach($tiposDocumento as $tipo)
                                        <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-6">
                                <button id="sgc-clear-filters" class="btn-sgc-clear-filters w-100" title="Limpiar todos los filtros">
                                    <i class="fas fa-times"></i> Limpiar
                                </button>
                            </div>
                        </div>
                    </div>
                    <!-- Lista de documentos -->
                    <div id="sgc-docs-list">
                        <div class="sgc-docs-loading">
                            <div class="sgc-spinner"></div>
                            <span>Cargando documentos...</span>
                        </div>
                    </div>
                </div>

            </div>
        </section>
<!-- ======= SECCIÓN 4: ROLES DEL SISTEMA (IMAGE 3 TOP) ======= -->
        <section id="roles" class="py-sgc bg-white overflow-hidden">
            <div class="section-sgc-container">
                
                <!-- Centered Header -->
                <div class="text-center mb-5 pb-2 reveal-from-bottom">
                    <span class="pill-section-tag mb-3">PERFILES ACCESIBLES</span>
                    <h2 class="display-6 fw-bold font-heading welcome-section-title">
                        Roles del Sistema
                    </h2>
                    <p class="welcome-section-subtitle text-muted fs-6 mx-auto mb-0">
                        Estructura jerárquica robusta para asegurar la integridad de la información institucional
                    </p>
                </div>

                <!-- 4 Roles Grid (4 columns: col-xl-3 col-md-6 col-12) -->
                <div class="row g-4">
                    <!-- Role 1: Administrador (Slide-in-Left) -->
                    <div class="col-xl-3 col-md-6 col-12 reveal-from-left stagger-delay-1">
                        <div class="role-system-card">
                            <div class="role-icon-box">
                                <i class="bi bi-person-gear"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Administrador</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Control total dero que ahora e la plataforma, configuración global del sistema y asignación de permisos generales.
                            </p>
                        </div>
                    </div>

                    <!-- Role 2: Responsable de Calidad (Slide-in-Bottom) -->
                    <div class="col-xl-3 col-md-6 col-12 reveal-from-bottom stagger-delay-2">
                        <div class="role-system-card">
                            <div class="role-icon-box">
                                <i class="bi bi-shield-check"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Responsable de Calidad</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Aprobación oficial de documentos, supervisión integral del SGC y trazabilidad periódicas.
                            </p>
                        </div>
                    </div>

                    <!-- Role 3: Líder de Área (Slide-in-Bottom) -->
                    <div class="col-xl-3 col-md-6 col-12 reveal-from-bottom stagger-delay-3">
                        <div class="role-system-card">
                            <div class="role-icon-box">
                                <i class="bi bi-people"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Líder de Área</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Creación, actualización y administración de los documentos correspondientes a su proceso.
                            </p>
                        </div>
                    </div>

                    <!-- Role 4: Aprendiz / Instructor (Slide-in-Right) -->
                    <div class="col-xl-3 col-md-6 col-12 reveal-from-right stagger-delay-4">
                        <div class="role-system-card">
                            <div class="role-icon-box">
                                <i class="bi bi-book"></i>
                            </div>
                            <h4 class="fw-bold font-heading fs-5 text-dark mb-2">Aprendiz / Instructor</h4>
                            <p class="text-muted fs-7 mb-0 leading-relaxed">
                                Consulta libre, visualización y descarga directa de documentos vigentes para su formación.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- ======= SECCIÓN 5: CALL TO ACTION BANNER (IMAGE 3 BOTTOM) ======= -->
        <section class="reveal-scale-up text-center welcome-cta-section">
            <div class="section-sgc-container">
                <h2 class="display-5 fw-bold font-heading welcome-cta-title">
                    ¿Listo para gestionar la calidad?
                </h2>
                <p class="welcome-cta-subtitle">
                    Accede al sistema y consulta los documentos de tu proceso de manera ágil y centralizada.
                </p>
                <div>
                    @auth
                        <a href="{{ route('sgc.dashboard') }}" class="btn-sena-cta-primary">
                            <i class="fas fa-gauge-high me-1"></i>
                            <span>Ir a mi Dashboard</span>
                        </a>
                    @else
                        <a href="{{ route('login', ['redirect' => '/sgc']) }}" class="btn-sena-cta-primary">
                            <i class="fas fa-user-lock me-1"></i>
                            <span>Iniciar Sesión ahora</span>
                        </a>
                    @endauth
                </div>
            </div>
        </section>

    </main>

    <!-- ======= FOOTER INSTITUCIONAL LIGHT ======= -->
    <footer class="welcome-footer reveal-from-bottom">
        <div class="section-sgc-container">
            <div class="row align-items-start justify-content-between g-4">
                <!-- Left Column -->
                <div class="col-lg-6">
                    <h5 class="welcome-footer-brand">SGC SENA</h5>
                    <p class="mb-1 text-muted small">Servicio Nacional de Aprendizaje - SENA</p>
                    <p class="mb-1 text-muted small">Centro de Formación Agroindustrial La Angostura</p>
                    <p class="mb-0 text-muted small">Regional Huila, Colombia.</p>
                </div>

                <!-- Right Column: Autores -->
                <div class="col-lg-6 text-lg-end">
                    <div class="welcome-footer-tag">DESARROLLADO POR:</div>
                    <p class="mb-0 text-muted welcome-footer-authors">
                        Andrés Felipe Montes Avirama y Cristian Alejandro Suaza Ruiz — Tecnólogo en ADSO, Ficha 3288036
                    </p>
                </div>
            </div>

            <hr class="text-muted opacity-25 my-4">

            <!-- Subfooter bottom bar -->
            <div class="d-flex flex-wrap justify-content-between align-items-center welcome-footer-sub">
                <span>&copy; {{ date('Y') }} Servicio Nacional de Aprendizaje - SENA. Todos los derechos reservados.</span>
                <span>Ficha ADSO 3288036 &nbsp;&bull;&nbsp; Huila, Colombia</span>
            </div>
        </div>
    </footer>

    <!-- ======= MODAL: DETALLE DE METADATOS E HISTORIAL DE VERSIONES (VERDE SUAVE) ======= -->
    <div class="modal fade" id="modalDocPreview" tabindex="-1" aria-labelledby="modalDocPreviewLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <!-- Modal Header -->
                <div class="modal-header modal-header-sgc d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="modal-icon-box shadow-xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-file-earmark-text text-dark" viewBox="0 0 16 16">
                                <path d="M5.5 7a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1zM5 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5"/>
                                <path d="M9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V4.5zm0 1v2A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1z"/>
                            </svg>
                        </div>
                        <div>
                            <h5 class="modal-title-sgc" id="modalPreviewDocHeaderTitle">Detalle del Documento</h5>
                            <p class="modal-subtitle-sgc" id="modalPreviewDocHeaderSubtitle">Metadatos e historial de versiones</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Subheader: Navigation Tabs (2 Tabs Only) -->
                <div class="modal-tab-header">
                    <ul class="nav nav-tabs border-0" id="modalDocTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="modal-tab-btn active" id="tab-meta-btn" data-bs-toggle="tab" data-bs-target="#tab-meta-pane" type="button" role="tab">
                                Metadatos
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="modal-tab-btn" id="tab-versiones-btn" data-bs-toggle="tab" data-bs-target="#tab-versiones-pane" type="button" role="tab">
                                Historial de Versiones
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Modal Body -->
                <div class="modal-body modal-body-sgc">
                    <div id="modalDocContenido"></div>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer modal-footer-sgc d-flex justify-content-between align-items-center">
                    <a href="#" id="modalBtnDownloadOfficialPdf" class="btn-modal-download">
                        <i class="fas fa-file-pdf"></i>
                        <span>Descargar PDF Oficial</span>
                    </a>
                    <button type="button" class="btn btn-outline-secondary btn-modal-close" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    @include('sgc::layouts.partials.scripts-comunes')

    <!-- Bootstrap JS Bundle -->
    <script src="https://sicefa.com.co/general/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Client Scripts for Table Filters, Full Modal Preview & Scroll Reveal -->
    <script>
        // =========================================================================
        // MOTOR DE ANIMACIONES INTERACTIVAS AL SCROLL (INTERSECTION OBSERVER)
        // =========================================================================
        document.addEventListener('DOMContentLoaded', function () {
            const revealElements = document.querySelectorAll(
                '.reveal-from-left, .reveal-from-right, .reveal-from-bottom, .reveal-scale-up'
            );

            if ('IntersectionObserver' in window) {
                const revealObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-revealed');
                            observer.unobserve(entry.target);
                        }
                    });
                }, {
                    root: null,
                    threshold: 0.1,
                    rootMargin: '0px 0px -40px 0px'
                });

                revealElements.forEach(el => revealObserver.observe(el));
            } else {
                revealElements.forEach(el => el.classList.add('is-revealed'));
            }

            // Tabs listeners para toggle de clase active
            document.querySelectorAll('#modalDocTabs button[data-bs-toggle="tab"]').forEach(btn => {
                btn.addEventListener('shown.bs.tab', function (e) {
                    document.querySelectorAll('#modalDocTabs .modal-tab-btn').forEach(b => b.classList.remove('active'));
                    e.target.classList.add('active');
                });
            });

            // Inicializar filtro de tabla
            filterDocsTable();
        });

        // =========================================================================
        // LISTADO MAESTRO POR ÁREAS — Motor de Tarjetas y Documentos por Área
        // =========================================================================
        (function () {
            'use strict';

            // ── Estado Global ─────────────────────────────────────────────────────
            const API_AREAS     = '/sgc/public/areas';
            const API_DOCS      = '/sgc/public/areas/{id}/documentos';
            const PREVIEW_BASE  = '/sgc/public/documentos/{id}/preview';

            let sgcAreasPage       = 1;
            let sgcAreasLastPage   = 1;
            let sgcAreasTotal      = 0;
            let sgcCurrentAreaId   = null;
            let sgcCurrentAreaName = '';
            let sgcPrevAreasPage   = 1; // página guardada para restaurar al volver

            // ── Elementos del DOM ─────────────────────────────────────────────────
            const areasView     = document.getElementById('sgc-areas-view');
            const docsView      = document.getElementById('sgc-docs-view');
            const areasGrid     = document.getElementById('sgc-areas-grid');
            const areasPag      = document.getElementById('sgc-areas-pagination');
            const areasCountLbl = document.getElementById('sgc-areas-count-label');
            const docsList      = document.getElementById('sgc-docs-list');
            const areaTitle     = document.getElementById('sgc-area-title');
            const backBtn       = document.getElementById('sgc-back-btn');
            const filterSearch  = document.getElementById('sgc-filter-search');
            const filterProceso = document.getElementById('sgc-filter-proceso');
            const filterTipo    = document.getElementById('sgc-filter-tipo');
            const clearFilters  = document.getElementById('sgc-clear-filters');

            if (!areasView) return; // salida segura si la sección no existe

            // ── Helpers ───────────────────────────────────────────────────────────
            function showAreasView() {
                areasView.classList.remove('d-none');
                docsView.classList.add('d-none');
            }

            function showDocsView() {
                areasView.classList.add('d-none');
                docsView.classList.remove('d-none');
            }

            function spinnerHtml() {
                return '<div class="sgc-docs-loading"><div class="sgc-spinner"></div><span>Cargando...</span></div>';
            }

            function emptyHtml(msg) {
                return `<div class="sgc-docs-empty">
                    <div class="sgc-docs-empty-icon"><i class="fas fa-folder-open"></i></div>
                    <p class="sgc-docs-empty-msg">${msg}</p>
                </div>`;
            }

            // ── Cargar y renderizar tarjetas de Área ──────────────────────────────
            function loadAreas(page) {
                sgcAreasPage = page || 1;
                areasGrid.innerHTML = spinnerHtml();
                areasPag.innerHTML  = '';
                if (areasCountLbl) areasCountLbl.textContent = 'Cargando áreas...';

                fetch(`${API_AREAS}?page=${sgcAreasPage}`)
                    .then(r => r.json())
                    .then(data => {
                        if (!data.success) throw new Error('Error al cargar áreas.');
                        sgcAreasLastPage = data.pagination.last_page;
                        sgcAreasTotal    = data.pagination.total;
                        renderAreaCards(sgcEscapar(data.areas));
                        renderAreasPagination();
                        if (areasCountLbl) {
                            const start = (data.pagination.current_page - 1) * data.pagination.per_page + 1;
                            const end   = Math.min(start + data.pagination.per_page - 1, sgcAreasTotal);
                            areasCountLbl.textContent = sgcAreasTotal > 0
                                ? `Mostrando ${start}–${end} de ${sgcAreasTotal} área${sgcAreasTotal !== 1 ? 's' : ''}`
                                : 'No hay áreas activas registradas.';
                        }
                    })
                    .catch(() => {
                        areasGrid.innerHTML = emptyHtml('No se pudieron cargar las áreas. Intente más tarde.');
                    });
            }

            function renderAreaCards(areas) {
                if (!areas || areas.length === 0) {
                    areasGrid.innerHTML = emptyHtml('No hay áreas activas registradas en el sistema.');
                    return;
                }
                areasGrid.innerHTML = areas.map(area => {
                    const imgCover = area.imagen_url
                        ? `<img src="${area.imagen_url}" alt="Imagen del área ${area.nombre}" class="area-card-img" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.classList.remove('d-none');">
                           <div class="area-card-placeholder d-none"><i class="bi bi-building"></i></div>`
                        : `<div class="area-card-placeholder"><i class="bi bi-building"></i></div>`;

                    return `
                    <div class="col-xl-4 col-md-6 col-12">
                        <div class="area-card"
                             role="button"
                             tabindex="0"
                             data-area-id="${area.id}"
                             data-area-nombre="${area.nombre}"
                             aria-label="Consultar documentos vigentes del área ${area.nombre}"
                             onclick="sgcOpenArea(this.dataset.areaId, this.dataset.areaNombre)"
                             onkeydown="if(event.key==='Enter'||event.key===' '){sgcOpenArea(this.dataset.areaId, this.dataset.areaNombre);event.preventDefault();}">
                            
                            <div class="area-card-cover">
                                ${imgCover}
                            </div>

                            <div class="area-card-overlay">
                                <div class="area-card-dock">
                                    <h4 class="area-card-name text-white">${area.nombre}</h4>
                                    <div class="area-card-action">
                                        <span>Ver documentos vigentes</span>
                                        <span class="area-card-action-icon"><i class="fas fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>`;
                }).join('');
            }
            function renderAreasPagination() {
                areasPag.innerHTML = '';
                if (sgcAreasLastPage <= 1) return;

                let html = '';
                // Anterior
                html += `<button class="sgc-pag-btn" ${sgcAreasPage <= 1 ? 'disabled' : ''} onclick="sgcAreasGoPage(${sgcAreasPage - 1})" aria-label="Página anterior"><i class="fas fa-chevron-left"></i></button>`;
                // Páginas
                for (let i = 1; i <= sgcAreasLastPage; i++) {
                    if (i === 1 || i === sgcAreasLastPage || (i >= sgcAreasPage - 1 && i <= sgcAreasPage + 1)) {
                        html += `<button class="sgc-pag-btn ${i === sgcAreasPage ? 'active' : ''}" onclick="sgcAreasGoPage(${i})" aria-label="Página ${i}" aria-current="${i === sgcAreasPage ? 'page' : 'false'}">${i}</button>`;
                    } else if (i === sgcAreasPage - 2 || i === sgcAreasPage + 2) {
                        html += `<span class="text-muted px-1">…</span>`;
                    }
                }
                // Siguiente
                html += `<button class="sgc-pag-btn" ${sgcAreasPage >= sgcAreasLastPage ? 'disabled' : ''} onclick="sgcAreasGoPage(${sgcAreasPage + 1})" aria-label="Página siguiente"><i class="fas fa-chevron-right"></i></button>`;
                areasPag.innerHTML = html;
            }

            // ── Cargar documentos del área ─────────────────────────────────────────
            function loadAreaDocs() {
                if (!sgcCurrentAreaId) return;
                docsList.innerHTML = spinnerHtml();

                const params = new URLSearchParams();
                const q = filterSearch ? filterSearch.value.trim() : '';
                const proc = filterProceso ? filterProceso.value : '';
                const tipo = filterTipo ? filterTipo.value : '';
                if (q)    params.set('q', q);
                if (proc) params.set('proceso_id', proc);
                if (tipo) params.set('tipo_doc_id', tipo);

                const url = API_DOCS.replace('{id}', sgcCurrentAreaId) + (params.toString() ? '?' + params.toString() : '');

                fetch(url)
                    .then(r => r.json())
                    .then(data => {
                        if (!data.success) throw new Error('Error al cargar documentos.');
                        renderDocsList(sgcEscapar(data.documentos), data.total);
                    })
                    .catch(() => {
                        docsList.innerHTML = emptyHtml('Ocurrió un error al cargar los documentos. Por favor, intente de nuevo.');
                    });
            }

            function renderDocsList(docs, total) {
                if (!docs || docs.length === 0) {
                    docsList.innerHTML = emptyHtml('No se encontraron documentos vigentes. Intente con otros términos o contacte al área de calidad.');
                    return;
                }

                const rows = docs.map(d => {
                    const previewUrl  = PREVIEW_BASE.replace('{id}', d.id);
                    return `<tr>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                <span class="badge-sgc-doc-code">${d.codigo}</span>
                                <span class="badge-sgc-tipo">${d.tipo_doc}</span>
                            </div>
                        </td>
                        <td><strong class="text-dark">${d.nombre}</strong></td>
                        <td class="sgc-docs-col-proceso"><span class="text-secondary fw-semibold">${d.proceso}</span></td>
                        <td><span class="badge-sgc-version">${d.version}</span></td>
                        <td><span class="sgc-docs-date">${d.fecha}</span></td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="${previewUrl}" target="_blank" class="btn-sgc-visualizar" title="Visualizar en línea (solo lectura)">
                                    <i class="far fa-eye"></i> Visualizar
                                </a>
                                <a href="${d.download_url}" class="btn-sgc-descargar" title="Descargar PDF protegido">
                                    <i class="fas fa-file-pdf"></i> Descargar
                                </a>
                            </div>
                        </td>
                    </tr>`;
                }).join('');

                docsList.innerHTML = `
                <div class="sgc-docs-table-wrap">
                    <div class="table-responsive">
                        <table class="sgc-docs-table" role="table" aria-label="Documentos del área ${sgcEscapar(sgcCurrentAreaName)}">
                            <thead>
                                <tr>
                                    <th>CÓDIGO / TIPO</th>
                                    <th>NOMBRE DEL DOCUMENTO</th>
                                    <th class="sgc-docs-col-proceso">PROCESO</th>
                                    <th>VERSIÓN</th>
                                    <th>FECHA</th>
                                    <th>ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>
                    <div class="sgc-docs-summary">
                        <strong>${total}</strong> documento${total !== 1 ? 's' : ''} vigente${total !== 1 ? 's' : ''} encontrado${total !== 1 ? 's' : ''} en esta área.
                    </div>
                </div>`;
            }

            // ── Eventos ────────────────────────────────────────────────────────────
            if (backBtn) {
                backBtn.addEventListener('click', () => {
                    showAreasView();
                    // restaurar página previa en la cuadrícula
                    if (sgcAreasPage !== sgcPrevAreasPage) {
                        loadAreas(sgcPrevAreasPage);
                    }
                });
            }

            if (filterSearch) {
                let searchTimer;
                filterSearch.addEventListener('input', () => {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(loadAreaDocs, 350);
                });
            }

            if (filterProceso) filterProceso.addEventListener('change', loadAreaDocs);
            if (filterTipo)    filterTipo.addEventListener('change', loadAreaDocs);

            if (clearFilters) {
                clearFilters.addEventListener('click', () => {
                    if (filterSearch)  filterSearch.value  = '';
                    if (filterProceso) filterProceso.value = '';
                    if (filterTipo)    filterTipo.value    = '';
                    loadAreaDocs();
                });
            }

            // ── API Pública de funciones (llamadas desde onclick en HTML dinámico) ─
            window.sgcOpenArea = function (areaId, areaNombre) {
                sgcPrevAreasPage   = sgcAreasPage;
                sgcCurrentAreaId   = areaId;
                sgcCurrentAreaName = areaNombre;
                if (areaTitle) areaTitle.textContent = areaNombre;
                // Limpiar filtros al cambiar de área
                if (filterSearch)  filterSearch.value  = '';
                if (filterProceso) filterProceso.value = '';
                if (filterTipo)    filterTipo.value    = '';
                showDocsView();
                loadAreaDocs();
                // Scroll suave a la sección
                document.getElementById('listado-maestro').scrollIntoView({ behavior: 'smooth', block: 'start' });
            };

            window.sgcAreasGoPage = function (page) {
                loadAreas(page);
            };

            // ── Arranque ──────────────────────────────────────────────────────────
            loadAreas(1);
        })();
        let currentWelcomePage = 1;
        const welcomePageSize = 8;

        function filterDocsTable(page = 1) {
            currentWelcomePage = page;
            const searchInput = document.getElementById('filterSearchInput');
            const searchVal = searchInput ? searchInput.value.toLowerCase().trim() : '';
            const processSelect = document.getElementById('filterProcessSelect');
            const processVal = processSelect ? processSelect.value : 'TODOS';
            
            const rows = Array.from(document.querySelectorAll('#mainDocsTable tbody tr.doc-row-item'));
            const matchingRows = [];

            rows.forEach(row => {
                const code = (row.getAttribute('data-code') || '').toLowerCase();
                const name = (row.getAttribute('data-name') || '').toLowerCase();
                const process = row.getAttribute('data-process') || '';

                const matchesSearch = !searchVal || code.includes(searchVal) || name.includes(searchVal);
                const matchesProcess = processVal === 'TODOS' || process === processVal;

                if (matchesSearch && matchesProcess) {
                    matchingRows.push(row);
                } else {
                    row.style.display = 'none';
                }
            });

            const totalMatches = matchingRows.length;
            const totalPages = Math.ceil(totalMatches / welcomePageSize) || 1;
            if (currentWelcomePage > totalPages) currentWelcomePage = totalPages;

            const startIdx = (currentWelcomePage - 1) * welcomePageSize;
            const endIdx = startIdx + welcomePageSize;

            matchingRows.forEach((row, idx) => {
                if (idx >= startIdx && idx < endIdx) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });

            const countLabel = document.getElementById('docCountLabel');
            if (countLabel) {
                const showingStart = totalMatches === 0 ? 0 : startIdx + 1;
                const showingEnd = Math.min(endIdx, totalMatches);
                countLabel.textContent = `Mostrando ${showingStart}-${showingEnd} de ${totalMatches} documentos`;
            }

            const exportBtn = document.getElementById('btnExportListadoMaestroPdf');
            if (exportBtn) {
                const basePdfUrl = "{{ route('sgc.public.listado-maestro.pdf') }}";
                exportBtn.href = (processVal && processVal !== 'TODOS') 
                    ? `${basePdfUrl}?proceso=${encodeURIComponent(processVal)}` 
                    : basePdfUrl;
            }

            renderWelcomePagination(totalPages, currentWelcomePage);
        }

        function renderWelcomePagination(totalPages, currentPage) {
            const container = document.getElementById('welcomeDocPagination');

            if (!container) return;

            if (totalPages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '';

            // Prev Button
            if (currentPage > 1) {
                html += `<button class="pagination-sena-pill" onclick="filterDocsTable(${currentPage - 1})" title="Anterior"><i class="fas fa-chevron-left" class="fs-8"></i></button>`;
            }

            // Page Buttons
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
                    const activeClass = i === currentPage ? 'active' : '';
                    html += `<button class="pagination-sena-pill ${activeClass}" onclick="filterDocsTable(${i})">${i}</button>`;
                } else if (i === currentPage - 2 || i === currentPage + 2) {
                    html += `<span class="text-muted px-1">...</span>`;
                }
            }

            // Next Button
            if (currentPage < totalPages) {
                html += `<button class="pagination-sena-pill" onclick="filterDocsTable(${currentPage + 1})" title="Siguiente"><i class="fas fa-chevron-right" class="fs-8"></i></button>`;
            }

            container.innerHTML = html;
        }

        // =========================================================================
        // APERTURA Y CARGA COMPLETA DEL MODAL DE DETALLE Y LÍNEA DE TIEMPO
        // =========================================================================
        async function openDocFullModal(docId) {
            const contenedor = document.getElementById('modalDocContenido');
            const titulo = document.getElementById('modalPreviewDocHeaderTitle');
            const btnDescarga = document.getElementById('modalBtnDownloadOfficialPdf');

            titulo.textContent = 'Cargando documento...';
            btnDescarga.classList.add('d-none');
            contenedor.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                    <span>Cargando información y versiones...</span>
                </div>
            `;
            // El portal usa una versión de Bootstrap sin getOrCreateInstance.
            const modalEl = document.getElementById('modalDocPreview');
            (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();

            try {
                const detalle = await sgcCargarDetalle(
                    `{{ url('/sgc/public/documentos') }}/${docId}/detalle?vista=html`,
                    contenedor,
                    document.getElementById('tab-meta-btn')
                );
                if (!detalle) return;

                titulo.textContent = detalle.dataset.titulo;
                btnDescarga.href = detalle.dataset.descarga;
                btnDescarga.title = `Descargar documento oficial en PDF: ${detalle.dataset.archivo}`;
                btnDescarga.classList.remove('d-none');
            } catch (err) {
                console.error(err);
                titulo.textContent = 'Detalle del Documento';
                contenedor.innerHTML = `
                    <div class="text-center py-4 text-danger">
                        <i class="fas fa-exclamation-triangle fs-3 mb-2 d-block"></i>
                        <span>No se pudo cargar la información del documento.</span>
                    </div>
                `;
            }
        }
    </script>
    <script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js"></script>
    <script src="{{ asset('modules/sgc/js/ui/motion.js') }}?v={{ filemtime(public_path('modules/sgc/js/ui/motion.js')) }}"></script>
</body>
</html>
