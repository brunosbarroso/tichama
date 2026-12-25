<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $modulos = $user?->modulosPermitidos() ?? [];
        $moduloAtivo = $request->session()->get('modulo_ativo');

        if ($moduloAtivo === null || ! array_key_exists($moduloAtivo, $modulos)) {
            $moduloAtivo = array_key_first($modulos);
        }

        $modulosDisponiveis = [];

        foreach ($modulos as $chave => $modulo) {
            $modulosDisponiveis[] = [
                'key' => $chave,
                'label' => $modulo['label'] ?? $chave,
                'descricao' => $modulo['descricao'] ?? '',
                'icone' => $modulo['icone'] ?? $chave,
                'home' => $modulo['home'] ?? 'dashboard',
            ];
        }

        return [
            ...parent::share($request),
            'appName' => config('app.name', 'Tichama'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'unidade_id' => $user->unidade_id,
                    'setor_id' => $user->setor_id,
                    'area_id' => $user->area_id,
                    'roles' => $user->getRoleNames()->values()->all(),
                    'acessos' => array_keys($user->acessosPermitidos()),
                    'areas_supervisionadas' => $user->isSupervisor()
                        ? $user->areasSupervisionadas()->orderBy('nome')->get(['areas.id', 'areas.nome'])->all()
                        : [],
                    'can_access_admin' => $user->hasAnyRole(['super_admin', 'admin', 'panel_user']),
                ] : null,
            ],
            'modulos' => [
                'disponiveis' => $modulosDisponiveis,
                'ativo' => $moduloAtivo,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'currentRoute' => $request->route()?->getName(),
        ];
    }
}
