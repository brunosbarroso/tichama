<?php

use App\Modules\Chamados\Http\Controllers\AtendimentoController;
use App\Modules\Chamados\Http\Controllers\AtivoController;
use App\Modules\Chamados\Http\Controllers\ChamadoController;
use App\Modules\Chamados\Http\Controllers\DefinicaoProblemaController;
use App\Modules\Chamados\Http\Controllers\MaterialController;
use App\Modules\Chamados\Http\Controllers\TipoAtivoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'modulo:chamados'])->group(function () {
    Route::get('/chamados', [ChamadoController::class, 'index'])->name('chamados.index');
    Route::get('/chamados/novo', [ChamadoController::class, 'create'])->name('chamados.create');
    Route::post('/chamados', [ChamadoController::class, 'store'])->name('chamados.store');
    Route::get('/chamados/{chamado}/atender', [AtendimentoController::class, 'create'])->name('atendimentos.create');
    Route::post('/chamados/{chamado}/atendimento', [AtendimentoController::class, 'store'])->name('atendimentos.store');
    Route::get('/chamados/{chamado}', [ChamadoController::class, 'show'])->name('chamados.show');

    Route::get('/areas/{area}/ativos', [AtivoController::class, 'porArea'])->name('areas.ativos');
    Route::get('/areas/{area}/tipos-ativos', [TipoAtivoController::class, 'porArea'])->name('areas.tipos-ativos');
    Route::get('/areas/{area}/definicoes', [DefinicaoProblemaController::class, 'porArea'])->name('areas.definicoes');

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
