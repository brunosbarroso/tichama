<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetorRequest;
use App\Models\Setor;
use App\Models\Unidade;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SetorController extends Controller
{
    /**
     * Lista os setores cadastrados.
     */
    public function index(Request $request): View
    {
        $unidades = Unidade::orderBy('nome')->get();

        $setores = Setor::with('unidade')
            ->withCount('chamados')
            ->when(
                $request->integer('unidade'),
                fn ($query, $unidadeId) => $query->where('unidade_id', $unidadeId),
            )
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        return view('setores.index', compact('setores', 'unidades'));
    }

    /**
     * Exibe o formulário de cadastro de setor.
     */
    public function create(): View
    {
        $unidades = Unidade::orderBy('nome')->get();

        return view('setores.create', compact('unidades'));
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
    public function edit(Setor $setor): View
    {
        $unidades = Unidade::orderBy('nome')->get();

        return view('setores.edit', compact('setor', 'unidades'));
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
