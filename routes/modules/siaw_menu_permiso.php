<?php

use App\Http\Controllers\Api\Siaw\SiawMenuPermisoController;
use Illuminate\Support\Facades\Route;

Route::get('siaw_menu_permiso',                       [SiawMenuPermisoController::class, 'index'])->middleware('permiso:GM,isAdmin,can_view_menus');
Route::get('siaw_menu_permiso/{siaw_menu_permiso}',   [SiawMenuPermisoController::class, 'show'])->middleware('permiso:GM,isAdmin,can_view_menus');

Route::middleware('permiso:GM,isAdmin')->group(function () {
    Route::post('siaw_menu_permiso',                      [SiawMenuPermisoController::class, 'store']);
    Route::put('siaw_menu_permiso/{siaw_menu_permiso}',   [SiawMenuPermisoController::class, 'update']);
    Route::delete('siaw_menu_permiso/{siaw_menu_permiso}', [SiawMenuPermisoController::class, 'destroy']);
});
