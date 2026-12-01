<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Configuración del Módulo SGC
    |--------------------------------------------------------------------------
    */

    'name' => 'SGC',

    /*
    |--------------------------------------------------------------------------
    | Configuración de Reportes (HU-12)
    |--------------------------------------------------------------------------
    */
    'reportes' => [

        /** Nombre institucional completo para encabezados de reportes */
        'institucion' => env('SGC_INSTITUCION', 'SENA – Empresa CEFA'),

        /** Nombre del centro de formación */
        'centro' => env('SGC_CENTRO', 'Centro de Formación Agroindustrial La Angostura'),

        /** Texto de pie de página */
        'pie_pagina' => env('SGC_PIE_PAGINA', 'Regional Huila – Sistema de Gestión de Calidad Documental'),

        /** Ruta relativa (desde public/) al logo institucional para PDF */
        'logo_ruta' => env('SGC_LOGO_RUTA', 'modules/sgc/img/Logo.png'),

        /**
         * Umbral en días para el reporte de "próximos a vencer".
         * Documentos con fecha_proxima_revision <= hoy + umbral aparecen.
         */
        'umbral_vencimiento_dias' => (int) env('SGC_UMBRAL_VENCIMIENTO', 30),

        /**
         * Zona horaria usada en los reportes para fechas y horas.
         */
        'timezone' => 'America/Bogota',

        /**
         * Número máximo de filas en un PDF. Al excederlo, el sistema sugiere
         * exportar a Excel en lugar de fallar (DomPDF es pesado en memoria).
         */
        'limite_filas_pdf' => (int) env('SGC_LIMITE_FILAS_PDF', 500),

        /**
         * Número máximo de filas de la bitácora en Excel. Al excederlo se descarga
         * completa en CSV, que consume mucha menos memoria.
         */
        'limite_filas_excel' => (int) env('SGC_LIMITE_FILAS_EXCEL', 5000),

        /**
         * Clave para HMAC del código de verificación del PDF de auditoría.
         * Si está vacía, se usa APP_KEY. NUNCA hardcodear en el código.
         * Ejemplo en .env: SGC_FIRMA_KEY=tu_clave_aleatoria_aqui
         */
        'firma_key' => env('SGC_FIRMA_KEY'),

        /**
         * Contraseña de propietario del PDF protegido de auditoría.
         * Si está vacía, se deriva automáticamente de APP_KEY.
         * Ejemplo en .env: SGC_PDF_OWNER_PASSWORD=tu_password_aqui
         */
        'pdf_owner_password' => env('SGC_PDF_OWNER_PASSWORD'),

    ],

];
