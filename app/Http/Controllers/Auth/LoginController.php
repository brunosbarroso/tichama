<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Exibe a página inicial de login.
     */
    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($this->destinoInicial($request->user()));
        }

        return view('auth.login');
    }

    /**
     * Autentica o usuário pelo nome de usuário e senha.
     */
    public function store(Request $request): RedirectResponse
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

        return redirect()->intended($this->destinoInicial($request->user()));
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
