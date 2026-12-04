<?php

use App\Http\Controllers\Api\Siaw\SiawParametrosController;
use Illuminate\Support\Facades\Route;

// El stack de seguridad lo aplica RouteServiceProvider. La lectura exige el permiso fino
// (o rol de administración): los parámetros pueden contener configuración sensible.
Route::apiResource('siaw_parametros', SiawParametrosController::class)
    ->only(['index', 'show'])
    ->parameters(['siaw_parametros' => 'siaw_parametros'])
    ->middleware('permiso:GM,isAdmin,can_view_parametros');

Route::apiResource('siaw_parametros', SiawParametrosController::class)
    ->only(['store'])
    ->middleware('permiso:GM,isAdmin,can_create_parametros');
Route::apiResource('siaw_parametros', SiawParametrosController::class)
    ->only(['update'])
    ->parameters(['siaw_parametros' => 'siaw_parametros'])
    ->middleware('permiso:GM,isAdmin,can_update_parametros');
Route::apiResource('siaw_parametros', SiawParametrosController::class)
    ->only(['destroy'])
    ->parameters(['siaw_parametros' => 'siaw_parametros'])
    ->middleware('permiso:GM,isAdmin,can_delete_parametros');
