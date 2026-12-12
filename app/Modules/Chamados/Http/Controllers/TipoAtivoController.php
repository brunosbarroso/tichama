<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Modules\Chamados\Http\Requests\TipoAtivoRequest;
use App\Modules\Chamados\Models\TipoAtivo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TipoAtivoController extends Controller
{
    /**
     * Lista os tipos de ativo cadastrados.
     */
    public function index(Request $request): View
    {
        $areas = Area::orderBy('nome')->get();

        $tipos = TipoAtivo::with('area')
            ->withCount('ativos')
            ->when(
                $request->integer('area'),
                fn ($query, $areaId) => $query->where('area_id', $areaId),
            )
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        return view('chamados::tipos-ativos.index', compact('tipos', 'areas'));
    }

    /**
     * Exibe o formulário de cadastro de tipo de ativo.
     */
    public function create(): View
    {
        $areas = Area::orderBy('nome')->get();

        return view('chamados::tipos-ativos.create', compact('areas'));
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
    public function edit(TipoAtivo $tipoAtivo): View
    {
        $areas = Area::orderBy('nome')->get();

        return view('chamados::tipos-ativos.edit', compact('tipoAtivo', 'areas'));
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
