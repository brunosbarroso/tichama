<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import FiltroBuscaForm from '@/Components/FiltroBuscaForm.vue';
import { useConfirm } from '@/composables/useConfirm';
import { usePermissions } from '@/composables/usePermissions';
import { formatDateBR } from '@/utils/formatters';
import type { PaginatedData, UnidadeItem } from '@/types';

const props = defineProps<{
    unidades: PaginatedData<UnidadeItem>;
    filtros: {
        q: string;
    };
}>();

const { pode } = usePermissions();
const { ask } = useConfirm();
const busca = ref(props.filtros.q ?? '');

watch(
    () => props.filtros,
    (novosFiltros) => {
        busca.value = novosFiltros.q ?? '';
    },
);

const temFiltrosAtivos = computed(() => Boolean(props.filtros.q));

function aplicarFiltros(): void {
    const params: Record<string, string> = {};
    if (busca.value.trim()) {
        params.q = busca.value.trim();
    }
    router.get('/unidades', params, { preserveState: true, replace: true });
}

function limparFiltros(): void {
    busca.value = '';
    router.get('/unidades', {}, { preserveState: true, replace: true });
}

function excluir(unidade: UnidadeItem): void {
    ask(
        { title: 'Excluir unidade', message: `Excluir a unidade ${unidade.nome}?`, confirmLabel: 'Excluir' },
        () => {
            router.delete(`/unidades/${unidade.id}`, {
                preserveScroll: true,
            });
        },
    );
}
</script>

<template>
    <AppLayout title="Unidades">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Unidades</h1>
                <p class="mt-1 text-sm text-slate-500">Cadastre as unidades e vincule seus setores de atendimento.</p>
            </div>

            <Link
                href="/unidades/create"
                class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Nova unidade
            </Link>
        </div>

        <FiltroBuscaForm
            id="unidades"
            v-model:busca="busca"
            placeholder="Nome da unidade"
            :tem-filtros="temFiltrosAtivos"
            @submit="aplicarFiltros"
            @limpar="limparFiltros"
        />

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="unidades.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhuma unidade cadastrada</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre a primeira unidade para poder criar setores e chamados.</p>
                <Link
                    href="/unidades/create"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar unidade
                </Link>
            </div>

            <template v-else>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Unidade</th>
                                <th scope="col" class="px-5 py-3.5">Setores</th>
                                <th scope="col" class="px-5 py-3.5">Chamados</th>
                                <th scope="col" class="px-5 py-3.5">Criada em</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="unidade in unidades.data" :key="unidade.id" class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ unidade.nome }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <Link
                                        v-if="pode('setores')"
                                        :href="`/setores?unidade=${unidade.id}`"
                                        class="inline-flex items-center rounded-full bg-brand-light px-2.5 py-1 text-xs font-semibold text-brand transition hover:bg-brand/15"
                                    >
                                        {{ unidade.setores_count ?? 0 }} {{ unidade.setores_count === 1 ? 'setor' : 'setores' }}
                                    </Link>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ unidade.chamados_count ?? 0 }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ formatDateBR(unidade.created_at) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="`/unidades/${unidade.id}/edit`"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </Link>

                                        <button
                                            type="button"
                                            class="inline-flex cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-50"
                                            @click="excluir(unidade)"
                                        >
                                            Excluir
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="unidades.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination :links="unidades.links" :from="unidades.from" :to="unidades.to" :total="unidades.total" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
