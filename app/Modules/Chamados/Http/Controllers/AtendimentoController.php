<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Chamados\Http\Requests\AtendimentoRequest;
use App\Modules\Chamados\Http\Requests\ChamadoIniciarAtendimentoRequest;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Chamados\Models\DefinicaoProblema;
use App\Modules\Chamados\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AtendimentoController extends Controller
{
    /**
     * Coloca o chamado "em atendimento" e designa o técnico responsável.
     */
    public function iniciar(ChamadoIniciarAtendimentoRequest $request, Chamado $chamado): RedirectResponse
    {
        $user = $request->user();
        $tecnico = $user->deveDesignarTecnicoAoIniciar()
            ? User::findOrFail((int) $request->validated('tecnico_id'))
            : $user;

        DB::transaction(function () use ($chamado, $tecnico, $user): void {
            $chamado->update([
                'status' => 'em_andamento',
                'tecnico_id' => $tecnico->id,
            ]);

            $chamado->historicos()->create([
                'user_id' => $user->id,
                'tipo' => 'inicio',
                'descricao' => $user->deveDesignarTecnicoAoIniciar()
                    ? 'Chamado colocado em atendimento. Técnico designado: '.$tecnico->name.'.'
                    : 'Técnico '.$tecnico->name.' assumiu o chamado.',
            ]);
        });

        return redirect()
            ->route('chamados.show', $chamado)
            ->with('success', 'Chamado colocado em atendimento.');
    }

    /**
     * Exibe a tela do técnico para registrar o atendimento.
     */
    public function create(Request $request, Chamado $chamado): InertiaResponse|RedirectResponse
    {
        if ($chamado->atendimento()->exists()) {
            return redirect()
                ->route('chamados.show', $chamado)
                ->with('error', 'Este chamado já possui um atendimento registrado.');
        }

        abort_unless($request->user() !== null && $chamado->podeSerAtendidoPor($request->user()), 403);

        $chamado->load(['area', 'unidade', 'setor', 'user', 'ativo.tipoAtivo', 'tecnico']);

        $definicoes = DefinicaoProblema::where('area_id', $chamado->area_id)
            ->orderBy('nome')
            ->get(['id', 'area_id', 'nome']);

        $tipoAtivoId = $chamado->ativo?->tipo_ativo_id;

        $materiais = Material::with('tiposAtivos:id')
            ->orderBy('nome')
            ->get()
            ->sortByDesc(fn (Material $material) => $tipoAtivoId !== null
                && $material->tiposAtivos->contains('id', $tipoAtivoId))
            ->values()
            ->map(fn (Material $material) => [
                'id' => $material->id,
                'nome' => $material->nome,
                'unidade_medida' => $material->unidade_medida,
                'descricao' => $material->descricao,
                'recomendado' => $tipoAtivoId !== null && $material->tiposAtivos->contains('id', $tipoAtivoId),
            ]);

        return Inertia::render('Atendimentos/Create', [
            'chamado' => $chamado,
            'definicoes' => $definicoes,
            'materiais' => $materiais,
            'tipoAtivoId' => $tipoAtivoId,
            'tecnicoAreaNome' => $request->user()->area?->nome,
        ]);
    }

    /**
     * Registra o atendimento e conclui o chamado.
     */
    public function store(AtendimentoRequest $request, Chamado $chamado): RedirectResponse
    {
        if ($chamado->atendimento()->exists()) {
            return redirect()
                ->route('chamados.show', $chamado)
                ->with('error', 'Este chamado já possui um atendimento registrado.');
        }

        abort_unless($request->user() !== null && $chamado->podeSerAtendidoPor($request->user()), 403);

        $dados = $request->validated();

<<<<<<< HEAD
        $tecnico = $chamado->tecnico ?? $request->user();

        DB::transaction(function () use ($chamado, $request, $dados, $tecnico) {
            $atendimento = $chamado->atendimento()->create([
                'tecnico_id' => $tecnico->id,
=======
        $registrado = DB::transaction(function () use ($chamado, $request, $dados): bool {
            // Bloqueia a linha do chamado para evitar dois atendimentos simultâneos.
            $chamadoBloqueado = Chamado::query()->whereKey($chamado->getKey())->lockForUpdate()->firstOrFail();

            if ($chamadoBloqueado->status === 'cancelado' || $chamadoBloqueado->atendimento()->exists()) {
                return false;
            }

            $atendimento = $chamadoBloqueado->atendimento()->create([
                'tecnico_id' => $request->user()->id,
>>>>>>> 615a019 (Melhorias)
                'definicao_problema_id' => $dados['definicao_problema_id'],
                'descricao_situacao' => $dados['descricao_situacao'],
                'descricao_problema' => $dados['descricao_problema'],
            ]);

            $quantidades = collect($dados['materiais'] ?? [])
                ->filter(fn ($quantidade, $materialId) => is_numeric($materialId) && (float) $quantidade > 0)
                ->map(fn ($quantidade) => (float) $quantidade);

            $idsValidos = Material::whereIn('id', $quantidades->keys())->pluck('id');

            $materiais = [];

            foreach ($quantidades as $materialId => $quantidade) {
                if ($idsValidos->contains((int) $materialId)) {
                    $materiais[(int) $materialId] = ['quantidade' => $quantidade];
                }
            }

            if ($materiais !== []) {
                $atendimento->materiais()->sync($materiais);
            }

            $chamadoBloqueado->update(['status' => 'concluido']);

            $chamadoBloqueado->historicos()->create([
                'user_id' => $request->user()->id,
                'tipo' => 'tecnico',
                'descricao' => 'Técnico '.$tecnico->name.' cadastrado no chamado.',
            ]);

            return true;
        });

        if (! $registrado) {
            return redirect()
                ->route('chamados.show', $chamado)
                ->with('error', 'Este chamado já possui um atendimento registrado ou foi cancelado.');
        }

        return redirect()
            ->route('chamados.show', $chamado)
            ->with('success', 'Atendimento registrado e chamado concluído com sucesso.');
    }
}
