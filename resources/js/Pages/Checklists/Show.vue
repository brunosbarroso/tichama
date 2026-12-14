<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FieldError from '@/Components/FieldError.vue';
import { usePermissions } from '@/composables/usePermissions';
import {
    formatDateTimeBR,
    prioridadeLabel,
    statusChamadoLabel,
    statusChecklistClasses,
    statusChecklistLabel,
} from '@/utils/formatters';
import type { ChamadoItem, ChecklistItem, ChecklistItemEntry } from '@/types';

const props = defineProps<{
    checklist: ChecklistItem;
    chamadosDisponiveis: ChamadoItem[];
}>();

const { pode } = usePermissions();

const itens = computed(() => props.checklist.itens ?? []);
const totalItens = computed(() => itens.value.length);
const itensConcluidos = computed(() => itens.value.filter((item) => item.concluido).length);
const progresso = computed(() =>
    totalItens.value > 0 ? Math.round((itensConcluidos.value / totalItens.value) * 100) : 0,
);

const novoItemForm = useForm({
    descricao: '',
});

const vincularForm = useForm({
    chamado_id: '' as number | '',
});

function alternarItem(item: ChecklistItemEntry): void {
    router.patch(
        `/checklists/${props.checklist.id}/itens/${item.id}`,
        { concluido: !item.concluido },
        { preserveScroll: true },
    );
}

function removerItem(item: ChecklistItemEntry): void {
    router.delete(`/checklists/${props.checklist.id}/itens/${item.id}`, {
        preserveScroll: true,
    });
}

function adicionarItem(): void {
    novoItemForm.post(`/checklists/${props.checklist.id}/itens`, {
        preserveScroll: true,
        onSuccess: () => novoItemForm.reset(),
    });
}

function vincularChamado(): void {
    vincularForm.post(`/checklists/${props.checklist.id}/chamados`, {
        preserveScroll: true,
        onSuccess: () => vincularForm.reset(),
    });
}

function desvincularChamado(chamado: ChamadoItem): void {
    router.delete(`/checklists/${props.checklist.id}/chamados/${chamado.id}`, {
        preserveScroll: true,
    });
}

function gerarChamado(): void {
    if (!window.confirm('Gerar um chamado a partir deste checklist?')) {
        return;
    }

    router.post(`/checklists/${props.checklist.id}/gerar-chamado`);
}

function removerChecklist(): void {
    if (!window.confirm('Remover este checklist? Esta ação não pode ser desfeita.')) {
        return;
    }

    router.delete(`/checklists/${props.checklist.id}`);
}
</script>

<template>
    <AppLayout :title="`Checklist #${checklist.id}`">
        <div class="mb-6">
            <Link href="/checklists" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Voltar para checklists
            </Link>
        </div>

        <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="statusChecklistClasses(checklist.status)"
                    >
                        {{ statusChecklistLabel(checklist.status) }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                        {{ checklist.tipo_checklist?.nome ?? '—' }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                        {{ checklist.area?.nome ?? '—' }}
                    </span>
                </div>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    #{{ checklist.id }} · {{ checklist.titulo }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ checklist.unidade?.nome ?? '—' }} · {{ checklist.setor?.nome ?? '—' }} · criado por
                    {{ checklist.user?.name ?? 'usuário removido' }} em {{ formatDateTimeBR(checklist.created_at) }}
                </p>
            </div>

            <Link
                :href="`/checklists/${checklist.id}/editar`"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                </svg>
                Editar
            </Link>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section v-if="checklist.descricao" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Descrição</h2>
                    </div>
                    <p class="whitespace-pre-line px-6 py-5 text-sm leading-7 text-slate-700">{{ checklist.descricao }}</p>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <div>
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Itens de verificação</h2>
                            <p class="mt-1 text-xs text-slate-400">
                                {{ itensConcluidos }} de {{ totalItens }}
                                {{ totalItens === 1 ? 'item concluído' : 'itens concluídos' }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="h-2 w-28 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full bg-brand transition-all" :style="{ width: `${progresso}%` }"></div>
                            </div>
                            <span class="text-xs font-semibold text-slate-600">{{ progresso }}%</span>
                        </div>
                    </div>

                    <p v-if="itens.length === 0" class="px-6 py-6 text-sm text-slate-500">
                        Nenhum item cadastrado ainda. Adicione o primeiro item abaixo.
                    </p>
                    <ul v-else class="divide-y divide-slate-100">
                        <li v-for="item in itens" :key="item.id" class="flex items-center gap-3 px-6 py-3.5">
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border transition focus:outline-none focus:ring-4 focus:ring-brand/10"
                                :class="
                                    item.concluido
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-600'
                                        : 'border-slate-200 bg-white text-slate-300 hover:border-brand/40 hover:text-brand'
                                "
                                :title="item.concluido ? 'Reabrir item' : 'Concluir item'"
                                @click="alternarItem(item)"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            </button>

                            <p
                                class="min-w-0 flex-1 text-sm"
                                :class="item.concluido ? 'text-slate-400 line-through' : 'text-slate-700'"
                            >
                                {{ item.descricao }}
                            </p>

                            <button
                                type="button"
                                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-slate-300 transition hover:bg-red-50 hover:text-red-600"
                                title="Remover item"
                                @click="removerItem(item)"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </li>
                    </ul>

                    <form class="border-t border-slate-100 bg-slate-50/40 px-6 py-4" @submit.prevent="adicionarItem">
                        <div class="flex flex-wrap items-center gap-3">
                            <input
                                v-model="novoItemForm.descricao"
                                name="descricao"
                                type="text"
                                required
                                maxlength="255"
                                placeholder="Novo item de verificação"
                                class="block min-w-0 flex-1 rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:ring-4 focus:ring-brand/10"
                                :class="novoItemForm.errors.descricao ? 'border-red-300' : 'border-slate-200'"
                            >
                            <button
                                type="submit"
                                :disabled="novoItemForm.processing"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand/20 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/20 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                Adicionar item
                            </button>
                        </div>
                        <FieldError :message="novoItemForm.errors.descricao" />
                    </form>
                </section>

                <section v-if="pode('chamados')" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <div>
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Chamados vinculados</h2>
                            <p class="mt-1 text-xs text-slate-400">Um checklist pode estar ligado a um ou mais chamados.</p>
                        </div>
                    </div>

                    <p v-if="!checklist.chamados || checklist.chamados.length === 0" class="px-6 py-5 text-sm text-slate-500">
                        Nenhum chamado vinculado a este checklist.
                    </p>
                    <ul v-else class="divide-y divide-slate-100">
                        <li
                            v-for="chamado in checklist.chamados"
                            :key="chamado.id"
                            class="flex flex-wrap items-center gap-3 px-6 py-3.5"
                        >
                            <div class="min-w-0 flex-1">
                                <Link :href="`/chamados/${chamado.id}`" class="font-semibold text-slate-900 hover:text-brand">
                                    #{{ chamado.id }} · {{ chamado.titulo }}
                                </Link>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    {{ statusChamadoLabel(chamado.status) }} · {{ prioridadeLabel(chamado.prioridade) }} ·
                                    {{ chamado.unidade?.nome ?? '—' }}
                                </p>
                            </div>
                            <button
                                type="button"
                                class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                                @click="desvincularChamado(chamado)"
                            >
                                Desvincular
                            </button>
                        </li>
                    </ul>

                    <div class="border-t border-slate-100 bg-slate-50/40 px-6 py-4">
                        <p v-if="chamadosDisponiveis.length === 0" class="text-sm text-slate-500">
                            Não há outros chamados desta unidade disponíveis para vincular.
                        </p>
                        <form v-else class="flex flex-wrap items-end gap-3" @submit.prevent="vincularChamado">
                            <div class="min-w-0 flex-1">
                                <label for="chamado_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Vincular chamado
                                </label>
                                <select
                                    id="chamado_id"
                                    v-model="vincularForm.chamado_id"
                                    name="chamado_id"
                                    required
                                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/10"
                                >
                                    <option value="">Selecione um chamado</option>
                                    <option v-for="chamado in chamadosDisponiveis" :key="chamado.id" :value="chamado.id">
                                        #{{ chamado.id }} · {{ chamado.titulo }} ({{ chamado.setor?.nome ?? '—' }})
                                    </option>
                                </select>
                                <FieldError :message="vincularForm.errors.chamado_id" />
                            </div>
                            <button
                                type="submit"
                                :disabled="vincularForm.processing"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                Vincular
                            </button>
                        </form>
                    </div>
                </section>
            </div>

            <aside class="space-y-6">
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Informações</h2>
                    </div>
                    <dl class="divide-y divide-slate-100 text-sm">
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Tipo</dt>
                            <dd class="font-semibold text-slate-900">{{ checklist.tipo_checklist?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Unidade</dt>
                            <dd class="font-semibold text-slate-900">{{ checklist.unidade?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Setor</dt>
                            <dd class="font-semibold text-slate-900">{{ checklist.setor?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Área</dt>
                            <dd class="font-semibold text-slate-900">{{ checklist.area?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Criado por</dt>
                            <dd class="font-medium text-slate-700">{{ checklist.user?.name ?? 'Usuário removido' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Atualizado em</dt>
                            <dd class="font-medium text-slate-700">{{ formatDateTimeBR(checklist.updated_at) }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Ações</h2>

                    <button
                        v-if="pode('chamados')"
                        type="button"
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
                        @click="gerarChamado"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Gerar chamado
                    </button>

                    <Link
                        :href="`/checklists/${checklist.id}/editar`"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                    >
                        Editar checklist
                    </Link>

                    <button
                        type="button"
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50"
                        @click="removerChecklist"
                    >
                        Remover checklist
                    </button>
                </section>
            </aside>
        </div>
    </AppLayout>
</template>
