<script setup lang="ts">
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import FieldError from '@/Components/FieldError.vue';
import type { AreaItem, MaterialItem } from '@/types';

const props = defineProps<{
    material?: MaterialItem | null;
    areas: AreaItem[];
    tiposSelecionados: number[];
    submitLabel: string;
}>();

const form = useForm({
    nome: props.material?.nome ?? '',
    unidade_medida: props.material?.unidade_medida ?? 'un',
    descricao: props.material?.descricao ?? '',
    tipos_ativos: [...props.tiposSelecionados],
});

const tiposError = computed(() => {
    const errors = form.errors as Record<string, string | undefined>;
    if (errors.tipos_ativos) {
        return errors.tipos_ativos;
    }

    const nestedKey = Object.keys(errors).find((k) => k.startsWith('tipos_ativos.'));
    return nestedKey ? errors[nestedKey] : null;
});

function submit(): void {
    if (props.material) {
        form.put(`/materiais/${props.material.id}`);
    } else {
        form.post('/materiais');
    }
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Dados do material</h2>
            </div>

            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <div>
                    <label for="nome" class="mb-2 block text-sm font-semibold text-slate-700">
                        Nome <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="nome"
                        v-model="form.nome"
                        name="nome"
                        type="text"
                        required
                        maxlength="120"
                        placeholder="Ex.: Cabo de rede"
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.nome ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                    <FieldError :message="form.errors.nome" />
                    <p class="mt-1.5 text-xs text-slate-500">O nome do material deve ser único.</p>
                </div>

                <div>
                    <label for="unidade_medida" class="mb-2 block text-sm font-semibold text-slate-700">
                        Unidade de medida <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="unidade_medida"
                        v-model="form.unidade_medida"
                        name="unidade_medida"
                        type="text"
                        list="unidades-medida"
                        required
                        maxlength="20"
                        placeholder="Ex.: un"
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.unidade_medida ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                    <datalist id="unidades-medida">
                        <option value="un"></option>
                        <option value="m"></option>
                        <option value="kg"></option>
                        <option value="L"></option>
                        <option value="cx"></option>
                        <option value="pct"></option>
                    </datalist>
                    <FieldError :message="form.errors.unidade_medida" />
                </div>

                <div class="sm:col-span-2">
                    <label for="descricao" class="mb-2 block text-sm font-semibold text-slate-700">Descrição</label>
                    <textarea
                        id="descricao"
                        v-model="form.descricao"
                        name="descricao"
                        rows="3"
                        maxlength="2000"
                        placeholder="Detalhes, marca, especificação ou observações sobre o material."
                        class="block w-full resize-y rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.descricao ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    ></textarea>
                    <FieldError :message="form.errors.descricao" />
                </div>

                <div class="sm:col-span-2">
                    <span class="mb-2 block text-sm font-semibold text-slate-700">Tipos de ativo atendidos</span>
                    <p class="mb-3 text-xs text-slate-500">
                        Opcional. Marque os tipos de ativo para os quais este material é recomendado. Ele aparecerá destacado no atendimento desses ativos.
                    </p>

                    <div
                        v-if="areas.length === 0"
                        class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-4 text-sm text-slate-500"
                    >
                        Nenhum tipo de ativo cadastrado.
                        <Link href="/tipos-ativos/create" class="font-semibold text-brand hover:underline">Cadastre um tipo de ativo</Link>.
                    </div>

                    <div v-else class="grid gap-3 sm:grid-cols-2">
                        <fieldset v-for="area in areas" :key="area.id" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                            <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ area.nome }}</legend>

                            <p v-if="!area.tipos_ativos || area.tipos_ativos.length === 0" class="text-xs text-slate-500">
                                Nenhum tipo cadastrado nesta área.
                            </p>

                            <div v-else class="space-y-2">
                                <label
                                    v-for="tipo in area.tipos_ativos"
                                    :key="tipo.id"
                                    :for="`tipo-${tipo.id}`"
                                    class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-700"
                                >
                                    <input
                                        :id="`tipo-${tipo.id}`"
                                        v-model="form.tipos_ativos"
                                        name="tipos_ativos[]"
                                        type="checkbox"
                                        :value="tipo.id"
                                        class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand/30"
                                    >
                                    {{ tipo.nome }}
                                </label>
                            </div>
                        </fieldset>
                    </div>

                    <FieldError :message="tiposError" />
                </div>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link
                href="/materiais"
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
