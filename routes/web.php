<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModuloController;
use App\Http\Controllers\SetorController;
use App\Http\Controllers\UnidadeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LoginController::class, 'create'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/modulos', [ModuloController::class, 'selecionar'])->name('modulos.selecionar');
    Route::post('/modulos', [ModuloController::class, 'ativar'])->name('modulos.ativar');

    // Consulta usada pelos formulários de chamado; disponível a qualquer usuário autenticado.
    Route::get('/unidades/{unidade}/setores', [SetorController::class, 'porUnidade'])->name('unidades.setores');

    Route::middleware('acesso:areas')->group(function () {
        Route::resource('areas', AreaController::class)->except('show');
    });

    Route::middleware('acesso:unidades')->group(function () {
        Route::resource('unidades', UnidadeController::class)->except('show');
    });

    Route::middleware('acesso:setores')->group(function () {
        Route::resource('setores', SetorController::class)->except('show')->parameters(['setores' => 'setor']);
    });
});
