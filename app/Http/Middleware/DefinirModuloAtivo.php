<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class DefinirModuloAtivo
{
    /**
     * Compartilha os módulos disponíveis e define o módulo ativo da sessão.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $modulos = $user?->modulosPermitidos() ?? [];
        $moduloAtivo = $request->session()->get('modulo_ativo');

        if ($moduloAtivo !== null && ! array_key_exists($moduloAtivo, $modulos)) {
            $request->session()->forget('modulo_ativo');
            $moduloAtivo = null;
        }

        $moduloDaRota = $this->moduloDaRota($request);

        if ($moduloDaRota !== null && array_key_exists($moduloDaRota, $modulos)) {
            $moduloAtivo = $moduloDaRota;
            $request->session()->put('modulo_ativo', $moduloAtivo);
        }

        View::share('modulosDisponiveis', $modulos);
        View::share('moduloAtivo', $moduloAtivo);

        return $next($request);
    }

    /**
     * Descobre o módulo ao qual a rota atual pertence.
     */
    private function moduloDaRota(Request $request): ?string
    {
        $nome = $request->route()?->getName();

        if (! is_string($nome) || ! str_contains($nome, '.')) {
            return null;
        }

        $prefixo = explode('.', $nome)[0];

        foreach (config('modules', []) as $chave => $modulo) {
            if (in_array($prefixo, $modulo['rotas'] ?? [], true)) {
                return $chave;
            }
        }

        return null;
    }
}
