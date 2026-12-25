<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Modules\Chamados\Http\Requests\AtivoRequest;
use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\TipoAtivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AtivoController extends Controller
{
    /**
     * Lista os ativos cadastrados.
     */
    public function index(Request $request): InertiaResponse
    {
        $areaFiltro = $request->integer('area') ?: null;
        $buscaFiltro = trim((string) $request->input('q', ''));
        $areas = Area::orderBy('nome')->get(['id', 'nome']);

        $ativos = Ativo::with(['area:id,nome', 'tipoAtivo:id,nome', 'unidade:id,nome', 'setor:id,nome'])
            ->withCount('chamados')
            ->when(
                $areaFiltro,
                fn ($query, $areaId) => $query->where('area_id', $areaId),
            )
            ->when(
                $buscaFiltro !== '',
                fn ($query) => $query->where('descricao', 'like', "%{$buscaFiltro}%"),
            )
            ->orderBy('descricao')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Ativos/Index', [
            'ativos' => $ativos,
            'areas' => $areas,
            'filtros' => [
                'q' => $buscaFiltro,
                'area' => $areaFiltro,
            ],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de ativo.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Ativos/Create', $this->dadosFormulario());
    }

    /**
     * Armazena um novo ativo.
     */
    public function store(AtivoRequest $request): RedirectResponse
    {
        Ativo::create($request->validated());

        return redirect()
            ->route('ativos.index')
            ->with('success', 'Ativo cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de ativo.
     */
    public function edit(Ativo $ativo): InertiaResponse
    {
        return Inertia::render('Ativos/Edit', [
            ...$this->dadosFormulario($ativo),
            'ativo' => $ativo,
        ]);
    }

    /**
     * Atualiza o ativo informado.
     */
    public function update(AtivoRequest $request, Ativo $ativo): RedirectResponse
    {
        $ativo->update($request->validated());

        return redirect()
            ->route('ativos.index')
            ->with('success', 'Ativo atualizado com sucesso.');
    }

    /**
     * Remove o ativo, desde que não possua chamados vinculados.
     */
    public function destroy(Ativo $ativo): RedirectResponse
    {
        if ($ativo->chamados()->exists()) {
            return back()->with('error', 'Não é possível excluir um ativo que possui chamados vinculados.');
        }

        $ativo->delete();

        return redirect()
            ->route('ativos.index')
            ->with('success', 'Ativo removido com sucesso.');
    }

    /**
     * Retorna os ativos de uma área (usado no formulário de chamado).
     */
    public function porArea(Area $area): JsonResponse
    {
        $ativos = $area->ativos()
            ->with(['tipoAtivo', 'unidade', 'setor'])
            ->orderBy('descricao')
            ->get()
            ->map(fn (Ativo $ativo) => [
                'id' => $ativo->id,
                'descricao' => $ativo->descricao,
                'tipo' => $ativo->tipoAtivo->nome,
                'unidade' => $ativo->unidade->nome,
                'setor' => $ativo->setor->nome,
            ]);

        return response()->json($ativos);
    }

    /**
     * Dados compartilhados pelos formulários de ativo.
     *
     * @return array<string, mixed>
     */
    private function dadosFormulario(?Ativo $ativo = null): array
    {
        $unidadeId = old('unidade_id', $ativo?->unidade_id);
        $areaId = old('area_id', $ativo?->area_id);

        return [
            'areas' => Area::orderBy('nome')->get(['id', 'nome']),
            'tipos' => $areaId
                ? TipoAtivo::where('area_id', $areaId)->orderBy('nome')->get(['id', 'nome'])
                : collect(),
            'unidades' => Unidade::orderBy('nome')->get(['id', 'nome']),
            'setores' => $unidadeId
                ? Setor::where('unidade_id', $unidadeId)->orderBy('nome')->get(['id', 'nome'])
                : collect(),
        ];
    }
}
