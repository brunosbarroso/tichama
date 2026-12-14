<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ModuloController extends Controller
{
    /**
     * Exibe a tela de escolha de módulo.
     */
    public function selecionar(Request $request): InertiaResponse
    {
        $modulos = [];

        foreach ($request->user()->modulosPermitidos() as $chave => $modulo) {
            $modulos[] = [
                'key' => $chave,
                'label' => $modulo['label'] ?? $chave,
                'descricao' => $modulo['descricao'] ?? '',
                'icone' => $modulo['icone'] ?? $chave,
                'home' => $modulo['home'] ?? 'dashboard',
            ];
        }

        return Inertia::render('Modulos/Selecionar', [
            'modulos' => $modulos,
        ]);
    }

    /**
     * Ativa o módulo escolhido e redireciona para a página inicial dele.
     */
    public function ativar(Request $request): RedirectResponse|SymfonyResponse
    {
        $dados = $request->validate([
            'modulo' => ['required', 'string'],
        ]);

        $modulo = $dados['modulo'];
        $user = $request->user();

        abort_unless($user !== null && $user->podeAcessarModulo($modulo), 403);

        $request->session()->put('modulo_ativo', $modulo);

        $rota = $user->rotaInicialModulo($modulo);

        abort_if($rota === null, 403);

        $mensagem = 'Módulo '.config("modules.{$modulo}.label").' aberto.';

        // Durante a migração incremental, módulos ainda em Blade recebem navegação HTTP completa.
        if ($request->header('X-Inertia') && str_starts_with($rota, 'checklists.')) {
            $request->session()->flash('success', $mensagem);

            return Inertia::location(route($rota));
        }

        return redirect()
            ->route($rota)
            ->with('success', $mensagem);
    }
}
