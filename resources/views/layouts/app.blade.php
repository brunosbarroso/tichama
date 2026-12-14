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
        $dropdownLink = 'flex items-center px-4 py-2 text-sm transition';
        $dropdownActive = 'bg-brand-light font-semibold text-brand';
        $dropdownIdle = 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900';
        $cadastrosAtivo = request()->routeIs('definicoes.*', 'unidades.*', 'setores.*', 'areas.*');
        $modulos = $modulosDisponiveis ?? config('modules', []);
        $moduloSelecionado = $moduloAtivo ?? array_key_first($modulos);
        $acessos = auth()->check() ? auth()->user()->acessosPermitidos() : [];
        $pode = fn (string $item): bool => array_key_exists($item, $acessos);
        $temChamados = $pode('chamados') || $pode('atendimentos');
        $temCadastros = $pode('definicoes') || $pode('unidades') || $pode('setores') || $pode('areas');
    @endphp

    <div class="min-h-screen">
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-5 py-3 sm:px-8">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center" aria-label="Tichama — painel">
                    <img src="{{ asset('images/tichama-logo.svg') }}" alt="Tichama" class="h-10 w-auto">
                </a>

                <nav class="order-3 flex w-full flex-wrap items-center gap-1 sm:order-2 sm:w-auto" aria-label="Navegação principal">
                    <a href="{{ route('dashboard') }}" class="{{ $navLink }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                        Painel
                    </a>

                    @if ($temChamados)
                        <a href="{{ route('chamados.index') }}" class="{{ $navLink }} {{ request()->routeIs('chamados.*', 'atendimentos.*') ? $navActive : $navIdle }}">
                            Chamados
                        </a>
                    @endif

                    @if ($pode('ativos'))
                        <a href="{{ route('ativos.index') }}" class="{{ $navLink }} {{ request()->routeIs('ativos.*', 'tipos-ativos.*') ? $navActive : $navIdle }}">
                            Ativos
                        </a>
                    @endif

                    @if ($pode('materiais'))
                        <a href="{{ route('materiais.index') }}" class="{{ $navLink }} {{ request()->routeIs('materiais.*') ? $navActive : $navIdle }}">
                            Materiais
                        </a>
                    @endif

                    @if ($pode('checklists'))
                        <a href="{{ route('checklists.index') }}" class="{{ $navLink }} {{ request()->routeIs('checklists.*') ? $navActive : $navIdle }}">
                            Checklists
                        </a>
                    @endif

                    @if ($temCadastros)
                        <details class="group relative shrink-0" data-dropdown>
                            <summary class="{{ $navLink }} {{ $cadastrosAtivo ? $navActive : $navIdle }} flex cursor-pointer list-none items-center gap-1.5 [&::-webkit-details-marker]:hidden">
                                Cadastros
                                <svg class="h-3.5 w-3.5 transition-transform duration-150 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </summary>

                            <div class="absolute right-0 top-full z-40 mt-1 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1.5 shadow-xl shadow-slate-900/10 sm:left-0 sm:right-auto">
                                @if ($pode('definicoes'))
                                    <a href="{{ route('definicoes.index') }}" class="{{ $dropdownLink }} {{ request()->routeIs('definicoes.*') ? $dropdownActive : $dropdownIdle }}">
                                        Definições
                                    </a>
                                @endif
                                @if ($pode('areas'))
                                    <a href="{{ route('areas.index') }}" class="{{ $dropdownLink }} {{ request()->routeIs('areas.*') ? $dropdownActive : $dropdownIdle }}">
                                        Áreas
                                    </a>
                                @endif
                                @if ($pode('unidades'))
                                    <a href="{{ route('unidades.index') }}" class="{{ $dropdownLink }} {{ request()->routeIs('unidades.*') ? $dropdownActive : $dropdownIdle }}">
                                        Unidades
                                    </a>
                                @endif
                                @if ($pode('setores'))
                                    <a href="{{ route('setores.index') }}" class="{{ $dropdownLink }} {{ request()->routeIs('setores.*') ? $dropdownActive : $dropdownIdle }}">
                                        Setores
                                    </a>
                                @endif
                            </div>
                        </details>
                    @endif
                </nav>

                <div class="order-2 ml-auto flex items-center gap-3 sm:order-3">
                    @if (count($modulos) > 1)
                        <form method="POST" action="{{ route('modulos.ativar') }}">
                            @csrf
                            <label for="modulo-selecionado" class="sr-only">Módulo</label>
                            <select
                                id="modulo-selecionado"
                                name="modulo"
                                onchange="this.form.submit()"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-600 shadow-sm outline-none transition hover:border-slate-300 focus:border-brand focus:ring-4 focus:ring-brand/10"
                            >
                                @foreach ($modulos as $chave => $modulo)
                                    <option value="{{ $chave }}" @selected($moduloSelecionado === $chave)>{{ $modulo['label'] }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif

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

    <script>
        document.addEventListener('click', (event) => {
            document.querySelectorAll('details[data-dropdown][open]').forEach((dropdown) => {
                if (!dropdown.contains(event.target)) {
                    dropdown.removeAttribute('open');
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }

            document.querySelectorAll('details[data-dropdown][open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
