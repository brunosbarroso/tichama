@extends('layouts.app')

@section('title', 'Checklists | Tichama')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Checklists</h1>
            <p class="mt-1 text-sm text-slate-500">Acompanhe listas de verificação de inspeções, rotinas e serviços.</p>
        </div>

        <a
            href="{{ route('checklists.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Novo checklist
        </a>
    </div>

    <form method="GET" action="{{ route('checklists.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-40 flex-1">
                <label for="filtro-q" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Buscar</label>
                <input
                    id="filtro-q"
                    name="q"
                    type="search"
                    value="{{ request('q') }}"
                    placeholder="Título ou descrição"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
            </div>

            <div class="min-w-36">
                <label for="filtro-unidade" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Unidade</label>
                <select
                    id="filtro-unidade"
                    name="unidade"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
                    <option value="">Todas</option>
                    @foreach ($unidades as $unidade)
                        <option value="{{ $unidade->id }}" @selected((int) request('unidade') === $unidade->id)>{{ $unidade->nome }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-36">
                <label for="filtro-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                <select
                    id="filtro-status"
                    name="status"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
                    <option value="">Todos</option>
                    @foreach (\App\Modules\Checklist\Models\Checklist::STATUSES as $valor => $rotulo)
                        <option value="{{ $valor }}" @selected(request('status') === $valor)>{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand/20 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/20"
                >
                    Filtrar
                </button>
                @if (request()->hasAny(['q', 'unidade', 'status']))
                    <a href="{{ route('checklists.index') }}" class="text-sm font-medium text-slate-500 hover:text-brand">Limpar</a>
                @endif
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($checklists->isEmpty())
            <div class="px-6 py-12 text-center">
                <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2.25-12H6.75A2.25 2.25 0 0 0 4.5 6.25v11.5A2.25 2.25 0 0 0 6.75 20h10.5a2.25 2.25 0 0 0 2.25-2.25V6.25A2.25 2.25 0 0 0 17.25 4Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-base font-semibold text-slate-900">Nenhum checklist encontrado</h2>
                <p class="mt-1 text-sm text-slate-500">Crie o primeiro checklist ou ajuste os filtros da busca.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Checklist</th>
                            <th scope="col" class="px-5 py-3.5">Local</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5">Progresso</th>
                            <th scope="col" class="px-5 py-3.5">Chamados</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($checklists as $checklist)
                            @php
                                $totalItens = (int) $checklist->itens_count;
                                $concluidos = (int) $checklist->itens_concluidos_count;
                                $progresso = $totalItens > 0 ? (int) round(($concluidos / $totalItens) * 100) : 0;

                                $statusClasses = match ($checklist->status) {
                                    'em_andamento' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                    'concluido' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                    'cancelado' => 'bg-slate-100 text-slate-500 ring-slate-200',
                                    default => 'bg-brand-light text-brand ring-blue-200',
                                };
                            @endphp

                            <tr class="align-top transition hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <a href="{{ route('checklists.show', $checklist) }}" class="font-semibold text-slate-900 hover:text-brand">
                                        #{{ $checklist->id }} · {{ $checklist->titulo }}
                                    </a>
                                    <p class="mt-1 line-clamp-2 max-w-md text-xs leading-5 text-slate-500">{{ $checklist->descricao ?: 'Sem descrição.' }}</p>
                                    <p class="mt-1 text-xs text-slate-400">Criado por {{ $checklist->user?->name ?? 'usuário removido' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-700">{{ $checklist->unidade->nome }}</p>
                                    <p class="text-xs text-slate-400">{{ $checklist->setor->nome }} · {{ $checklist->area->nome }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                                        {{ $checklist->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 w-24 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full bg-brand" style="width: {{ $progresso }}%"></div>
                                        </div>
                                        <span class="text-xs font-medium text-slate-500">{{ $concluidos }}/{{ $totalItens }}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-400">{{ $progresso }}% concluído</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        {{ $checklist->chamados_count }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('checklists.show', $checklist) }}"
                                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Ver
                                        </a>
                                        <a
                                            href="{{ route('checklists.edit', $checklist) }}"
                                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4">
                {{ $checklists->links() }}
            </div>
        @endif
    </div>
@endsection
