<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ModuloController;
use App\Http\Controllers\SetorController;
use App\Http\Controllers\UnidadeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LoginController::class, 'create'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/modulos', [ModuloController::class, 'selecionar'])->name('modulos.selecionar');
    Route::post('/modulos', [ModuloController::class, 'ativar'])->name('modulos.ativar');

    Route::get('/unidades/{unidade}/setores', [SetorController::class, 'porUnidade'])->name('unidades.setores');

    Route::resource('unidades', UnidadeController::class)->except('show');
    Route::resource('setores', SetorController::class)->except('show')->parameters(['setores' => 'setor']);
});
