@extends('layouts.app')

@section('title', 'Novo chamado | Tichama')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('chamados.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Voltar para chamados
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Abrir chamado</h1>
            <p class="mt-1 text-sm text-slate-500">Selecione a área responsável e informe onde o atendimento será realizado.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('chamados.store') }}" class="space-y-6">
        @csrf

        @if ($ehUsuarioRestrito && (blank($unidadeSelecionada) || blank($setorSelecionado)))
            <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <p>
                    Seu cadastro não possui
                    {{ implode(' e ', collect(['unidade' => $unidadeSelecionada, 'setor' => $setorSelecionado])->filter(fn ($valor) => blank($valor))->keys()->all()) }}
                    definido{{ collect([$unidadeSelecionada, $setorSelecionado])->filter(fn ($valor) => blank($valor))->count() > 1 ? 's' : '' }}.
                    Procure um administrador para atualizar seus dados antes de abrir um chamado.
                </p>
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Direcionamento</h2>
            </div>

            <div class="grid gap-5 p-6 sm:grid-cols-3">
                <div>
                    <label for="area_id" class="mb-2 block text-sm font-semibold text-slate-700">Área <span class="text-red-500">*</span></label>
                    <select
                        id="area_id"
                        name="area_id"
                        required
                        autofocus
                        class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('area_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                    >
                        <option value="">Selecione a área</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}" @selected(old('area_id') == $area->id)>{{ $area->nome }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="area_id" />
                </div>

                <div>
                    <label for="unidade_id" class="mb-2 block text-sm font-semibold text-slate-700">Unidade <span class="text-red-500">*</span></label>
                    @if ($ehUsuarioRestrito)
                        <input type="hidden" name="unidade_id" value="{{ $unidadeSelecionada }}">
                    @endif
                    <select
                        id="unidade_id"
                        name="unidade_id"
                        required
                        @disabled($ehUsuarioRestrito)
                        class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60 @error('unidade_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                    >
                        <option value="">Selecione a unidade</option>
                        @foreach ($unidades as $unidade)
                            <option value="{{ $unidade->id }}" @selected((int) $unidadeSelecionada === $unidade->id)>{{ $unidade->nome }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="unidade_id" />
                    @if ($ehUsuarioRestrito)
                        <p class="mt-1.5 text-xs text-slate-400">Definida pelo seu cadastro de usuário.</p>
                    @endif
                </div>

                <div>
                    <label for="setor_id" class="mb-2 block text-sm font-semibold text-slate-700">Setor <span class="text-red-500">*</span></label>
                    @if ($ehUsuarioRestrito)
                        <input type="hidden" name="setor_id" value="{{ $setorSelecionado }}">
                    @endif
                    <select
                        id="setor_id"
                        name="setor_id"
                        required
                        @disabled($ehUsuarioRestrito)
                        class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60 @error('setor_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                    >
                        <option value="">Selecione a unidade primeiro</option>
                        @foreach ($setores as $setor)
                            <option value="{{ $setor->id }}" @selected((int) $setorSelecionado === $setor->id)>{{ $setor->nome }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="setor_id" />
                    @if ($ehUsuarioRestrito)
                        <p class="mt-1.5 text-xs text-slate-400">Definido pelo seu cadastro de usuário.</p>
                    @else
                        <p id="setor-hint" class="mt-1.5 text-xs text-slate-400">Os setores são carregados conforme a unidade escolhida.</p>
                    @endif
                </div>

                <div class="sm:col-span-3">
                    <label for="definicao_problema_id" class="mb-2 block text-sm font-semibold text-slate-700">Tipo do problema <span class="text-red-500">*</span></label>
                    <select
                        id="definicao_problema_id"
                        name="definicao_problema_id"
                        required
                        class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60 @error('definicao_problema_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                    >
                        <option value="">Selecione a área primeiro</option>
                        @foreach ($definicoes as $definicao)
                            <option value="{{ $definicao->id }}" @selected(old('definicao_problema_id') == $definicao->id)>{{ $definicao->nome }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="definicao_problema_id" />
                    <p id="definicao-hint" class="mt-1.5 text-xs text-slate-400">
                        Os tipos são carregados a partir das definições de problema da área escolhida.
                        @if (auth()->user()->podeAcessarItem('definicoes'))
                            <a href="{{ route('definicoes.create') }}" class="font-medium text-brand hover:underline">Cadastre uma definição</a>.
                        @endif
                    </p>
                </div>

                <div class="sm:col-span-3">
                    <label for="ativo_id" class="mb-2 block text-sm font-semibold text-slate-700">Ativo <span class="text-xs font-normal text-slate-400">(opcional)</span></label>
                    <select
                        id="ativo_id"
                        name="ativo_id"
                        class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60 @error('ativo_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                    >
                        <option value="">Selecione a área primeiro</option>
                        @foreach ($ativos as $ativo)
                            <option value="{{ $ativo->id }}" @selected(old('ativo_id') == $ativo->id)>{{ $ativo->descricao }} — {{ $ativo->tipoAtivo->nome }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="ativo_id" />
                    <p id="ativo-hint" class="mt-1.5 text-xs text-slate-400">Os ativos são carregados de acordo com a área escolhida.</p>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Detalhes do chamado</h2>
            </div>

            <div class="space-y-5 p-6">
                <div>
                    <label for="titulo" class="mb-2 block text-sm font-semibold text-slate-700">Título <span class="text-red-500">*</span></label>
                    <input
                        id="titulo"
                        name="titulo"
                        type="text"
                        value="{{ old('titulo') }}"
                        required
                        maxlength="150"
                        placeholder="Resuma o problema em poucas palavras"
                        class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('titulo') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                    >
                    <x-field-error name="titulo" />
                </div>

                <div>
                    <label for="descricao" class="mb-2 block text-sm font-semibold text-slate-700">Descrição <span class="text-red-500">*</span></label>
                    <textarea
                        id="descricao"
                        name="descricao"
                        rows="5"
                        required
                        maxlength="5000"
                        placeholder="Descreva o problema, o local exato e o que já foi verificado."
                        class="block w-full resize-y rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('descricao') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                    >{{ old('descricao') }}</textarea>
                    <x-field-error name="descricao" />
                </div>

                <div class="sm:max-w-xs">
                    <label for="prioridade" class="mb-2 block text-sm font-semibold text-slate-700">Prioridade <span class="text-red-500">*</span></label>
                    <select
                        id="prioridade"
                        name="prioridade"
                        required
                        class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('prioridade') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                    >
                        @foreach (\App\Modules\Chamados\Models\Chamado::PRIORIDADES as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected(old('prioridade', 'media') === $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="prioridade" />
                </div>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <a
                href="{{ route('chamados.index') }}"
                class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
            >
                Cancelar
            </a>
            <button
                type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 active:scale-[0.99]"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Abrir chamado
            </button>
        </div>
    </form>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const unidadeSelect = document.getElementById('unidade_id');
                const setorSelect = document.getElementById('setor_id');
                const areaSelect = document.getElementById('area_id');
                const ativoSelect = document.getElementById('ativo_id');
                const definicaoSelect = document.getElementById('definicao_problema_id');
                const unidadeBaseUrl = @json(url('/unidades'));
                const areaBaseUrl = @json(url('/areas'));
                const usuarioRestrito = @json($ehUsuarioRestrito);
                const setoresIniciais = @json($setores->map(fn ($setor) => ['id' => $setor->id, 'nome' => $setor->nome])->values());
                const setorSelecionado = @json($setorSelecionado);
                const ativosIniciais = @json($ativos->map(fn ($ativo) => ['id' => $ativo->id, 'descricao' => $ativo->descricao, 'tipo' => $ativo->tipoAtivo->nome])->values());
                const ativoSelecionado = @json(old('ativo_id'));
                const definicoesIniciais = @json($definicoes->map(fn ($definicao) => ['id' => $definicao->id, 'nome' => $definicao->nome])->values());
                const definicaoSelecionada = @json(old('definicao_problema_id'));

                if (!unidadeSelect || !setorSelect || !areaSelect || !ativoSelect || !definicaoSelect) {
                    return;
                }

                const preencherSetores = (setores, selecionado = null) => {
                    setorSelect.innerHTML = '';

                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = setores.length ? 'Selecione o setor' : 'Nenhum setor cadastrado';
                    setorSelect.appendChild(placeholder);

                    setores.forEach((setor) => {
                        const option = document.createElement('option');
                        option.value = setor.id;
                        option.textContent = setor.nome;

                        if (selecionado !== null && String(selecionado) === String(setor.id)) {
                            option.selected = true;
                        }

                        setorSelect.appendChild(option);
                    });

                    setorSelect.disabled = usuarioRestrito || !unidadeSelect.value || setores.length === 0;
                };

                const carregarSetores = async (selecionado = null) => {
                    if (!unidadeSelect.value) {
                        preencherSetores([]);
                        return;
                    }

                    setorSelect.disabled = true;

                    try {
                        const resposta = await fetch(`${unidadeBaseUrl}/${unidadeSelect.value}/setores`, {
                            headers: { Accept: 'application/json' },
                        });

                        if (!resposta.ok) {
                            throw new Error('Falha ao carregar setores');
                        }

                        preencherSetores(await resposta.json(), selecionado);
                    } catch (erro) {
                        preencherSetores([]);
                    }
                };

                const preencherAtivos = (ativos, selecionado = null) => {
                    ativoSelect.innerHTML = '';

                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = ativos.length ? 'Nenhum ativo específico' : 'Nenhum ativo cadastrado';
                    ativoSelect.appendChild(placeholder);

                    ativos.forEach((ativo) => {
                        const option = document.createElement('option');
                        option.value = ativo.id;
                        option.textContent = `${ativo.descricao} — ${ativo.tipo}`;

                        if (selecionado !== null && String(selecionado) === String(ativo.id)) {
                            option.selected = true;
                        }

                        ativoSelect.appendChild(option);
                    });

                    ativoSelect.disabled = !areaSelect.value;
                };

                const carregarAtivos = async (selecionado = null) => {
                    if (!areaSelect.value) {
                        preencherAtivos([]);
                        return;
                    }

                    ativoSelect.disabled = true;

                    try {
                        const resposta = await fetch(`${areaBaseUrl}/${areaSelect.value}/ativos`, {
                            headers: { Accept: 'application/json' },
                        });

                        if (!resposta.ok) {
                            throw new Error('Falha ao carregar ativos');
                        }

                        preencherAtivos(await resposta.json(), selecionado);
                    } catch (erro) {
                        preencherAtivos([]);
                    }
                };

                const preencherDefinicoes = (definicoes, selecionado = null) => {
                    definicaoSelect.innerHTML = '';

                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = !areaSelect.value
                        ? 'Selecione a área primeiro'
                        : (definicoes.length ? 'Selecione o tipo' : 'Nenhuma definição cadastrada para esta área');
                    definicaoSelect.appendChild(placeholder);

                    definicoes.forEach((definicao) => {
                        const option = document.createElement('option');
                        option.value = definicao.id;
                        option.textContent = definicao.nome;

                        if (selecionado !== null && String(selecionado) === String(definicao.id)) {
                            option.selected = true;
                        }

                        definicaoSelect.appendChild(option);
                    });

                    definicaoSelect.disabled = !areaSelect.value || definicoes.length === 0;
                };

                const carregarDefinicoes = async (selecionado = null) => {
                    if (!areaSelect.value) {
                        preencherDefinicoes([]);
                        return;
                    }

                    definicaoSelect.disabled = true;

                    try {
                        const resposta = await fetch(`${areaBaseUrl}/${areaSelect.value}/definicoes`, {
                            headers: { Accept: 'application/json' },
                        });

                        if (!resposta.ok) {
                            throw new Error('Falha ao carregar definições');
                        }

                        preencherDefinicoes(await resposta.json(), selecionado);
                    } catch (erro) {
                        preencherDefinicoes([]);
                    }
                };

                unidadeSelect.addEventListener('change', () => carregarSetores());
                areaSelect.addEventListener('change', () => {
                    carregarAtivos();
                    carregarDefinicoes();
                });

                if (unidadeSelect.value) {
                    if (setoresIniciais.length) {
                        preencherSetores(setoresIniciais, setorSelecionado);
                    } else {
                        carregarSetores(setorSelecionado);
                    }
                } else {
                    preencherSetores([]);
                }

                if (areaSelect.value) {
                    if (ativosIniciais.length) {
                        preencherAtivos(ativosIniciais, ativoSelecionado);
                    } else {
                        carregarAtivos(ativoSelecionado);
                    }

                    if (definicoesIniciais.length) {
                        preencherDefinicoes(definicoesIniciais, definicaoSelecionada);
                    } else {
                        carregarDefinicoes(definicaoSelecionada);
                    }
                } else {
                    preencherAtivos([]);
                    preencherDefinicoes([]);
                }
            });
        </script>
    @endpush
@endsection
