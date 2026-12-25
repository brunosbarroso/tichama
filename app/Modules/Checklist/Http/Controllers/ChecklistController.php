<?php

namespace App\Modules\Checklist\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Checklist\Http\Requests\ChecklistRequest;
use App\Modules\Checklist\Models\Checklist;
use App\Modules\Checklist\Models\TipoChecklist;
use App\Modules\Checklist\Services\ChecklistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChecklistController extends Controller
{
    /**
     * Lista os checklists cadastrados.
     */
    public function index(Request $request): InertiaResponse
    {
        $unidades = Unidade::orderBy('nome')->get(['id', 'nome']);
        $tipos = TipoChecklist::orderBy('nome')->get(['id', 'nome']);
        $unidadeFiltro = $request->integer('unidade') ?: null;
        $tipoFiltro = $request->integer('tipo') ?: null;
        $statusFiltro = trim((string) $request->input('status', ''));
        $buscaFiltro = trim((string) $request->input('q', ''));

        $checklists = Checklist::query()
            ->visiveisPara($request->user())
            ->with(['area:id,nome', 'tipoChecklist:id,nome', 'unidade:id,nome', 'setor:id,nome', 'user:id,name,username'])
            ->withCount([
                'itens',
                'itens as itens_concluidos_count' => fn ($query) => $query->where('concluido', true),
                'itens as itens_alerta_count' => fn ($query) => $query->where('status', 'alerta'),
                'chamados',
            ])
            ->when(
                $unidadeFiltro,
                fn ($query, $unidadeId) => $query->where('unidade_id', $unidadeId),
            )
            ->when(
                $tipoFiltro,
                fn ($query, $tipoId) => $query->where('tipo_checklist_id', $tipoId),
            )
            ->when(
                $statusFiltro !== '',
                fn ($query) => $query->where('status', $statusFiltro),
            )
            ->when(
                $buscaFiltro !== '',
                function ($query) use ($buscaFiltro) {
                    $query->where(function ($query) use ($buscaFiltro) {
                        $query->where('titulo', 'like', "%{$buscaFiltro}%")
                            ->orWhere('descricao', 'like', "%{$buscaFiltro}%");
                    });
                },
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Checklists/Index', [
            'checklists' => $checklists,
            'unidades' => $unidades,
            'tipos' => $tipos,
            'filtros' => [
                'q' => $buscaFiltro,
                'unidade' => $unidadeFiltro,
                'tipo' => $tipoFiltro,
                'status' => $statusFiltro,
            ],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de checklist.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Checklists/Create', $this->dadosFormulario());
    }

    /**
     * Armazena um novo checklist com seus itens.
     */
    public function store(ChecklistRequest $request): RedirectResponse
    {
        $checklist = DB::transaction(function () use ($request) {
            $dados = $request->validated();
            $itens = $dados['itens'];

            unset($dados['itens']);

            $checklist = $request->user()->checklists()->create([
                ...$dados,
                'status' => 'aberto',
            ]);

            foreach (array_values($itens) as $indice => $descricao) {
                $checklist->itens()->create([
                    'descricao' => $descricao,
                    'ordem' => $indice + 1,
                ]);
            }

            return $checklist;
        });

        return redirect()
            ->route('checklists.show', $checklist)
            ->with('success', "Checklist #{$checklist->id} criado com sucesso.");
    }

    /**
     * Exibe os detalhes de um checklist.
     */
    public function show(Request $request, Checklist $checklist): InertiaResponse
    {
        abort_unless($request->user()->podeVisualizarChecklist($checklist), 403);

        $checklist->load([
            'area:id,nome',
            'tipoChecklist:id,nome',
            'unidade:id,nome',
            'setor:id,nome',
            'user:id,name,username',
            'itens.anexos',
            'anexosGerais',
            'chamados.area:id,nome',
            'chamados.unidade:id,nome',
        ]);

<<<<<<< HEAD
        $chamadosDisponiveis = Chamado::visiveisPara($request->user())
=======
        $chamadosDisponiveis = Chamado::query()
            ->visiveisPara($request->user())
>>>>>>> 615a019 (Melhorias)
            ->with(['area:id,nome', 'unidade:id,nome', 'setor:id,nome'])
            ->where('unidade_id', $checklist->unidade_id)
            ->whereNotIn('id', $checklist->chamados->pluck('id'))
            ->latest()
            ->limit(50)
            ->get();

        return Inertia::render('Checklists/Show', [
            'checklist' => $checklist,
            'chamadosDisponiveis' => $chamadosDisponiveis,
        ]);
    }

    /**
     * Exibe o formulário de edição de checklist.
     */
    public function edit(Request $request, Checklist $checklist): InertiaResponse
    {
        abort_unless($request->user()->podeGerenciarChecklist($checklist), 403);

        return Inertia::render('Checklists/Edit', [
            'checklist' => $checklist,
            ...$this->dadosFormulario($checklist),
        ]);
    }

    /**
     * Atualiza os dados gerais do checklist.
     */
    public function update(ChecklistRequest $request, Checklist $checklist): RedirectResponse
    {
        abort_unless($request->user()->podeGerenciarChecklist($checklist), 403);

        $dados = $request->validated();

        unset($dados['itens']);

        $dados['status'] ??= $checklist->status;

        if ($checklist->chamados()->exists()) {
            $alterouLocalizacao = (int) $dados['area_id'] !== (int) $checklist->area_id
                || (int) $dados['unidade_id'] !== (int) $checklist->unidade_id
                || (int) $dados['setor_id'] !== (int) $checklist->setor_id;

            if ($alterouLocalizacao) {
                throw ValidationException::withMessages([
                    'unidade_id' => 'Desvincule os chamados antes de alterar a unidade, o setor ou a área do checklist.',
                ]);
            }
        }

        $checklist->update($dados);

        return redirect()
            ->route('checklists.show', $checklist)
            ->with('success', 'Checklist atualizado com sucesso.');
    }

    /**
     * Cria uma cópia do checklist sem anexos e com os itens redefinidos para pendente.
     */
    public function copiar(
        Request $request,
        Checklist $checklist,
        ChecklistService $service,
    ): RedirectResponse {
        abort_unless($request->user()->podeVisualizarChecklist($checklist), 403);

        $copia = $service->copiar($checklist, $request->user());

        return redirect()
            ->route('checklists.show', $copia)
            ->with('success', "Checklist #{$copia->id} criado a partir da cópia do checklist #{$checklist->id}.");
    }

    /**
     * Remove um checklist.
     */
    public function destroy(Request $request, Checklist $checklist): RedirectResponse
    {
        abort_unless($request->user()->podeGerenciarChecklist($checklist), 403);

        $checklist->delete();

        return redirect()
            ->route('checklists.index')
            ->with('success', 'Checklist removido com sucesso.');
    }

    /**
     * Vincula um chamado existente ao checklist.
     */
    public function vincular(Request $request, Checklist $checklist): RedirectResponse
    {
        abort_unless($request->user()->podeGerenciarChecklist($checklist), 403);

        $dados = $request->validate([
            'chamado_id' => [
                'required',
                'integer',
                Rule::exists('chamados', 'id')->where(
                    fn ($query) => $query->where('unidade_id', $checklist->unidade_id),
                ),
            ],
        ]);

        $chamado = Chamado::findOrFail($dados['chamado_id']);
<<<<<<< HEAD
=======

>>>>>>> 615a019 (Melhorias)
        abort_unless($request->user()->podeVisualizarChamado($chamado), 403);

        $checklist->chamados()->syncWithoutDetaching([$chamado->id]);

        return back()->with('success', 'Chamado vinculado ao checklist.');
    }

    /**
     * Remove o vínculo entre checklist e chamado.
     */
    public function desvincular(Request $request, Checklist $checklist, Chamado $chamado): RedirectResponse
    {
<<<<<<< HEAD
        abort_unless(request()->user()->podeVisualizarChamado($chamado), 403);
=======
        abort_unless($request->user()->podeGerenciarChecklist($checklist), 403);

        abort_unless((int) $chamado->unidade_id === (int) $checklist->unidade_id, 404);
>>>>>>> 615a019 (Melhorias)

        $checklist->chamados()->detach($chamado->id);

        return back()->with('success', 'Chamado desvinculado do checklist.');
    }

    /**
     * Gera um chamado a partir do checklist.
     */
    public function gerarChamado(
        Request $request,
        Checklist $checklist,
        ChecklistService $service,
    ): RedirectResponse {
        abort_unless($request->user()->podeGerenciarChecklist($checklist), 403);

        $chamado = $service->gerarChamado($checklist, $request->user());

        return redirect()
            ->route('chamados.show', $chamado)
            ->with('success', "Chamado #{$chamado->id} gerado a partir do checklist.");
    }

    /**
     * Gera um checklist a partir de um chamado.
     */
    public function criarDeChamado(
        Request $request,
        Chamado $chamado,
        ChecklistService $service,
    ): RedirectResponse {
        abort_unless($request->user()->podeVisualizarChamado($chamado), 403);

        $checklist = $service->criarAPartirDeChamado($chamado, $request->user());

        return redirect()
            ->route('checklists.show', $checklist)
            ->with('success', 'Checklist criado a partir do chamado.');
    }

    /**
     * Dados compartilhados pelos formulários de criação e edição.
     *
     * @return array<string, mixed>
     */
    private function dadosFormulario(?Checklist $checklist = null): array
    {
        $unidadeId = old('unidade_id', $checklist?->unidade_id);

        return [
            'areas' => Area::orderBy('nome')->get(['id', 'nome']),
            'tipos' => TipoChecklist::orderBy('nome')->get(['id', 'nome']),
            'unidades' => Unidade::orderBy('nome')->get(['id', 'nome']),
            'setores' => filled($unidadeId)
                ? Setor::where('unidade_id', $unidadeId)->orderBy('nome')->get(['id', 'nome'])
                : collect(),
        ];
    }
}
