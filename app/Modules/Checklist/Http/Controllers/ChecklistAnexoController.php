<?php

namespace App\Modules\Checklist\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Checklist\Http\Requests\ChecklistAnexoRequest;
use App\Modules\Checklist\Models\Checklist;
use App\Modules\Checklist\Models\ChecklistAnexo;
use App\Modules\Checklist\Models\ChecklistItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ChecklistAnexoController extends Controller
{
    /**
     * Armazena fotos ou arquivos no contexto geral do checklist.
     */
    public function storeChecklist(ChecklistAnexoRequest $request, Checklist $checklist): RedirectResponse
    {
        abort_unless($request->user()->podeGerenciarChecklist($checklist), 403);

        if ($checklist->estaCancelado()) {
            return back()->with('error', 'Não é possível anexar arquivos a um checklist cancelado.');
        }

        /** @var list<UploadedFile> $arquivos */
        $arquivos = $request->file('arquivos', []);
        $quantidade = $this->salvarArquivos($arquivos, $checklist, null, $request->user()?->id);

        return back()->with(
            'success',
            $quantidade === 1 ? 'Arquivo adicionado ao checklist.' : "{$quantidade} arquivos adicionados ao checklist.",
        );
    }

    /**
     * Armazena fotos ou arquivos vinculados a um item do checklist.
     */
    public function storeItem(ChecklistAnexoRequest $request, Checklist $checklist, ChecklistItem $item): RedirectResponse
    {
        abort_unless((int) $item->checklist_id === (int) $checklist->id, 404);
        abort_unless($request->user()->podeGerenciarChecklist($checklist), 403);

        if ($checklist->estaCancelado()) {
            return back()->with('error', 'Não é possível anexar arquivos a um checklist cancelado.');
        }

        /** @var list<UploadedFile> $arquivos */
        $arquivos = $request->file('arquivos', []);
        $quantidade = $this->salvarArquivos($arquivos, $checklist, $item, $request->user()?->id);

        return back()->with(
            'success',
            $quantidade === 1 ? 'Arquivo adicionado ao item.' : "{$quantidade} arquivos adicionados ao item.",
        );
    }

    /**
     * Serve o anexo para visualização inline (imagens/PDF/texto) ou download.
     */
    public function show(Request $request, Checklist $checklist, ChecklistAnexo $anexo): StreamedResponse
    {
        abort_unless((int) $anexo->checklist_id === (int) $checklist->id, 404);
        abort_unless($request->user()->podeVisualizarChecklist($checklist), 403);
        abort_unless(Storage::disk('local')->exists($anexo->caminho), 404);

        $headers = ['X-Content-Type-Options' => 'nosniff'];
        $inlineMimes = [...ChecklistAnexo::IMAGE_MIMES, 'application/pdf', 'text/plain'];

        if ($request->boolean('download') || ! in_array($anexo->mime_type, $inlineMimes, true)) {
            return Storage::disk('local')->download($anexo->caminho, $anexo->nome_original, $headers);
        }

        return Storage::disk('local')->response($anexo->caminho, $anexo->nome_original, $headers);
    }

    /**
     * Remove um anexo do checklist ou de um item.
     */
    public function destroy(Request $request, Checklist $checklist, ChecklistAnexo $anexo): RedirectResponse
    {
        abort_unless((int) $anexo->checklist_id === (int) $checklist->id, 404);
        abort_unless($request->user()->podeGerenciarChecklist($checklist), 403);

        if ($checklist->estaCancelado()) {
            return back()->with('error', 'Arquivos de um checklist cancelado não podem ser removidos.');
        }

        $anexo->delete();

        return back()->with('success', 'Arquivo removido com sucesso.');
    }

    /**
     * Salva os arquivos enviados no disco privado e registra no banco.
     *
     * @param  list<UploadedFile>  $arquivos
     */
    private function salvarArquivos(
        array $arquivos,
        Checklist $checklist,
        ?ChecklistItem $item,
        ?int $userId,
    ): int {
        $diretorio = $item
            ? "checklists/{$checklist->id}/itens/{$item->id}"
            : "checklists/{$checklist->id}";

        /** @var list<string> $salvos */
        $salvos = [];

        try {
            return DB::transaction(function () use ($arquivos, $checklist, $item, $userId, $diretorio, &$salvos): int {
                $quantidade = 0;

                foreach ($arquivos as $arquivo) {
                    $caminho = $arquivo->store($diretorio, 'local');

                    if (! is_string($caminho)) {
                        continue;
                    }

                    $salvos[] = $caminho;

                    $checklist->anexos()->create([
                        'checklist_item_id' => $item?->id,
                        'user_id' => $userId,
                        'nome_original' => $arquivo->getClientOriginalName(),
                        'caminho' => $caminho,
                        'mime_type' => $arquivo->getMimeType() ?: $arquivo->getClientMimeType(),
                        'tamanho' => (int) ($arquivo->getSize() ?: 0),
                    ]);

                    $quantidade++;
                }

                return $quantidade;
            });
        } catch (Throwable $e) {
            if ($salvos !== []) {
                Storage::disk('local')->delete($salvos);
            }

            throw $e;
        }
    }
}
