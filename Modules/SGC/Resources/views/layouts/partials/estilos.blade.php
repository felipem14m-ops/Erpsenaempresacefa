{{--
    Manifiesto de hojas de estilo del SGC. El ORDEN define la cascada:
      1. base/        Paleta --sgc-*, AdminLTE y tema verde (heredado).
      2. core/        Tokens --ds-*, tipografía y utilidades ds-*.
      3. components/  Botones, formularios, filtros, modales, tablas, estructura y campanita.
      4. effects/     Movimiento, skeleton y shimmer.
      5. pages/       Estilos propios de una pantalla (tableros).
    Para agregar un archivo, añádelo aquí; nunca enlaces CSS sueltos desde las vistas.
--}}
@php
    $sgcEstilos = [
        'base/app.css', 'base/ui.css', 'base/theme-verde.css',
        'core/tokens.css', 'core/typography.css', 'core/utilities.css',
        'components/buttons.css', 'components/forms.css', 'components/filters.css',
        'components/layout.css', 'components/tables.css', 'components/modals.css', 'components/notifications.css',
        'effects/motion.css', 'effects/skeleton.css',
        'pages/dashboard.css',
    ];
@endphp
<link rel="stylesheet" href="https://unpkg.com/lenis@1.1.13/dist/lenis.css">
@foreach($sgcEstilos as $sgcCss)
    <link rel="stylesheet" href="{{ asset('modules/sgc/css/' . $sgcCss) }}?v={{ @filemtime(public_path('modules/sgc/css/' . $sgcCss)) }}">
@endforeach
