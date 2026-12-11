<!DOCTYPE html>
<html lang="pt-BR" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Tichama')</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/tichama-logo.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-brand-soft font-sans text-slate-900 antialiased">
    @php
        $navLink = 'shrink-0 rounded-lg px-3 py-2 text-sm transition';
        $navActive = 'bg-brand-light font-semibold text-brand';
        $navIdle = 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900';
    @endphp

    <div class="min-h-screen">
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-5 py-3 sm:px-8">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center" aria-label="Tichama — painel">
                    <img src="{{ asset('images/tichama-logo.svg') }}" alt="Tichama" class="h-10 w-auto">
                </a>

                <nav class="order-3 flex w-full items-center gap-1 overflow-x-auto sm:order-2 sm:w-auto" aria-label="Navegação principal">
                    <a href="{{ route('dashboard') }}" class="{{ $navLink }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                        Painel
                    </a>
                    <a href="{{ route('chamados.index') }}" class="{{ $navLink }} {{ request()->routeIs('chamados.*') ? $navActive : $navIdle }}">
                        Chamados
                    </a>
                    <a href="{{ route('ativos.index') }}" class="{{ $navLink }} {{ request()->routeIs('ativos.*', 'tipos-ativos.*') ? $navActive : $navIdle }}">
                        Ativos
                    </a>
                    <a href="{{ route('materiais.index') }}" class="{{ $navLink }} {{ request()->routeIs('materiais.*') ? $navActive : $navIdle }}">
                        Materiais
                    </a>
                    <a href="{{ route('unidades.index') }}" class="{{ $navLink }} {{ request()->routeIs('unidades.*') ? $navActive : $navIdle }}">
                        Unidades
                    </a>
                    <a href="{{ route('setores.index') }}" class="{{ $navLink }} {{ request()->routeIs('setores.*') ? $navActive : $navIdle }}">
                        Setores
                    </a>
                    <a href="{{ route('definicoes.index') }}" class="{{ $navLink }} {{ request()->routeIs('definicoes.*') ? $navActive : $navIdle }}">
                        Definições
                    </a>
                </nav>

                <div class="order-2 ml-auto flex items-center gap-3 sm:order-3">
                    <img src="{{ asset('images/hfm-logo.jpg') }}" alt="HFM" class="hidden h-9 w-auto rounded-md ring-1 ring-slate-900/5 sm:block">

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-brand/10"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                            Sair
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-5 py-8 sm:px-8 sm:py-10">
            @if (session('success'))
                <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
