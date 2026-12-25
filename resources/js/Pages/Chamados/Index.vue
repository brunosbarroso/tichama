<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { usePermissions } from '@/composables/usePermissions';
import {
    formatDateTimeBR,
    prioridadeClasses,
    prioridadeLabel,
    statusChamadoClasses,
    statusChamadoLabel,
} from '@/utils/formatters';
import type { ChamadoItem, PaginatedData } from '@/types';

defineProps<{
    chamados: PaginatedData<ChamadoItem>;
}>();

const { user, pode } = usePermissions();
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
                            <p v-if="chamado.ativo" class="mt-0.5 text-xs text-slate-400">
                                Ativo: {{ chamado.ativo.descricao }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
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
                                    <p class="mt-0.5 text-xs text-slate-400">
                                        Aberto por {{ chamado.user?.name ?? 'usuário removido' }}
                                    </p>
                                    <p v-if="chamado.ativo" class="mt-0.5 text-xs text-slate-400">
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
                                    <p class="text-xs text-slate-400">{{ chamado.setor?.nome ?? '—' }}</p>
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
                                    <p v-if="chamado.atendimento?.tecnico" class="mt-1 text-xs text-slate-400">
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
