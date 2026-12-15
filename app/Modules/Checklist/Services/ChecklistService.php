<?php

namespace App\Modules\Checklist\Services;

use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Checklist\Models\Checklist;
use App\Modules\Checklist\Models\TipoChecklist;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChecklistService
{
    /**
     * Cria um checklist a partir de um chamado existente.
     */
    public function criarAPartirDeChamado(Chamado $chamado, User $user): Checklist
    {
        return DB::transaction(function () use ($chamado, $user) {
            $tipo = TipoChecklist::firstOrCreate(['nome' => 'Acompanhamento de chamado']);

            $checklist = Checklist::create([
                'user_id' => $user->id,
                'area_id' => $chamado->area_id,
                'tipo_checklist_id' => $tipo->id,
                'unidade_id' => $chamado->unidade_id,
                'setor_id' => $chamado->setor_id,
                'titulo' => Str::limit('Checklist do chamado #'.$chamado->id.' — '.$chamado->titulo, 150, ''),
                'descricao' => $chamado->descricao,
                'status' => 'aberto',
            ]);

            $checklist->chamados()->attach($chamado->id);

            $checklist->itens()->create([
                'descricao' => 'Verificar a situação descrita no chamado #'.$chamado->id.'.',
                'ordem' => 1,
            ]);

            return $checklist;
        });
    }

    /**
     * Cria um chamado a partir de um checklist existente.
     */
    public function gerarChamado(Checklist $checklist, User $user): Chamado
    {
        return DB::transaction(function () use ($checklist, $user) {
            $checklist->loadMissing('itens');

            $listaItens = $checklist->itens
                ->map(fn ($item) => '- '.$item->descricao.($item->observacao ? ' ('.$item->observacao.')' : ''))
                ->implode("\n");

            $descricao = trim(
                $checklist->descricao."\n\nItens do checklist:\n".$listaItens,
            );

            $chamado = Chamado::create([
                'user_id' => $user->id,
                'area_id' => $checklist->area_id,
                'unidade_id' => $checklist->unidade_id,
                'setor_id' => $checklist->setor_id,
                'titulo' => Str::limit('Chamado do checklist #'.$checklist->id.' — '.$checklist->titulo, 150, ''),
                'descricao' => $descricao,
                'prioridade' => 'media',
                'status' => 'aberto',
            ]);

            $chamado->historicos()->create([
                'user_id' => $user->id,
                'tipo' => 'abertura',
                'descricao' => 'Chamado gerado a partir do checklist #'.$checklist->id.' por '.$user->name.'.',
            ]);

            $checklist->chamados()->attach($chamado->id);

            return $chamado;
        });
    }

    /**
     * Cria uma cópia de um checklist sem anexos, sem chamados vinculados e com itens pendentes.
     */
    public function copiar(Checklist $checklist, User $user): Checklist
    {
        return DB::transaction(function () use ($checklist, $user) {
            $checklist->loadMissing('itens');

            $copia = Checklist::create([
                'user_id' => $user->id,
                'area_id' => $checklist->area_id,
                'tipo_checklist_id' => $checklist->tipo_checklist_id,
                'unidade_id' => $checklist->unidade_id,
                'setor_id' => $checklist->setor_id,
                'titulo' => $checklist->titulo,
                'descricao' => $checklist->descricao,
                'status' => 'aberto',
                'data_fim' => $checklist->data_fim,
            ]);

            foreach ($checklist->itens->values() as $indice => $item) {
                $copia->itens()->create([
                    'descricao' => $item->descricao,
                    'concluido' => false,
                    'status' => 'pendente',
                    'observacao' => null,
                    'ordem' => $indice + 1,
                ]);
            }

            return $copia;
        });
    }
}
