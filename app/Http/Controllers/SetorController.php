<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetorRequest;
use App\Models\Setor;
use App\Models\Unidade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SetorController extends Controller
{
    /**
     * Lista os setores cadastrados.
     */
    public function index(Request $request): InertiaResponse
    {
        $unidadeFiltro = $request->integer('unidade') ?: null;
        $buscaFiltro = trim((string) $request->input('q', ''));
        $unidades = Unidade::orderBy('nome')->get(['id', 'nome']);

        $setores = Setor::with('unidade:id,nome')
            ->withCount('chamados')
            ->when(
                $unidadeFiltro,
                fn ($query, $unidadeId) => $query->where('unidade_id', $unidadeId),
            )
            ->when(
                $buscaFiltro !== '',
                fn ($query) => $query->where('nome', 'like', "%{$buscaFiltro}%"),
            )
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Setores/Index', [
            'setores' => $setores,
            'unidades' => $unidades,
            'filtros' => [
                'q' => $buscaFiltro,
                'unidade' => $unidadeFiltro,
            ],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de setor.
     */
    public function create(): InertiaResponse
    {
        $unidades = Unidade::orderBy('nome')->get(['id', 'nome']);

        return Inertia::render('Setores/Create', [
            'unidades' => $unidades,
        ]);
    }

    /**
     * Armazena um novo setor.
     */
    public function store(SetorRequest $request): RedirectResponse
    {
        Setor::create($request->validated());

        return redirect()
            ->route('setores.index')
            ->with('success', 'Setor cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de setor.
     */
    public function edit(Setor $setor): InertiaResponse
    {
        $unidades = Unidade::orderBy('nome')->get(['id', 'nome']);

        return Inertia::render('Setores/Edit', [
            'setor' => $setor,
            'unidades' => $unidades,
        ]);
    }

    /**
     * Atualiza o setor informado.
     */
    public function update(SetorRequest $request, Setor $setor): RedirectResponse
    {
        $setor->update($request->validated());

        return redirect()
            ->route('setores.index')
            ->with('success', 'Setor atualizado com sucesso.');
    }

    /**
     * Remove o setor, desde que não possua chamados.
     */
    public function destroy(Setor $setor): RedirectResponse
    {
        if ($setor->chamados()->exists()) {
            return back()->with('error', 'Não é possível excluir um setor que possui chamados.');
        }

        if ($setor->ativos()->exists()) {
            return back()->with('error', 'Não é possível excluir um setor que possui ativos vinculados.');
        }

        $setor->delete();

        return redirect()
            ->route('setores.index')
            ->with('success', 'Setor removido com sucesso.');
    }

    /**
     * Retorna os setores de uma unidade (usado pelo select dependente).
     */
    public function porUnidade(Unidade $unidade): JsonResponse
    {
        return response()->json(
            $unidade->setores()->orderBy('nome')->get(['id', 'nome']),
        );
    }
}
