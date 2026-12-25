<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import { formatDateBR, roleLabel, statusChamadoClasses, statusChamadoLabel, statusChecklistClasses, statusChecklistLabel } from '@/utils/formatters';
import type { ChamadoItem, ChecklistItem } from '@/types';

interface IndicadoresChamados {
    total: number;
    abertos: number;
    em_andamento: number;
    concluidos: number;
    cancelados: number;
    recentes: ChamadoItem[];
}

interface IndicadoresChecklists {
    total: number;
    abertos: number;
    em_andamento: number;
    concluidos: number;
    cancelados: number;
    atrasados: number;
    recentes: ChecklistItem[];
}

const props = defineProps<{
    indicadores: {
        chamados: IndicadoresChamados | null;
        checklists: IndicadoresChecklists | null;
    };
}>();

const { user, pode, podeQualquer } = usePermissions();

const cartoesChamados = computed(() => {
    const dados = props.indicadores.chamados;
    if (!dados) {
        return [];
    }

    return [
        { rotulo: 'Total', valor: dados.total, classes: 'text-slate-900' },
        { rotulo: 'Abertos', valor: dados.abertos, classes: 'text-brand' },
        { rotulo: 'Em andamento', valor: dados.em_andamento, classes: 'text-amber-700' },
        { rotulo: 'Concluídos', valor: dados.concluidos, classes: 'text-emerald-700' },
        { rotulo: 'Cancelados', valor: dados.cancelados, classes: 'text-slate-500' },
    ];
});

const cartoesChecklists = computed(() => {
    const dados = props.indicadores.checklists;
    if (!dados) {
        return [];
    }

    return [
        { rotulo: 'Total', valor: dados.total, classes: 'text-slate-900' },
        { rotulo: 'Abertos', valor: dados.abertos, classes: 'text-brand' },
        { rotulo: 'Em andamento', valor: dados.em_andamento, classes: 'text-amber-700' },
        { rotulo: 'Concluídos', valor: dados.concluidos, classes: 'text-emerald-700' },
        { rotulo: 'Atrasados', valor: dados.atrasados, classes: dados.atrasados > 0 ? 'text-red-600' : 'text-slate-500' },
    ];
});
</script>

<template>
    <AppLayout title="Painel">
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand via-brand to-brand-dark p-8 text-white shadow-xl shadow-brand/20 sm:p-10">
            <div aria-hidden="true" class="absolute -right-16 -top-20 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
            <div aria-hidden="true" class="absolute -bottom-24 right-24 h-56 w-56 rounded-full bg-sky-300/20 blur-2xl"></div>

            <div class="relative">
                <p class="text-sm font-medium text-blue-100">Bem-vindo(a) de volta,</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">{{ user?.name }}</h1>
                <p class="mt-2 text-sm text-blue-100">
                    <template v-if="user?.username">{{ user.username }}</template>
                    <template v-if="user?.username && user?.email"> · </template>
                    <template v-if="user?.email">{{ user.email }}</template>
                </p>

                <div class="mt-6 flex flex-wrap gap-2">
                    <template v-if="user?.roles.length">
                        <span
                            v-for="role in user.roles"
                            :key="role"
                            class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white ring-1 ring-white/20"
                        >
                            {{ roleLabel(role) }}
                        </span>
                    </template>
                    <span
                        v-else
                        class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white ring-1 ring-white/20"
                    >
                        sem papel atribuído
                    </span>
                </div>
            </div>
        </section>

        <section
            v-if="indicadores?.chamados || indicadores?.checklists"
            class="mt-8 space-y-6"
            aria-label="Indicadores"
        >
            <div v-if="indicadores.chamados" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold text-slate-900">Chamados</h2>
                    <Link href="/chamados" class="text-sm font-semibold text-brand hover:underline">Ver todos</Link>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    <div
                        v-for="cartao in cartoesChamados"
                        :key="`chamados-${cartao.rotulo}`"
                        class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3"
                    >
                        <dt class="text-xs font-medium text-slate-600">{{ cartao.rotulo }}</dt>
                        <dd class="mt-1 text-2xl font-bold tracking-tight" :class="cartao.classes">{{ cartao.valor }}</dd>
                    </div>
                </dl>

                <div v-if="indicadores.chamados.recentes.length > 0" class="mt-5">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Chamados recentes</h3>
                    <ul class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
                        <li
                            v-for="chamado in indicadores.chamados.recentes"
                            :key="`chamado-${chamado.id}`"
                            class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-sm"
                        >
                            <Link :href="`/chamados/${chamado.id}`" class="min-w-0 flex-1 truncate font-medium text-slate-800 hover:text-brand">
                                #{{ chamado.id }} · {{ chamado.titulo }}
                            </Link>
                            <span
                                class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                :class="statusChamadoClasses(chamado.status)"
                            >
                                {{ statusChamadoLabel(chamado.status) }}
                            </span>
                        </li>
                    </ul>
                </div>
            </div>

            <div v-if="indicadores.checklists" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold text-slate-900">Checklists</h2>
                    <Link href="/checklists" class="text-sm font-semibold text-brand hover:underline">Ver todos</Link>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    <div
                        v-for="cartao in cartoesChecklists"
                        :key="`checklists-${cartao.rotulo}`"
                        class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3"
                    >
                        <dt class="text-xs font-medium text-slate-600">{{ cartao.rotulo }}</dt>
                        <dd class="mt-1 text-2xl font-bold tracking-tight" :class="cartao.classes">{{ cartao.valor }}</dd>
                    </div>
                </dl>

                <div v-if="indicadores.checklists.recentes.length > 0" class="mt-5">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Checklists recentes</h3>
                    <ul class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
                        <li
                            v-for="checklist in indicadores.checklists.recentes"
                            :key="`checklist-${checklist.id}`"
                            class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-sm"
                        >
                            <div class="min-w-0 flex-1">
                                <Link :href="`/checklists/${checklist.id}`" class="block truncate font-medium text-slate-800 hover:text-brand">
                                    #{{ checklist.id }} · {{ checklist.titulo }}
                                </Link>
                                <p class="text-xs text-slate-500">
                                    {{ checklist.unidade?.nome ?? '—' }} · {{ checklist.tipo_checklist?.nome ?? '—' }}
                                    <template v-if="checklist.data_fim"> · {{ formatDateBR(checklist.data_fim) }}</template>
                                </p>
                            </div>
                            <span
                                class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                :class="statusChecklistClasses(checklist.status)"
                            >
                                {{ statusChecklistLabel(checklist.status) }}
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div v-if="podeQualquer(['chamados', 'atendimentos'])" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-brand-light text-brand">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Chamados</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">
                    Abra uma solicitação para TI, Ar Condicionado ou Manutenção e acompanhe o andamento.
                </p>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <Link
                        v-if="pode('chamados')"
                        href="/chamados/novo"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-brand px-3.5 py-2 text-sm font-semibold text-white shadow-sm shadow-brand/20 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/20"
                    >
                        Abrir chamado
                    </Link>
                    <Link
                        href="/chamados"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                    >
                        Ver todos
                    </Link>
                </div>
            </div>

            <div v-if="pode('checklists')" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-brand-light text-brand">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2.25-12H6.75A2.25 2.25 0 0 0 4.5 6.25v11.5A2.25 2.25 0 0 0 6.75 20h10.5a2.25 2.25 0 0 0 2.25-2.25V6.25A2.25 2.25 0 0 0 17.25 4Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Checklists</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">
                    Monte listas de verificação e acompanhe inspeções e rotinas de serviço.
                </p>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <Link
                        href="/checklists/novo"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-brand px-3.5 py-2 text-sm font-semibold text-white shadow-sm shadow-brand/20 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/20"
                    >
                        Novo checklist
                    </Link>
                    <Link
                        href="/checklists"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                    >
                        Ver todos
                    </Link>
                </div>
            </div>

            <a
                v-if="user?.can_access_admin"
                href="/admin"
                class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-brand/30 hover:shadow-lg hover:shadow-brand/10 focus:outline-none focus:ring-4 focus:ring-brand/10"
            >
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-brand-light text-brand">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h12A2.25 2.25 0 0 1 20.25 6v12A2.25 2.25 0 0 1 18 20.25H6A2.25 2.25 0 0 1 3.75 18V6Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9h16.5M9 20.25V9" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Painel administrativo</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">
                    Gerencie usuários, papéis e permissões de acesso.
                </p>
                <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-brand">
                    Abrir painel
                    <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </span>
            </a>

            <div v-else class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-6">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-700">Painel administrativo</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">
                    Seu usuário não possui permissão para acessar o painel.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-brand-light text-brand">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Sua conta</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Usuário</dt>
                        <dd class="font-semibold text-slate-900">{{ user?.username }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">E-mail</dt>
                        <dd class="truncate font-medium text-slate-700">{{ user?.email || '—' }}</dd>
                    </div>
                    <div v-if="user?.roles.includes('supervisor')" class="flex items-start justify-between gap-4">
                        <dt class="text-slate-500">Áreas supervisionadas</dt>
                        <dd class="text-right font-medium text-slate-700">
                            {{ user.areas_supervisionadas?.length ? user.areas_supervisionadas.map((area) => area.nome).join(', ') : 'Nenhuma' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Autenticação</dt>
                        <dd class="font-medium text-emerald-600">Ativa</dd>
                    </div>
                </dl>
            </div>
        </div>
    </AppLayout>
</template>
