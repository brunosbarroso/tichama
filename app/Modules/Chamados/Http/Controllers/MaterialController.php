<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Modules\Chamados\Http\Requests\MaterialRequest;
use App\Modules\Chamados\Models\Material;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class MaterialController extends Controller
{
    /**
     * Lista os materiais cadastrados.
     */
    public function index(): View
    {
        $materiais = Material::with('tiposAtivos.area')
            ->withCount('atendimentos')
            ->orderBy('nome')
            ->paginate(15);

        return view('chamados::materiais.index', compact('materiais'));
    }

    /**
     * Exibe o formulário de cadastro de material.
     */
    public function create(): View
    {
        return view('chamados::materiais.create', $this->dadosFormulario());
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
    public function edit(Material $material): View
    {
        return view('chamados::materiais.edit', [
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
        return [
            'areas' => Area::with(['tiposAtivos' => fn ($query) => $query->orderBy('nome')])
                ->orderBy('nome')
                ->get(),
            'tiposSelecionados' => old(
                'tipos_ativos',
                $material?->tiposAtivos()->pluck('tipos_ativos.id')->all() ?? [],
            ),
        ];
    }
}
