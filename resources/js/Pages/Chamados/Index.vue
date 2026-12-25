<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import FiltroBuscaForm from '@/Components/FiltroBuscaForm.vue';
import { usePermissions } from '@/composables/usePermissions';
import {
    CHAMADO_PRIORIDADES,
    CHAMADO_STATUSES,
    formatDateTimeBR,
    prioridadeClasses,
    prioridadeLabel,
    statusChamadoClasses,
    statusChamadoLabel,
} from '@/utils/formatters';
import type { AreaItem, ChamadoItem, PaginatedData, UnidadeItem } from '@/types';

const props = defineProps<{
    chamados: PaginatedData<ChamadoItem>;
    unidades: UnidadeItem[];
    areas: AreaItem[];
    filtros: {
        q: string;
        status: string;
        prioridade: string;
        unidade: number | null;
        area: number | null;
    };
}>();

<<<<<<< HEAD
const { user, pode } = usePermissions();
=======
const { pode } = usePermissions();

const busca = ref(props.filtros.q ?? '');
const status = ref(props.filtros.status ?? '');
const prioridade = ref(props.filtros.prioridade ?? '');
const unidade = ref<string | number>(props.filtros.unidade ?? '');
const area = ref<string | number>(props.filtros.area ?? '');

watch(
    () => props.filtros,
    (novosFiltros) => {
        busca.value = novosFiltros.q ?? '';
        status.value = novosFiltros.status ?? '';
        prioridade.value = novosFiltros.prioridade ?? '';
        unidade.value = novosFiltros.unidade ?? '';
        area.value = novosFiltros.area ?? '';
    },
);

const temFiltrosAtivos = computed(() =>
    Boolean(props.filtros.q || props.filtros.status || props.filtros.prioridade || props.filtros.unidade || props.filtros.area),
);

function aplicarFiltros(): void {
    const params: Record<string, string | number> = {};

    if (busca.value.trim()) {
        params.q = busca.value.trim();
    }
    if (status.value) {
        params.status = status.value;
    }
    if (prioridade.value) {
        params.prioridade = prioridade.value;
    }
    if (unidade.value) {
        params.unidade = unidade.value;
    }
    if (area.value) {
        params.area = area.value;
    }

    router.get('/chamados', params, {
        preserveState: true,
        replace: true,
    });
}

function limparFiltros(): void {
    busca.value = '';
    status.value = '';
    prioridade.value = '';
    unidade.value = '';
    area.value = '';
    router.get('/chamados', {}, { preserveState: true, replace: true });
}
>>>>>>> 615a019 (Melhorias)
</script>

<template>
    <AppLayout title="Chamados">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Chamados</h1>
                <p v-if="user?.roles.includes('supervisor')" class="mt-1 text-sm text-slate-500">
                    <template v-if="user.areas_supervisionadas?.length">
                        Você visualiza e interage apenas com chamados das áreas:
                        {{ user.areas_supervisionadas.map((area) => area.nome).join(', ') }}.
                    </template>
                    <template v-else>
                        Nenhuma área foi atribuída ao seu perfil de supervisor.
                    </template>
                </p>
                <p v-else class="mt-1 text-sm text-slate-500">Acompanhe as solicitações abertas para TI, Ar Condicionado e Manutenção.</p>
            </div>

            <Link
                v-if="pode('chamados')"
                href="/chamados/novo"
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 sm:w-auto"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Novo chamado
            </Link>
        </div>

        <FiltroBuscaForm
            id="chamados"
            v-model:busca="busca"
            placeholder="Título, descrição ou nº do chamado"
            :tem-filtros="temFiltrosAtivos"
            @submit="aplicarFiltros"
            @limpar="limparFiltros"
        >
            <div class="lg:min-w-36">
                <label for="filtro-chamados-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Status
                </label>
                <select
                    id="filtro-chamados-status"
                    v-model="status"
                    name="status"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
                    <option value="">Todos</option>
                    <option v-for="(rotulo, valor) in CHAMADO_STATUSES" :key="valor" :value="valor">{{ rotulo }}</option>
                </select>
            </div>
            <div class="lg:min-w-36">
                <label for="filtro-chamados-prioridade" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Prioridade
                </label>
                <select
                    id="filtro-chamados-prioridade"
                    v-model="prioridade"
                    name="prioridade"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
                    <option value="">Todas</option>
                    <option v-for="(rotulo, valor) in CHAMADO_PRIORIDADES" :key="valor" :value="valor">{{ rotulo }}</option>
                </select>
            </div>
            <div class="lg:min-w-36">
                <label for="filtro-chamados-unidade" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Unidade
                </label>
                <select
                    id="filtro-chamados-unidade"
                    v-model="unidade"
                    name="unidade"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
                    <option value="">Todas</option>
                    <option v-for="item in unidades" :key="item.id" :value="item.id">{{ item.nome }}</option>
                </select>
            </div>
            <div class="lg:min-w-36">
                <label for="filtro-chamados-area" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Área
                </label>
                <select
                    id="filtro-chamados-area"
                    v-model="area"
                    name="area"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                >
                    <option value="">Todas</option>
                    <option v-for="item in areas" :key="item.id" :value="item.id">{{ item.nome }}</option>
                </select>
            </div>
        </FiltroBuscaForm>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="chamados.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhum chamado aberto</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">
                    {{ pode('chamados') ? 'Comece registrando uma nova solicitação de atendimento.' : 'Nenhum chamado disponível para as suas áreas.' }}
                </p>
                <Link
                    v-if="pode('chamados')"
                    href="/chamados/novo"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark"
                >
                    Abrir chamado
                </Link>
            </div>

            <template v-else>
                <ul class="divide-y divide-slate-100 md:hidden">
                    <li v-for="chamado in chamados.data" :key="`mobile-${chamado.id}`" class="space-y-2.5 p-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                :class="statusChamadoClasses(chamado.status)"
                            >
                                {{ statusChamadoLabel(chamado.status) }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                :class="prioridadeClasses(chamado.prioridade)"
                            >
                                {{ prioridadeLabel(chamado.prioridade) }}
                            </span>
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                {{ chamado.area?.nome ?? '—' }}
                            </span>
                        </div>

                        <div>
                            <Link :href="`/chamados/${chamado.id}`" class="block text-base font-semibold text-slate-900 hover:text-brand">
                                #{{ chamado.id }} · {{ chamado.titulo }}
                            </Link>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ chamado.unidade?.nome ?? '—' }} · {{ chamado.setor?.nome ?? '—' }}
                            </p>
                            <p v-if="chamado.ativo" class="mt-0.5 text-xs text-slate-500">
                                Ativo: {{ chamado.ativo.descricao }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                            <span>Aberto por {{ chamado.user?.name ?? 'usuário removido' }}</span>
                            <span>{{ formatDateTimeBR(chamado.created_at) }}</span>
                        </div>
                    </li>
                </ul>

                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Chamado</th>
                                <th scope="col" class="px-5 py-3.5">Área</th>
                                <th scope="col" class="px-5 py-3.5">Unidade / Setor</th>
                                <th scope="col" class="px-5 py-3.5">Prioridade</th>
                                <th scope="col" class="px-5 py-3.5">Status</th>
                                <th scope="col" class="px-5 py-3.5">Aberto em</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="chamado in chamados.data" :key="chamado.id" class="transition hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <Link :href="`/chamados/${chamado.id}`" class="font-semibold text-slate-900 transition hover:text-brand">
                                        #{{ chamado.id }} · {{ chamado.titulo }}
                                    </Link>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Aberto por {{ chamado.user?.name ?? 'usuário removido' }}
                                    </p>
                                    <p v-if="chamado.ativo" class="mt-0.5 text-xs text-slate-500">
                                        Ativo: {{ chamado.ativo.descricao }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        {{ chamado.area?.nome ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-800">{{ chamado.unidade?.nome ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ chamado.setor?.nome ?? '—' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                        :class="prioridadeClasses(chamado.prioridade)"
                                    >
                                        {{ prioridadeLabel(chamado.prioridade) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                        :class="statusChamadoClasses(chamado.status)"
                                    >
                                        {{ statusChamadoLabel(chamado.status) }}
                                    </span>
                                    <p v-if="chamado.atendimento?.tecnico" class="mt-1 text-xs text-slate-500">
                                        por {{ chamado.atendimento.tecnico.name }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                    {{ formatDateTimeBR(chamado.created_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="chamados.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination :links="chamados.links" :from="chamados.from" :to="chamados.to" :total="chamados.total" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
