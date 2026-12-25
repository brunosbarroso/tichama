import { reactive } from 'vue';

export interface ConfirmOptions {
    title?: string;
    message: string;
    confirmLabel?: string;
    cancelLabel?: string;
    danger?: boolean;
}

interface ConfirmState {
    open: boolean;
    title: string;
    message: string;
    confirmLabel: string;
    cancelLabel: string;
    danger: boolean;
    onConfirm: (() => void) | null;
}

const state = reactive<ConfirmState>({
    open: false,
    title: '',
    message: '',
    confirmLabel: 'Confirmar',
    cancelLabel: 'Cancelar',
    danger: true,
    onConfirm: null,
});

/**
 * Estado compartilhado do diálogo de confirmação acessível.
 *
 * O ConfirmDialog é montado uma única vez no AppLayout; qualquer página pode
 * solicitar uma confirmação com ask({...}, callback).
 */
export function useConfirm() {
    function ask(options: ConfirmOptions, onConfirm: () => void): void {
        state.title = options.title ?? 'Confirmar ação';
        state.message = options.message;
        state.confirmLabel = options.confirmLabel ?? 'Confirmar';
        state.cancelLabel = options.cancelLabel ?? 'Cancelar';
        state.danger = options.danger ?? true;
        state.onConfirm = onConfirm;
        state.open = true;
    }

    function confirm(): void {
        const callback = state.onConfirm;
        state.open = false;
        state.onConfirm = null;
        callback?.();
    }

    function cancel(): void {
        state.open = false;
        state.onConfirm = null;
    }

    return { state, ask, confirm, cancel };
}
