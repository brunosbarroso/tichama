@extends('layouts.app')

@section('title', 'Atender chamado #'.$chamado->id.' | Tichama')

@section('content')
    <div class="mb-6">
        <a href="{{ route('chamados.show', $chamado) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Voltar para o chamado
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Registrar atendimento</h1>
        <p class="mt-1 text-sm text-slate-500">Chamado #{{ $chamado->id }} · {{ $chamado->titulo }}</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <aside class="space-y-4 lg:order-2">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Resumo do chamado</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Área</dt>
                        <dd class="font-semibold text-slate-900">{{ $chamado->area->nome }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Unidade</dt>
                        <dd class="font-semibold text-slate-900">{{ $chamado->unidade->nome }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Setor</dt>
                        <dd class="font-semibold text-slate-900">{{ $chamado->setor->nome }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Prioridade</dt>
                        <dd class="font-semibold text-slate-900">{{ $chamado->prioridadeLabel() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-slate-500">Solicitante</dt>
                        <dd class="font-semibold text-slate-900">{{ $chamado->user?->name ?? 'Usuário removido' }}</dd>
                    </div>
                    @if ($chamado->ativo)
                        <div class="px-5 py-3.5">
                            <dt class="text-slate-500">Ativo</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ $chamado->ativo->descricao }}</dd>
                            <dd class="text-xs text-slate-400">{{ $chamado->ativo->tipoAtivo->nome }}</dd>
                        </div>
                    @endif
                </dl>
                <div class="border-t border-slate-100 px-5 py-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Descrição do solicitante</h3>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $chamado->descricao }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-brand/20 bg-brand-light/60 p-4 text-sm text-slate-700">
                <p class="font-semibold text-brand">Técnico responsável</p>
                <p class="mt-1">{{ auth()->user()->name }}</p>
                <p class="text-xs text-slate-500">{{ auth()->user()->area?->nome }} · {{ '@'.auth()->user()->username }}</p>
            </section>
        </aside>

        <form method="POST" action="{{ route('atendimentos.store', $chamado) }}" class="space-y-6 lg:order-1 lg:col-span-2">
            @csrf

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Informações do atendimento</h2>
                </div>

                <div class="space-y-5 p-6">
                    <div>
                        <label for="definicao_problema_id" class="mb-2 block text-sm font-semibold text-slate-700">Definição do problema <span class="text-red-500">*</span></label>
                        <select
                            id="definicao_problema_id"
                            name="definicao_problema_id"
                            required
                            class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('definicao_problema_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                        >
                            <option value="">Selecione a definição</option>
                            @foreach ($definicoes as $definicao)
                                <option value="{{ $definicao->id }}" @selected(old('definicao_problema_id') == $definicao->id)>{{ $definicao->nome }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="definicao_problema_id" />
                        <p class="mt-1.5 text-xs text-slate-400">
                            Definições cadastradas para a área {{ $chamado->area->nome }}.
                            @if ($definicoes->isEmpty() && auth()->user()->podeAcessarItem('definicoes'))
                                <a href="{{ route('definicoes.create') }}" class="font-medium text-brand hover:underline">Cadastre uma definição</a>.
                            @endif
                        </p>
                    </div>

                    <div>
                        <label for="descricao_situacao" class="mb-2 block text-sm font-semibold text-slate-700">Descrição da situação <span class="text-red-500">*</span></label>
                        <textarea
                            id="descricao_situacao"
                            name="descricao_situacao"
                            rows="4"
                            required
                            maxlength="5000"
                            placeholder="Descreva a situação encontrada no local antes do atendimento."
                            class="block w-full resize-y rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('descricao_situacao') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                        >{{ old('descricao_situacao') }}</textarea>
                        <x-field-error name="descricao_situacao" />
                    </div>

                    <div>
                        <label for="descricao_problema" class="mb-2 block text-sm font-semibold text-slate-700">Descrição do problema <span class="text-red-500">*</span></label>
                        <textarea
                            id="descricao_problema"
                            name="descricao_problema"
                            rows="4"
                            required
                            maxlength="5000"
                            placeholder="Descreva o problema identificado e o que foi feito para resolvê-lo."
                            class="block w-full resize-y rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('descricao_problema') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                        >{{ old('descricao_problema') }}</textarea>
                        <x-field-error name="descricao_problema" />
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Materiais utilizados</h2>
                </div>

                <div class="p-6">
                    <p class="mb-4 text-xs text-slate-400">Informe a quantidade utilizada de cada material. Deixe em branco ou zero quando não utilizado.</p>

                    @if ($tipoAtivoId !== null)
                        <p class="mb-4 rounded-xl border border-brand/20 bg-brand-light/60 px-4 py-3 text-xs text-slate-600">
                            Os materiais recomendados para <strong class="text-brand">{{ $chamado->ativo->tipoAtivo->nome }}</strong> aparecem primeiro.
                        </p>
                    @endif

                    @if ($materiais->isEmpty())
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-5 text-sm text-slate-500">
                            Nenhum material cadastrado.
                            @if (auth()->user()->podeAcessarItem('materiais'))
                                <a href="{{ route('materiais.create') }}" class="font-semibold text-brand hover:underline">Cadastre um material</a>.
                            @endif
                        </div>
                    @else
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($materiais as $material)
                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                                    <label for="material-{{ $material->id }}" class="flex items-start justify-between gap-3">
                                        <span>
                                            <span class="block text-sm font-semibold text-slate-800">{{ $material->nome }}</span>
                                            <span class="block text-xs text-slate-400">Unidade: {{ $material->unidade_medida }}</span>
                                            @if ($tipoAtivoId !== null && $material->tiposAtivos->contains('id', $tipoAtivoId))
                                                <span class="mt-1.5 inline-flex items-center rounded-full bg-brand-light px-2 py-0.5 text-[11px] font-semibold text-brand">Recomendado</span>
                                            @endif
                                        </span>
                                        <input
                                            id="material-{{ $material->id }}"
                                            name="materiais[{{ $material->id }}]"
                                            type="number"
                                            min="0"
                                            max="999999"
                                            step="0.01"
                                            value="{{ old('materiais.'.$material->id) }}"
                                            placeholder="0"
                                            class="w-24 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-right text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/10 @error('materiais.'.$material->id) border-red-300 @enderror"
                                        >
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <x-field-error name="materiais" />
                    @endif
                </div>
            </section>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <a
                    href="{{ route('chamados.show', $chamado) }}"
                    class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                >
                    Cancelar
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 active:scale-[0.99]"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                    Registrar atendimento
                </button>
            </div>
        </form>
    </div>
@endsection
