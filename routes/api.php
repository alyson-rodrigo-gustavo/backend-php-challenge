<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ShowController;
use App\Http\Controllers\EpisodeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas públicas (sem autenticação)
|--------------------------------------------------------------------------
*/
Route::post('/auth/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Rotas protegidas (requerem JWT)
|--------------------------------------------------------------------------
|
| BUG INTENCIONAL: As rotas de /api/users não possuem verificação de role.
| No projeto original Java, list/update/delete exigem ADMIN.
| O candidato deve adicionar o middleware de role adequado.
|
*/
Route::middleware(['jwt.auth'])->group(function () {

    // Users - apenas ADMIN acessa
    Route::middleware(['role:ADMIN'])->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
    });

    // Shows - POST apenas ADMIN, GET qualquer autenticado
    Route::middleware(['role:ADMIN'])->group(function () {
        Route::post('/shows', [ShowController::class, 'store']);
    });

    Route::get('/shows', [ShowController::class, 'index']);
    Route::get('/episodes/average', [EpisodeController::class, 'average']);
});
