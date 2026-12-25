<script setup lang="ts">
import { nextTick, reactive, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import FieldError from '@/Components/FieldError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { formatFileSize } from '@/utils/formatters';
import type { ChecklistAnexoItem, ChecklistItemEntry, ChecklistItemStatus } from '@/types';

const ACCEPT_FILES = 'image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.zip';

const props = defineProps<{
    checklistId: number;
    itens: ChecklistItemEntry[];
    itensConcluidos: number;
    itensEmExecucao: number;
    itensEmAlerta: number;
    progresso: number;
}>();

const emit = defineEmits<{
    'abrir-galeria': [anexo: ChecklistAnexoItem];
}>();

const { ask } = useConfirm();

const observacoes = reactive<Record<number, string>>({});
const salvandoObservacao = reactive<Record<number, boolean>>({});
const enviandoItemAnexo = reactive<Record<number, boolean>>({});
const erroItemAnexo = reactive<Record<number, string | null>>({});

watch(
    () => props.itens,
    (lista) => {
        for (const item of lista ?? []) {
            observacoes[item.id] = item.observacao ?? '';
        }
    },
    { immediate: true, deep: true },
);

const novoItemForm = useForm({
    descricao: '',
});

function statusItem(item: ChecklistItemEntry): ChecklistItemStatus {
    return item.status ?? (item.concluido ? 'concluido' : 'pendente');
}

function observacaoAlterada(item: ChecklistItemEntry): boolean {
    return (observacoes[item.id] ?? '').trim() !== (item.observacao ?? '').trim();
}

function focarObservacao(itemId: number): void {
    nextTick(() => {
        const input = document.getElementById(`observacao-item-${itemId}`) as HTMLInputElement | null;
        input?.focus();
    });
}

function definirStatusItem(item: ChecklistItemEntry, alvo: 'concluido' | 'em_execucao' | 'alerta'): void {
    const atual = statusItem(item);
    const proximoStatus: ChecklistItemStatus = atual === alvo ? 'pendente' : alvo;
    const payload: Record<string, string | null> = { status: proximoStatus };

    if (observacaoAlterada(item)) {
        payload.observacao = (observacoes[item.id] ?? '').trim() || null;
    }

    router.patch(`/checklists/${props.checklistId}/itens/${item.id}`, payload, {
        preserveScroll: true,
        onSuccess: () => {
            if ((proximoStatus === 'em_execucao' || proximoStatus === 'alerta') && !(observacoes[item.id] ?? '').trim()) {
                focarObservacao(item.id);
            }
        },
    });
}

function salvarObservacao(item: ChecklistItemEntry): void {
    router.patch(
        `/checklists/${props.checklistId}/itens/${item.id}`,
        { observacao: observacoes[item.id] ?? '' },
        {
            preserveScroll: true,
            onStart: () => {
                salvandoObservacao[item.id] = true;
            },
            onFinish: () => {
                salvandoObservacao[item.id] = false;
            },
        },
    );
}

function removerItem(item: ChecklistItemEntry): void {
    ask(
        {
            title: 'Remover item',
            message: `Remover o item "${item.descricao}"? Esta ação não pode ser desfeita.`,
            confirmLabel: 'Remover item',
        },
        () => {
            router.delete(`/checklists/${props.checklistId}/itens/${item.id}`, {
                preserveScroll: true,
            });
        },
    );
}

function adicionarItem(): void {
    novoItemForm.post(`/checklists/${props.checklistId}/itens`, {
        preserveScroll: true,
        onSuccess: () => novoItemForm.reset(),
    });
}

function primeiraMensagemErro(errors: Record<string, string>): string {
    return Object.values(errors)[0] ?? 'Não foi possível enviar o arquivo.';
}

function abrirSeletorAnexoItem(itemId: number): void {
    const input = document.getElementById(`anexo-item-${itemId}`) as HTMLInputElement | null;
    input?.click();
}

function enviarAnexosItem(item: ChecklistItemEntry, event: Event): void {
    const input = event.target as HTMLInputElement;
    const files = input.files ? Array.from(input.files) : [];

    if (files.length === 0) {
        return;
    }

    erroItemAnexo[item.id] = null;

    router.post(
        `/checklists/${props.checklistId}/itens/${item.id}/anexos`,
        { arquivos: files },
        {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => {
                enviandoItemAnexo[item.id] = true;
            },
            onError: (errors) => {
                erroItemAnexo[item.id] = primeiraMensagemErro(errors);
            },
            onFinish: () => {
                enviandoItemAnexo[item.id] = false;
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
            router.delete(`/checklists/${props.checklistId}/anexos/${anexo.id}`, {
                preserveScroll: true,
            });
        },
    );
}
</script>

<template>
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Itens de verificação</h2>
                <p class="mt-1 text-xs text-slate-500">
                    {{ itensConcluidos }} de {{ itens.length }}
                    {{ itens.length === 1 ? 'item concluído' : 'itens concluídos' }}
                    <template v-if="itensEmExecucao > 0">
                        · <span class="font-medium text-amber-700">{{ itensEmExecucao }} em execução</span>
                    </template>
                    <template v-if="itensEmAlerta > 0">
                        · <span class="font-medium text-red-600">{{ itensEmAlerta }} em alerta</span>
                    </template>
                </p>
            </div>

            <div class="flex items-center gap-2">
                <div class="h-2 w-28 overflow-hidden rounded-full bg-slate-200" aria-hidden="true">
                    <div class="h-full rounded-full bg-brand transition-all" :style="{ width: `${progresso}%` }"></div>
                </div>
                <span class="text-xs font-semibold text-slate-700">{{ progresso }}%</span>
            </div>
        </div>

        <p v-if="itens.length === 0" class="px-6 py-6 text-sm text-slate-500">
            Nenhum item cadastrado ainda. Adicione o primeiro item abaixo.
        </p>
        <ul v-else class="divide-y divide-slate-100">
            <li
                v-for="item in itens"
                :key="item.id"
                class="px-4 py-4 transition sm:px-6"
                :class="{
                    'bg-red-50/30': statusItem(item) === 'alerta',
                    'bg-amber-50/30': statusItem(item) === 'em_execucao',
                }"
            >
                <div class="flex flex-wrap items-start gap-2.5 sm:flex-nowrap sm:gap-3">
                    <div class="order-2 flex shrink-0 items-center gap-1.5 sm:order-1">
                        <button
                            type="button"
                            class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border transition focus:outline-none focus:ring-4 focus:ring-emerald-500/15 sm:h-8 sm:w-8"
                            :class="
                                statusItem(item) === 'concluido'
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-600'
                                    : 'border-slate-200 bg-white text-slate-500 hover:border-emerald-300 hover:text-emerald-600'
                            "
                            :title="statusItem(item) === 'concluido' ? 'Reabrir item' : 'Concluir item'"
                            :aria-label="statusItem(item) === 'concluido' ? 'Reabrir item' : 'Concluir item'"
                            :aria-pressed="statusItem(item) === 'concluido'"
                            @click="definirStatusItem(item, 'concluido')"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                        </button>

                        <button
                            type="button"
                            class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border transition focus:outline-none focus:ring-4 focus:ring-amber-500/15 sm:h-8 sm:w-8"
                            :class="
                                statusItem(item) === 'em_execucao'
                                    ? 'border-amber-200 bg-amber-50 text-amber-600'
                                    : 'border-slate-200 bg-white text-slate-500 hover:border-amber-300 hover:text-amber-600'
                            "
                            :title="
                                statusItem(item) === 'em_execucao'
                                    ? 'Remover status em execução'
                                    : 'Marcar como em execução / aguardando'
                            "
                            :aria-label="
                                statusItem(item) === 'em_execucao'
                                    ? 'Remover status em execução'
                                    : 'Marcar como em execução / aguardando'
                            "
                            :aria-pressed="statusItem(item) === 'em_execucao'"
                            @click="definirStatusItem(item, 'em_execucao')"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </button>

                        <button
                            type="button"
                            class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border transition focus:outline-none focus:ring-4 focus:ring-red-500/15 sm:h-8 sm:w-8"
                            :class="
                                statusItem(item) === 'alerta'
                                    ? 'border-red-200 bg-red-50 text-red-600'
                                    : 'border-slate-200 bg-white text-slate-500 hover:border-red-300 hover:text-red-600'
                            "
                            :title="statusItem(item) === 'alerta' ? 'Remover alerta' : 'Definir alerta'"
                            :aria-label="statusItem(item) === 'alerta' ? 'Remover alerta' : 'Definir alerta'"
                            :aria-pressed="statusItem(item) === 'alerta'"
                            @click="definirStatusItem(item, 'alerta')"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                            </svg>
                        </button>
                    </div>

                    <div class="order-1 w-full min-w-0 sm:order-2 sm:w-auto sm:flex-1 sm:pt-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p
                                class="text-sm"
                                :class="
                                    statusItem(item) === 'concluido'
                                        ? 'text-slate-500 line-through'
                                        : statusItem(item) === 'alerta' || statusItem(item) === 'em_execucao'
                                          ? 'font-medium text-slate-800'
                                          : 'text-slate-700'
                                "
                            >
                                {{ item.descricao }}
                            </p>

                            <span
                                v-if="statusItem(item) === 'em_execucao'"
                                class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800"
                            >
                                Em execução / Aguardando
                            </span>
                            <span
                                v-else-if="statusItem(item) === 'alerta'"
                                class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700"
                            >
                                Alerta
                            </span>
                        </div>
                    </div>

                    <div class="order-3 ml-auto flex shrink-0 items-center gap-1 sm:ml-0">
                        <input
                            :id="`anexo-item-${item.id}`"
                            type="file"
                            multiple
                            :accept="ACCEPT_FILES"
                            class="hidden"
                            @change="enviarAnexosItem(item, $event)"
                        >
                        <button
                            type="button"
                            :disabled="enviandoItemAnexo[item.id]"
                            class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-lg border px-2.5 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-50 sm:h-8 sm:px-2"
                            :class="
                                (item.anexos?.length ?? 0) > 0
                                    ? 'border-brand/25 bg-brand-light/70 text-brand hover:bg-brand-light'
                                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700'
                            "
                            title="Adicionar fotos ou arquivos ao item"
                            aria-label="Adicionar fotos ou arquivos ao item"
                            @click="abrirSeletorAnexoItem(item.id)"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                            </svg>
                            <span v-if="enviandoItemAnexo[item.id]">...</span>
                            <span v-else-if="(item.anexos?.length ?? 0) > 0">{{ item.anexos?.length }}</span>
                        </button>

                        <button
                            type="button"
                            class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-4 focus:ring-red-100 sm:h-8 sm:w-8"
                            title="Remover item"
                            aria-label="Remover item"
                            @click="removerItem(item)"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <form class="mt-2.5 flex flex-wrap items-center gap-2 sm:pl-[7.25rem]" @submit.prevent="salvarObservacao(item)">
                    <label :for="`observacao-item-${item.id}`" class="sr-only">Observação do item</label>
                    <input
                        :id="`observacao-item-${item.id}`"
                        v-model="observacoes[item.id]"
                        type="text"
                        maxlength="2000"
                        :placeholder="
                            statusItem(item) === 'em_execucao'
                                ? 'Descreva o que está em execução ou aguardando...'
                                : statusItem(item) === 'alerta'
                                  ? 'Descreva o motivo do alerta...'
                                  : 'Observação do item (opcional)...'
                        "
                        class="block min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 shadow-xs outline-none transition placeholder:text-slate-500 focus:border-brand focus:ring-2 focus:ring-brand/10"
                    >
                    <button
                        type="submit"
                        :disabled="salvandoObservacao[item.id] || !observacaoAlterada(item)"
                        class="inline-flex cursor-pointer items-center rounded-lg border px-3 py-1.5 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-50"
                        :class="
                            observacaoAlterada(item)
                                ? 'border-brand bg-brand text-white hover:bg-brand-dark'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                        "
                    >
                        {{ salvandoObservacao[item.id] ? 'Salvando...' : 'Salvar' }}
                    </button>
                </form>

                <FieldError :message="erroItemAnexo[item.id]" class="sm:pl-[7.25rem]" />

                <div
                    v-if="(item.anexos?.length ?? 0) > 0"
                    class="mt-2.5 flex flex-wrap items-center gap-2 sm:pl-[7.25rem]"
                >
                    <template v-for="anexo in item.anexos" :key="anexo.id">
                        <div
                            v-if="anexo.eh_imagem"
                            class="group relative h-14 w-14 overflow-hidden rounded-lg border border-slate-200 bg-slate-50 shadow-xs"
                        >
                            <button
                                type="button"
                                class="block h-full w-full cursor-pointer focus:outline-none focus:ring-2 focus:ring-inset focus:ring-brand"
                                :title="anexo.nome_original"
                                :aria-label="`Ampliar imagem ${anexo.nome_original}`"
                                @click="emit('abrir-galeria', anexo)"
                            >
                                <img
                                    :src="anexo.url"
                                    :alt="anexo.nome_original"
                                    class="h-full w-full object-cover transition group-hover:scale-105"
                                >
                            </button>
                            <button
                                type="button"
                                class="absolute right-0.5 top-0.5 inline-flex h-5 w-5 cursor-pointer items-center justify-center rounded-full bg-slate-900/70 text-white opacity-90 transition hover:bg-red-600"
                                title="Remover foto"
                                aria-label="Remover foto"
                                @click="removerAnexo(anexo)"
                            >
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div
                            v-else
                            class="inline-flex max-w-xs items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-700"
                        >
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                            <a
                                :href="anexo.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="truncate font-medium hover:text-brand hover:underline"
                                :title="anexo.nome_original"
                            >
                                {{ anexo.nome_original }}
                            </a>
                            <span class="shrink-0 text-[11px] text-slate-500">({{ formatFileSize(anexo.tamanho) }})</span>
                            <button
                                type="button"
                                class="ml-0.5 inline-flex h-4 w-4 shrink-0 cursor-pointer items-center justify-center rounded text-slate-500 transition hover:text-red-600"
                                title="Remover arquivo"
                                aria-label="Remover arquivo"
                                @click="removerAnexo(anexo)"
                            >
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>
            </li>
        </ul>

        <form class="border-t border-slate-100 bg-slate-50/40 px-6 py-4" @submit.prevent="adicionarItem">
            <div class="flex flex-wrap items-center gap-3">
                <label for="novo-item-descricao" class="sr-only">Novo item de verificação</label>
                <input
                    id="novo-item-descricao"
                    v-model="novoItemForm.descricao"
                    name="descricao"
                    type="text"
                    required
                    maxlength="255"
                    placeholder="Novo item de verificação"
                    :aria-invalid="Boolean(novoItemForm.errors.descricao)"
                    aria-describedby="novo-item-erro"
                    class="block min-w-0 flex-1 rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:ring-4 focus:ring-brand/10"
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
            <FieldError id="novo-item-erro" :message="novoItemForm.errors.descricao" />
        </form>
    </section>
</template>
