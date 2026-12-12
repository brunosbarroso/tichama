<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Modules\Chamados\Http\Requests\AtivoRequest;
use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\TipoAtivo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AtivoController extends Controller
{
    /**
     * Lista os ativos cadastrados.
     */
    public function index(Request $request): View
    {
        $areas = Area::orderBy('nome')->get();

        $ativos = Ativo::with(['area', 'tipoAtivo', 'unidade', 'setor'])
            ->withCount('chamados')
            ->when(
                $request->integer('area'),
                fn ($query, $areaId) => $query->where('area_id', $areaId),
            )
            ->orderBy('descricao')
            ->paginate(15)
            ->withQueryString();

        return view('chamados::ativos.index', compact('ativos', 'areas'));
    }

    /**
     * Exibe o formulário de cadastro de ativo.
     */
    public function create(): View
    {
        return view('chamados::ativos.create', $this->dadosFormulario());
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
    public function edit(Ativo $ativo): View
    {
        return view('chamados::ativos.edit', [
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
            'areas' => Area::orderBy('nome')->get(),
            'tipos' => $areaId
                ? TipoAtivo::where('area_id', $areaId)->orderBy('nome')->get()
                : collect(),
            'unidades' => Unidade::with(['setores' => fn ($query) => $query->orderBy('nome')])
                ->orderBy('nome')
                ->get(),
            'setores' => $unidadeId
                ? Setor::where('unidade_id', $unidadeId)->orderBy('nome')->get()
                : collect(),
        ];
    }
}
