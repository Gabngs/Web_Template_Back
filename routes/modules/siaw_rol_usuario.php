<?php

use App\Http\Controllers\Api\Siaw\SiawRolUsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('siaw_rol_usuario',                      [SiawRolUsuarioController::class, 'index'])->middleware('permiso:GM,isAdmin,can_view_usuarios');
Route::get('siaw_rol_usuario/{siaw_rol_usuario}',   [SiawRolUsuarioController::class, 'show'])->middleware('permiso:GM,isAdmin,can_view_usuarios');

Route::middleware('permiso:GM,isAdmin')->group(function () {
    Route::post('siaw_rol_usuario/sync',                  [SiawRolUsuarioController::class, 'sync']);
    Route::post('siaw_rol_usuario',                       [SiawRolUsuarioController::class, 'store']);
    Route::put('siaw_rol_usuario/{siaw_rol_usuario}',     [SiawRolUsuarioController::class, 'update']);
    Route::delete('siaw_rol_usuario/{siaw_rol_usuario}',  [SiawRolUsuarioController::class, 'destroy']);
});
