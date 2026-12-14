<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class LoginController extends Controller
{
    /**
     * Exibe a página inicial de login.
     */
    public function create(Request $request): InertiaResponse|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($this->destinoInicial($request->user()));
        }

        return Inertia::render('Auth/Login');
    }

    /**
     * Autentica o usuário pelo nome de usuário e senha.
     */
    public function store(Request $request): RedirectResponse|SymfonyResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'username' => trans('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        $redirect = redirect()->intended($this->destinoInicial($request->user()));
        $targetUrl = $redirect->getTargetUrl();

        if ($request->header('X-Inertia') && ! $this->urlMigradaParaInertia($targetUrl)) {
            return Inertia::location($targetUrl);
        }

        return $redirect;
    }

    /**
     * Define a primeira tela exibida após o login.
     */
    private function destinoInicial(User $user): string
    {
        $modulos = $user->modulosPermitidos();

        if ($modulos === []) {
            return route('dashboard');
        }

        if (count($modulos) === 1) {
            $chave = array_key_first($modulos);

            if (($rota = $user->rotaInicialModulo($chave)) !== null) {
                return route($rota);
            }
        }

        return route('modulos.selecionar');
    }

    /**
     * Indica se a URL de destino já usa Inertia durante a migração incremental.
     */
    private function urlMigradaParaInertia(string $url): bool
    {
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        foreach (['/dashboard', '/modulos', '/unidades', '/setores', '/areas', '/login', '/chamados', '/ativos', '/tipos-ativos', '/materiais', '/definicoes'] as $prefixo) {
            if ($path === $prefixo || str_starts_with($path, $prefixo.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Encerra a sessão autenticada.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
