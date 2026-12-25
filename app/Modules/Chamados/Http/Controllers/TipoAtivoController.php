<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Modules\Chamados\Http\Requests\TipoAtivoRequest;
use App\Modules\Chamados\Models\TipoAtivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TipoAtivoController extends Controller
{
    /**
     * Lista os tipos de ativo cadastrados.
     */
    public function index(Request $request): InertiaResponse
    {
        $areaFiltro = $request->integer('area') ?: null;
        $buscaFiltro = trim((string) $request->input('q', ''));
        $areas = Area::orderBy('nome')->get(['id', 'nome']);

        $tipos = TipoAtivo::with('area:id,nome')
            ->withCount('ativos')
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

        return Inertia::render('TiposAtivos/Index', [
            'tipos' => $tipos,
            'areas' => $areas,
            'filtros' => [
                'q' => $buscaFiltro,
                'area' => $areaFiltro,
            ],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de tipo de ativo.
     */
    public function create(): InertiaResponse
    {
        $areas = Area::orderBy('nome')->get(['id', 'nome']);

        return Inertia::render('TiposAtivos/Create', [
            'areas' => $areas,
        ]);
    }

    /**
     * Armazena um novo tipo de ativo.
     */
    public function store(TipoAtivoRequest $request): RedirectResponse
    {
        TipoAtivo::create($request->validated());

        return redirect()
            ->route('tipos-ativos.index')
            ->with('success', 'Tipo de ativo cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de tipo de ativo.
     */
    public function edit(TipoAtivo $tipoAtivo): InertiaResponse
    {
        $areas = Area::orderBy('nome')->get(['id', 'nome']);

        return Inertia::render('TiposAtivos/Edit', [
            'tipoAtivo' => $tipoAtivo,
            'areas' => $areas,
        ]);
    }

    /**
     * Atualiza o tipo de ativo informado.
     */
    public function update(TipoAtivoRequest $request, TipoAtivo $tipoAtivo): RedirectResponse
    {
        $tipoAtivo->update($request->validated());

        return redirect()
            ->route('tipos-ativos.index')
            ->with('success', 'Tipo de ativo atualizado com sucesso.');
    }

    /**
     * Remove o tipo de ativo, desde que não possua ativos vinculados.
     */
    public function destroy(TipoAtivo $tipoAtivo): RedirectResponse
    {
        if ($tipoAtivo->ativos()->exists()) {
            return back()->with('error', 'Não é possível excluir um tipo de ativo que possui ativos vinculados.');
        }

        $tipoAtivo->delete();

        return redirect()
            ->route('tipos-ativos.index')
            ->with('success', 'Tipo de ativo removido com sucesso.');
    }

    /**
     * Retorna os tipos de ativo de uma área (usado no formulário de ativo).
     */
    public function porArea(Area $area): JsonResponse
    {
        return response()->json(
            $area->tiposAtivos()->orderBy('nome')->get(['id', 'nome']),
        );
    }
}
