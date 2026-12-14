<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Dados da área</h2>
        </div>

        <div class="space-y-5 p-6">
            <div class="sm:max-w-md">
                <label for="nome" class="mb-2 block text-sm font-semibold text-slate-700">Nome <span class="text-red-500">*</span></label>
                <input
                    id="nome"
                    name="nome"
                    type="text"
                    value="{{ old('nome', $area?->nome) }}"
                    required
                    maxlength="120"
                    placeholder="Ex.: TI"
                    class="block w-full rounded-xl border bg-slate-50/70 px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 @error('nome') border-red-300 bg-red-50/40 @else border-slate-200 @enderror"
                >
                <x-field-error name="nome" />
                <p class="mt-1.5 text-xs text-slate-400">O nome da área deve ser único. O identificador (slug) é gerado automaticamente.</p>
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a
            href="{{ route('areas.index') }}"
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
