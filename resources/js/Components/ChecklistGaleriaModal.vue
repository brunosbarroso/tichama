<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import type { GaleriaAnexoEntry } from '@/types';

const props = defineProps<{
    imagens: GaleriaAnexoEntry[];
    modelValue: number | null;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: number | null];
}>();

const dialogRef = ref<HTMLElement | null>(null);
const fecharRef = ref<HTMLButtonElement | null>(null);
let previouslyFocused: HTMLElement | null = null;
let previousBodyOverflow = '';

const indice = computed(() =>
    props.modelValue === null ? -1 : props.imagens.findIndex((entry) => entry.anexo.id === props.modelValue),
);

const atual = computed<GaleriaAnexoEntry | null>(() => (indice.value >= 0 ? props.imagens[indice.value] : null));

function fechar(): void {
    emit('update:modelValue', null);
}

function abrir(id: number): void {
    emit('update:modelValue', id);
}

function navegar(direcao: -1 | 1): void {
    const total = props.imagens.length;
    if (total <= 1 || indice.value < 0) {
        return;
    }

    const proximoIndice = (indice.value + direcao + total) % total;
    emit('update:modelValue', props.imagens[proximoIndice].anexo.id);
}

function onDocumentKeydown(event: KeyboardEvent): void {
    if (!atual.value) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        fechar();
    } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        navegar(-1);
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        navegar(1);
    }
}

function onDialogKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Tab' || !dialogRef.value) {
        return;
    }

    const focusables = Array.from(
        dialogRef.value.querySelectorAll<HTMLElement>('button:not([disabled]), a[href]'),
    ).filter((element) => element.offsetParent !== null);

    if (focusables.length === 0) {
        event.preventDefault();
        return;
    }

    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const active = document.activeElement as HTMLElement | null;

    if (event.shiftKey && active === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
    }
}

watch(
    () => Boolean(atual.value),
    async (aberta) => {
        if (aberta) {
            previouslyFocused = document.activeElement as HTMLElement | null;
            previousBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            document.addEventListener('keydown', onDocumentKeydown);
            await nextTick();
            fecharRef.value?.focus();
        } else {
            document.removeEventListener('keydown', onDocumentKeydown);
            document.body.style.overflow = previousBodyOverflow;
            previouslyFocused?.focus?.();
            previouslyFocused = null;
        }
    },
);

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onDocumentKeydown);
    document.body.style.overflow = previousBodyOverflow;
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="atual"
            ref="dialogRef"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/85 p-2 backdrop-blur-xs sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Visualização de imagens do checklist"
            @click.self="fechar"
            @keydown="onDialogKeydown"
        >
            <div class="relative flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-4 py-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ atual.anexo.nome_original }}</p>
                            <span
                                v-if="imagens.length > 1"
                                class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600"
                            >
                                {{ indice + 1 }} / {{ imagens.length }}
                            </span>
                        </div>
                        <p class="truncate text-xs text-slate-500">{{ atual.origem }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <a
                            :href="`${atual.anexo.url}?download=1`"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Baixar
                        </a>
                        <button
                            ref="fecharRef"
                            type="button"
                            class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-brand/10"
                            aria-label="Fechar visualização"
                            @click="fechar"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="relative flex min-h-64 flex-1 items-center justify-center bg-slate-950/5 px-2 py-3 sm:min-h-72 sm:px-12 sm:py-4">
                    <button
                        v-if="imagens.length > 1"
                        type="button"
                        class="absolute left-3 top-1/2 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-white/90 text-slate-700 shadow-md ring-1 ring-slate-200 transition hover:bg-white hover:text-brand focus:outline-none focus:ring-4 focus:ring-brand/20"
                        title="Imagem anterior"
                        aria-label="Imagem anterior"
                        @click="navegar(-1)"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>

                    <img
                        :src="atual.anexo.url"
                        :alt="atual.anexo.nome_original"
                        class="max-h-[66vh] max-w-full rounded-lg object-contain"
                    >

                    <button
                        v-if="imagens.length > 1"
                        type="button"
                        class="absolute right-3 top-1/2 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-white/90 text-slate-700 shadow-md ring-1 ring-slate-200 transition hover:bg-white hover:text-brand focus:outline-none focus:ring-4 focus:ring-brand/20"
                        title="Próxima imagem"
                        aria-label="Próxima imagem"
                        @click="navegar(1)"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                </div>

                <div
                    v-if="imagens.length > 1"
                    class="flex items-center gap-2 overflow-x-auto border-t border-slate-200 bg-slate-50 px-4 py-3"
                >
                    <button
                        v-for="entry in imagens"
                        :key="entry.anexo.id"
                        type="button"
                        class="relative h-14 w-14 shrink-0 cursor-pointer overflow-hidden rounded-lg border transition focus:outline-none focus:ring-4 focus:ring-brand/20"
                        :class="
                            entry.anexo.id === atual.anexo.id
                                ? 'border-brand ring-2 ring-brand ring-offset-1'
                                : 'border-slate-200 opacity-70 hover:opacity-100'
                        "
                        :title="`${entry.anexo.nome_original} (${entry.origem})`"
                        :aria-label="`Ver imagem ${entry.anexo.nome_original}`"
                        @click="abrir(entry.anexo.id)"
                    >
                        <img
                            :src="entry.anexo.url"
                            :alt="entry.anexo.nome_original"
                            class="h-full w-full object-cover"
                        >
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
