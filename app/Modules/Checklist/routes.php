<?php

use App\Modules\Checklist\Http\Controllers\ChecklistAnexoController;
use App\Modules\Checklist\Http\Controllers\ChecklistController;
use App\Modules\Checklist\Http\Controllers\ChecklistItemController;
use App\Modules\Checklist\Http\Controllers\TipoChecklistController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'modulo:checklist', 'acesso:checklists'])->group(function () {
    Route::get('/checklists', [ChecklistController::class, 'index'])->name('checklists.index');
    Route::get('/checklists/novo', [ChecklistController::class, 'create'])->name('checklists.create');
    Route::post('/checklists', [ChecklistController::class, 'store'])->name('checklists.store');

    Route::resource('tipos-checklists', TipoChecklistController::class)
        ->except('show')
        ->parameters(['tipos-checklists' => 'tipoChecklist']);

    Route::get('/checklists/{checklist}/editar', [ChecklistController::class, 'edit'])->name('checklists.edit');
    Route::put('/checklists/{checklist}', [ChecklistController::class, 'update'])->name('checklists.update');
    Route::post('/checklists/{checklist}/copiar', [ChecklistController::class, 'copiar'])->name('checklists.copiar');
    Route::delete('/checklists/{checklist}', [ChecklistController::class, 'destroy'])->name('checklists.destroy');

    Route::post('/checklists/{checklist}/itens', [ChecklistItemController::class, 'store'])->name('checklists.itens.store');
    Route::patch('/checklists/{checklist}/itens/{item}', [ChecklistItemController::class, 'update'])->name('checklists.itens.update');
    Route::delete('/checklists/{checklist}/itens/{item}', [ChecklistItemController::class, 'destroy'])->name('checklists.itens.destroy');

    Route::post('/checklists/{checklist}/anexos', [ChecklistAnexoController::class, 'storeChecklist'])->name('checklists.anexos.store');
    Route::post('/checklists/{checklist}/itens/{item}/anexos', [ChecklistAnexoController::class, 'storeItem'])->name('checklists.itens.anexos.store');
    Route::get('/checklists/{checklist}/anexos/{anexo}', [ChecklistAnexoController::class, 'show'])->name('checklists.anexos.show');
    Route::delete('/checklists/{checklist}/anexos/{anexo}', [ChecklistAnexoController::class, 'destroy'])->name('checklists.anexos.destroy');

    Route::get('/checklists/{checklist}', [ChecklistController::class, 'show'])->name('checklists.show');

    // Ações que cruzam os dois módulos exigem acesso a chamados.
    Route::middleware('acesso:chamados')->group(function () {
        Route::post('/checklists/{checklist}/chamados', [ChecklistController::class, 'vincular'])->name('checklists.chamados.vincular');
        Route::delete('/checklists/{checklist}/chamados/{chamado}', [ChecklistController::class, 'desvincular'])->name('checklists.chamados.desvincular');
        Route::post('/checklists/{checklist}/gerar-chamado', [ChecklistController::class, 'gerarChamado'])->name('checklists.gerar-chamado');
        Route::post('/chamados/{chamado}/checklist', [ChecklistController::class, 'criarDeChamado'])->name('checklists.de-chamado');
    });
});
