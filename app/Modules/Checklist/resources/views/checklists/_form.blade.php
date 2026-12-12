<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if (strtoupper($method) !== 'POST')
        @method($method)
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
                        <option value="{{ $area->id }}" @selected(old('area_id', $checklist?->area_id) == $area->id)>{{ $area->nome }}</option>
                    @endforeach
                </select>
                <x-field-error name="area_id" />
            </div>

            <div>
                <label for="unidade_id" class="mb-2 block text-sm font-semibold text-slate-700">Unidade <span class="text-red-500">*</span></label>
                <select
                    id="unidade_id"
                    name="unidade_id"
                    required
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('unidade_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >
                    <option value="">Selecione a unidade</option>
                    @foreach ($unidades as $unidade)
                        <option value="{{ $unidade->id }}" @selected((int) $unidadeSelecionada === $unidade->id)>{{ $unidade->nome }}</option>
                    @endforeach
                </select>
                <x-field-error name="unidade_id" />
            </div>

            <div>
                <label for="setor_id" class="mb-2 block text-sm font-semibold text-slate-700">Setor <span class="text-red-500">*</span></label>
                <select
                    id="setor_id"
                    name="setor_id"
                    required
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60 @error('setor_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >
                    <option value="">Selecione a unidade primeiro</option>
                    @foreach ($setores as $setor)
                        <option value="{{ $setor->id }}" @selected((int) $setorSelecionado === $setor->id)>{{ $setor->nome }}</option>
                    @endforeach
                </select>
                <x-field-error name="setor_id" />
                <p class="mt-1.5 text-xs text-slate-400">Os setores são carregados conforme a unidade escolhida.</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Dados do checklist</h2>
        </div>

        <div class="grid gap-5 p-6 sm:grid-cols-2">
            <div class="{{ ($mostrarStatus ?? false) ? '' : 'sm:col-span-2' }}">
                <label for="titulo" class="mb-2 block text-sm font-semibold text-slate-700">Título <span class="text-red-500">*</span></label>
                <input
                    id="titulo"
                    name="titulo"
                    type="text"
                    value="{{ old('titulo', $checklist?->titulo) }}"
                    required
                    maxlength="150"
                    placeholder="Ex.: Inspeção preventiva do ar-condicionado"
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('titulo') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >
                <x-field-error name="titulo" />
            </div>

            @if ($mostrarStatus ?? false)
                <div>
                    <label for="status" class="mb-2 block text-sm font-semibold text-slate-700">Status <span class="text-red-500">*</span></label>
                    <select
                        id="status"
                        name="status"
                        required
                        class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('status') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                    >
                        @foreach (\App\Modules\Checklist\Models\Checklist::STATUSES as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected(old('status', $checklist?->status ?? 'aberto') === $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="status" />
                </div>
            @endif

            <div class="sm:col-span-2">
                <label for="descricao" class="mb-2 block text-sm font-semibold text-slate-700">Descrição <span class="text-xs font-normal text-slate-400">(opcional)</span></label>
                <textarea
                    id="descricao"
                    name="descricao"
                    rows="4"
                    maxlength="5000"
                    placeholder="Descreva o objetivo do checklist, o equipamento inspecionado ou observações importantes."
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('descricao') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >{{ old('descricao', $checklist?->descricao) }}</textarea>
                <x-field-error name="descricao" />
            </div>
        </div>
    </section>

    @if ($mostrarItens ?? false)
        @php
            $itensAntigos = old('itens', ['']);

            if (! is_array($itensAntigos) || $itensAntigos === []) {
                $itensAntigos = [''];
            }
        @endphp

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Itens de verificação</h2>
                <p class="mt-1 text-sm text-slate-500">Informe ao menos um item. Você poderá adicionar, concluir ou remover itens depois.</p>
            </div>

            <div id="itens-container" class="space-y-3 px-6 py-5">
                @foreach ($itensAntigos as $item)
                    <div class="item-row flex items-center gap-3">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-light text-xs font-semibold text-brand">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                        </span>
                        <input
                            name="itens[]"
                            type="text"
                            value="{{ $item }}"
                            maxlength="255"
                            placeholder="Descreva o item de verificação"
                            class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('itens.*') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                        >
                        <button
                            type="button"
                            data-remove-item
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                            aria-label="Remover item"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-slate-100 bg-slate-50/40 px-6 py-4">
                <button
                    type="button"
                    id="adicionar-item"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Adicionar item
                </button>
                @error('itens')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </section>

        <template id="item-row-template">
            <div class="item-row flex items-center gap-3">
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-light text-xs font-semibold text-brand">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </span>
                <input
                    name="itens[]"
                    type="text"
                    maxlength="255"
                    placeholder="Descreva o item de verificação"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
                <button
                    type="button"
                    data-remove-item
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                    aria-label="Remover item"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </template>
    @endif

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a
            href="{{ $checklist ? route('checklists.show', $checklist) : route('checklists.index') }}"
            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
        >
            Cancelar
        </a>
        <button
            type="submit"
            class="inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
            {{ $submitLabel }}
        </button>
    </div>
</form>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const unidadeSelect = document.getElementById('unidade_id');
            const setorSelect = document.getElementById('setor_id');
            const baseUrl = @json(url('/unidades'));
            const setoresIniciais = @json($setores->map(fn ($setor) => ['id' => $setor->id, 'nome' => $setor->nome])->values());
            const setorSelecionado = @json($setorSelecionado);

            if (!unidadeSelect || !setorSelect) {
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

                setorSelect.disabled = !unidadeSelect.value || setores.length === 0;
            };

            const carregarSetores = async (selecionado = null) => {
                if (!unidadeSelect.value) {
                    preencherSetores([]);
                    return;
                }

                setorSelect.disabled = true;

                try {
                    const resposta = await fetch(`${baseUrl}/${unidadeSelect.value}/setores`, {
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

            unidadeSelect.addEventListener('change', () => carregarSetores());

            if (unidadeSelect.value) {
                if (setoresIniciais.length) {
                    preencherSetores(setoresIniciais, setorSelecionado);
                } else {
                    carregarSetores(setorSelecionado);
                }
            } else {
                preencherSetores([]);
            }

            const container = document.getElementById('itens-container');
            const adicionarItem = document.getElementById('adicionar-item');
            const template = document.getElementById('item-row-template');

            if (!container || !adicionarItem || !template) {
                return;
            }

            const adicionarLinha = () => {
                const fragmento = template.content.cloneNode(true);
                container.appendChild(fragmento);
            };

            adicionarItem.addEventListener('click', adicionarLinha);

            container.addEventListener('click', (evento) => {
                const botao = evento.target.closest('[data-remove-item]');

                if (!botao) {
                    return;
                }

                const linhas = container.querySelectorAll('.item-row');

                if (linhas.length === 1) {
                    linhas[0].querySelector('input').value = '';

                    return;
                }

                botao.closest('.item-row').remove();
            });
        });
    </script>
@endpush
