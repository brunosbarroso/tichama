<script setup lang="ts">
import { ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import FieldError from '@/Components/FieldError.vue';
import { CHECKLIST_STATUSES, toDateInputValue } from '@/utils/formatters';
import type { AreaItem, ChecklistItem, TipoChecklistItem, UnidadeItem } from '@/types';

interface SimpleOption {
    id: number;
    nome: string;
}

const props = withDefaults(
    defineProps<{
        checklist?: ChecklistItem | null;
        areas: AreaItem[];
        tipos: TipoChecklistItem[];
        unidades: UnidadeItem[];
        setores: SimpleOption[];
        submitLabel: string;
        mostrarItens?: boolean;
        mostrarStatus?: boolean;
    }>(),
    {
        checklist: null,
        mostrarItens: false,
        mostrarStatus: false,
    },
);

const form = useForm({
    area_id: props.checklist?.area_id ?? ('' as number | ''),
    tipo_checklist_id: props.checklist?.tipo_checklist_id ?? ('' as number | ''),
    unidade_id: props.checklist?.unidade_id ?? ('' as number | ''),
    setor_id: props.checklist?.setor_id ?? ('' as number | ''),
    titulo: props.checklist?.titulo ?? '',
    descricao: props.checklist?.descricao ?? '',
    status: props.checklist?.status ?? 'aberto',
    data_fim: toDateInputValue(props.checklist?.data_fim),
    itens: [''] as string[],
});

const setoresDisponiveis = ref<SimpleOption[]>([...props.setores]);
const carregandoSetores = ref(false);

watch(
    () => form.unidade_id,
    async (unidadeId) => {
        form.setor_id = '';
        setoresDisponiveis.value = [];

        if (!unidadeId) {
            return;
        }

        carregandoSetores.value = true;
        try {
            const response = await fetch(`/unidades/${unidadeId}/setores`, {
                headers: { Accept: 'application/json' },
            });
            if (response.ok) {
                setoresDisponiveis.value = await response.json();
            }
        } catch {
            setoresDisponiveis.value = [];
        } finally {
            carregandoSetores.value = false;
        }
    },
);

function adicionarItem(): void {
    form.itens.push('');
}

function removerItem(index: number): void {
    if (form.itens.length === 1) {
        form.itens[0] = '';
        return;
    }

    form.itens.splice(index, 1);
}

function erroItem(index: number): string | undefined {
    return (form.errors as Record<string, string | undefined>)[`itens.${index}`];
}

function submit(): void {
    if (props.checklist) {
        form.transform(({ itens: _itens, ...rest }) => rest).put(`/checklists/${props.checklist.id}`);
    } else {
        form.transform(({ status: _status, ...rest }) => rest).post('/checklists');
    }
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Direcionamento</h2>
            </div>

            <div class="grid gap-5 p-6 sm:grid-cols-3">
                <div>
                    <label for="area_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        Área <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="area_id"
                        v-model="form.area_id"
                        name="area_id"
                        required
                        autofocus
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.area_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                        <option value="">Selecione a área</option>
                        <option v-for="area in areas" :key="area.id" :value="area.id">{{ area.nome }}</option>
                    </select>
                    <FieldError :message="form.errors.area_id" />
                </div>

                <div>
                    <label for="unidade_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        Unidade <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="unidade_id"
                        v-model="form.unidade_id"
                        name="unidade_id"
                        required
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.unidade_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                        <option value="">Selecione a unidade</option>
                        <option v-for="unidade in unidades" :key="unidade.id" :value="unidade.id">{{ unidade.nome }}</option>
                    </select>
                    <FieldError :message="form.errors.unidade_id" />
                </div>

                <div>
                    <label for="setor_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        Setor <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="setor_id"
                        v-model="form.setor_id"
                        name="setor_id"
                        required
                        :disabled="!form.unidade_id || carregandoSetores || setoresDisponiveis.length === 0"
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60"
                        :class="form.errors.setor_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                        <option value="">
                            <template v-if="!form.unidade_id">Selecione a unidade primeiro</template>
                            <template v-else-if="carregandoSetores">Carregando setores...</template>
                            <template v-else-if="setoresDisponiveis.length === 0">Nenhum setor cadastrado</template>
                            <template v-else>Selecione o setor</template>
                        </option>
                        <option v-for="setor in setoresDisponiveis" :key="setor.id" :value="setor.id">{{ setor.nome }}</option>
                    </select>
                    <FieldError :message="form.errors.setor_id" />
                    <p class="mt-1.5 text-xs text-slate-500">Os setores são carregados conforme a unidade escolhida.</p>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Dados do checklist</h2>
            </div>

            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="titulo" class="mb-2 block text-sm font-semibold text-slate-700">
                        Título <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="titulo"
                        v-model="form.titulo"
                        name="titulo"
                        type="text"
                        required
                        maxlength="150"
                        placeholder="Ex.: Inspeção preventiva do ar-condicionado"
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.titulo ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                    <FieldError :message="form.errors.titulo" />
                </div>

                <div>
                    <label for="tipo_checklist_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        Tipo <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="tipo_checklist_id"
                        v-model="form.tipo_checklist_id"
                        name="tipo_checklist_id"
                        required
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.tipo_checklist_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                        <option value="">Selecione o tipo</option>
                        <option v-for="tipo in tipos" :key="tipo.id" :value="tipo.id">{{ tipo.nome }}</option>
                    </select>
                    <FieldError :message="form.errors.tipo_checklist_id" />
                    <p class="mt-1.5 text-xs text-slate-500">
                        Classifique o checklist.
                        <Link href="/tipos-checklists/create" class="font-medium text-brand hover:underline">Cadastre um novo tipo</Link>.
                    </p>
                </div>

                <div>
                    <label for="data_fim" class="mb-2 block text-sm font-semibold text-slate-700">
                        Data fim <span class="text-xs font-normal text-slate-500">(opcional)</span>
                    </label>
                    <input
                        id="data_fim"
                        v-model="form.data_fim"
                        name="data_fim"
                        type="date"
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.data_fim ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                    <FieldError :message="form.errors.data_fim" />
                    <p class="mt-1.5 text-xs text-slate-500">Prazo previsto para finalização do checklist.</p>
                </div>

                <div v-if="mostrarStatus">
                    <label for="status" class="mb-2 block text-sm font-semibold text-slate-700">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="status"
                        v-model="form.status"
                        name="status"
                        required
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.status ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                        <option v-for="(rotulo, valor) in CHECKLIST_STATUSES" :key="valor" :value="valor">
                            {{ rotulo }}
                        </option>
                    </select>
                    <FieldError :message="form.errors.status" />
                </div>

                <div class="sm:col-span-2">
                    <label for="descricao" class="mb-2 block text-sm font-semibold text-slate-700">
                        Descrição <span class="text-xs font-normal text-slate-500">(opcional)</span>
                    </label>
                    <textarea
                        id="descricao"
                        v-model="form.descricao"
                        name="descricao"
                        rows="4"
                        maxlength="5000"
                        placeholder="Descreva o objetivo do checklist, o equipamento inspecionado ou observações importantes."
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.descricao ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    ></textarea>
                    <FieldError :message="form.errors.descricao" />
                </div>
            </div>
        </section>

        <section v-if="mostrarItens" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Itens de verificação</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Informe ao menos um item. Você poderá adicionar, concluir ou remover itens depois.
                </p>
            </div>

            <div class="space-y-3 px-6 py-5">
                <div v-for="(_item, index) in form.itens" :key="index">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-light text-xs font-semibold text-brand">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                        </span>
                        <input
                            v-model="form.itens[index]"
                            type="text"
                            maxlength="255"
                            placeholder="Descreva o item de verificação"
                            class="block w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                            :class="erroItem(index) ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                        >
                        <button
                            type="button"
                            class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                            aria-label="Remover item"
                            @click="removerItem(index)"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <FieldError :message="erroItem(index)" class="pl-11" />
                </div>
            </div>

            <div class="border-t border-slate-100 bg-slate-50/40 px-6 py-4">
                <button
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                    @click="adicionarItem"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Adicionar item
                </button>
                <FieldError :message="form.errors.itens" />
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link
                :href="checklist ? `/checklists/${checklist.id}` : '/checklists'"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
            >
                Cancelar
            </Link>
            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
                {{ form.processing ? 'Salvando...' : submitLabel }}
            </button>
        </div>
    </form>
</template>
