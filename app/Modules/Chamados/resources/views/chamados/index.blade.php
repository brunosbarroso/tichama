@extends('layouts.app')

@section('title', 'Chamados | Tichama')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Chamados</h1>
            <p class="mt-1 text-sm text-slate-500">Acompanhe as solicitações abertas para TI, Ar Condicionado e Manutenção.</p>
        </div>

        @if (auth()->user()->podeAcessarItem('chamados'))
            <a
                href="{{ route('chamados.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Novo chamado
            </a>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($chamados->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhum chamado aberto</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Comece registrando uma nova solicitação de atendimento.</p>
                @if (auth()->user()->podeAcessarItem('chamados'))
                    <a
                        href="{{ route('chamados.create') }}"
                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                    >
                        Abrir chamado
                    </a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Chamado</th>
                            <th scope="col" class="px-5 py-3.5">Área</th>
                            <th scope="col" class="px-5 py-3.5">Unidade / Setor</th>
                            <th scope="col" class="px-5 py-3.5">Prioridade</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5">Aberto em</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($chamados as $chamado)
                            @php
                                $prioridadeClasses = match ($chamado->prioridade) {
                                    'alta' => 'bg-red-50 text-red-700 ring-red-200',
                                    'media' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                    default => 'bg-slate-100 text-slate-600 ring-slate-200',
                                };

                                $statusClasses = match ($chamado->status) {
                                    'em_andamento' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                    'concluido' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                    'cancelado' => 'bg-slate-100 text-slate-500 ring-slate-200',
                                    default => 'bg-brand-light text-brand ring-blue-200',
                                };
                            @endphp

                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <a href="{{ route('chamados.show', $chamado) }}" class="font-semibold text-slate-900 transition hover:text-brand">
                                        #{{ $chamado->id }} · {{ $chamado->titulo }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-400">Aberto por {{ $chamado->user?->name ?? 'usuário removido' }}</p>
                                    @if ($chamado->ativo)
                                        <p class="mt-0.5 text-xs text-slate-400">Ativo: {{ $chamado->ativo->descricao }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        {{ $chamado->area->nome }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-800">{{ $chamado->unidade->nome }}</p>
                                    <p class="text-xs text-slate-400">{{ $chamado->setor->nome }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $prioridadeClasses }}">
                                        {{ $chamado->prioridadeLabel() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                                        {{ $chamado->statusLabel() }}
                                    </span>
                                    @if ($chamado->atendimento?->tecnico)
                                        <p class="mt-1 text-xs text-slate-400">por {{ $chamado->atendimento->tecnico->name }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                    {{ $chamado->created_at->format('d/m/Y H:i') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($chamados->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $chamados->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
