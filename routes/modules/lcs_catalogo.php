<?php

use App\Http\Controllers\Api\Lcs\LcsCatalogoController;
use Illuminate\Support\Facades\Route;

// Lectura abierta a cualquier autenticado (los catálogos alimentan combos de todo el sistema);
// la escritura exige el permiso fino o rol de administración.
Route::apiResource('lcs_catalogo', LcsCatalogoController::class)->only(['index', 'show'])->parameters(['lcs_catalogo' => 'lcs_catalogo']);
Route::apiResource('lcs_catalogo', LcsCatalogoController::class)->only(['store'])->middleware('permiso:GM,isAdmin,can_create_catalogo');
Route::apiResource('lcs_catalogo', LcsCatalogoController::class)->only(['update'])->parameters(['lcs_catalogo' => 'lcs_catalogo'])->middleware('permiso:GM,isAdmin,can_update_catalogo');
Route::apiResource('lcs_catalogo', LcsCatalogoController::class)->only(['destroy'])->parameters(['lcs_catalogo' => 'lcs_catalogo'])->middleware('permiso:GM,isAdmin,can_delete_catalogo');
