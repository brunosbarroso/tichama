<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Dados do material</h2>
        </div>

        <div class="grid gap-5 p-6 sm:grid-cols-2">
            <div>
                <label for="nome" class="mb-2 block text-sm font-semibold text-slate-700">Nome <span class="text-red-500">*</span></label>
                <input
                    id="nome"
                    name="nome"
                    type="text"
                    value="{{ old('nome', $material?->nome) }}"
                    required
                    maxlength="120"
                    placeholder="Ex.: Cabo de rede"
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('nome') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >
                <x-field-error name="nome" />
                <p class="mt-1.5 text-xs text-slate-400">O nome do material deve ser único.</p>
            </div>

            <div>
                <label for="unidade_medida" class="mb-2 block text-sm font-semibold text-slate-700">Unidade de medida <span class="text-red-500">*</span></label>
                <input
                    id="unidade_medida"
                    name="unidade_medida"
                    type="text"
                    list="unidades-medida"
                    value="{{ old('unidade_medida', $material?->unidade_medida ?? 'un') }}"
                    required
                    maxlength="20"
                    placeholder="Ex.: un"
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('unidade_medida') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >
                <datalist id="unidades-medida">
                    <option value="un"></option>
                    <option value="m"></option>
                    <option value="kg"></option>
                    <option value="L"></option>
                    <option value="cx"></option>
                    <option value="pct"></option>
                </datalist>
                <x-field-error name="unidade_medida" />
            </div>

            <div class="sm:col-span-2">
                <label for="descricao" class="mb-2 block text-sm font-semibold text-slate-700">Descrição</label>
                <textarea
                    id="descricao"
                    name="descricao"
                    rows="3"
                    maxlength="2000"
                    placeholder="Detalhes, marca, especificação ou observações sobre o material."
                    class="block w-full resize-y rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('descricao') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >{{ old('descricao', $material?->descricao) }}</textarea>
                <x-field-error name="descricao" />
            </div>

            <div class="sm:col-span-2">
                <span class="mb-2 block text-sm font-semibold text-slate-700">Tipos de ativo atendidos</span>
                <p class="mb-3 text-xs text-slate-400">Opcional. Marque os tipos de ativo para os quais este material é recomendado. Ele aparecerá destacado no atendimento desses ativos.</p>

                @if ($areas->isEmpty())
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-4 text-sm text-slate-500">
                        Nenhum tipo de ativo cadastrado.
                        <a href="{{ route('tipos-ativos.create') }}" class="font-semibold text-brand hover:underline">Cadastre um tipo de ativo</a>.
                    </div>
                @else
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($areas as $area)
                            <fieldset class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $area->nome }}</legend>

                                @if ($area->tiposAtivos->isEmpty())
                                    <p class="text-xs text-slate-400">Nenhum tipo cadastrado nesta área.</p>
                                @else
                                    <div class="space-y-2">
                                        @foreach ($area->tiposAtivos as $tipo)
                                            <label for="tipo-{{ $tipo->id }}" class="flex items-center gap-2.5 text-sm text-slate-700">
                                                <input
                                                    id="tipo-{{ $tipo->id }}"
                                                    name="tipos_ativos[]"
                                                    type="checkbox"
                                                    value="{{ $tipo->id }}"
                                                    @checked(in_array($tipo->id, array_map('intval', (array) $tiposSelecionados), true))
                                                    class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand/30"
                                                >
                                                {{ $tipo->nome }}
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </fieldset>
                        @endforeach
                    </div>
                @endif

                @if ($errors->has('tipos_ativos') || $errors->has('tipos_ativos.*'))
                    <p class="mt-2 text-sm font-medium text-red-600">{{ $errors->first('tipos_ativos') ?: $errors->first('tipos_ativos.*') }}</p>
                @endif
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a
            href="{{ route('materiais.index') }}"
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
