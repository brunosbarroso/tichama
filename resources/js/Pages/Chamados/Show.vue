<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppLink from '@/Components/AppLink.vue';
import { usePermissions } from '@/composables/usePermissions';
import {
    formatDateTimeBR,
    historicoTipoLabel,
    prioridadeClasses,
    prioridadeLabel,
    statusChamadoClasses,
    statusChamadoLabel,
    statusChecklistLabel,
} from '@/utils/formatters';
import type { ChamadoItem } from '@/types';

const props = defineProps<{
    chamado: ChamadoItem;
    podeAtender: boolean;
}>();

const { pode } = usePermissions();

function historicoClasses(tipo: string): string {
    if (tipo === 'abertura') {
        return 'bg-brand-light text-brand';
    }
    if (tipo === 'tecnico') {
        return 'bg-emerald-50 text-emerald-600';
    }
    return 'bg-slate-100 text-slate-500';
}

function gerarChecklist(): void {
    router.post(`/checklists/de-chamado/${props.chamado.id}`);
}
</script>

<template>
    <AppLayout :title="`Chamado #${chamado.id}`">
        <div class="mb-6">
            <Link href="/chamados" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Voltar para chamados
            </Link>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-6 py-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                :class="statusChamadoClasses(chamado.status)"
                            >
                                {{ statusChamadoLabel(chamado.status) }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                :class="prioridadeClasses(chamado.prioridade)"
                            >
                                Prioridade {{ prioridadeLabel(chamado.prioridade) }}
                            </span>
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                {{ chamado.area?.nome ?? '—' }}
                            </span>
                        </div>

                        <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                            #{{ chamado.id }} · {{ chamado.titulo }}
                        </h1>
                        <p class="mt-1 text-sm text-slate-400">
                            Aberto em {{ formatDateTimeBR(chamado.created_at, true) }}
                        </p>
                    </div>

                    <div class="px-6 py-5">
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Descrição</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ chamado.descricao }}</p>
                    </div>

                    <div class="border-t border-slate-100 px-6 py-5">
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tipo do problema</h2>
                        <p class="mt-2 text-sm font-semibold text-slate-800">
                            {{ chamado.definicao_problema?.nome ?? 'Não informado' }}
                        </p>
                        <p v-if="chamado.definicao_problema" class="mt-0.5 text-xs text-slate-400">
                            {{ chamado.area?.nome }}
                        </p>
                    </div>
                </section>

                <section
                    v-if="pode('checklists') && pode('chamados')"
                    class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <div>
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Checklists vinculados</h2>
                            <p class="mt-1 text-xs text-slate-400">Um chamado pode gerar um ou mais checklists de acompanhamento.</p>
                        </div>

                        <button
                            type="button"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-brand/20 bg-brand-light/70 px-3.5 py-2 text-xs font-semibold text-brand transition hover:bg-brand-light focus:outline-none focus:ring-4 focus:ring-brand/10"
                            @click="gerarChecklist"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Gerar checklist
                        </button>
                    </div>

                    <p v-if="!chamado.checklists || chamado.checklists.length === 0" class="px-6 py-5 text-sm text-slate-500">
                        Nenhum checklist vinculado a este chamado.
                    </p>
                    <ul v-else class="divide-y divide-slate-100">
                        <li
                            v-for="checklist in chamado.checklists"
                            :key="checklist.id"
                            class="flex flex-wrap items-center gap-3 px-6 py-3.5"
                        >
                            <div class="min-w-0 flex-1">
                                <AppLink
                                    :href="`/checklists/${checklist.id}`"
                                    :inertia="false"
                                    class="font-semibold text-slate-900 hover:text-brand"
                                >
                                    #{{ checklist.id }} · {{ checklist.titulo }}
                                </AppLink>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    {{ statusChecklistLabel(checklist.status) }} ·
                                    {{ (checklist.itens ?? []).filter((i) => i.concluido).length }}/{{ (checklist.itens ?? []).length }} itens concluídos
                                </p>
                            </div>
                            <AppLink
                                :href="`/checklists/${checklist.id}`"
                                :inertia="false"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                            >
                                Abrir
                            </AppLink>
                        </li>
                    </ul>
                </section>

                <section v-if="chamado.atendimento" class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-emerald-50/60 px-6 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-emerald-700">Atendimento realizado</h2>
                        <span class="text-xs text-slate-500">{{ formatDateTimeBR(chamado.atendimento.created_at) }}</span>
                    </div>

                    <div class="space-y-5 px-6 py-5">
                        <dl class="grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Técnico</dt>
                                <dd class="mt-1 font-semibold text-slate-900">
                                    {{ chamado.atendimento.tecnico?.name ?? 'Técnico removido' }}
                                </dd>
                                <dd class="text-xs text-slate-400">
                                    {{ chamado.atendimento.tecnico?.username ? `@${chamado.atendimento.tecnico.username}` : '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Definição do problema</dt>
                                <dd class="mt-1 font-semibold text-slate-900">
                                    {{ chamado.atendimento.definicao_problema?.nome ?? '—' }}
                                </dd>
                                <dd class="text-xs text-slate-400">{{ chamado.area?.nome }}</dd>
                            </div>
                        </dl>

                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Situação encontrada</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">
                                {{ chamado.atendimento.descricao_situacao }}
                            </p>
                        </div>

                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Problema e solução</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">
                                {{ chamado.atendimento.descricao_problema }}
                            </p>
                        </div>

                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Materiais utilizados</h3>

                            <p v-if="!chamado.atendimento.materiais || chamado.atendimento.materiais.length === 0" class="mt-2 text-sm text-slate-500">
                                Nenhum material informado.
                            </p>
                            <ul v-else class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
                                <li
                                    v-for="material in chamado.atendimento.materiais"
                                    :key="material.id"
                                    class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm"
                                >
                                    <span class="font-medium text-slate-700">{{ material.nome }}</span>
                                    <span class="whitespace-nowrap text-slate-500">
                                        {{ material.pivot?.quantidade }} {{ material.unidade_medida }}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Histórico do chamado</h2>
                    </div>

                    <p v-if="!chamado.historicos || chamado.historicos.length === 0" class="px-6 py-5 text-sm text-slate-500">
                        Nenhum histórico registrado.
                    </p>
                    <ol v-else class="px-6 py-5">
                        <li
                            v-for="(historico, idx) in chamado.historicos"
                            :key="historico.id"
                            class="relative flex gap-4"
                            :class="{ 'pb-6': idx < chamado.historicos.length - 1 }"
                        >
                            <div class="flex flex-col items-center">
                                <span
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                                    :class="historicoClasses(historico.tipo)"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path
                                            v-if="historico.tipo === 'tecnico'"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0"
                                        />
                                        <path
                                            v-else
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"
                                        />
                                    </svg>
                                </span>

                                <span
                                    v-if="idx < chamado.historicos.length - 1"
                                    class="mt-2 w-px flex-1 bg-slate-200"
                                    aria-hidden="true"
                                ></span>
                            </div>

                            <div class="min-w-0 flex-1 pt-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="historicoClasses(historico.tipo)"
                                    >
                                        {{ historicoTipoLabel(historico.tipo) }}
                                    </span>
                                    <span class="text-xs text-slate-400">{{ formatDateTimeBR(historico.created_at) }}</span>
                                </div>
                                <p class="mt-1.5 text-sm text-slate-700">{{ historico.descricao }}</p>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ historico.user?.name ?? 'Usuário removido' }}
                                    <template v-if="historico.user?.username"> · @{{ historico.user.username }}</template>
                                </p>
                            </div>
                        </li>
                    </ol>
                </section>
            </div>

            <aside class="space-y-6">
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Localização</h2>
                    </div>
                    <dl class="divide-y divide-slate-100 text-sm">
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Unidade</dt>
                            <dd class="font-semibold text-slate-900">{{ chamado.unidade?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Setor</dt>
                            <dd class="font-semibold text-slate-900">{{ chamado.setor?.nome ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Área</dt>
                            <dd class="font-semibold text-slate-900">{{ chamado.area?.nome ?? '—' }}</dd>
                        </div>
                        <div v-if="chamado.ativo" class="px-5 py-3.5">
                            <dt class="text-slate-500">Ativo</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ chamado.ativo.descricao }}</dd>
                            <dd class="text-xs text-slate-400">{{ chamado.ativo.tipo_ativo?.nome }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Solicitante</h2>
                    </div>
                    <dl class="divide-y divide-slate-100 text-sm">
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Nome</dt>
                            <dd class="font-semibold text-slate-900">{{ chamado.user?.name ?? 'Usuário removido' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Usuário</dt>
                            <dd class="font-medium text-slate-700">{{ chamado.user ? `@${chamado.user.username}` : '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-slate-500">Atualizado em</dt>
                            <dd class="font-medium text-slate-700">{{ formatDateTimeBR(chamado.updated_at) }}</dd>
                        </div>
                    </dl>
                </section>

                <template v-if="!chamado.atendimento">
                    <section
                        v-if="pode('atendimentos') && podeAtender"
                        class="overflow-hidden rounded-2xl border border-brand/20 bg-brand-light/70 p-5"
                    >
                        <p class="text-sm font-semibold text-brand">Chamado disponível para atendimento</p>
                        <p class="mt-1 text-sm text-slate-600">
                            Você é técnico da área {{ chamado.area?.nome }} e pode registrar o atendimento deste chamado.
                        </p>
                        <Link
                            :href="`/chamados/${chamado.id}/atender`"
                            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            Atender chamado
                        </Link>
                    </section>

                    <section v-else class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-5">
                        <p class="text-sm font-semibold text-slate-700">Aguardando atendimento</p>
                        <p class="mt-1 text-sm text-slate-500">
                            Somente um técnico vinculado à área {{ chamado.area?.nome }} pode atender este chamado.
                        </p>
                    </section>
                </template>

                <Link
                    v-if="pode('chamados')"
                    href="/chamados/novo"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Abrir outro chamado
                </Link>
            </aside>
        </div>
    </AppLayout>
</template>
