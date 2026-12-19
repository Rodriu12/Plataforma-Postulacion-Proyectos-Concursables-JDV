<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DirectoryController;
use App\Http\Controllers\Api\EmergenciaController;
use App\Http\Controllers\Api\InventarioController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\ProyectoController;
use App\Http\Controllers\Api\ProyectoExternoController;
use App\Http\Controllers\Api\ReunionController;
use App\Http\Controllers\Api\VecinoController;
use App\Http\Controllers\Api\VoluntarioController;
use App\Http\Middleware\ApiAuditMiddleware;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', ApiAuditMiddleware::class])->group(function () {
    Route::get('/auth/me', [MeController::class, 'show']);
    Route::put('/auth/profile', [MeController::class, 'update']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/organizaciones', [DirectoryController::class, 'organizaciones']);

    Route::get('/vecinos/mi-perfil', [VecinoController::class, 'miPerfil']);
    Route::put('/vecinos/mi-perfil', [VecinoController::class, 'actualizarMiPerfil']);
    Route::post('/vecinos/mi-comprobante', [VecinoController::class, 'subirComprobante']);
    Route::get('/vecinos', [VecinoController::class, 'index']);
    Route::patch('/vecinos/{id}', [VecinoController::class, 'actualizar']);
    Route::get('/vecinos/{id}/comprobante', [VecinoController::class, 'comprobante']);
    Route::get('/vecinos/{id}/certificado', [VecinoController::class, 'certificado']);

    Route::get('/emergencias', [EmergenciaController::class, 'index']);
    Route::post('/emergencias', [EmergenciaController::class, 'store']);
    Route::patch('/emergencias/{id}', [EmergenciaController::class, 'update']);
    Route::delete('/emergencias/{id}', [EmergenciaController::class, 'destroy']);

    Route::get('/voluntarios/mi-perfil', [VoluntarioController::class, 'miPerfil']);
    Route::put('/voluntarios/mi-perfil', [VoluntarioController::class, 'actualizarMiPerfil']);
    Route::get('/voluntarios', [VoluntarioController::class, 'index']);
    Route::post('/voluntarios', [VoluntarioController::class, 'store']);
    Route::patch('/voluntarios/{id}', [VoluntarioController::class, 'update']);
    Route::delete('/voluntarios/{id}', [VoluntarioController::class, 'destroy']);

    Route::get('/reuniones', [ReunionController::class, 'index']);
    Route::post('/reuniones', [ReunionController::class, 'store']);
    Route::patch('/reuniones/{id}', [ReunionController::class, 'update']);
    Route::delete('/reuniones/{id}', [ReunionController::class, 'destroy']);

    Route::get('/proyectos', [ProyectoController::class, 'index']);
    Route::post('/proyectos', [ProyectoController::class, 'store']);
    Route::patch('/proyectos/{id}', [ProyectoController::class, 'update']);
    Route::post('/proyectos/{id}/imagen', [ProyectoController::class, 'subirImagen']);
    Route::delete('/proyectos/{id}', [ProyectoController::class, 'destroy']);

    Route::get('/proyectos-externos', [ProyectoExternoController::class, 'index']);
    Route::post('/proyectos-externos', [ProyectoExternoController::class, 'store']);
    Route::post('/proyectos-externos/sincronizar', [ProyectoExternoController::class, 'sincronizar']);
    Route::patch('/proyectos-externos/{id}', [ProyectoExternoController::class, 'update']);
    Route::delete('/proyectos-externos/{id}', [ProyectoExternoController::class, 'destroy']);

    Route::get('/inventario', [InventarioController::class, 'index']);
    Route::post('/inventario', [InventarioController::class, 'store']);
    Route::patch('/inventario/{id}', [InventarioController::class, 'update']);
    Route::delete('/inventario/{id}', [InventarioController::class, 'destroy']);
    Route::get('/inventario/{id}/movimientos', [InventarioController::class, 'movimientos']);
    Route::post('/inventario/{id}/movimientos', [InventarioController::class, 'crearMovimiento']);
    Route::delete('/inventario/{itemId}/movimientos/{movimientoId}', [InventarioController::class, 'eliminarMovimiento']);
    Route::get('/inventario/{id}/prestamos', [InventarioController::class, 'prestamos']);
    Route::post('/inventario/{id}/prestamos', [InventarioController::class, 'crearPrestamo']);
    Route::patch('/inventario/{itemId}/prestamos/{prestamoId}', [InventarioController::class, 'actualizarPrestamo']);
    Route::delete('/inventario/{itemId}/prestamos/{prestamoId}', [InventarioController::class, 'eliminarPrestamo']);

    Route::get('/notificaciones', [NotificacionController::class, 'index']);
    Route::post('/notificaciones/{id}/leer', [NotificacionController::class, 'marcarLeida']);
    Route::post('/notificaciones/leer-todas', [NotificacionController::class, 'marcarTodasLeidas']);

    Route::get('/usuarios', [DirectoryController::class, 'usuarios']);
    Route::post('/usuarios', [DirectoryController::class, 'crearUsuario']);
    Route::patch('/usuarios/{id}', [DirectoryController::class, 'actualizarUsuario']);
});
