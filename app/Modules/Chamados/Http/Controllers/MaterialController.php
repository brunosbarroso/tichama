<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Modules\Chamados\Http\Requests\MaterialRequest;
use App\Modules\Chamados\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MaterialController extends Controller
{
    /**
     * Lista os materiais cadastrados.
     */
    public function index(Request $request): InertiaResponse
    {
        $buscaFiltro = trim((string) $request->input('q', ''));

        $materiais = Material::with('tiposAtivos.area:id,nome')
            ->withCount('atendimentos')
            ->when(
                $buscaFiltro !== '',
                function ($query) use ($buscaFiltro) {
                    $query->where(function ($query) use ($buscaFiltro) {
                        $query->where('nome', 'like', "%{$buscaFiltro}%")
                            ->orWhere('descricao', 'like', "%{$buscaFiltro}%")
                            ->orWhere('unidade_medida', 'like', "%{$buscaFiltro}%");
                    });
                },
            )
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Materiais/Index', [
            'materiais' => $materiais,
            'filtros' => [
                'q' => $buscaFiltro,
            ],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de material.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Materiais/Create', $this->dadosFormulario());
    }

    /**
     * Armazena um novo material.
     */
    public function store(MaterialRequest $request): RedirectResponse
    {
        $dados = $request->validated();
        $tipos = $dados['tipos_ativos'] ?? [];
        unset($dados['tipos_ativos']);

        $material = Material::create($dados);
        $material->tiposAtivos()->sync($tipos);

        return redirect()
            ->route('materiais.index')
            ->with('success', 'Material cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de material.
     */
    public function edit(Material $material): InertiaResponse
    {
        return Inertia::render('Materiais/Edit', [
            ...$this->dadosFormulario($material),
            'material' => $material,
        ]);
    }

    /**
     * Atualiza o material informado.
     */
    public function update(MaterialRequest $request, Material $material): RedirectResponse
    {
        $dados = $request->validated();
        $tipos = $dados['tipos_ativos'] ?? [];
        unset($dados['tipos_ativos']);

        $material->update($dados);
        $material->tiposAtivos()->sync($tipos);

        return redirect()
            ->route('materiais.index')
            ->with('success', 'Material atualizado com sucesso.');
    }

    /**
     * Remove o material, desde que não tenha sido usado em atendimentos.
     */
    public function destroy(Material $material): RedirectResponse
    {
        if ($material->atendimentos()->exists()) {
            return back()->with('error', 'Não é possível excluir um material já utilizado em atendimentos.');
        }

        $material->delete();

        return redirect()
            ->route('materiais.index')
            ->with('success', 'Material removido com sucesso.');
    }

    /**
     * Dados compartilhados pelos formulários de material.
     *
     * @return array<string, mixed>
     */
    private function dadosFormulario(?Material $material = null): array
    {
        $selecionados = old(
            'tipos_ativos',
            $material?->tiposAtivos()->pluck('tipos_ativos.id')->all() ?? [],
        );

        return [
            'areas' => Area::with(['tiposAtivos' => fn ($query) => $query->orderBy('nome')->select(['id', 'area_id', 'nome'])])
                ->orderBy('nome')
                ->get(['id', 'nome']),
            'tiposSelecionados' => array_values(array_map('intval', (array) $selecionados)),
        ];
    }
}
