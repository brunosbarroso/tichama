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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChamadoController extends Controller
{
    /**
     * Lista os chamados cadastrados.
     */
    public function index(Request $request): InertiaResponse
    {
<<<<<<< HEAD
        $user = request()->user();
        abort_unless($user !== null, 403);

        $chamados = Chamado::visiveisPara($user)
            ->with(['area', 'unidade', 'setor', 'user', 'ativo', 'tecnico:id,name,username', 'atendimento.tecnico'])
=======
        $user = $request->user();
        $buscaFiltro = trim((string) $request->input('q', ''));
        $statusFiltro = trim((string) $request->input('status', ''));
        $prioridadeFiltro = trim((string) $request->input('prioridade', ''));
        $unidadeFiltro = $request->integer('unidade') ?: null;
        $areaFiltro = $request->integer('area') ?: null;

        $chamados = Chamado::query()
            ->visiveisPara($user)
            ->with(['area', 'unidade', 'setor', 'user', 'ativo', 'atendimento.tecnico'])
            ->when(
                $buscaFiltro !== '',
                function ($query) use ($buscaFiltro) {
                    $query->where(function ($query) use ($buscaFiltro) {
                        $query->where('titulo', 'like', "%{$buscaFiltro}%")
                            ->orWhere('descricao', 'like', "%{$buscaFiltro}%");

                        if (ctype_digit($buscaFiltro)) {
                            $query->orWhere('id', (int) $buscaFiltro);
                        }
                    });
                },
            )
            ->when(
                array_key_exists($statusFiltro, Chamado::STATUSES),
                fn ($query) => $query->where('status', $statusFiltro),
            )
            ->when(
                array_key_exists($prioridadeFiltro, Chamado::PRIORIDADES),
                fn ($query) => $query->where('prioridade', $prioridadeFiltro),
            )
            ->when(
                $unidadeFiltro,
                fn ($query, $unidadeId) => $query->where('unidade_id', $unidadeId),
            )
            ->when(
                $areaFiltro,
                fn ($query, $areaId) => $query->where('area_id', $areaId),
            )
>>>>>>> 615a019 (Melhorias)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $unidades = $user->temVisaoRestritaDeChamados()
            ? Unidade::whereIn('id', $user->unidadesVisiveisIds())->orderBy('nome')->get(['id', 'nome'])
            : Unidade::orderBy('nome')->get(['id', 'nome']);

        return Inertia::render('Chamados/Index', [
            'chamados' => $chamados,
            'unidades' => $unidades,
            'areas' => Area::orderBy('nome')->get(['id', 'nome']),
            'filtros' => [
                'q' => $buscaFiltro,
                'status' => $statusFiltro,
                'prioridade' => $prioridadeFiltro,
                'unidade' => $unidadeFiltro,
                'area' => $areaFiltro,
            ],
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
<<<<<<< HEAD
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
=======

        return Inertia::render('Chamados/Show', [
            'chamado' => $chamado,
            'podeAtender' => $chamado->podeSerAtendidoPor($user),
            'podeGerenciar' => $user->podeAcessarItem('chamados') && $chamado->podeGerenciarPor($user),
>>>>>>> 615a019 (Melhorias)
        ]);
    }

    /**
     * Marca um chamado aberto como em andamento.
     */
    public function iniciar(Request $request, Chamado $chamado): RedirectResponse
    {
        abort_unless($chamado->podeGerenciarPor($request->user()), 403);

        $iniciado = DB::transaction(function () use ($chamado, $request): bool {
            $chamadoBloqueado = Chamado::query()->whereKey($chamado->getKey())->lockForUpdate()->firstOrFail();

            if ($chamadoBloqueado->status !== 'aberto') {
                return false;
            }

            $chamadoBloqueado->update(['status' => 'em_andamento']);

            $chamadoBloqueado->historicos()->create([
                'user_id' => $request->user()->id,
                'tipo' => 'status',
                'descricao' => 'Chamado colocado em andamento por '.$request->user()->name.'.',
            ]);

            return true;
        });

        if (! $iniciado) {
            return back()->with('error', 'Somente chamados abertos podem ser colocados em andamento.');
        }

        return back()->with('success', 'Chamado marcado como em andamento.');
    }

    /**
     * Cancela um chamado ainda não concluído.
     */
    public function cancelar(Request $request, Chamado $chamado): RedirectResponse
    {
        abort_unless($chamado->podeGerenciarPor($request->user()), 403);

        $cancelado = DB::transaction(function () use ($chamado, $request): bool {
            $chamadoBloqueado = Chamado::query()->whereKey($chamado->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($chamadoBloqueado->status, ['aberto', 'em_andamento'], true)) {
                return false;
            }

            if ($chamadoBloqueado->atendimento()->exists()) {
                return false;
            }

            $chamadoBloqueado->update(['status' => 'cancelado']);

            $chamadoBloqueado->historicos()->create([
                'user_id' => $request->user()->id,
                'tipo' => 'status',
                'descricao' => 'Chamado cancelado por '.$request->user()->name.'.',
            ]);

            return true;
        });

        if (! $cancelado) {
            return back()->with('error', 'Este chamado não pode mais ser cancelado.');
        }

        return back()->with('success', 'Chamado cancelado.');
    }
}
