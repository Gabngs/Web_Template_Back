<?php

use App\Http\Controllers\Api\Siaw\SiawPermisoUsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('siaw_permiso_usuario',                        [SiawPermisoUsuarioController::class, 'index'])->middleware('permiso:GM,isAdmin,can_view_usuarios');
Route::get('siaw_permiso_usuario/{siaw_permiso_usuario}', [SiawPermisoUsuarioController::class, 'show'])->middleware('permiso:GM,isAdmin,can_view_usuarios');

Route::middleware('permiso:GM,isAdmin')->group(function () {
    Route::post('siaw_permiso_usuario/sync',                     [SiawPermisoUsuarioController::class, 'sync']);
    Route::post('siaw_permiso_usuario',                          [SiawPermisoUsuarioController::class, 'store']);
    Route::put('siaw_permiso_usuario/{siaw_permiso_usuario}',    [SiawPermisoUsuarioController::class, 'update']);
    Route::delete('siaw_permiso_usuario/{siaw_permiso_usuario}', [SiawPermisoUsuarioController::class, 'destroy']);
});
