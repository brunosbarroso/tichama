<?php

namespace App\Modules\Checklist\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Checklist\Http\Requests\ChecklistItemRequest;
use App\Modules\Checklist\Models\Checklist;
use App\Modules\Checklist\Models\ChecklistItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChecklistItemController extends Controller
{
    /**
     * Adiciona um item ao checklist.
     */
    public function store(ChecklistItemRequest $request, Checklist $checklist): RedirectResponse
    {
        $ordem = (int) $checklist->itens()->max('ordem') + 1;

        $checklist->itens()->create([
            'descricao' => $request->validated('descricao'),
            'status' => 'pendente',
            'ordem' => $ordem,
        ]);

        $checklist->sincronizarStatusPelosItens();

        return back()->with('success', 'Item adicionado ao checklist.');
    }

    /**
     * Atualiza a descrição, o status ou a observação de um item.
     */
    public function update(Request $request, Checklist $checklist, ChecklistItem $item): RedirectResponse
    {
        abort_unless((int) $item->checklist_id === (int) $checklist->id, 404);

        $dados = $request->validate([
            'descricao' => ['sometimes', 'string', 'max:255'],
            'concluido' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(array_keys(ChecklistItem::STATUSES))],
            'observacao' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $alterouStatus = array_key_exists('status', $dados) || array_key_exists('concluido', $dados);

        if (array_key_exists('status', $dados)) {
            $dados['concluido'] = $dados['status'] === 'concluido';
        } elseif (array_key_exists('concluido', $dados)) {
            $dados['status'] = $dados['concluido'] ? 'concluido' : 'pendente';
        }

        if (array_key_exists('observacao', $dados)) {
            $observacao = trim((string) ($dados['observacao'] ?? ''));
            $dados['observacao'] = $observacao !== '' ? $observacao : null;
        }

        $item->update($dados);

        $checklist->sincronizarStatusPelosItens();

        $mensagem = match (true) {
            $alterouStatus && $item->status === 'concluido' => 'Item concluído.',
            $alterouStatus && $item->status === 'alerta' => 'Alerta definido para o item.',
            $alterouStatus && $item->status === 'em_execucao' => 'Item marcado como em execução.',
            $alterouStatus => 'Item reaberto.',
            array_key_exists('observacao', $dados) => 'Observação do item salva.',
            default => 'Item atualizado.',
        };

        return back()->with('success', $mensagem);
    }

    /**
     * Remove um item do checklist.
     */
    public function destroy(Checklist $checklist, ChecklistItem $item): RedirectResponse
    {
        abort_unless((int) $item->checklist_id === (int) $checklist->id, 404);

        $item->delete();

        $checklist->sincronizarStatusPelosItens();

        return back()->with('success', 'Item removido do checklist.');
    }
}
