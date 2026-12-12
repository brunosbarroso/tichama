@extends('layouts.app')

@section('title', 'Novo tipo de ativo | Tichama')

@section('content')
    <div class="mb-6">
        <a href="{{ route('tipos-ativos.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Voltar para tipos de ativo
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Novo tipo de ativo</h1>
        <p class="mt-1 text-sm text-slate-500">Cadastre uma classificação de ativo para uma área.</p>
    </div>

    @include('chamados::tipos-ativos._form', [
        'action' => route('tipos-ativos.store'),
        'method' => 'POST',
        'submitLabel' => 'Cadastrar tipo',
        'tipoAtivo' => null,
    ])
@endsection
