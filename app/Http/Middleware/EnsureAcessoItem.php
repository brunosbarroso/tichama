<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAcessoItem
{
    /**
     * Garante que o usuário autenticado possui ao menos um dos itens informados.
     *
     * Uso: "acesso:chamados" ou "acesso:chamados,atendimentos" (qualquer um).
     */
    public function handle(Request $request, Closure $next, string ...$itens): Response
    {
        $user = $request->user();

        $permitido = $user !== null && collect($itens)
            ->contains(fn (string $item): bool => $user->podeAcessarItem($item));

        abort_unless($permitido, 403);

        return $next($request);
    }
}
