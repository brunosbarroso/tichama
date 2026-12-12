<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Dados do ativo</h2>
        </div>

        <div class="grid gap-5 p-6 sm:grid-cols-2">
            <div>
                <label for="area_id" class="mb-2 block text-sm font-semibold text-slate-700">Área <span class="text-red-500">*</span></label>
                <select
                    id="area_id"
                    name="area_id"
                    required
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('area_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >
                    <option value="">Selecione a área</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id', $ativo?->area_id) == $area->id)>{{ $area->nome }}</option>
                    @endforeach
                </select>
                <x-field-error name="area_id" />
                <p class="mt-1.5 text-xs text-slate-400">Os ativos são filtrados por esta área ao abrir um chamado.</p>
            </div>

            <div>
                <label for="tipo_ativo_id" class="mb-2 block text-sm font-semibold text-slate-700">Tipo do ativo <span class="text-red-500">*</span></label>
                <select
                    id="tipo_ativo_id"
                    name="tipo_ativo_id"
                    required
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60 @error('tipo_ativo_id') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >
                    <option value="">{{ $tipos->isEmpty() ? 'Selecione a área primeiro' : 'Selecione o tipo' }}</option>
                    @foreach ($tipos as $tipo)
                        <option value="{{ $tipo->id }}" @selected(old('tipo_ativo_id', $ativo?->tipo_ativo_id) == $tipo->id)>{{ $tipo->nome }}</option>
                    @endforeach
                </select>
                <x-field-error name="tipo_ativo_id" />
                <p class="mt-1.5 text-xs text-slate-400">
                    Os tipos são carregados conforme a área escolhida.
                    <a href="{{ route('tipos-ativos.create') }}" class="font-medium text-brand hover:underline">Cadastre um novo tipo</a>.
                </p>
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
                        <option value="{{ $unidade->id }}" @selected(old('unidade_id', $ativo?->unidade_id) == $unidade->id)>{{ $unidade->nome }}</option>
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
                        <option value="{{ $setor->id }}" @selected(old('setor_id', $ativo?->setor_id) == $setor->id)>{{ $setor->nome }}</option>
                    @endforeach
                </select>
                <x-field-error name="setor_id" />
                <p class="mt-1.5 text-xs text-slate-400">Os setores são carregados conforme a unidade escolhida.</p>
            </div>

            <div class="sm:col-span-2">
                <label for="descricao" class="mb-2 block text-sm font-semibold text-slate-700">Descrição <span class="text-red-500">*</span></label>
                <textarea
                    id="descricao"
                    name="descricao"
                    rows="4"
                    required
                    maxlength="2000"
                    placeholder="Descreva o ativo, modelo, patrimônio ou qualquer detalhe que ajude a identificá-lo."
                    class="block w-full resize-y rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('descricao') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >{{ old('descricao', $ativo?->descricao) }}</textarea>
                <x-field-error name="descricao" />
            </div>

            <div class="sm:col-span-2">
                <span class="mb-2 block text-sm font-semibold text-slate-700">Propriedade <span class="text-red-500">*</span></span>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (\App\Modules\Chamados\Models\Ativo::PROPRIEDADES as $valor => $rotulo)
                        <label
                            class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 has-[:checked]:border-brand has-[:checked]:bg-brand-light has-[:checked]:text-brand"
                        >
                            <input
                                type="radio"
                                name="propriedade"
                                value="{{ $valor }}"
                                required
                                @checked(old('propriedade', $ativo?->propriedade ?? 'proprio') === $valor)
                                class="h-4 w-4 border-slate-300 text-brand focus:ring-brand/30"
                            >
                            {{ $rotulo }}
                        </label>
                    @endforeach
                </div>
                <x-field-error name="propriedade" />
            </div>

            <div>
                <label for="data_garantia" class="mb-2 block text-sm font-semibold text-slate-700">Data da garantia</label>
                <input
                    type="date"
                    id="data_garantia"
                    name="data_garantia"
                    value="{{ old('data_garantia', $ativo?->data_garantia?->format('Y-m-d')) }}"
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('data_garantia') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >
                <x-field-error name="data_garantia" />
                <p class="mt-1.5 text-xs text-slate-400">Data de término da garantia (opcional).</p>
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a
            href="{{ route('ativos.index') }}"
            class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
        >
            Cancelar
        </a>
        <button
            type="submit"
            class="inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 active:scale-[0.99]"
        >
            {{ $submitLabel }}
        </button>
    </div>
</form>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const areaSelect = document.getElementById('area_id');
            const tipoSelect = document.getElementById('tipo_ativo_id');
            const unidadeSelect = document.getElementById('unidade_id');
            const setorSelect = document.getElementById('setor_id');
            const areaBaseUrl = @json(url('/areas'));
            const unidadeBaseUrl = @json(url('/unidades'));
            const tiposIniciais = @json($tipos->map(fn ($tipo) => ['id' => $tipo->id, 'nome' => $tipo->nome])->values());
            const tipoSelecionado = @json(old('tipo_ativo_id', $ativo?->tipo_ativo_id));
            const setoresIniciais = @json($setores->map(fn ($setor) => ['id' => $setor->id, 'nome' => $setor->nome])->values());
            const setorSelecionado = @json(old('setor_id', $ativo?->setor_id));

            if (!areaSelect || !tipoSelect || !unidadeSelect || !setorSelect) {
                return;
            }

            const preencherTipos = (tipos, selecionado = null) => {
                tipoSelect.innerHTML = '';

                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = !areaSelect.value
                    ? 'Selecione a área primeiro'
                    : (tipos.length ? 'Selecione o tipo' : 'Nenhum tipo cadastrado para esta área');
                tipoSelect.appendChild(placeholder);

                tipos.forEach((tipo) => {
                    const option = document.createElement('option');
                    option.value = tipo.id;
                    option.textContent = tipo.nome;

                    if (selecionado !== null && String(selecionado) === String(tipo.id)) {
                        option.selected = true;
                    }

                    tipoSelect.appendChild(option);
                });

                tipoSelect.disabled = !areaSelect.value || tipos.length === 0;
            };

            const carregarTipos = async (selecionado = null) => {
                if (!areaSelect.value) {
                    preencherTipos([]);
                    return;
                }

                tipoSelect.disabled = true;

                try {
                    const resposta = await fetch(`${areaBaseUrl}/${areaSelect.value}/tipos-ativos`, {
                        headers: { Accept: 'application/json' },
                    });

                    if (!resposta.ok) {
                        throw new Error('Falha ao carregar tipos de ativo');
                    }

                    preencherTipos(await resposta.json(), selecionado);
                } catch (erro) {
                    preencherTipos([]);
                }
            };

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

            areaSelect.addEventListener('change', () => carregarTipos());
            unidadeSelect.addEventListener('change', () => carregarSetores());

            if (areaSelect.value) {
                if (tiposIniciais.length) {
                    preencherTipos(tiposIniciais, tipoSelecionado);
                } else {
                    carregarTipos(tipoSelecionado);
                }
            } else {
                preencherTipos([]);
            }

            if (unidadeSelect.value) {
                if (setoresIniciais.length) {
                    preencherSetores(setoresIniciais, setorSelecionado);
                } else {
                    carregarSetores(setorSelecionado);
                }
            } else {
                preencherSetores([]);
            }
        });
    </script>
@endpush
