<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Módulo SGC
|--------------------------------------------------------------------------
| Rutas API protegidas por Sanctum para integraciones institucionales.
*/

Route::middleware(['auth:sanctum'])->prefix('v1/sgc')->name('api.sgc.')->group(function () {
    // Endpoints API REST
});
