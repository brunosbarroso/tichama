<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuloAccess
{
    /**
     * Garante que o usuário autenticado possui acesso ao módulo informado.
     */
    public function handle(Request $request, Closure $next, string $modulo): Response
    {
        $user = $request->user();

        abort_unless($user !== null && $user->podeAcessarModulo($modulo), 403);

        $request->session()->put('modulo_ativo', $modulo);

        return $next($request);
    }
}
