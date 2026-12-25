<?php

namespace App\Modules\Chamados\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Chamados\Http\Requests\ChamadoHistoricoRequest;
use App\Modules\Chamados\Models\Chamado;
use Illuminate\Http\RedirectResponse;

class ChamadoHistoricoController extends Controller
{
    /**
     * Registra uma interação no histórico do chamado em atendimento.
     */
    public function store(ChamadoHistoricoRequest $request, Chamado $chamado): RedirectResponse
    {
        $chamado->historicos()->create([
            'user_id' => $request->user()->id,
            'tipo' => $request->user()->tipoHistoricoParaInteracao(),
            'descricao' => $request->validated('descricao'),
        ]);

        return redirect()
            ->route('chamados.show', $chamado)
            ->with('success', 'Interação registrada no histórico do chamado.');
    }
}
