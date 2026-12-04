<?php

use App\Http\Controllers\Api\Lcs\LcsCatalogoDetController;
use Illuminate\Support\Facades\Route;

// Lectura abierta a cualquier autenticado (los catálogos alimentan combos de todo el sistema);
// la escritura exige el permiso fino o rol de administración.
Route::apiResource('lcs_catalogo_det', LcsCatalogoDetController::class)->only(['index', 'show'])->parameters(['lcs_catalogo_det' => 'lcs_catalogo_det']);
Route::apiResource('lcs_catalogo_det', LcsCatalogoDetController::class)->only(['store'])->middleware('permiso:GM,isAdmin,can_create_catalogo_det');
Route::apiResource('lcs_catalogo_det', LcsCatalogoDetController::class)->only(['update'])->parameters(['lcs_catalogo_det' => 'lcs_catalogo_det'])->middleware('permiso:GM,isAdmin,can_update_catalogo_det');
Route::apiResource('lcs_catalogo_det', LcsCatalogoDetController::class)->only(['destroy'])->parameters(['lcs_catalogo_det' => 'lcs_catalogo_det'])->middleware('permiso:GM,isAdmin,can_delete_catalogo_det');
