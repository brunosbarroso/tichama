<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnidadeRequest;
use App\Models\Unidade;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class UnidadeController extends Controller
{
    /**
     * Lista as unidades cadastradas.
     */
    public function index(): View
    {
        $unidades = Unidade::withCount(['setores', 'chamados'])
            ->orderBy('nome')
            ->paginate(10);

        return view('unidades.index', compact('unidades'));
    }

    /**
     * Exibe o formulário de cadastro de unidade.
     */
    public function create(): View
    {
        return view('unidades.create');
    }

    /**
     * Armazena uma nova unidade.
     */
    public function store(UnidadeRequest $request): RedirectResponse
    {
        Unidade::create($request->validated());

        return redirect()
            ->route('unidades.index')
            ->with('success', 'Unidade cadastrada com sucesso.');
    }

    /**
     * Exibe o formulário de edição de unidade.
     */
    public function edit(Unidade $unidade): View
    {
        return view('unidades.edit', compact('unidade'));
    }

    /**
     * Atualiza a unidade informada.
     */
    public function update(UnidadeRequest $request, Unidade $unidade): RedirectResponse
    {
        $unidade->update($request->validated());

        return redirect()
            ->route('unidades.index')
            ->with('success', 'Unidade atualizada com sucesso.');
    }

    /**
     * Remove a unidade, desde que não possua setores ou chamados.
     */
    public function destroy(Unidade $unidade): RedirectResponse
    {
        if ($unidade->setores()->exists()) {
            return back()->with('error', 'Não é possível excluir uma unidade que possui setores.');
        }

        if ($unidade->ativos()->exists()) {
            return back()->with('error', 'Não é possível excluir uma unidade que possui ativos vinculados.');
        }

        if ($unidade->chamados()->exists()) {
            return back()->with('error', 'Não é possível excluir uma unidade que possui chamados.');
        }

        $unidade->delete();

        return redirect()
            ->route('unidades.index')
            ->with('success', 'Unidade removida com sucesso.');
    }
}
