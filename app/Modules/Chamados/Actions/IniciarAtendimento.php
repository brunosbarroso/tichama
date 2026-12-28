<?php

namespace App\Modules\Chamados\Actions;

use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IniciarAtendimento
{
    public function executar(Chamado $chamado, User $user, User $tecnico): void
    {
        DB::transaction(function () use ($chamado, $tecnico, $user): void {
            $chamado = Chamado::lockForUpdate()->findOrFail($chamado->id);
            if (! $user->podeIniciarAtendimentoEm($chamado)) {
                throw ValidationException::withMessages([
                    'tecnico_id' => 'Este chamado não está mais disponível. Atualize a página.',
                ]);
            }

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
    }
}
