<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Http\Requests\ChamadoRequest;
use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Chamados\Models\DefinicaoProblema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChamadoController extends Controller
{
    /**
     * Lista os chamados cadastrados.
     */
    public function index(): InertiaResponse
    {
        $user = request()->user();
        abort_unless($user !== null, 403);

        $chamados = Chamado::visiveisPara($user)
            ->with(['area', 'unidade', 'setor', 'user', 'ativo', 'tecnico:id,name,username', 'atendimento.tecnico'])
            ->latest()
            ->paginate(10);

        return Inertia::render('Chamados/Index', [
            'chamados' => $chamados,
        ]);
    }

    /**
     * Exibe o formulário de abertura de chamado.
     */
    public function create(): InertiaResponse
    {
        $user = request()->user();
        $ehUsuarioRestrito = (bool) ($user && $user->temAberturaDeChamadoRestrita());

        $areas = $user && $user->temVisaoRestritaPorAreas()
            ? Area::whereIn('id', $user->areasSupervisionadasIds())->orderBy('nome')->get(['id', 'nome'])
            : Area::orderBy('nome')->get(['id', 'nome']);

        $unidades = $ehUsuarioRestrito
            ? Unidade::with(['setores' => fn ($query) => $query->orderBy('nome')])
                ->whereKey($user->unidade_id)
                ->orderBy('nome')
                ->get(['id', 'nome'])
            : Unidade::with(['setores' => fn ($query) => $query->orderBy('nome')])
                ->orderBy('nome')
                ->get(['id', 'nome']);

        // Usuários com perfil "usuario" têm unidade e setor definidos pelo cadastro.
        // Técnicos, admins e super admins apenas recebem os valores como padrão e podem alterar.
        $unidadeSelecionada = $ehUsuarioRestrito ? $user->unidade_id : old('unidade_id', $user?->unidade_id);
        $setorSelecionado = $ehUsuarioRestrito ? $user->setor_id : old('setor_id', $user?->setor_id);
        $areaSelecionada = old('area_id');

        if ($ehUsuarioRestrito) {
            $setores = $user->setor_id
                ? Setor::whereKey($user->setor_id)->orderBy('nome')->get(['id', 'nome'])
                : collect();
        } else {
            $setores = filled($unidadeSelecionada)
                ? Setor::where('unidade_id', $unidadeSelecionada)->orderBy('nome')->get(['id', 'nome'])
                : collect();
        }

        if ($setorSelecionado && $setores->doesntContain('id', (int) $setorSelecionado)) {
            $setorSelecionado = null;
        }

        $ativos = filled($areaSelecionada)
            ? Ativo::with('tipoAtivo')
                ->where('area_id', $areaSelecionada)
                ->orderBy('descricao')
                ->get()
                ->map(fn (Ativo $ativo) => [
                    'id' => $ativo->id,
                    'descricao' => $ativo->descricao,
                    'tipo' => $ativo->tipoAtivo->nome,
                ])
                ->values()
            : collect();

        $definicoes = filled($areaSelecionada)
            ? DefinicaoProblema::where('area_id', $areaSelecionada)->orderBy('nome')->get(['id', 'nome'])
            : collect();

        return Inertia::render('Chamados/Create', [
            'areas' => $areas,
            'unidades' => $unidades,
            'setores' => $setores,
            'ativos' => $ativos,
            'definicoes' => $definicoes,
            'ehUsuarioRestrito' => $ehUsuarioRestrito,
            'unidadeSelecionada' => $unidadeSelecionada ? (int) $unidadeSelecionada : null,
            'setorSelecionado' => $setorSelecionado ? (int) $setorSelecionado : null,
        ]);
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
    public function show(Chamado $chamado): InertiaResponse
    {
        abort_unless(request()->user()->podeVisualizarChamado($chamado), 403);

        $chamado->load([
            'area',
            'unidade',
            'setor',
            'user',
            'ativo.tipoAtivo',
            'definicaoProblema',
            'tecnico:id,name,username',
            'historicos.user',
            'atendimento.tecnico',
            'atendimento.definicaoProblema',
            'atendimento.materiais',
            'checklists.itens',
        ]);

        $user = request()->user();
        $podeIniciarAtendimento = $user !== null && $user->podeIniciarAtendimentoEm($chamado);
        $podeDesignarTecnico = $user !== null
            && $podeIniciarAtendimento
            && $user->deveDesignarTecnicoAoIniciar();

        $tecnicosDaArea = $podeDesignarTecnico
            ? User::query()
                ->whereHas('roles', fn ($query) => $query->where('name', 'tecnico'))
                ->where('area_id', $chamado->area_id)
                ->orderBy('name')
                ->get(['id', 'name', 'username'])
            : collect();

        return Inertia::render('Chamados/Show', [
            'chamado' => $chamado,
            'podeIniciarAtendimento' => $podeIniciarAtendimento,
            'podeDesignarTecnico' => $podeDesignarTecnico,
            'tecnicosDaArea' => $tecnicosDaArea,
            'podeAtender' => $user !== null && $chamado->podeSerAtendidoPor($user),
            'podeInteragir' => $user !== null && $user->podeRegistrarHistoricoEm($chamado),
        ]);
    }
}
