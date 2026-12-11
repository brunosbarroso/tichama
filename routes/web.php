<?php

use App\Http\Controllers\AtendimentoController;
use App\Http\Controllers\AtivoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ChamadoController;
use App\Http\Controllers\DefinicaoProblemaController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\SetorController;
use App\Http\Controllers\TipoAtivoController;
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

    Route::get('/chamados', [ChamadoController::class, 'index'])->name('chamados.index');
    Route::get('/chamados/novo', [ChamadoController::class, 'create'])->name('chamados.create');
    Route::post('/chamados', [ChamadoController::class, 'store'])->name('chamados.store');
    Route::get('/chamados/{chamado}/atender', [AtendimentoController::class, 'create'])->name('atendimentos.create');
    Route::post('/chamados/{chamado}/atendimento', [AtendimentoController::class, 'store'])->name('atendimentos.store');
    Route::get('/chamados/{chamado}', [ChamadoController::class, 'show'])->name('chamados.show');

    Route::get('/unidades/{unidade}/setores', [SetorController::class, 'porUnidade'])->name('unidades.setores');
    Route::get('/areas/{area}/ativos', [AtivoController::class, 'porArea'])->name('areas.ativos');
    Route::get('/areas/{area}/tipos-ativos', [TipoAtivoController::class, 'porArea'])->name('areas.tipos-ativos');
    Route::get('/areas/{area}/definicoes', [DefinicaoProblemaController::class, 'porArea'])->name('areas.definicoes');

    Route::resource('unidades', UnidadeController::class)->except('show');
    Route::resource('setores', SetorController::class)->except('show')->parameters(['setores' => 'setor']);
    Route::resource('ativos', AtivoController::class)->except('show');
    Route::resource('tipos-ativos', TipoAtivoController::class)
        ->except('show')
        ->parameters(['tipos-ativos' => 'tipoAtivo']);
    Route::resource('materiais', MaterialController::class)
        ->except('show')
        ->parameters(['materiais' => 'material']);
    Route::resource('definicoes', DefinicaoProblemaController::class)
        ->except('show')
        ->parameters(['definicoes' => 'definicao']);
});
