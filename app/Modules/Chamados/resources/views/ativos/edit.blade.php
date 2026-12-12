@extends('layouts.app')

@section('title', 'Editar ativo | Tichama')

@section('content')
    <div class="mb-6">
        <a href="{{ route('ativos.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Voltar para ativos
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Editar ativo</h1>
        <p class="mt-1 text-sm text-slate-500">Atualize os dados do ativo.</p>
    </div>

    @include('chamados::ativos._form', [
        'action' => route('ativos.update', $ativo),
        'method' => 'PUT',
        'submitLabel' => 'Salvar alterações',
        'ativo' => $ativo,
    ])
@endsection
