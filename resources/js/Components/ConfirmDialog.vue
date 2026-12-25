<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { useConfirm } from '@/composables/useConfirm';

const { state, confirm, cancel } = useConfirm();

const dialogRef = ref<HTMLElement | null>(null);
const cancelRef = ref<HTMLButtonElement | null>(null);
let previouslyFocused: HTMLElement | null = null;
let previousBodyOverflow = '';

function focusableElements(): HTMLElement[] {
    if (!dialogRef.value) {
        return [];
    }

    return Array.from(
        dialogRef.value.querySelectorAll<HTMLElement>(
            'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
    ).filter((element) => element.offsetParent !== null);
}

function onDocumentKeydown(event: KeyboardEvent): void {
    if (!state.open) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        cancel();
    }
}

function onDialogKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Tab') {
        return;
    }

    const focusables = focusableElements();
    if (focusables.length === 0) {
        event.preventDefault();
        return;
    }

    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const active = document.activeElement as HTMLElement | null;

    if (event.shiftKey && (active === first || active === dialogRef.value)) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
    }
}

watch(
    () => state.open,
    async (open) => {
        if (open) {
            previouslyFocused = document.activeElement as HTMLElement | null;
            previousBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            document.addEventListener('keydown', onDocumentKeydown);
            await nextTick();
            cancelRef.value?.focus();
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
            v-if="state.open"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
            @mousedown.self="cancel"
        >
            <div
                ref="dialogRef"
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="confirm-dialog-title"
                aria-describedby="confirm-dialog-description"
                tabindex="-1"
                class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl focus:outline-none"
                @keydown="onDialogKeydown"
            >
                <h2 id="confirm-dialog-title" class="text-lg font-semibold text-slate-900">
                    {{ state.title }}
                </h2>
                <p id="confirm-dialog-description" class="mt-2 text-sm leading-6 text-slate-600">
                    {{ state.message }}
                </p>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        ref="cancelRef"
                        type="button"
                        class="inline-flex cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-slate-200"
                        @click="cancel"
                    >
                        {{ state.cancelLabel }}
                    </button>
                    <button
                        type="button"
                        class="inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-lg transition focus:outline-none focus:ring-4"
                        :class="
                            state.danger
                                ? 'bg-red-600 shadow-red-600/20 hover:bg-red-700 focus:ring-red-200'
                                : 'bg-brand shadow-brand/25 hover:bg-brand-dark focus:ring-brand/30'
                        "
                        @click="confirm"
                    >
                        {{ state.confirmLabel }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
