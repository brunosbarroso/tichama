<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import {
    CHECKLIST_STATUSES,
    formatDateBR,
    prazoChecklistInfo,
    statusChecklistClasses,
    statusChecklistLabel,
} from '@/utils/formatters';
import type { ChecklistItem, PaginatedData, TipoChecklistItem, UnidadeItem } from '@/types';

const props = defineProps<{
    checklists: PaginatedData<ChecklistItem>;
    unidades: UnidadeItem[];
    tipos: TipoChecklistItem[];
    filtros: {
        q: string;
        unidade: number | null;
        tipo: number | null;
        status: string;
    };
}>();

const busca = ref(props.filtros.q ?? '');
const unidade = ref<string | number>(props.filtros.unidade ?? '');
const tipo = ref<string | number>(props.filtros.tipo ?? '');
const status = ref(props.filtros.status ?? '');

watch(
    () => props.filtros,
    (novosFiltros) => {
        busca.value = novosFiltros.q ?? '';
        unidade.value = novosFiltros.unidade ?? '';
        tipo.value = novosFiltros.tipo ?? '';
        status.value = novosFiltros.status ?? '';
    },
);

const temFiltrosAtivos = computed(() =>
    Boolean(props.filtros.q || props.filtros.unidade || props.filtros.tipo || props.filtros.status),
);

function filtrar(): void {
    const params: Record<string, string | number> = {};

    if (busca.value.trim()) {
        params.q = busca.value.trim();
    }
    if (unidade.value) {
        params.unidade = unidade.value;
    }
    if (tipo.value) {
        params.tipo = tipo.value;
    }
    if (status.value) {
        params.status = status.value;
    }

    router.get('/checklists', params, {
        preserveState: true,
        replace: true,
    });
}

function limparFiltros(): void {
    busca.value = '';
    unidade.value = '';
    tipo.value = '';
    status.value = '';

    router.get('/checklists', {}, {
        preserveState: true,
        replace: true,
    });
}

function calcularProgresso(checklist: ChecklistItem): { total: number; concluidos: number; percentual: number } {
    const total = Number(checklist.itens_count ?? 0);
    const concluidos = Number(checklist.itens_concluidos_count ?? 0);
    const percentual = total > 0 ? Math.round((concluidos / total) * 100) : 0;

    return { total, concluidos, percentual };
}
function rowStatusClasses(status: ChecklistItem['status']): string {
    if (status === 'concluido') {
        return 'bg-emerald-50/60 hover:bg-emerald-50';
    }
    if (status === 'em_andamento') {
        return 'bg-blue-50/60 hover:bg-blue-50';
    }
    return 'hover:bg-slate-50/60';
}

const progressoPorChecklist = computed(() => {
    const mapa = new Map<number, { total: number; concluidos: number; percentual: number }>();
    for (const checklist of props.checklists.data) {
        mapa.set(checklist.id, calcularProgresso(checklist));
    }
    return mapa;
});

const prazoPorChecklist = computed(() => {
    const mapa = new Map<number, ReturnType<typeof prazoChecklistInfo>>();
    for (const checklist of props.checklists.data) {
        mapa.set(checklist.id, prazoChecklistInfo(checklist.data_fim, checklist.status));
    }
    return mapa;
});

function progressoDe(checklist: ChecklistItem): { total: number; concluidos: number; percentual: number } {
    return progressoPorChecklist.value.get(checklist.id) ?? { total: 0, concluidos: 0, percentual: 0 };
}

function prazoDe(checklist: ChecklistItem): { texto: string; classes: string } | null {
    return prazoPorChecklist.value.get(checklist.id) ?? null;
}
</script>

<template>
    <AppLayout title="Checklists">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Checklists</h1>
                <p class="mt-1 text-sm text-slate-500">Acompanhe listas de verificação de inspeções, rotinas e serviços.</p>
            </div>

            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <Link
                    href="/checklists/novo"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 sm:w-auto"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Novo checklist
                </Link>
            </div>
        </div>

        <form class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" @submit.prevent="filtrar">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end">
                <div class="sm:col-span-2 lg:min-w-44 lg:flex-1">
                    <label for="filtro-q" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Buscar
                    </label>
                    <input
                        id="filtro-q"
                        v-model="busca"
                        name="q"
                        type="search"
                        placeholder="Título ou descrição"
                        class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                    >
                </div>

                <div class="lg:min-w-36">
                    <label for="filtro-unidade" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Unidade
                    </label>
                    <select
                        id="filtro-unidade"
                        v-model="unidade"
                        name="unidade"
                        class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                    >
                        <option value="">Todas</option>
                        <option v-for="item in unidades" :key="item.id" :value="item.id">{{ item.nome }}</option>
                    </select>
                </div>

                <div class="lg:min-w-36">
                    <label for="filtro-tipo" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Tipo
                    </label>
                    <select
                        id="filtro-tipo"
                        v-model="tipo"
                        name="tipo"
                        class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                    >
                        <option value="">Todos</option>
                        <option v-for="item in tipos" :key="item.id" :value="item.id">{{ item.nome }}</option>
                    </select>
                </div>

                <div class="lg:min-w-36">
                    <label for="filtro-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Status
                    </label>
                    <select
                        id="filtro-status"
                        v-model="status"
                        name="status"
                        class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                    >
                        <option value="">Todos</option>
                        <option v-for="(rotulo, valor) in CHECKLIST_STATUSES" :key="valor" :value="valor">
                            {{ rotulo }}
                        </option>
                    </select>
                </div>

                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-1">
                    <button
                        type="submit"
                        class="inline-flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand/20 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/20 lg:flex-initial"
                    >
                        Filtrar
                    </button>
                    <button
                        v-if="temFiltrosAtivos"
                        type="button"
                        class="cursor-pointer rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500 hover:text-brand"
                        @click="limparFiltros"
                    >
                        Limpar
                    </button>
                </div>
            </div>
        </form>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="checklists.data.length === 0" class="px-6 py-12 text-center">
                <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2.25-12H6.75A2.25 2.25 0 0 0 4.5 6.25v11.5A2.25 2.25 0 0 0 6.75 20h10.5a2.25 2.25 0 0 0 2.25-2.25V6.25A2.25 2.25 0 0 0 17.25 4Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-base font-semibold text-slate-900">Nenhum checklist encontrado</h2>
                <p class="mt-1 text-sm text-slate-500">Crie o primeiro checklist ou ajuste os filtros da busca.</p>
            </div>

            <template v-else>
                <ul class="divide-y divide-slate-200/80 md:hidden">
                    <li
                        v-for="checklist in checklists.data"
                        :key="`mobile-${checklist.id}`"
                        class="space-y-3 p-4 transition"
                        :class="rowStatusClasses(checklist.status)"
                    >
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                :class="statusChecklistClasses(checklist.status)"
                            >
                                {{ statusChecklistLabel(checklist.status) }}
                            </span>
                            <span
                                v-if="(checklist.itens_alerta_count ?? 0) > 0"
                                class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-600 ring-1 ring-inset ring-red-200"
                                :title="`${checklist.itens_alerta_count} ${checklist.itens_alerta_count === 1 ? 'item em alerta' : 'itens em alerta'}`"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                </svg>
                                <span>{{ checklist.itens_alerta_count }}</span>
                            </span>
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                {{ checklist.tipo_checklist?.nome ?? '—' }}
                            </span>
                        </div>

                        <div>
                            <Link :href="`/checklists/${checklist.id}`" class="block text-base font-semibold text-slate-900 hover:text-brand">
                                #{{ checklist.id }} · {{ checklist.titulo }}
                            </Link>
                            <p v-if="checklist.descricao" class="mt-1 line-clamp-2 text-xs leading-5 text-slate-500">
                                {{ checklist.descricao }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ checklist.unidade?.nome ?? '—' }} · {{ checklist.setor?.nome ?? '—' }} · {{ checklist.area?.nome ?? '—' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2">
                                <div class="h-2 w-24 overflow-hidden rounded-full bg-slate-200/80">
                                    <div
                                        class="h-full rounded-full bg-brand"
                                        :style="{ width: `${progressoDe(checklist).percentual}%` }"
                                    ></div>
                                </div>
                                <span class="font-medium text-slate-600">
                                    {{ progressoDe(checklist).concluidos }}/{{ progressoDe(checklist).total }}
                                    ({{ progressoDe(checklist).percentual }}%)
                                </span>
                            </div>

                            <div v-if="checklist.data_fim" class="text-right">
                                <span class="font-medium text-slate-700">{{ formatDateBR(checklist.data_fim) }}</span>
                                <span
                                    v-if="prazoDe(checklist)"
                                    class="ml-1.5"
                                    :class="prazoDe(checklist)?.classes"
                                >
                                    · {{ prazoDe(checklist)?.texto }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <Link
                                :href="`/checklists/${checklist.id}`"
                                class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-center text-xs font-semibold text-slate-700 shadow-xs transition hover:border-slate-300 hover:bg-slate-50"
                            >
                                Ver
                            </Link>
                            <Link
                                :href="`/checklists/${checklist.id}/editar`"
                                class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-center text-xs font-semibold text-slate-700 shadow-xs transition hover:border-slate-300 hover:bg-slate-50"
                            >
                                Editar
                            </Link>
                        </div>
                    </li>
                </ul>

                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Checklist</th>
                                <th scope="col" class="px-5 py-3.5">Tipo</th>
                                <th scope="col" class="px-5 py-3.5">Local</th>
                                <th scope="col" class="px-5 py-3.5">Status</th>
                                <th scope="col" class="px-5 py-3.5">Data fim</th>
                                <th scope="col" class="px-5 py-3.5">Progresso</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="checklist in checklists.data"
                                :key="checklist.id"
                                class="align-top transition"
                                :class="rowStatusClasses(checklist.status)"
                            >
                                <td class="px-5 py-4">
                                    <Link :href="`/checklists/${checklist.id}`" class="font-semibold text-slate-900 hover:text-brand">
                                        {{ checklist.id }} · {{ checklist.titulo }}
                                    </Link>
                                    <p v-if="checklist.descricao" class="mt-1 line-clamp-2 max-w-md text-xs leading-5 text-slate-500">
                                        {{ checklist.descricao }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        {{ checklist.tipo_checklist?.nome ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-700">{{ checklist.unidade?.nome ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ checklist.setor?.nome ?? '—' }} · {{ checklist.area?.nome ?? '—' }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                            :class="statusChecklistClasses(checklist.status)"
                                        >
                                            {{ statusChecklistLabel(checklist.status) }}
                                        </span>
                                        <span
                                            v-if="(checklist.itens_alerta_count ?? 0) > 0"
                                            class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-1 text-xs font-semibold text-red-600 ring-1 ring-inset ring-red-200"
                                            :title="`${checklist.itens_alerta_count} ${checklist.itens_alerta_count === 1 ? 'item em alerta' : 'itens em alerta'}`"
                                        >
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                            </svg>
                                            <span>{{ checklist.itens_alerta_count }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <template v-if="checklist.data_fim">
                                        <p class="font-medium text-slate-700">{{ formatDateBR(checklist.data_fim) }}</p>
                                        <p
                                            v-if="prazoDe(checklist)"
                                            class="mt-0.5 text-xs"
                                            :class="prazoDe(checklist)?.classes"
                                        >
                                            {{ prazoDe(checklist)?.texto }}
                                        </p>
                                    </template>
                                    <span v-else class="text-slate-500">—</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 w-24 overflow-hidden rounded-full bg-slate-100">
                                            <div
                                                class="h-full rounded-full bg-brand"
                                                :style="{ width: `${progressoDe(checklist).percentual}%` }"
                                            ></div>
                                        </div>
                                        <span class="text-xs font-medium text-slate-500">
                                            {{ progressoDe(checklist).concluidos }}/{{ progressoDe(checklist).total }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ progressoDe(checklist).percentual }}% concluído
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="`/checklists/${checklist.id}`"
                                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Ver
                                        </Link>
                                        <Link
                                            :href="`/checklists/${checklist.id}/editar`"
                                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            Editar
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="checklists.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination
                        :links="checklists.links"
                        :from="checklists.from"
                        :to="checklists.to"
                        :total="checklists.total"
                    />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
