<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import FiltroBuscaForm from '@/Components/FiltroBuscaForm.vue';
import { useConfirm } from '@/composables/useConfirm';
import { formatDateBR } from '@/utils/formatters';
import type { AreaItem, PaginatedData } from '@/types';

const props = defineProps<{
    areas: PaginatedData<AreaItem>;
    filtros: {
        q: string;
    };
}>();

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
    router.get('/areas', params, { preserveState: true, replace: true });
}

function limparFiltros(): void {
    busca.value = '';
    router.get('/areas', {}, { preserveState: true, replace: true });
}

function excluir(area: AreaItem): void {
    ask(
        { title: 'Excluir área', message: `Excluir a área ${area.nome}?`, confirmLabel: 'Excluir' },
        () => {
            router.delete(`/areas/${area.id}`, {
                preserveScroll: true,
            });
        },
    );
}
</script>

<template>
    <AppLayout title="Áreas">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Áreas</h1>
                <p class="mt-1 text-sm text-slate-500">Cadastre as áreas responsáveis pelos chamados, ativos e definições.</p>
            </div>

            <Link
                href="/areas/create"
                class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Nova área
            </Link>
        </div>

        <FiltroBuscaForm
            id="areas"
            v-model:busca="busca"
            placeholder="Nome ou slug da área"
            :tem-filtros="temFiltrosAtivos"
            @submit="aplicarFiltros"
            @limpar="limparFiltros"
        />

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="areas.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhuma área cadastrada</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre a primeira área para organizar chamados, ativos e definições.</p>
                <Link
                    href="/areas/create"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar área
                </Link>
            </div>

            <template v-else>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Área</th>
                                <th scope="col" class="px-5 py-3.5">Slug</th>
                                <th scope="col" class="px-5 py-3.5">Chamados</th>
                                <th scope="col" class="px-5 py-3.5">Ativos</th>
                                <th scope="col" class="px-5 py-3.5">Criada em</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="area in areas.data" :key="area.id" class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ area.nome }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ area.slug }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ area.chamados_count ?? 0 }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ area.ativos_count ?? 0 }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ formatDateBR(area.created_at) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="`/areas/${area.id}/edit`"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </Link>

                                        <button
                                            type="button"
                                            class="inline-flex cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-50"
                                            @click="excluir(area)"
                                        >
                                            Excluir
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="areas.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination :links="areas.links" :from="areas.from" :to="areas.to" :total="areas.total" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
