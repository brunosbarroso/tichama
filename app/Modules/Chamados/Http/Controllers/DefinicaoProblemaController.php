<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Modules\Chamados\Http\Requests\DefinicaoProblemaRequest;
use App\Modules\Chamados\Models\DefinicaoProblema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class DefinicaoProblemaController extends Controller
{
    /**
     * Lista as definições de problema cadastradas.
     */
    public function index(Request $request): InertiaResponse
    {
        $areaFiltro = $request->integer('area') ?: null;
        $buscaFiltro = trim((string) $request->input('q', ''));
        $areas = Area::orderBy('nome')->get(['id', 'nome']);

        $definicoes = DefinicaoProblema::with('area:id,nome')
            ->withCount('atendimentos')
            ->when(
                $areaFiltro,
                fn ($query, $areaId) => $query->where('area_id', $areaId),
            )
            ->when(
                $buscaFiltro !== '',
                fn ($query) => $query->where('nome', 'like', "%{$buscaFiltro}%"),
            )
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Definicoes/Index', [
            'definicoes' => $definicoes,
            'areas' => $areas,
            'filtros' => [
                'q' => $buscaFiltro,
                'area' => $areaFiltro,
            ],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de definição.
     */
    public function create(): InertiaResponse
    {
        $areas = Area::orderBy('nome')->get(['id', 'nome']);

        return Inertia::render('Definicoes/Create', [
            'areas' => $areas,
        ]);
    }

    /**
     * Armazena uma nova definição de problema.
     */
    public function store(DefinicaoProblemaRequest $request): RedirectResponse
    {
        DefinicaoProblema::create($request->validated());

        return redirect()
            ->route('definicoes.index')
            ->with('success', 'Definição de problema cadastrada com sucesso.');
    }

    /**
     * Exibe o formulário de edição de definição.
     */
    public function edit(DefinicaoProblema $definicao): InertiaResponse
    {
        $areas = Area::orderBy('nome')->get(['id', 'nome']);

        return Inertia::render('Definicoes/Edit', [
            'definicao' => $definicao,
            'areas' => $areas,
        ]);
    }

    /**
     * Atualiza a definição informada.
     */
    public function update(DefinicaoProblemaRequest $request, DefinicaoProblema $definicao): RedirectResponse
    {
        $definicao->update($request->validated());

        return redirect()
            ->route('definicoes.index')
            ->with('success', 'Definição de problema atualizada com sucesso.');
    }

    /**
     * Remove a definição, desde que não tenha sido usada em atendimentos.
     */
    public function destroy(DefinicaoProblema $definicao): RedirectResponse
    {
        if ($definicao->atendimentos()->exists() || $definicao->chamados()->exists()) {
            return back()->with('error', 'Não é possível excluir uma definição já utilizada em chamados ou atendimentos.');
        }

        $definicao->delete();

        return redirect()
            ->route('definicoes.index')
            ->with('success', 'Definição de problema removida com sucesso.');
    }

    /**
     * Retorna as definições de problema de uma área (usado no formulário de chamado).
     */
    public function porArea(Area $area): JsonResponse
    {
        return response()->json(
            $area->definicoesProblemas()->orderBy('nome')->get(['id', 'nome']),
        );
    }
}
