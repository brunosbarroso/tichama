<?php

namespace App\Http\Controllers;

use App\Modules\Chamados\Models\Chamado;
use App\Modules\Checklist\Models\Checklist;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class DashboardController extends Controller
{
    /**
     * Exibe o painel com indicadores de chamados e checklists.
     */
    public function __invoke(Request $request): InertiaResponse
    {
        $user = $request->user();

        $chamados = null;

        if ($user->podeAcessarItem('chamados') || $user->podeAcessarItem('atendimentos')) {
            $consulta = Chamado::query()->visiveisPara($user);
            $porStatus = (clone $consulta)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $chamados = [
                'total' => (int) $porStatus->sum(),
                'abertos' => (int) ($porStatus['aberto'] ?? 0),
                'em_andamento' => (int) ($porStatus['em_andamento'] ?? 0),
                'concluidos' => (int) ($porStatus['concluido'] ?? 0),
                'cancelados' => (int) ($porStatus['cancelado'] ?? 0),
                'recentes' => (clone $consulta)
                    ->with(['area:id,nome', 'unidade:id,nome', 'user:id,name'])
                    ->latest()
                    ->limit(5)
                    ->get(),
            ];
        }

        $checklists = null;

        if ($user->podeAcessarItem('checklists')) {
            $consulta = Checklist::query()->visiveisPara($user);
            $porStatus = (clone $consulta)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $checklists = [
                'total' => (int) $porStatus->sum(),
                'abertos' => (int) ($porStatus['aberto'] ?? 0),
                'em_andamento' => (int) ($porStatus['em_andamento'] ?? 0),
                'concluidos' => (int) ($porStatus['concluido'] ?? 0),
                'cancelados' => (int) ($porStatus['cancelado'] ?? 0),
                'atrasados' => (clone $consulta)
                    ->whereNotNull('data_fim')
                    ->whereDate('data_fim', '<', today())
                    ->whereNotIn('status', ['concluido', 'cancelado'])
                    ->count(),
                'recentes' => (clone $consulta)
                    ->with(['area:id,nome', 'unidade:id,nome', 'tipoChecklist:id,nome'])
                    ->latest()
                    ->limit(5)
                    ->get(),
            ];
        }

        return Inertia::render('Dashboard', [
            'indicadores' => [
                'chamados' => $chamados,
                'checklists' => $checklists,
            ],
        ]);
    }
}
