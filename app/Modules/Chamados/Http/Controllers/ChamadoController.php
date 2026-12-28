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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChamadoController extends Controller
{
    public function dashboard(): InertiaResponse
    {
        $user = request()->user();
        if (! $user->podeAcessarModulo('chamados') || ! array_intersect(['chamados', 'atendimentos', 'supervisao'], array_keys($user->acessosPermitidos()))) {
            return Inertia::render('Dashboard', ['painel' => null]);
        }

        $fila = match (true) {
            $user->isTecnico() => 'atribuidos',
            $user->temVisaoRestritaDeChamados() && ! $user->isSupervisor() => 'meus',
            default => '',
        };
        $query = Chamado::visiveisPara($user);
        if ($fila !== '') {
            $query->where($fila === 'meus' ? 'user_id' : 'tecnico_id', $user->id);
        }

        return Inertia::render('Dashboard', ['painel' => [
            'fila' => $fila,
            'atrasados' => Chamado::prazos() ? (clone $query)->atrasados()->count() : null,
            'totais' => (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'recentes' => $query->latest()->orderByDesc('id')->limit(5)->get(['id', 'titulo', 'status', 'prioridade']),
        ]]);
    }

    private function consultaFiltrada(User $user): array
    {
        $filtros = request()->validate([
            'ativo_id' => 'nullable|integer|min:1',
            'vista' => 'nullable|in:quadro',
            'prazo' => 'nullable|in:atrasados',
            'busca' => 'nullable|string|max:120',
            'status' => ['nullable', Rule::in(array_keys(Chamado::STATUSES))],
            'prioridade' => ['nullable', Rule::in(array_keys(Chamado::PRIORIDADES))],
            'fila' => 'nullable|in:meus,atribuidos',
            'ordem' => 'nullable|in:antigos,prioridade',
            'inicio' => 'nullable|date_format:Y-m-d',
            'fim' => 'nullable|date_format:Y-m-d',
            'area' => 'nullable|string|max:100',
            'unidade' => 'nullable|string|max:100',
            'setor' => 'nullable|string|max:100',
            'tecnico' => 'nullable|string|max:100',
        ]);
        $query = Chamado::visiveisPara($user);
        if (($filtros['prazo'] ?? null) === 'atrasados') {
            $query->atrasados();
        }
        if (($term = trim($filtros['busca'] ?? '')) !== '') {
            $query->where(function ($q) use ($term) {
                $q->whereLike('titulo', "%{$term}%")
                    ->orWhereHas('user', fn ($u) => $u->whereLike('name', "%{$term}%"));
                if (ctype_digit(ltrim($term, '#'))) {
                    $q->orWhere('id', (int) ltrim($term, '#'));
                }
            });
        }
        foreach (['area', 'unidade', 'setor', 'tecnico'] as $relacao) {
            if ($valor = $filtros[$relacao] ?? null) {
                $query->whereHas($relacao, fn ($q) => $q->whereLike($relacao === 'tecnico' ? 'name' : 'nome', "%{$valor}%"));
            }
        }
        foreach (['status', 'prioridade', 'ativo_id'] as $campo) {
            if ($valor = $filtros[$campo] ?? null) {
                $query->where($campo, $valor);
            }
        }
        if ($fila = $filtros['fila'] ?? null) {
            $query->where($fila === 'meus' ? 'user_id' : 'tecnico_id', $user->id);
        }
        if ($inicio = $filtros['inicio'] ?? null) {
            $query->where('created_at', '>=', $inicio.' 00:00:00');
        }
        if ($fim = $filtros['fim'] ?? null) {
            $query->where('created_at', '<', Carbon::parse($fim)->addDay());
        }

        return [$query, $filtros];
    }

    public function relatorio(): StreamedResponse
    {
        [$query] = $this->consultaFiltrada(request()->user());
        $linhas = $query->selectRaw('status, prioridade, count(*) as total')
            ->groupBy('status', 'prioridade')->orderBy('status')->orderBy('prioridade')->get();

        return response()->streamDownload(function () use ($linhas) {
            $arquivo = fopen('php://output', 'w');
            fwrite($arquivo, "\xEF\xBB\xBF");
            fputcsv($arquivo, ['Status', 'Prioridade', 'Quantidade'], ';', '"', '');
            foreach ($linhas as $linha) {
                fputcsv($arquivo, [$linha->statusLabel(), $linha->prioridadeLabel(), $linha->total], ';', '"', '');
            }
            fclose($arquivo);
        }, 'resumo-chamados.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Lista os chamados cadastrados.
     */
    public function index(): InertiaResponse
    {
        $user = request()->user();
        abort_unless($user !== null, 403);

        [$query, $filtros] = $this->consultaFiltrada($user);
        $ordem = $filtros['ordem'] ?? null;
        if ($ordem === 'prioridade') {
            $query->orderByRaw("case prioridade when 'alta' then 0 when 'media' then 1 else 2 end");
        }
        $chamados = $query
            ->with(['area:id,nome', 'unidade:id,nome', 'setor:id,nome', 'user:id,name', 'ativo:id,descricao', 'tecnico:id,name', 'atendimento:id,chamado_id,tecnico_id', 'atendimento.tecnico:id,name'])
            ->orderBy('created_at', $ordem === 'antigos' ? 'asc' : 'desc')
            ->orderByDesc('id')
            ->paginate(10)->appends($filtros);

        return Inertia::render('Chamados/Index', [
            'slaAtivo' => Chamado::prazos() !== [],
            'filtros' => $filtros ?: (object) [],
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

        $unidades = Unidade::query()
            ->when($ehUsuarioRestrito, fn ($query) => $query->whereKey($user->unidade_id))
            ->orderBy('nome')->get(['id', 'nome']);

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
