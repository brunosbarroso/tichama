@extends('layouts.app')

@section('title', 'Definições de problema | Tichama')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Definições de problema</h1>
            <p class="mt-1 text-sm text-slate-500">Cadastre as definições disponíveis para cada área no atendimento dos chamados.</p>
        </div>

        <a
            href="{{ route('definicoes.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Nova definição
        </a>
    </div>

    <form method="GET" action="{{ route('definicoes.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
        <label for="filtro-area" class="text-sm font-medium text-slate-600">Filtrar por área</label>
        <select
            id="filtro-area"
            name="area"
            onchange="this.form.submit()"
            class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 shadow-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/10"
        >
            <option value="">Todas as áreas</option>
            @foreach ($areas as $area)
                <option value="{{ $area->id }}" @selected(request('area') == $area->id)>{{ $area->nome }}</option>
            @endforeach
        </select>
        <noscript>
            <button type="submit" class="rounded-lg bg-brand px-3 py-2 text-xs font-semibold text-white">Filtrar</button>
        </noscript>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($definicoes->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhuma definição cadastrada</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre definições para que os técnicos possam classificar os problemas.</p>
                <a
                    href="{{ route('definicoes.create') }}"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar definição
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Definição</th>
                            <th scope="col" class="px-5 py-3.5">Área</th>
                            <th scope="col" class="px-5 py-3.5">Atendimentos</th>
                            <th scope="col" class="px-5 py-3.5">Criada em</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($definicoes as $definicao)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ $definicao->nome }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-brand-light px-2.5 py-1 text-xs font-semibold text-brand">
                                        {{ $definicao->area->nome }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $definicao->atendimentos_count }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $definicao->created_at->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('definicoes.edit', $definicao) }}"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </a>

                                        <form method="POST" action="{{ route('definicoes.destroy', $definicao) }}" onsubmit="return confirm('Excluir a definição {{ $definicao->nome }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-50"
                                            >
                                                Excluir
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($definicoes->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $definicoes->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
