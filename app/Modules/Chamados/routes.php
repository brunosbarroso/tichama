<?php

use App\Modules\Chamados\Http\Controllers\AtendimentoController;
use App\Modules\Chamados\Http\Controllers\AtivoController;
use App\Modules\Chamados\Http\Controllers\ChamadoController;
use App\Modules\Chamados\Http\Controllers\ChamadoHistoricoController;
use App\Modules\Chamados\Http\Controllers\DefinicaoProblemaController;
use App\Modules\Chamados\Http\Controllers\MaterialController;
use App\Modules\Chamados\Http\Controllers\TipoAtivoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'modulo:chamados'])->group(function () {
<<<<<<< HEAD
    Route::middleware('acesso:chamados,atendimentos,supervisao')->group(function () {
=======
    Route::middleware('acesso:chamados,atendimentos,interacoes')->group(function () {
>>>>>>> 615a019 (Melhorias)
        Route::get('/chamados', [ChamadoController::class, 'index'])->name('chamados.index');
    });

    Route::middleware('acesso:chamados')->group(function () {
        Route::get('/chamados/novo', [ChamadoController::class, 'create'])->name('chamados.create');
        Route::post('/chamados', [ChamadoController::class, 'store'])->name('chamados.store');
    });

    Route::middleware('acesso:chamados,atendimentos,supervisao')
        ->post('/chamados/{chamado}/iniciar-atendimento', [AtendimentoController::class, 'iniciar'])
        ->name('chamados.atendimento.iniciar');

    Route::middleware('acesso:atendimentos')->group(function () {
        Route::get('/chamados/{chamado}/atender', [AtendimentoController::class, 'create'])->name('atendimentos.create');
        Route::post('/chamados/{chamado}/atendimento', [AtendimentoController::class, 'store'])->name('atendimentos.store');
    });

    Route::middleware('acesso:chamados,interacoes')->group(function () {
        Route::post('/chamados/{chamado}/interacoes', [ChamadoController::class, 'registrarInteracao'])->name('chamados.interacoes.store');
    });

    Route::middleware('acesso:chamados')->group(function () {
        Route::patch('/chamados/{chamado}/iniciar', [ChamadoController::class, 'iniciar'])->name('chamados.iniciar');
        Route::patch('/chamados/{chamado}/cancelar', [ChamadoController::class, 'cancelar'])->name('chamados.cancelar');
    });

    // Consultas carregadas dinamicamente pelos formulários de chamado e de ativo.
    Route::middleware('acesso:chamados,ativos')->get('/areas/{area}/ativos', [AtivoController::class, 'porArea'])->name('areas.ativos');
    Route::middleware('acesso:chamados,atendimentos,definicoes')->get('/areas/{area}/definicoes', [DefinicaoProblemaController::class, 'porArea'])->name('areas.definicoes');
    Route::middleware('acesso:ativos')->get('/areas/{area}/tipos-ativos', [TipoAtivoController::class, 'porArea'])->name('areas.tipos-ativos');

    Route::middleware('acesso:ativos')->group(function () {
        Route::resource('ativos', AtivoController::class)->except('show');
        Route::resource('tipos-ativos', TipoAtivoController::class)
            ->except('show')
            ->parameters(['tipos-ativos' => 'tipoAtivo']);
    });

    Route::middleware('acesso:materiais')->group(function () {
        Route::resource('materiais', MaterialController::class)
            ->except('show')
            ->parameters(['materiais' => 'material']);
    });

    Route::middleware('acesso:definicoes')->group(function () {
        Route::resource('definicoes', DefinicaoProblemaController::class)
            ->except('show')
            ->parameters(['definicoes' => 'definicao']);
    });

<<<<<<< HEAD
    Route::middleware('acesso:chamados,atendimentos,supervisao')
        ->post('/chamados/{chamado}/historicos', [ChamadoHistoricoController::class, 'store'])
        ->name('chamados.historicos.store');

    Route::middleware('acesso:chamados,atendimentos,supervisao')->group(function () {
=======
    Route::middleware('acesso:chamados,atendimentos,interacoes')->group(function () {
>>>>>>> 615a019 (Melhorias)
        Route::get('/chamados/{chamado}', [ChamadoController::class, 'show'])->name('chamados.show');
    });
});
