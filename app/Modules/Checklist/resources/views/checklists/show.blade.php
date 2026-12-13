@extends('layouts.app')

@section('title', 'Checklist #'.$checklist->id.' | Tichama')

@section('content')
    @php
        $statusClasses = match ($checklist->status) {
            'em_andamento' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'concluido' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'cancelado' => 'bg-slate-100 text-slate-500 ring-slate-200',
            default => 'bg-brand-light text-brand ring-blue-200',
        };

        $totalItens = $checklist->itens->count();
        $itensConcluidos = $checklist->itensConcluidos();
        $progresso = $checklist->progresso();
    @endphp

    <div class="mb-6">
        <a href="{{ route('checklists.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Voltar para checklists
        </a>
    </div>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                    {{ $checklist->statusLabel() }}
                </span>
                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                    {{ $checklist->area->nome }}
                </span>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                #{{ $checklist->id }} · {{ $checklist->titulo }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $checklist->unidade->nome }} · {{ $checklist->setor->nome }} · criado por {{ $checklist->user?->name ?? 'usuário removido' }} em {{ $checklist->created_at->format('d/m/Y H:i') }}
            </p>
        </div>

        <a
            href="{{ route('checklists.edit', $checklist) }}"
            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
            </svg>
            Editar
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($checklist->descricao)
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Descrição</h2>
                    </div>
                    <p class="whitespace-pre-line px-6 py-5 text-sm leading-7 text-slate-700">{{ $checklist->descricao }}</p>
                </section>
            @endif

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                    <div>
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Itens de verificação</h2>
                        <p class="mt-1 text-xs text-slate-400">{{ $itensConcluidos }} de {{ $totalItens }} {{ $totalItens === 1 ? 'item concluído' : 'itens concluídos' }}</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="h-2 w-28 overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-brand transition-all" style="width: {{ $progresso }}%"></div>
                        </div>
                        <span class="text-xs font-semibold text-slate-600">{{ $progresso }}%</span>
                    </div>
                </div>

                @if ($checklist->itens->isEmpty())
                    <p class="px-6 py-6 text-sm text-slate-500">Nenhum item cadastrado ainda. Adicione o primeiro item abaixo.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($checklist->itens as $item)
                            <li class="flex items-center gap-3 px-6 py-3.5">
                                <form method="POST" action="{{ route('checklists.itens.update', [$checklist, $item]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="concluido" value="{{ $item->concluido ? 0 : 1 }}">
                                    <button
                                        type="submit"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-full border transition focus:outline-none focus:ring-4 focus:ring-brand/10 {{ $item->concluido ? 'border-emerald-200 bg-emerald-50 text-emerald-600' : 'border-slate-200 bg-white text-slate-300 hover:border-brand/40 hover:text-brand' }}"
                                        title="{{ $item->concluido ? 'Reabrir item' : 'Concluir item' }}"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                    </button>
                                </form>

                                <p class="min-w-0 flex-1 text-sm {{ $item->concluido ? 'text-slate-400 line-through' : 'text-slate-700' }}">
                                    {{ $item->descricao }}
                                </p>

                                <form method="POST" action="{{ route('checklists.itens.destroy', [$checklist, $item]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-300 transition hover:bg-red-50 hover:text-red-600"
                                        title="Remover item"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <form method="POST" action="{{ route('checklists.itens.store', $checklist) }}" class="border-t border-slate-100 bg-slate-50/40 px-6 py-4">
                    @csrf
                    <div class="flex flex-wrap items-center gap-3">
                        <input
                            name="descricao"
                            type="text"
                            value="{{ old('descricao') }}"
                            required
                            maxlength="255"
                            placeholder="Novo item de verificação"
                            class="block min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:ring-4 focus:ring-brand/10 @error('descricao') border-red-300 @enderror"
                        >
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand/20 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/20"
                        >
                            Adicionar item
                        </button>
                    </div>
                    @error('descricao')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </form>
            </section>

            @if (auth()->user()->podeAcessarItem('chamados'))
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <div>
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Chamados vinculados</h2>
                        <p class="mt-1 text-xs text-slate-400">Um checklist pode estar ligado a um ou mais chamados.</p>
                    </div>
                </div>

                @if ($checklist->chamados->isEmpty())
                    <p class="px-6 py-5 text-sm text-slate-500">Nenhum chamado vinculado a este checklist.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($checklist->chamados as $chamado)
                            <li class="flex flex-wrap items-center gap-3 px-6 py-3.5">
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('chamados.show', $chamado) }}" class="font-semibold text-slate-900 hover:text-brand">
                                        #{{ $chamado->id }} · {{ $chamado->titulo }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-400">
                                        {{ $chamado->statusLabel() }} · {{ $chamado->prioridadeLabel() }} · {{ $chamado->unidade->nome }}
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('checklists.chamados.desvincular', [$checklist, $chamado]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                                    >
                                        Desvincular
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="border-t border-slate-100 bg-slate-50/40 px-6 py-4">
                    @if ($chamadosDisponiveis->isEmpty())
                        <p class="text-sm text-slate-500">Não há outros chamados desta unidade disponíveis para vincular.</p>
                    @else
                        <form method="POST" action="{{ route('checklists.chamados.vincular', $checklist) }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <div class="min-w-0 flex-1">
                                <label for="chamado_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Vincular chamado</label>
                                <select
                                    id="chamado_id"
                                    name="chamado_id"
                                    required
                                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/10"
                                >
                                    <option value="">Selecione um chamado</option>
                                    @foreach ($chamadosDisponiveis as $chamado)
                                        <option value="{{ $chamado->id }}" @selected(old('chamado_id') == $chamado->id)>
                                            #{{ $chamado->id }} · {{ $chamado->titulo }} ({{ $chamado->setor->nome }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-field-error name="chamado_id" />
                            </div>
                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                            >
                                Vincular
                            </button>
                        </form>
                    @endif
                </div>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Informações</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Unidade</dt>
                        <dd class="font-semibold text-slate-900">{{ $checklist->unidade->nome }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Setor</dt>
                        <dd class="font-semibold text-slate-900">{{ $checklist->setor->nome }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Área</dt>
                        <dd class="font-semibold text-slate-900">{{ $checklist->area->nome }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Criado por</dt>
                        <dd class="font-medium text-slate-700">{{ $checklist->user?->name ?? 'Usuário removido' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Atualizado em</dt>
                        <dd class="font-medium text-slate-700">{{ $checklist->updated_at->format('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
            </section>

            <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Ações</h2>

                @if (auth()->user()->podeAcessarItem('chamados'))
                    <form method="POST" action="{{ route('checklists.gerar-chamado', $checklist) }}" onsubmit="return confirm('Gerar um chamado a partir deste checklist?');">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Gerar chamado
                        </button>
                    </form>
                @endif

                <a
                    href="{{ route('checklists.edit', $checklist) }}"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                >
                    Editar checklist
                </a>

                <form method="POST" action="{{ route('checklists.destroy', $checklist) }}" onsubmit="return confirm('Remover este checklist? Esta ação não pode ser desfeita.');">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50"
                    >
                        Remover checklist
                    </button>
                </form>
            </section>
        </aside>
    </div>
@endsection
