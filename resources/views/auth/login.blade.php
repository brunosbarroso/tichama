@extends('layouts.base')

@section('title', 'Entrar | Tichama')
@section('body-class', 'relative overflow-x-hidden')

@section('content')
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute -left-32 -top-40 h-[30rem] w-[30rem] rounded-full bg-brand/10 blur-3xl"></div>
        <div class="absolute -right-40 top-1/3 h-[34rem] w-[34rem] rounded-full bg-sky-300/25 blur-3xl"></div>
        <div class="absolute -bottom-32 left-1/2 h-72 w-[60rem] -translate-x-1/2 rounded-full bg-brand/5 blur-3xl"></div>
    </div>

    <div class="mx-auto flex min-h-screen w-full max-w-7xl flex-col px-5 py-6 sm:px-8 lg:px-10">
        <header class="flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex items-center" aria-label="Tichama — início">
                <img src="{{ asset('images/tichama-logo.svg') }}" alt="Tichama" class="h-10 w-auto sm:h-12">
            </a>

            <div class="rounded-xl bg-white/75 p-2 shadow-sm ring-1 ring-slate-900/5 backdrop-blur">
                <img src="{{ asset('images/hfm-logo.jpg') }}" alt="HFM" class="h-8 w-auto rounded-md sm:h-10">
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center py-10 sm:py-14">
            <div class="w-full max-w-md">
                <div class="relative overflow-hidden rounded-[2rem] border border-white/70 bg-white/90 p-7 shadow-2xl shadow-brand/10 ring-1 ring-slate-900/5 backdrop-blur sm:p-10">
                    <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-brand via-blue-500 to-sky-400"></div>

                    <div class="mb-8">
                        <span class="inline-flex items-center gap-2 rounded-full bg-brand-light px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-brand">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                            Acesso restrito
                        </span>

                        <h1 class="mt-5 text-3xl font-bold tracking-tight text-slate-900">Bem-vindo de volta</h1>
                        <p class="mt-2 text-sm leading-6 text-slate-500">
                            Entre com seu nome de usuário e senha para acessar o sistema.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('login') }}" class="space-y-5">
                        @csrf

                        <div>
                            <label for="username" class="mb-2 block text-sm font-semibold text-slate-700">
                                Nome de usuário
                            </label>

                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0" />
                                    </svg>
                                </span>

                                <input
                                    id="username"
                                    name="username"
                                    type="text"
                                    value="{{ old('username') }}"
                                    placeholder="seu.usuario"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 py-3 pl-11 pr-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('username') border-red-300 bg-red-50/40 focus:border-red-400 focus:ring-red-100 @enderror"
                                >
                            </div>

                            @error('username')
                                <p class="mt-2 flex items-center gap-1.5 text-sm font-medium text-red-600">
                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">
                                Senha
                            </label>

                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                    </svg>
                                </span>

                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    placeholder="••••••••"
                                    required
                                    autocomplete="current-password"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 py-3 pl-11 pr-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('password') border-red-300 bg-red-50/40 focus:border-red-400 focus:ring-red-100 @enderror"
                                >
                            </div>

                            @error('password')
                                <p class="mt-2 flex items-center gap-1.5 text-sm font-medium text-red-600">
                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                @checked(old('remember'))
                                class="h-4 w-4 rounded border-slate-300 text-brand shadow-sm focus:ring-4 focus:ring-brand/20"
                            >
                            Manter conectado
                        </label>

                        <button
                            type="submit"
                            class="group inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-5 py-3.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 active:scale-[0.99]"
                        >
                            Entrar
                            <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </button>
                    </form>
                </div>

                <p class="mt-7 text-center text-xs text-slate-400">
                    © {{ date('Y') }} Tichama. Todos os direitos reservados.
                </p>
            </div>
        </main>
    </div>
@endsection
