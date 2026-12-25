<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ChecklistGaleriaModal from '@/Components/ChecklistGaleriaModal.vue';
import ChecklistItensSection from '@/Components/ChecklistItensSection.vue';
import FieldError from '@/Components/FieldError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { usePermissions } from '@/composables/usePermissions';
import {
    formatDateBR,
    formatDateTimeBR,
    formatFileSize,
    prazoChecklistInfo,
    prioridadeLabel,
    statusChamadoLabel,
    statusChecklistClasses,
    statusChecklistLabel,
} from '@/utils/formatters';
import type {
    ChamadoItem,
    ChecklistAnexoItem,
    ChecklistItem,
    ChecklistItemEntry,
    ChecklistItemStatus,
    GaleriaAnexoEntry,
} from '@/types';

const ACCEPT_FILES = 'image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.zip';

const props = defineProps<{
    checklist: ChecklistItem;
    chamadosDisponiveis: ChamadoItem[];
}>();

const { pode } = usePermissions();
const { ask } = useConfirm();

const itens = computed(() => props.checklist.itens ?? []);
const anexosGerais = computed(() => props.checklist.anexos_gerais ?? []);
const anexosGeraisImagens = computed(() => anexosGerais.value.filter((anexo) => anexo.eh_imagem));
const anexosGeraisArquivos = computed(() => anexosGerais.value.filter((anexo) => !anexo.eh_imagem));
const totalItens = computed(() => itens.value.length);
const itensConcluidos = computed(() => itens.value.filter((item) => statusItem(item) === 'concluido').length);
const itensEmExecucao = computed(() => itens.value.filter((item) => statusItem(item) === 'em_execucao').length);
const itensEmAlerta = computed(() => itens.value.filter((item) => statusItem(item) === 'alerta').length);
const progresso = computed(() =>
    totalItens.value > 0 ? Math.round((itensConcluidos.value / totalItens.value) * 100) : 0,
);

const enviandoChecklistAnexo = ref(false);
const erroChecklistAnexo = ref<string | null>(null);
const checklistFileInput = ref<HTMLInputElement | null>(null);
const galeriaAnexoId = ref<number | null>(null);

const galeriaImagens = computed<GaleriaAnexoEntry[]>(() => {
    const lista: GaleriaAnexoEntry[] = [];

    for (const item of itens.value) {
        for (const anexo of item.anexos ?? []) {
            if (anexo.eh_imagem) {
                lista.push({
                    anexo,
                    origem: `Item: ${item.descricao}`,
                });
            }
        }
    }

    for (const anexo of anexosGeraisImagens.value) {
        lista.push({
            anexo,
            origem: 'Checklist geral',
        });
    }

    return lista;
});

const vincularForm = useForm({
    chamado_id: '' as number | '',
});

function statusItem(item: ChecklistItemEntry): ChecklistItemStatus {
    return item.status ?? (item.concluido ? 'concluido' : 'pendente');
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
    ask(
        {
            title: 'Gerar chamado',
            message: 'Gerar um chamado a partir deste checklist?',
            confirmLabel: 'Gerar chamado',
            danger: false,
        },
        () => {
            router.post(`/checklists/${props.checklist.id}/gerar-chamado`);
        },
    );
}

function copiarChecklist(): void {
    ask(
        {
            title: 'Copiar checklist',
            message: 'Criar uma cópia deste checklist?',
            confirmLabel: 'Criar cópia',
            danger: false,
        },
        () => {
            router.post(`/checklists/${props.checklist.id}/copiar`);
        },
    );
}

function removerChecklist(): void {
    ask(
        {
            title: 'Remover checklist',
            message: 'Remover este checklist? Esta ação não pode ser desfeita.',
            confirmLabel: 'Remover checklist',
        },
        () => {
            router.delete(`/checklists/${props.checklist.id}`);
        },
    );
}

function primeiraMensagemErro(errors: Record<string, string>): string {
    return Object.values(errors)[0] ?? 'Não foi possível enviar o arquivo.';
}

function abrirSeletorAnexoChecklist(): void {
    checklistFileInput.value?.click();
}

function enviarAnexosChecklist(event: Event): void {
    const input = event.target as HTMLInputElement;
    const files = input.files ? Array.from(input.files) : [];

    if (files.length === 0) {
        return;
    }

    erroChecklistAnexo.value = null;

    router.post(
        `/checklists/${props.checklist.id}/anexos`,
        { arquivos: files },
        {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => {
                enviandoChecklistAnexo.value = true;
            },
            onError: (errors) => {
                erroChecklistAnexo.value = primeiraMensagemErro(errors);
            },
            onFinish: () => {
                enviandoChecklistAnexo.value = false;
                input.value = '';
            },
        },
    );
}

function removerAnexo(anexo: ChecklistAnexoItem): void {
    ask(
        {
            title: 'Remover arquivo',
            message: `Remover o arquivo "${anexo.nome_original}"?`,
            confirmLabel: 'Remover arquivo',
        },
        () => {
            if (galeriaAnexoId.value === anexo.id) {
                galeriaAnexoId.value = null;
            }

            router.delete(`/checklists/${props.checklist.id}/anexos/${anexo.id}`, {
                preserveScroll: true,
            });
        },
    );
}

function abrirGaleria(anexo: ChecklistAnexoItem): void {
    galeriaAnexoId.value = anexo.id;
}
</script>

<template>
    <AppLayout :title="`Checklist #${checklist.id}`">
        <div class="mb-6">
            <Link href="/checklists" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition hover:text-brand">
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
                <p class="mt-1 text-sm text-slate-600">
                    {{ checklist.unidade?.nome ?? '—' }} · {{ checklist.setor?.nome ?? '—' }} · criado por
                    {{ checklist.user?.name ?? 'usuário removido' }} em {{ formatDateTimeBR(checklist.created_at) }}
                </p>
            </div>

            <div class="flex w-full items-center gap-2 sm:w-auto">
                <button
                    type="button"
                    class="inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-brand/10 sm:flex-initial sm:gap-2 sm:px-4"
                    @click="copiarChecklist"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                    </svg>
                    Copiar
                </button>

                <Link
                    :href="`/checklists/${checklist.id}/editar`"
                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 sm:flex-initial sm:gap-2 sm:px-4"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                    </svg>
                    Editar
                </Link>

                <Link
                    href="/checklists"
                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 sm:flex-initial sm:gap-2 sm:px-4"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Voltar
                </Link>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section v-if="checklist.descricao" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Descrição</h2>
                    </div>
                    <p class="whitespace-pre-line px-6 py-5 text-sm leading-7 text-slate-700">{{ checklist.descricao }}</p>
                </section>

                <ChecklistItensSection
                    :checklist-id="checklist.id"
                    :itens="itens"
                    :itens-concluidos="itensConcluidos"
                    :itens-em-execucao="itensEmExecucao"
                    :itens-em-alerta="itensEmAlerta"
                    :progresso="progresso"
                    @abrir-galeria="abrirGaleria"
                />

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <div>
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Fotos e arquivos do checklist</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Anexe evidências, fotos ou documentos gerais relacionados a este checklist.
                            </p>
                        </div>

                        <div>
                            <input
                                ref="checklistFileInput"
                                type="file"
                                multiple
                                :accept="ACCEPT_FILES"
                                class="hidden"
                                @change="enviarAnexosChecklist"
                            >
                            <button
                                type="button"
                                :disabled="enviandoChecklistAnexo"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-brand/20 bg-brand-light/70 px-3.5 py-2 text-xs font-semibold text-brand transition hover:bg-brand-light focus:outline-none focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60"
                                @click="abrirSeletorAnexoChecklist"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                </svg>
                                {{ enviandoChecklistAnexo ? 'Enviando...' : 'Adicionar fotos ou arquivos' }}
                            </button>
                        </div>
                    </div>

                    <div v-if="erroChecklistAnexo" class="px-6 pt-3">
                        <FieldError :message="erroChecklistAnexo" />
                    </div>

                    <p v-if="anexosGerais.length === 0" class="px-6 py-5 text-sm text-slate-500">
                        Nenhuma foto ou arquivo anexado a este checklist.
                    </p>
                    <div v-else class="space-y-4 p-6">
                        <div v-if="anexosGeraisImagens.length > 0" class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                            <div
                                v-for="anexo in anexosGeraisImagens"
                                :key="anexo.id"
                                class="group overflow-hidden rounded-xl border border-slate-200 bg-slate-50 shadow-xs"
                            >
                                <div class="relative aspect-4/3 overflow-hidden bg-slate-100">
                                    <button
                                        type="button"
                                        class="block h-full w-full cursor-pointer focus:outline-none focus:ring-2 focus:ring-inset focus:ring-brand"
                                        :title="anexo.nome_original"
                                        :aria-label="`Ampliar imagem ${anexo.nome_original}`"
                                        @click="abrirGaleria(anexo)"
                                    >
                                        <img
                                            :src="anexo.url"
                                            :alt="anexo.nome_original"
                                            class="h-full w-full object-cover transition group-hover:scale-105"
                                        >
                                    </button>
                                    <button
                                        type="button"
                                        class="absolute right-1.5 top-1.5 inline-flex h-6 w-6 cursor-pointer items-center justify-center rounded-full bg-slate-900/70 text-white transition hover:bg-red-600"
                                        title="Remover foto"
                                        aria-label="Remover foto"
                                        @click="removerAnexo(anexo)"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                                <div class="flex items-center justify-between gap-2 px-2.5 py-2">
                                    <p class="truncate text-xs font-medium text-slate-700" :title="anexo.nome_original">
                                        {{ anexo.nome_original }}
                                    </p>
                                    <a
                                        :href="`${anexo.url}?download=1`"
                                        class="shrink-0 text-[11px] font-semibold text-brand hover:underline"
                                    >
                                        Baixar
                                    </a>
                                </div>
                            </div>
                        </div>

                        <ul v-if="anexosGeraisArquivos.length > 0" class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                            <li
                                v-for="anexo in anexosGeraisArquivos"
                                :key="anexo.id"
                                class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm"
                            >
                                <svg class="h-5 w-5 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                                <div class="min-w-0 flex-1">
                                    <a
                                        :href="anexo.url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="block truncate font-medium text-slate-800 hover:text-brand hover:underline"
                                    >
                                        {{ anexo.nome_original }}
                                    </a>
                                    <p class="text-xs text-slate-500">{{ formatFileSize(anexo.tamanho) }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a
                                        :href="`${anexo.url}?download=1`"
                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50"
                                    >
                                        Baixar
                                    </a>
                                    <button
                                        type="button"
                                        class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                                        @click="removerAnexo(anexo)"
                                    >
                                        Remover
                                    </button>
                                </div>
                            </li>
                        </ul>
                    </div>
                </section>

                <section v-if="pode('chamados')" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <div>
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Chamados vinculados</h2>
                            <p class="mt-1 text-xs text-slate-500">Um checklist pode estar ligado a um ou mais chamados.</p>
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
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ statusChamadoLabel(chamado.status) }} · {{ prioridadeLabel(chamado.prioridade) }} ·
                                    {{ chamado.unidade?.nome ?? '—' }}
                                </p>
                            </div>
                            <button
                                type="button"
                                class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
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
                            <dt class="text-slate-600">Tipo</dt>
                            <dd class="font-semibold text-slate-900">{{ checklist.tipo_checklist?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-600">Unidade</dt>
                            <dd class="font-semibold text-slate-900">{{ checklist.unidade?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-600">Setor</dt>
                            <dd class="font-semibold text-slate-900">{{ checklist.setor?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-600">Área</dt>
                            <dd class="font-semibold text-slate-900">{{ checklist.area?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-600">Data fim</dt>
                            <dd class="text-right">
                                <template v-if="checklist.data_fim">
                                    <span class="font-semibold text-slate-900">{{ formatDateBR(checklist.data_fim) }}</span>
                                    <p
                                        v-if="prazoChecklistInfo(checklist.data_fim, checklist.status)"
                                        class="text-xs"
                                        :class="prazoChecklistInfo(checklist.data_fim, checklist.status)?.classes"
                                    >
                                        {{ prazoChecklistInfo(checklist.data_fim, checklist.status)?.texto }}
                                    </p>
                                </template>
                                <span v-else class="text-slate-500">—</span>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-600">Criado por</dt>
                            <dd class="font-medium text-slate-700">{{ checklist.user?.name ?? 'Usuário removido' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-600">Atualizado em</dt>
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

        <ChecklistGaleriaModal v-model="galeriaAnexoId" :imagens="galeriaImagens" />
    </AppLayout>
</template>
