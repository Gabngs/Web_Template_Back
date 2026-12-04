<?php

use App\Http\Controllers\Api\Siaw\SiawContentPermisosController;
use Illuminate\Support\Facades\Route;

Route::get('siaw_content_permisos',                        [SiawContentPermisosController::class, 'index'])->middleware('permiso:GM,isAdmin,can_view_content_permisos,can_view_content_model,can_view_roles,can_view_usuarios,can_view_menus');
Route::get('siaw_content_permisos/{siaw_content_permiso}', [SiawContentPermisosController::class, 'show'])->middleware('permiso:GM,isAdmin,can_view_content_permisos,can_view_content_model,can_view_roles,can_view_usuarios,can_view_menus');

Route::middleware('permiso:GM,isAdmin')->group(function () {
    Route::post('siaw_content_permisos/bulk',                    [SiawContentPermisosController::class, 'bulkCreate']);
    Route::post('siaw_content_permisos',                        [SiawContentPermisosController::class, 'store']);
    Route::put('siaw_content_permisos/{siaw_content_permiso}',  [SiawContentPermisosController::class, 'update']);
    Route::delete('siaw_content_permisos/{siaw_content_permiso}', [SiawContentPermisosController::class, 'destroy']);
});
