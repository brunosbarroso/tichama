<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Modules\Chamados\Http\Requests\ChamadoRequest;
use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Chamados\Models\DefinicaoProblema;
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
        $user = request()->user();

        $chamados = Chamado::with(['area', 'unidade', 'setor', 'user', 'ativo', 'atendimento.tecnico'])
            ->when(
                $user && $user->temVisaoRestritaDeChamados(),
                function ($query) use ($user) {
                    $unidades = $user->unidadesVisiveisIds();

                    $query->where(function ($query) use ($user, $unidades) {
                        $query->where('user_id', $user->id);

                        if ($unidades !== []) {
                            $query->orWhereIn('unidade_id', $unidades);
                        }
                    });
                },
            )
            ->latest()
            ->paginate(10);

        return view('chamados::chamados.index', compact('chamados'));
    }

    /**
     * Exibe o formulário de abertura de chamado.
     */
    public function create(): View
    {
        $user = request()->user();
        $ehUsuarioRestrito = $user && $user->temAberturaDeChamadoRestrita();

        $areas = Area::orderBy('nome')->get();

        $unidades = $ehUsuarioRestrito
            ? Unidade::with(['setores' => fn ($query) => $query->orderBy('nome')])
                ->whereKey($user->unidade_id)
                ->orderBy('nome')
                ->get()
            : Unidade::with(['setores' => fn ($query) => $query->orderBy('nome')])
                ->orderBy('nome')
                ->get();

        // Usuários com perfil "usuario" têm unidade e setor definidos pelo cadastro.
        // Técnicos, admins e super admins apenas recebem os valores como padrão e podem alterar.
        $unidadeSelecionada = $ehUsuarioRestrito ? $user->unidade_id : old('unidade_id', $user?->unidade_id);
        $setorSelecionado = $ehUsuarioRestrito ? $user->setor_id : old('setor_id', $user?->setor_id);
        $areaSelecionada = old('area_id');

        if ($ehUsuarioRestrito) {
            $setores = $user->setor_id
                ? Setor::whereKey($user->setor_id)->orderBy('nome')->get()
                : collect();
        } else {
            $setores = filled($unidadeSelecionada)
                ? Setor::where('unidade_id', $unidadeSelecionada)->orderBy('nome')->get()
                : collect();
        }

        if ($setorSelecionado && $setores->doesntContain('id', (int) $setorSelecionado)) {
            $setorSelecionado = null;
        }

        $ativos = filled($areaSelecionada)
            ? Ativo::with('tipoAtivo')->where('area_id', $areaSelecionada)->orderBy('descricao')->get()
            : collect();

        $definicoes = filled($areaSelecionada)
            ? DefinicaoProblema::where('area_id', $areaSelecionada)->orderBy('nome')->get()
            : collect();

        return view('chamados::chamados.create', compact(
            'areas',
            'unidades',
            'setores',
            'ativos',
            'definicoes',
            'ehUsuarioRestrito',
            'unidadeSelecionada',
            'setorSelecionado',
        ));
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
        abort_unless(request()->user()->podeVisualizarChamado($chamado), 403);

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
            'checklists.itens',
        ]);

        return view('chamados::chamados.show', compact('chamado'));
    }
}
