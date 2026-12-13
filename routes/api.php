<?php

use App\Http\Controllers\Api\AppController;
use Illuminate\Support\Facades\Route;

/*
| API de la app móvil · prefijo /api/v1
| Autenticación con tokens de Sanctum (Authorization: Bearer <token>).
*/
Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AppController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'app.acceso', 'throttle:120,1'])->group(function () {
        Route::post('/auth/logout', [AppController::class, 'logout']);
        Route::get('/me', [AppController::class, 'me']);
        Route::get('/inicio', [AppController::class, 'inicio']);
        Route::get('/analitica', [AppController::class, 'analitica']);

        Route::get('/reservas', [AppController::class, 'reservas']);
        Route::get('/reservas/{id}', [AppController::class, 'reserva'])->whereNumber('id');
        Route::patch('/reservas/{id}/estado', [AppController::class, 'cambiarEstado'])->whereNumber('id');

        Route::get('/habitaciones', [AppController::class, 'habitaciones']);
        Route::get('/huespedes', [AppController::class, 'huespedes']);
        Route::get('/huespedes/{id}', [AppController::class, 'huesped'])->whereNumber('id');

        Route::get('/housekeeping', [AppController::class, 'housekeeping']);
        Route::patch('/housekeeping/{id}', [AppController::class, 'actualizarHousekeeping'])->whereNumber('id');

        Route::get('/cobros', [AppController::class, 'cobros']);
        Route::post('/cobros/{id}/pagos', [AppController::class, 'registrarPago'])->whereNumber('id');
        Route::get('/caja', [AppController::class, 'caja']);

        Route::post('/asistente', [AppController::class, 'asistente'])->middleware('throttle:20,1');
    });
});
