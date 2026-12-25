<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import FieldError from '@/Components/FieldError.vue';
import type { TipoChecklistItem } from '@/types';

const props = defineProps<{
    tipoChecklist?: TipoChecklistItem | null;
    submitLabel: string;
}>();

const form = useForm({
    nome: props.tipoChecklist?.nome ?? '',
});

function submit(): void {
    if (props.tipoChecklist) {
        form.put(`/tipos-checklists/${props.tipoChecklist.id}`);
    } else {
        form.post('/tipos-checklists');
    }
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Dados do tipo de checklist</h2>
            </div>

            <div class="space-y-5 p-6">
                <div class="sm:max-w-md">
                    <label for="nome" class="mb-2 block text-sm font-semibold text-slate-700">
                        Nome <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="nome"
                        v-model="form.nome"
                        name="nome"
                        type="text"
                        required
                        autofocus
                        maxlength="120"
                        placeholder="Ex.: Inspeção preventiva"
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.nome ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                    <FieldError :message="form.errors.nome" />
                    <p class="mt-1.5 text-xs text-slate-500">O nome do tipo de checklist deve ser único.</p>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link
                href="/tipos-checklists"
                class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
            >
                Cancelar
            </Link>
            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
            >
                {{ form.processing ? 'Salvando...' : submitLabel }}
            </button>
        </div>
    </form>
</template>
