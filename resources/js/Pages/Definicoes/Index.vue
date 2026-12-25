<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { useConfirm } from '@/composables/useConfirm';
import { formatDateBR } from '@/utils/formatters';
import type { AreaItem, DefinicaoProblemaItem, PaginatedData } from '@/types';

const props = defineProps<{
    definicoes: PaginatedData<DefinicaoProblemaItem>;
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

    router.get('/definicoes', params, {
        preserveState: true,
        replace: true,
    });
}

function limparFiltros(): void {
    busca.value = '';
    area.value = '';
    router.get('/definicoes', {}, { preserveState: true, replace: true });
}

function excluir(definicao: DefinicaoProblemaItem): void {
    ask(
        { title: 'Excluir definição', message: `Excluir a definição ${definicao.nome}?`, confirmLabel: 'Excluir' },
        () => {
            router.delete(`/definicoes/${definicao.id}`, {
                preserveScroll: true,
            });
        },
    );
}
</script>

<template>
    <AppLayout title="Definições de problema">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Definições de problema</h1>
                <p class="mt-1 text-sm text-slate-500">Cadastre as definições disponíveis para cada área no atendimento dos chamados.</p>
            </div>

            <Link
                href="/definicoes/create"
                class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Nova definição
            </Link>
        </div>

        <FiltroBuscaForm
            id="definicoes"
            v-model:busca="busca"
            placeholder="Nome da definição"
            :tem-filtros="temFiltrosAtivos"
            @submit="aplicarFiltros"
            @limpar="limparFiltros"
        >
            <div class="lg:min-w-44">
                <label for="filtro-definicoes-area" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Área
                </label>
                <select
                    id="filtro-definicoes-area"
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
            <div v-if="definicoes.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhuma definição cadastrada</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre definições para que os técnicos possam classificar os problemas.</p>
                <Link
                    href="/definicoes/create"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar definição
                </Link>
            </div>

            <template v-else>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Definição</th>
                                <th scope="col" class="px-5 py-3.5">Área</th>
                                <th scope="col" class="px-5 py-3.5">Atendimentos</th>
                                <th scope="col" class="px-5 py-3.5">Criada em</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="definicao in definicoes.data" :key="definicao.id" class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ definicao.nome }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-brand-light px-2.5 py-1 text-xs font-semibold text-brand">
                                        {{ definicao.area?.nome ?? '—' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ definicao.atendimentos_count ?? 0 }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ formatDateBR(definicao.created_at) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="`/definicoes/${definicao.id}/edit`"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </Link>

                                        <button
                                            type="button"
                                            class="inline-flex cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-50"
                                            @click="excluir(definicao)"
                                        >
                                            Excluir
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="definicoes.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination :links="definicoes.links" :from="definicoes.from" :to="definicoes.to" :total="definicoes.total" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
