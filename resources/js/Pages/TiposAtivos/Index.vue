<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { useConfirm } from '@/composables/useConfirm';
import { formatDateBR } from '@/utils/formatters';
import type { AreaItem, PaginatedData, TipoAtivoItem } from '@/types';

const props = defineProps<{
    tipos: PaginatedData<TipoAtivoItem>;
    areas: AreaItem[];
    filtros: {
        q: string;
        area: number | null;
    };
}>();

const { ask } = useConfirm();

const busca = ref(props.filtros.q ?? '');
const area = ref<string | number>(props.filtros.area ?? '');

watch(
    () => props.filtros,
    (novosFiltros) => {
        busca.value = novosFiltros.q ?? '';
        area.value = novosFiltros.area ?? '';
    },
);

const temFiltrosAtivos = computed(() => Boolean(props.filtros.q || props.filtros.area));

function aplicarFiltros(): void {
    const params: Record<string, string | number> = {};

    if (busca.value.trim()) {
        params.q = busca.value.trim();
    }
    if (area.value) {
        params.area = area.value;
    }

    router.get('/tipos-ativos', params, {
        preserveState: true,
        replace: true,
    });
}

function limparFiltros(): void {
    busca.value = '';
    area.value = '';
    router.get('/tipos-ativos', {}, { preserveState: true, replace: true });
}

function excluir(tipo: TipoAtivoItem): void {
    ask(
        { title: 'Excluir tipo de ativo', message: `Excluir o tipo ${tipo.nome}?`, confirmLabel: 'Excluir' },
        () => {
            router.delete(`/tipos-ativos/${tipo.id}`, {
                preserveScroll: true,
            });
        },
    );
}
</script>

<template>
    <AppLayout title="Tipos de ativo">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <Link href="/ativos" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Voltar para ativos
                </Link>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tipos de ativo</h1>
                <p class="mt-1 text-sm text-slate-500">Classifique os ativos por tipo dentro de cada área (computador, impressora, mobiliário etc.).</p>
            </div>

            <Link
                href="/tipos-ativos/create"
                class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Novo tipo
            </Link>
        </div>

        <FiltroBuscaForm
            id="tipos-ativos"
            v-model:busca="busca"
            placeholder="Nome do tipo"
            :tem-filtros="temFiltrosAtivos"
            @submit="aplicarFiltros"
            @limpar="limparFiltros"
        >
            <div class="lg:min-w-44">
                <label for="filtro-tipos-ativos-area" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Área
                </label>
                <select
                    id="filtro-tipos-ativos-area"
                    v-model="area"
                    name="area"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
                    <option value="">Todas as áreas</option>
                    <option v-for="item in areas" :key="item.id" :value="item.id">{{ item.nome }}</option>
                </select>
            </div>
        </FiltroBuscaForm>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="tipos.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhum tipo cadastrado</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre o primeiro tipo para poder classificar os ativos.</p>
                <Link
                    href="/tipos-ativos/create"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar tipo
                </Link>
            </div>

            <template v-else>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Tipo</th>
                                <th scope="col" class="px-5 py-3.5">Área</th>
                                <th scope="col" class="px-5 py-3.5">Ativos vinculados</th>
                                <th scope="col" class="px-5 py-3.5">Criado em</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="tipo in tipos.data" :key="tipo.id" class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ tipo.nome }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-brand-light px-2.5 py-1 text-xs font-semibold text-brand">
                                        {{ tipo.area?.nome ?? '—' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ tipo.ativos_count ?? 0 }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ formatDateBR(tipo.created_at) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="`/tipos-ativos/${tipo.id}/edit`"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </Link>

                                        <button
                                            type="button"
                                            class="inline-flex cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-50"
                                            @click="excluir(tipo)"
                                        >
                                            Excluir
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="tipos.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination :links="tipos.links" :from="tipos.from" :to="tipos.to" :total="tipos.total" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
