import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { SharedPageProps } from '@/types';

export function usePermissions() {
    const page = usePage<SharedPageProps>();

    const user = computed(() => page.props.auth.user);
    const acessos = computed(() => new Set(user.value?.acessos ?? []));
    const modulosDisponiveis = computed(() => page.props.modulos.disponiveis ?? []);
    const moduloAtivo = computed(() => page.props.modulos.ativo ?? modulosDisponiveis.value[0]?.key ?? null);
    const currentRoute = computed(() => page.props.currentRoute ?? '');

    function pode(item: string): boolean {
        return acessos.value.has(item);
    }

    function podeQualquer(itens: string[]): boolean {
        return itens.some((item) => acessos.value.has(item));
    }

    function rotaAtiva(...patterns: string[]): boolean {
        const atual = currentRoute.value;

        if (!atual) {
            return false;
        }

        return patterns.some((pattern) => {
            if (pattern.endsWith('*')) {
                return atual.startsWith(pattern.slice(0, -1));
            }

            return atual === pattern;
        });
    }

    return {
        user,
        acessos,
        modulosDisponiveis,
        moduloAtivo,
        currentRoute,
        pode,
        podeQualquer,
        rotaAtiva,
    };
}
