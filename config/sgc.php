<?php

return [
    'name' => 'SGC',

    /*
    |--------------------------------------------------------------------------
    | Rol Responsable de Calidad
    |--------------------------------------------------------------------------
    | Define el slug del rol institucional para el Responsable de Calidad.
    | Regla de negocio: El SGC cuenta con un único Responsable activo.
    */
    'rol_responsable_calidad' => env('SGC_ROL_RESPONSABLE_CALIDAD', 'responsable_calidad'),

    /*
    |--------------------------------------------------------------------------
    | Rol Administrador SGC
    |--------------------------------------------------------------------------
    */
    'rol_administrador' => env('SGC_ROL_ADMINISTRADOR', 'administrador_sgc'),

    /*
    |--------------------------------------------------------------------------
    | Rol Líder de Área
    |--------------------------------------------------------------------------
    */
    'rol_lider_area' => env('SGC_ROL_LIDER_AREA', 'lider_area'),

    /*
    |--------------------------------------------------------------------------
    | Disco de almacenamiento privado para documentos y borradores
    |--------------------------------------------------------------------------
    */
    'disk' => env('SGC_DISK', 'local'),
];
