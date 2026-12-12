<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ModuloController extends Controller
{
    /**
     * Exibe a tela de escolha de módulo.
     */
    public function selecionar(Request $request): View
    {
        $modulos = $request->user()->modulosPermitidos();

        return view('modulos.selecionar', compact('modulos'));
    }

    /**
     * Ativa o módulo escolhido e redireciona para a página inicial dele.
     */
    public function ativar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'modulo' => ['required', 'string'],
        ]);

        $modulo = $dados['modulo'];
        $user = $request->user();

        abort_unless($user !== null && $user->podeAcessarModulo($modulo), 403);

        $request->session()->put('modulo_ativo', $modulo);

        return redirect()
            ->route(config("modules.{$modulo}.home"))
            ->with('success', 'Módulo '.config("modules.{$modulo}.label").' aberto.');
    }
}
