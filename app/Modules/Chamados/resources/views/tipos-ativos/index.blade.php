@extends('layouts.app')

@section('title', 'Tipos de ativo | Tichama')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('ativos.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Voltar para ativos
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tipos de ativo</h1>
            <p class="mt-1 text-sm text-slate-500">Classifique os ativos por tipo dentro de cada área (computador, impressora, mobiliário etc.).</p>
        </div>

        <a
            href="{{ route('tipos-ativos.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Novo tipo
        </a>
    </div>

    <form method="GET" action="{{ route('tipos-ativos.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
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
        @if ($tipos->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhum tipo cadastrado</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre o primeiro tipo para poder classificar os ativos.</p>
                <a
                    href="{{ route('tipos-ativos.create') }}"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar tipo
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Tipo</th>
                            <th scope="col" class="px-5 py-3.5">Área</th>
                            <th scope="col" class="px-5 py-3.5">Ativos vinculados</th>
                            <th scope="col" class="px-5 py-3.5">Criado em</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tipos as $tipo)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ $tipo->nome }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-brand-light px-2.5 py-1 text-xs font-semibold text-brand">
                                        {{ $tipo->area->nome }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $tipo->ativos_count }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $tipo->created_at->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('tipos-ativos.edit', $tipo) }}"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </a>

                                        <form method="POST" action="{{ route('tipos-ativos.destroy', $tipo) }}" onsubmit="return confirm('Excluir o tipo {{ $tipo->nome }}?');">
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

            @if ($tipos->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $tipos->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
