<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnidadeRequest;
use App\Models\Unidade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class UnidadeController extends Controller
{
    /**
     * Lista as unidades cadastradas.
     */
    public function index(Request $request): InertiaResponse
    {
        $buscaFiltro = trim((string) $request->input('q', ''));

        $unidades = Unidade::withCount(['setores', 'chamados'])
            ->when(
                $buscaFiltro !== '',
                fn ($query) => $query->where('nome', 'like', "%{$buscaFiltro}%"),
            )
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Unidades/Index', [
            'unidades' => $unidades,
            'filtros' => [
                'q' => $buscaFiltro,
            ],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de unidade.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Unidades/Create');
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
    public function edit(Unidade $unidade): InertiaResponse
    {
        return Inertia::render('Unidades/Edit', [
            'unidade' => $unidade,
        ]);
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
