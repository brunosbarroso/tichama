<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { useConfirm } from '@/composables/useConfirm';
import { formatDateBR } from '@/utils/formatters';
import type { PaginatedData, SetorItem, UnidadeItem } from '@/types';

const props = defineProps<{
    setores: PaginatedData<SetorItem>;
    unidades: UnidadeItem[];
    filtros: {
        q: string;
        unidade: number | null;
    };
}>();

const { ask } = useConfirm();

const busca = ref(props.filtros.q ?? '');
const unidade = ref<string | number>(props.filtros.unidade ?? '');

watch(
    () => props.filtros,
    (novosFiltros) => {
        busca.value = novosFiltros.q ?? '';
        unidade.value = novosFiltros.unidade ?? '';
    },
);

const temFiltrosAtivos = computed(() => Boolean(props.filtros.q || props.filtros.unidade));

function aplicarFiltros(): void {
    const params: Record<string, string | number> = {};

    if (busca.value.trim()) {
        params.q = busca.value.trim();
    }
    if (unidade.value) {
        params.unidade = unidade.value;
    }

    router.get('/setores', params, {
        preserveState: true,
        replace: true,
    });
}

function limparFiltros(): void {
    busca.value = '';
    unidade.value = '';
    router.get('/setores', {}, { preserveState: true, replace: true });
}

function excluir(setor: SetorItem): void {
    ask(
        { title: 'Excluir setor', message: `Excluir o setor ${setor.nome}?`, confirmLabel: 'Excluir' },
        () => {
            router.delete(`/setores/${setor.id}`, {
                preserveScroll: true,
            });
        },
    );
}
</script>

<template>
    <AppLayout title="Setores">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Setores</h1>
                <p class="mt-1 text-sm text-slate-500">Cada setor pertence a uma unidade e é usado na abertura dos chamados.</p>
            </div>

            <Link
                href="/setores/create"
                class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Novo setor
            </Link>
        </div>

        <FiltroBuscaForm
            id="setores"
            v-model:busca="busca"
            placeholder="Nome do setor"
            :tem-filtros="temFiltrosAtivos"
            @submit="aplicarFiltros"
            @limpar="limparFiltros"
        >
            <div class="lg:min-w-44">
                <label for="filtro-setores-unidade" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Unidade
                </label>
                <select
                    id="filtro-setores-unidade"
                    v-model="unidade"
                    name="unidade"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
                    <option value="">Todas as unidades</option>
                    <option v-for="item in unidades" :key="item.id" :value="item.id">{{ item.nome }}</option>
                </select>
            </div>
        </FiltroBuscaForm>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="setores.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhum setor encontrado</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre um setor e vincule-o a uma unidade.</p>
                <Link
                    href="/setores/create"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar setor
                </Link>
            </div>

            <template v-else>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Setor</th>
                                <th scope="col" class="px-5 py-3.5">Unidade</th>
                                <th scope="col" class="px-5 py-3.5">Chamados</th>
                                <th scope="col" class="px-5 py-3.5">Criado em</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="setor in setores.data" :key="setor.id" class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ setor.nome }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        {{ setor.unidade?.nome ?? '—' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ setor.chamados_count ?? 0 }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ formatDateBR(setor.created_at) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="`/setores/${setor.id}/edit`"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </Link>

                                        <button
                                            type="button"
                                            class="inline-flex cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-50"
                                            @click="excluir(setor)"
                                        >
                                            Excluir
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="setores.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination :links="setores.links" :from="setores.from" :to="setores.to" :total="setores.total" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
