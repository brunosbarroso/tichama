<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDateBR, propriedadeLabel } from '@/utils/formatters';
import type { AreaItem, AtivoItem, PaginatedData } from '@/types';

import { usePermissions } from '@/composables/usePermissions';

const { podeQualquer } = usePermissions();

defineProps<{
    ativos: PaginatedData<AtivoItem>;
    areas: AreaItem[];
    filtros: {
        area: number | null;
    };
}>();

function filtrarPorArea(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    router.get('/ativos', value ? { area: value } : {}, {
        preserveState: true,
        replace: true,
    });
}

function excluir(ativo: AtivoItem): void {
    if (!window.confirm(`Excluir o ativo ${ativo.descricao}?`)) {
        return;
    }

    router.delete(`/ativos/${ativo.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <AppLayout title="Ativos">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Ativos</h1>
                <p class="mt-1 text-sm text-slate-500">Cadastre os equipamentos e bens vinculados a uma área e a um local.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Link
                    href="/tipos-ativos"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                >
                    Tipos de ativo
                </Link>
                <Link
                    href="/ativos/create"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Novo ativo
                </Link>
            </div>
        </div>

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <label for="filtro-area" class="text-sm font-medium text-slate-600">Filtrar por área</label>
            <select
                id="filtro-area"
                name="area"
                :value="filtros.area ?? ''"
                class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 shadow-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/10"
                @change="filtrarPorArea"
            >
                <option value="">Todas as áreas</option>
                <option v-for="area in areas" :key="area.id" :value="area.id">{{ area.nome }}</option>
            </select>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="ativos.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhum ativo encontrado</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Cadastre um ativo e vincule-o a uma área, unidade e setor.</p>
                <Link
                    href="/ativos/create"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Cadastrar ativo
                </Link>
            </div>

            <template v-else>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Ativo</th>
                                <th scope="col" class="px-5 py-3.5">Tipo</th>
                                <th scope="col" class="px-5 py-3.5">Área</th>
                                <th scope="col" class="px-5 py-3.5">Local</th>
                                <th scope="col" class="px-5 py-3.5">Propriedade</th>
                                <th scope="col" class="px-5 py-3.5">Garantia</th>
                                <th scope="col" class="px-5 py-3.5">Chamados</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="ativo in ativos.data" :key="ativo.id" class="transition hover:bg-slate-50/60">
                                <td class="max-w-xs px-5 py-4 font-semibold text-slate-900">{{ ativo.descricao }}
                                    <Link v-if="podeQualquer(['chamados', 'supervisao', 'atendimentos'])" href="/chamados" :data="{ ativo_id: ativo.id }" class="mt-1 block text-xs text-brand hover:underline">Histórico de chamados</Link>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        {{ ativo.tipo_ativo?.nome ?? '—' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-brand-light px-2.5 py-1 text-xs font-semibold text-brand">
                                        {{ ativo.area?.nome ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-800">{{ ativo.unidade?.nome ?? '—' }}</p>
                                    <p class="text-xs text-slate-400">{{ ativo.setor?.nome ?? '—' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="ativo.propriedade === 'alugado' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'"
                                    >
                                        {{ propriedadeLabel(ativo.propriedade) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ formatDateBR(ativo.data_garantia) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ ativo.chamados_count ?? 0 }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="`/ativos/${ativo.id}/edit`"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </Link>

                                        <button
                                            type="button"
                                            class="inline-flex cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-50"
                                            @click="excluir(ativo)"
                                        >
                                            Excluir
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="ativos.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination :links="ativos.links" :from="ativos.from" :to="ativos.to" :total="ativos.total" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
