@extends('layouts.app')

@section('title', 'Editar checklist | Tichama')

@section('content')
    <div class="mb-6">
        <a href="{{ route('checklists.show', $checklist) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Voltar para o checklist
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Editar checklist #{{ $checklist->id }}</h1>
        <p class="mt-1 text-sm text-slate-500">Atualize os dados gerais e o status. Os itens são gerenciados na tela do checklist.</p>
    </div>

    @include('checklist::checklists._form', [
        'action' => route('checklists.update', $checklist),
        'method' => 'PUT',
        'submitLabel' => 'Salvar alterações',
        'mostrarItens' => false,
        'mostrarStatus' => true,
    ])
@endsection
