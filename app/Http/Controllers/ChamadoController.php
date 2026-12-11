<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChamadoRequest;
use App\Models\Area;
use App\Models\Ativo;
use App\Models\Chamado;
use App\Models\DefinicaoProblema;
use App\Models\Setor;
use App\Models\Unidade;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ChamadoController extends Controller
{
    /**
     * Lista os chamados cadastrados.
     */
    public function index(): View
    {
        $chamados = Chamado::with(['area', 'unidade', 'setor', 'user', 'ativo', 'atendimento.tecnico'])
            ->latest()
            ->paginate(10);

        return view('chamados.index', compact('chamados'));
    }

    /**
     * Exibe o formulário de abertura de chamado.
     */
    public function create(): View
    {
        $areas = Area::orderBy('nome')->get();
        $unidades = Unidade::with(['setores' => fn ($query) => $query->orderBy('nome')])
            ->orderBy('nome')
            ->get();

        $setores = old('unidade_id')
            ? Setor::where('unidade_id', old('unidade_id'))->orderBy('nome')->get()
            : collect();

        $ativos = old('area_id')
            ? Ativo::with('tipoAtivo')->where('area_id', old('area_id'))->orderBy('descricao')->get()
            : collect();

        $definicoes = old('area_id')
            ? DefinicaoProblema::where('area_id', old('area_id'))->orderBy('nome')->get()
            : collect();

        return view('chamados.create', compact('areas', 'unidades', 'setores', 'ativos', 'definicoes'));
    }

    /**
     * Armazena um novo chamado.
     */
    public function store(ChamadoRequest $request): RedirectResponse
    {
        $chamado = DB::transaction(function () use ($request) {
            $chamado = $request->user()->chamados()->create([
                ...$request->validated(),
                'status' => 'aberto',
            ]);

            $chamado->historicos()->create([
                'user_id' => $request->user()->id,
                'tipo' => 'abertura',
                'descricao' => 'Chamado aberto por '.$request->user()->name.'.',
            ]);

            return $chamado;
        });

        return redirect()
            ->route('chamados.show', $chamado)
            ->with('success', "Chamado #{$chamado->id} aberto com sucesso.");
    }

    /**
     * Exibe os detalhes de um chamado.
     */
    public function show(Chamado $chamado): View
    {
        $chamado->load([
            'area',
            'unidade',
            'setor',
            'user',
            'ativo.tipoAtivo',
            'definicaoProblema',
            'historicos.user',
            'atendimento.tecnico',
            'atendimento.definicaoProblema',
            'atendimento.materiais',
        ]);

        return view('chamados.show', compact('chamado'));
    }
}
