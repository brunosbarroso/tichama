<?php

namespace App\Modules\Checklist\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Checklist\Http\Requests\ChecklistRequest;
use App\Modules\Checklist\Models\Checklist;
use App\Modules\Checklist\Services\ChecklistService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ChecklistController extends Controller
{
    /**
     * Lista os checklists cadastrados.
     */
    public function index(Request $request): View
    {
        $unidades = Unidade::orderBy('nome')->get();

        $checklists = Checklist::with(['area', 'unidade', 'setor', 'user'])
            ->withCount([
                'itens',
                'itens as itens_concluidos_count' => fn ($query) => $query->where('concluido', true),
                'chamados',
            ])
            ->when(
                $request->integer('unidade'),
                fn ($query, $unidadeId) => $query->where('unidade_id', $unidadeId),
            )
            ->when(
                filled($request->input('status')),
                fn ($query) => $query->where('status', $request->input('status')),
            )
            ->when(
                filled($request->input('q')),
                function ($query) use ($request) {
                    $termo = trim((string) $request->input('q'));

                    $query->where(function ($query) use ($termo) {
                        $query->where('titulo', 'like', "%{$termo}%")
                            ->orWhere('descricao', 'like', "%{$termo}%");
                    });
                },
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('checklist::checklists.index', compact('checklists', 'unidades'));
    }

    /**
     * Exibe o formulário de cadastro de checklist.
     */
    public function create(): View
    {
        return view('checklist::checklists.create', [
            'checklist' => null,
            ...$this->dadosFormulario(),
        ]);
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
    public function show(Checklist $checklist): View
    {
        $checklist->load([
            'area',
            'unidade',
            'setor',
            'user',
            'itens',
            'chamados.area',
            'chamados.unidade',
        ]);

        $chamadosDisponiveis = Chamado::with(['area', 'unidade', 'setor'])
            ->where('unidade_id', $checklist->unidade_id)
            ->whereNotIn('id', $checklist->chamados->pluck('id'))
            ->latest()
            ->limit(50)
            ->get();

        return view('checklist::checklists.show', compact('checklist', 'chamadosDisponiveis'));
    }

    /**
     * Exibe o formulário de edição de checklist.
     */
    public function edit(Checklist $checklist): View
    {
        return view('checklist::checklists.edit', [
            'checklist' => $checklist,
            ...$this->dadosFormulario($checklist),
        ]);
    }

    /**
     * Atualiza os dados gerais do checklist.
     */
    public function update(ChecklistRequest $request, Checklist $checklist): RedirectResponse
    {
        $dados = $request->validated();

        unset($dados['itens']);

        $dados['status'] ??= $checklist->status;

        $checklist->update($dados);

        return redirect()
            ->route('checklists.show', $checklist)
            ->with('success', 'Checklist atualizado com sucesso.');
    }

    /**
     * Remove um checklist.
     */
    public function destroy(Checklist $checklist): RedirectResponse
    {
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
        $dados = $request->validate([
            'chamado_id' => [
                'required',
                'integer',
                Rule::exists('chamados', 'id')->where(
                    fn ($query) => $query->where('unidade_id', $checklist->unidade_id),
                ),
            ],
        ]);

        $checklist->chamados()->syncWithoutDetaching([$dados['chamado_id']]);

        return back()->with('success', 'Chamado vinculado ao checklist.');
    }

    /**
     * Remove o vínculo entre checklist e chamado.
     */
    public function desvincular(Checklist $checklist, Chamado $chamado): RedirectResponse
    {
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
    ): RedirectResponse|SymfonyResponse {
        abort_unless($request->user()->podeVisualizarChamado($chamado), 403);

        $checklist = $service->criarAPartirDeChamado($chamado, $request->user());
        $mensagem = 'Checklist criado a partir do chamado.';

        if ($request->header('X-Inertia')) {
            $request->session()->flash('success', $mensagem);

            return Inertia::location(route('checklists.show', $checklist));
        }

        return redirect()
            ->route('checklists.show', $checklist)
            ->with('success', $mensagem);
    }

    /**
     * Dados compartilhados pelos formulários de criação e edição.
     *
     * @return array<string, mixed>
     */
    private function dadosFormulario(?Checklist $checklist = null): array
    {
        $areas = Area::orderBy('nome')->get();

        $unidades = Unidade::with(['setores' => fn ($query) => $query->orderBy('nome')])
            ->orderBy('nome')
            ->get();

        $unidadeSelecionada = old('unidade_id', $checklist?->unidade_id);
        $setorSelecionado = old('setor_id', $checklist?->setor_id);

        $setores = filled($unidadeSelecionada)
            ? Setor::where('unidade_id', $unidadeSelecionada)->orderBy('nome')->get()
            : collect();

        if ($setorSelecionado && $setores->doesntContain('id', (int) $setorSelecionado)) {
            $setorSelecionado = null;
        }

        return compact('areas', 'unidades', 'setores', 'unidadeSelecionada', 'setorSelecionado');
    }
}
