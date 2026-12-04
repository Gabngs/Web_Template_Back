<?php

use App\Http\Controllers\Api\Siaw\SiawUsuariosController;
use Illuminate\Support\Facades\Route;

// Gestión de usuarios — solo GM/admin pueden crear, editar o eliminar.
// La lectura (index/show) exige permiso: expone correos y datos de las cuentas.
Route::get('siaw_usuarios',                [SiawUsuariosController::class, 'index'])->middleware('permiso:GM,isAdmin,can_view_usuarios');
Route::get('siaw_usuarios/{siaw_usuario}', [SiawUsuariosController::class, 'show'])->middleware('permiso:GM,isAdmin,can_view_usuarios');

Route::middleware('permiso:GM,isAdmin')->group(function () {
    Route::post('siaw_usuarios',                [SiawUsuariosController::class, 'store']);
    Route::put('siaw_usuarios/{siaw_usuario}',   [SiawUsuariosController::class, 'update']);
    Route::delete('siaw_usuarios/{siaw_usuario}', [SiawUsuariosController::class, 'destroy']);
});
