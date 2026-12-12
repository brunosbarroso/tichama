<?php

namespace App\Modules\Checklist\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Checklist\Http\Requests\ChecklistItemRequest;
use App\Modules\Checklist\Models\Checklist;
use App\Modules\Checklist\Models\ChecklistItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
            'ordem' => $ordem,
        ]);

        return back()->with('success', 'Item adicionado ao checklist.');
    }

    /**
     * Atualiza a descrição ou o estado de conclusão de um item.
     */
    public function update(Request $request, Checklist $checklist, ChecklistItem $item): RedirectResponse
    {
        abort_unless((int) $item->checklist_id === (int) $checklist->id, 404);

        $dados = $request->validate([
            'descricao' => ['sometimes', 'string', 'max:255'],
            'concluido' => ['sometimes', 'boolean'],
        ]);

        $item->update($dados);

        return back()->with(
            'success',
            $item->concluido ? 'Item concluído.' : 'Item reaberto.',
        );
    }

    /**
     * Remove um item do checklist.
     */
    public function destroy(Checklist $checklist, ChecklistItem $item): RedirectResponse
    {
        abort_unless((int) $item->checklist_id === (int) $checklist->id, 404);

        $item->delete();

        return back()->with('success', 'Item removido do checklist.');
    }
}
