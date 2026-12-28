<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ChamadoBadge from '@/Components/ChamadoBadge.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';

import { statusChamadoLabel } from '@/utils/formatters';

defineProps<{ painel?: {
    fila: string;
    atrasados: number | null;
    totais: Record<string, number>;
    recentes: { id: number; titulo: string; status: string; prioridade: string }[];
} | null }>();

const { user, pode, podeQualquer } = usePermissions();
</script>

<template>
    <AppLayout title="Painel">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Olá, {{ user?.name }}</h1>
                <p v-if="painel" class="mt-1 text-sm text-slate-600">{{ painel.fila === 'meus' ? 'Chamados abertos por você' : painel.fila === 'atribuidos' ? 'Chamados atribuídos a você' : 'Visão geral dos chamados disponíveis' }}</p>
            </div>
            <Link v-if="painel && pode('chamados')" href="/chamados/novo" class="rounded-xl bg-brand px-4 py-2 text-sm font-semibold text-white">+ Novo chamado</Link>
        </div>
        <section v-if="painel" aria-label="Resumo de chamados">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <Link v-for="s in ['aberto','em_andamento','concluido','cancelado']" :key="s" href="/chamados" :data="{ status: s, fila: painel.fila || undefined }" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm hover:border-brand">
                    <span class="text-sm font-medium text-slate-600">{{ statusChamadoLabel(s) }}</span>
                    <strong class="mt-1 block text-3xl text-brand">{{ painel.totais[s] ?? 0 }}</strong>
                </Link>
            </div>
            <Link v-if="painel.atrasados !== null" href="/chamados" :data="{ prazo: 'atrasados', fila: painel.fila || undefined }" class="mt-4 block rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm font-medium text-amber-900">
                Fora do prazo de conclusão · {{ painel.atrasados }} →
            </Link>
            <div class="mt-5 divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex justify-between p-4">
                    <h2 class="font-semibold text-slate-900">Chamados recentes</h2>
                    <Link href="/chamados" class="text-sm font-semibold text-brand">Ver toda a fila →</Link>
                </div>
                <p v-if="!painel.recentes.length" class="p-4 text-sm text-slate-600">Nenhum chamado nesta fila.</p>
                <Link v-for="item in painel.recentes" :key="item.id" :href="'/chamados/' + item.id" class="flex flex-wrap items-center gap-3 p-4 text-sm hover:bg-slate-50">
                    <span class="min-w-0 flex-1 truncate font-medium text-slate-900">#{{ item.id }} · {{ item.titulo }}</span>
                    <ChamadoBadge tipo="prioridade" :valor="item.prioridade" />
                    <ChamadoBadge tipo="status" :valor="item.status" />
                </Link>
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
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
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
