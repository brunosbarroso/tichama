<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import FiltroBuscaForm from '@/Components/FiltroBuscaForm.vue';
import { useConfirm } from '@/composables/useConfirm';
import type { MaterialItem, PaginatedData } from '@/types';

const props = defineProps<{
    materiais: PaginatedData<MaterialItem>;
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
    router.get('/materiais', params, { preserveState: true, replace: true });
}

function limparFiltros(): void {
    busca.value = '';
    router.get('/materiais', {}, { preserveState: true, replace: true });
}

function excluir(material: MaterialItem): void {
    ask(
        { title: 'Excluir material', message: `Excluir o material ${material.nome}?`, confirmLabel: 'Excluir' },
        () => {
            router.delete(`/materiais/${material.id}`, {
                preserveScroll: true,
            });
        },
    );
}
</script>

<template>
    <AppLayout title="Materiais">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Materiais</h1>
                <p class="mt-1 text-sm text-slate-500">Cadastre os insumos utilizados nos atendimentos de manutenção.</p>
            </div>

            <Link
                href="/materiais/create"
                class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Novo material
            </Link>
        </div>

        <FiltroBuscaForm
            id="materiais"
            v-model:busca="busca"
            placeholder="Nome, descrição ou unidade"
            :tem-filtros="temFiltrosAtivos"
            @submit="aplicarFiltros"
            @limpar="limparFiltros"
        />

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="materiais.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhum material cadastrado</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre os insumos que poderão ser informados nos atendimentos.</p>
                <Link
                    href="/materiais/create"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar material
                </Link>
            </div>

            <template v-else>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Material</th>
                                <th scope="col" class="px-5 py-3.5">Unidade</th>
                                <th scope="col" class="px-5 py-3.5">Tipos de ativo</th>
                                <th scope="col" class="px-5 py-3.5">Descrição</th>
                                <th scope="col" class="px-5 py-3.5">Atendimentos</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="material in materiais.data" :key="material.id" class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ material.nome }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        {{ material.unidade_medida }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <span v-if="!material.tipos_ativos || material.tipos_ativos.length === 0" class="text-slate-500">—</span>
                                    <div v-else class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="tipo in material.tipos_ativos"
                                            :key="tipo.id"
                                            :title="tipo.area?.nome"
                                            class="inline-flex items-center rounded-full bg-brand-light px-2.5 py-1 text-xs font-semibold text-brand"
                                        >
                                            {{ tipo.nome }}<template v-if="tipo.area?.nome"> · {{ tipo.area.nome }}</template>
                                        </span>
                                    </div>
                                </td>
                                <td class="max-w-xs px-5 py-4 text-slate-500">{{ material.descricao || '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ material.atendimentos_count ?? 0 }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="`/materiais/${material.id}/edit`"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </Link>

                                        <button
                                            type="button"
                                            class="inline-flex cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-50"
                                            @click="excluir(material)"
                                        >
                                            Excluir
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="materiais.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination :links="materiais.links" :from="materiais.from" :to="materiais.to" :total="materiais.total" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
