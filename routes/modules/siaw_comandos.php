<?php

use App\Http\Controllers\Api\Siaw\SiawComandoEjecucionesController;
use App\Http\Controllers\Api\Siaw\SiawComandosController;
use Illuminate\Support\Facades\Route;

/*
 * Autorización: el permiso fino (can_*_comandos) O el rol. Los slugs de rol son un respaldo para
 * entornos donde el seeder de permisos todavía no corrió (ej. local): RequierePermiso acepta
 * codenames y slugs mezclados ("cualquiera de los dos"). GM pasa siempre.
 * El stack session.key + auth:sanctum + throttle:api + forzar.cambio lo aplica RouteServiceProvider.
 * Un rol operativo del negocio (ej. isXxxAdmin) que deba ver/ejecutar comandos se suma a $opera.
 */
$admin = 'GM,isAdmin';
$opera = 'GM,isAdmin';

Route::group([], function () use ($admin, $opera) {
    Route::get('siaw_comandos', [SiawComandosController::class, 'index'])
        ->middleware('permiso:can_view_comandos,' . $opera);

    // Antes de {siaw_comando}: 'sincronizar' no debe resolverse como id.
    Route::post('siaw_comandos/sincronizar', [SiawComandosController::class, 'sincronizar'])
        ->middleware('permiso:can_sync_comandos,' . $admin);

    Route::get('siaw_comandos/{siaw_comando}', [SiawComandosController::class, 'show'])
        ->middleware('permiso:can_view_comandos,' . $opera);
    Route::post('siaw_comandos', [SiawComandosController::class, 'store'])
        ->middleware('permiso:can_create_comandos,' . $admin);
    Route::put('siaw_comandos/{siaw_comando}', [SiawComandosController::class, 'update'])
        ->middleware('permiso:can_update_comandos,' . $admin);
    Route::delete('siaw_comandos/{siaw_comando}', [SiawComandosController::class, 'destroy'])
        ->middleware('permiso:can_delete_comandos,' . $admin);
    Route::post('siaw_comandos/{siaw_comando}/ejecutar', [SiawComandosController::class, 'ejecutar'])
        ->middleware(['permiso:can_execute_comandos,' . $opera, 'throttle:10,1']);

    Route::get('siaw_comando_ejecuciones', [SiawComandoEjecucionesController::class, 'index'])
        ->middleware('permiso:can_view_comandos,' . $opera);
    Route::get('siaw_comando_ejecuciones/{siaw_comando_ejecucione}', [SiawComandoEjecucionesController::class, 'show'])
        ->middleware('permiso:can_view_comandos,' . $opera);
});
