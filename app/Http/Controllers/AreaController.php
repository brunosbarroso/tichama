<?php

namespace App\Http\Controllers;

use App\Http\Requests\AreaRequest;
use App\Models\Area;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AreaController extends Controller
{
    /**
     * Lista as áreas cadastradas.
     */
    public function index(Request $request): InertiaResponse
    {
        $buscaFiltro = trim((string) $request->input('q', ''));

        $areas = Area::withCount(['chamados', 'ativos', 'tiposAtivos', 'definicoesProblemas', 'tecnicos'])
            ->when(
                $buscaFiltro !== '',
                function ($query) use ($buscaFiltro) {
                    $query->where(function ($query) use ($buscaFiltro) {
                        $query->where('nome', 'like', "%{$buscaFiltro}%")
                            ->orWhere('slug', 'like', "%{$buscaFiltro}%");
                    });
                },
            )
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Areas/Index', [
            'areas' => $areas,
            'filtros' => [
                'q' => $buscaFiltro,
            ],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de área.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Areas/Create');
    }

    /**
     * Armazena uma nova área.
     */
    public function store(AreaRequest $request): RedirectResponse
    {
        $dados = $request->validated();
        $dados['slug'] = $this->gerarSlug($dados['nome']);

        Area::create($dados);

        return redirect()
            ->route('areas.index')
            ->with('success', 'Área cadastrada com sucesso.');
    }

    /**
     * Exibe o formulário de edição de área.
     */
    public function edit(Area $area): InertiaResponse
    {
        return Inertia::render('Areas/Edit', [
            'area' => $area,
        ]);
    }

    /**
     * Atualiza a área informada.
     */
    public function update(AreaRequest $request, Area $area): RedirectResponse
    {
        $dados = $request->validated();
        $dados['slug'] = $this->gerarSlug($dados['nome'], $area->id);

        $area->update($dados);

        return redirect()
            ->route('areas.index')
            ->with('success', 'Área atualizada com sucesso.');
    }

    /**
     * Remove a área, desde que não possua vínculos.
     */
    public function destroy(Area $area): RedirectResponse
    {
        if ($area->chamados()->exists()) {
            return back()->with('error', 'Não é possível excluir uma área que possui chamados.');
        }

        if ($area->ativos()->exists()) {
            return back()->with('error', 'Não é possível excluir uma área que possui ativos vinculados.');
        }

        if ($area->tiposAtivos()->exists()) {
            return back()->with('error', 'Não é possível excluir uma área que possui tipos de ativo.');
        }

        if ($area->definicoesProblemas()->exists()) {
            return back()->with('error', 'Não é possível excluir uma área que possui definições de problema.');
        }

        if ($area->tecnicos()->exists()) {
            return back()->with('error', 'Não é possível excluir uma área que possui técnicos vinculados.');
        }

        $area->delete();

        return redirect()
            ->route('areas.index')
            ->with('success', 'Área removida com sucesso.');
    }

    /**
     * Gera um slug único para a área.
     */
    private function gerarSlug(string $nome, ?int $ignorarId = null): string
    {
        $base = Str::slug($nome);
        $slug = $base !== '' ? $base : 'area';
        $sufixo = 2;

        while (
            Area::query()
                ->where('slug', $slug)
                ->when($ignorarId, fn ($query) => $query->whereKeyNot($ignorarId))
                ->exists()
        ) {
            $slug = $base.'-'.$sufixo;
            $sufixo++;
        }

        return $slug;
    }
}
