<?php

namespace App\Modules\Checklist\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Checklist\Http\Requests\TipoChecklistRequest;
use App\Modules\Checklist\Models\TipoChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TipoChecklistController extends Controller
{
    /**
     * Lista os tipos de checklist cadastrados.
     */
    public function index(Request $request): InertiaResponse
    {
        $buscaFiltro = trim((string) $request->input('q', ''));

        $tipos = TipoChecklist::withCount('checklists')
            ->when(
                $buscaFiltro !== '',
                fn ($query) => $query->where('nome', 'like', "%{$buscaFiltro}%"),
            )
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('TiposChecklists/Index', [
            'tipos' => $tipos,
            'filtros' => [
                'q' => $buscaFiltro,
            ],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de tipo de checklist.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('TiposChecklists/Create');
    }

    /**
     * Armazena um novo tipo de checklist.
     */
    public function store(TipoChecklistRequest $request): RedirectResponse
    {
        TipoChecklist::create($request->validated());

        return redirect()
            ->route('tipos-checklists.index')
            ->with('success', 'Tipo de checklist cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de tipo de checklist.
     */
    public function edit(TipoChecklist $tipoChecklist): InertiaResponse
    {
        return Inertia::render('TiposChecklists/Edit', [
            'tipoChecklist' => $tipoChecklist,
        ]);
    }

    /**
     * Atualiza o tipo de checklist informado.
     */
    public function update(TipoChecklistRequest $request, TipoChecklist $tipoChecklist): RedirectResponse
    {
        $tipoChecklist->update($request->validated());

        return redirect()
            ->route('tipos-checklists.index')
            ->with('success', 'Tipo de checklist atualizado com sucesso.');
    }

    /**
     * Remove o tipo de checklist, desde que não possua checklists vinculados.
     */
    public function destroy(TipoChecklist $tipoChecklist): RedirectResponse
    {
        if ($tipoChecklist->checklists()->exists()) {
            return back()->with('error', 'Não é possível excluir um tipo de checklist que possui checklists vinculados.');
        }

        $tipoChecklist->delete();

        return redirect()
            ->route('tipos-checklists.index')
            ->with('success', 'Tipo de checklist removido com sucesso.');
    }
}
