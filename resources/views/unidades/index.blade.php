@extends('layouts.app')

@section('title', 'Unidades | Tichama')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Unidades</h1>
            <p class="mt-1 text-sm text-slate-500">Cadastre as unidades e vincule seus setores de atendimento.</p>
        </div>

        <a
            href="{{ route('unidades.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Nova unidade
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($unidades->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhuma unidade cadastrada</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre a primeira unidade para poder criar setores e chamados.</p>
                <a
                    href="{{ route('unidades.create') }}"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar unidade
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Unidade</th>
                            <th scope="col" class="px-5 py-3.5">Setores</th>
                            <th scope="col" class="px-5 py-3.5">Chamados</th>
                            <th scope="col" class="px-5 py-3.5">Criada em</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($unidades as $unidade)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ $unidade->nome }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if (auth()->user()->podeAcessarItem('setores'))
                                        <a href="{{ route('setores.index', ['unidade' => $unidade->id]) }}" class="inline-flex items-center rounded-full bg-brand-light px-2.5 py-1 text-xs font-semibold text-brand transition hover:bg-brand/15">
                                            {{ $unidade->setores_count }} {{ $unidade->setores_count === 1 ? 'setor' : 'setores' }}
                                        </a>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $unidade->chamados_count }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $unidade->created_at->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('unidades.edit', $unidade) }}"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </a>

                                        <form method="POST" action="{{ route('unidades.destroy', $unidade) }}" onsubmit="return confirm('Excluir a unidade {{ $unidade->nome }}?');">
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

            @if ($unidades->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $unidades->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
