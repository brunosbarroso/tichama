<script setup lang="ts">
import { reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ChamadoBadge from '@/Components/ChamadoBadge.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { usePermissions } from '@/composables/usePermissions';
import {
    formatDateTimeBR,
    prioridadeLabel,
    statusChamadoLabel,
} from '@/utils/formatters';
import type { ChamadoItem, PaginatedData } from '@/types';

const props = defineProps<{
    slaAtivo: boolean;
    filtros: Record<string, string>;
    chamados: PaginatedData<ChamadoItem>;
}>();

const { user, pode } = usePermissions();
const filtros = reactive<Record<string,string>>({ status: '', prioridade: '', fila: '', ordem: '', ...props.filtros });
const relatorio = '/chamados/relatorio?' + new URLSearchParams(props.filtros);
const campo = 'min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:ring-2 focus:ring-brand';
const adicionais = ['area', 'unidade', 'setor', 'tecnico', 'inicio', 'fim'];
function filtrar() {
    router.get('/chamados', Object.fromEntries(Object.entries(filtros).filter(([, v]) => v)), { preserveScroll: true });
}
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

        <form role="search" class="mb-5 space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" @submit.prevent="filtrar">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <input v-model.trim="filtros.busca" type="search" maxlength="120" :class="campo" class="lg:col-span-2" aria-label="Buscar chamados" placeholder="Número, título ou solicitante" />
                <select v-model="filtros.status" :class="campo" aria-label="Status">
                    <option value="">Todos os status</option>
                    <option v-for="s in ['aberto','em_andamento','concluido','cancelado']" :key="s" :value="s">{{ statusChamadoLabel(s) }}</option>
                </select>
                <select v-model="filtros.prioridade" :class="campo" aria-label="Prioridade">
                    <option value="">Toda prioridade</option>
                    <option v-for="p in ['alta','media','baixa']" :key="p" :value="p">{{ prioridadeLabel(p) }}</option>
                </select>
                <select v-model="filtros.fila" :class="campo" aria-label="Fila">
                    <option value="">Toda a fila</option><option value="meus">Abertos por mim</option><option value="atribuidos">Atribuídos a mim</option>
                </select>
                <select v-model="filtros.ordem" :class="campo" aria-label="Ordenação">
                    <option value="">Mais recentes</option><option value="antigos">Mais antigos</option><option value="prioridade">Maior prioridade</option>
                </select>
            </div>
            <details :open="adicionais.some(k => filtros[k])">
                <summary class="cursor-pointer text-sm font-semibold text-brand">Local, técnico e período</summary>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <label v-for="(nome, key) in { area: 'Área', unidade: 'Unidade', setor: 'Setor', tecnico: 'Técnico', inicio: 'De', fim: 'Até' }" :key="key" class="grid gap-1 text-xs font-medium text-slate-700">
                        {{ nome }}
                        <input v-model="filtros[key]" :type="['inicio','fim'].includes(key) ? 'date' : 'text'" :min="key === 'fim' ? filtros.inicio : undefined" maxlength="100" :class="campo" />
                    </label>
                </div>
            </details>
            <label v-if="filtros.ativo_id" class="flex items-center gap-2 text-sm">
                Código do ativo <input v-model="filtros.ativo_id" type="number" min="1" class="w-28" :class="campo" />
            </label>
            <label v-if="slaAtivo" class="flex items-center gap-2 text-sm">
                <input v-model="filtros.prazo" type="checkbox" true-value="atrasados" false-value="" /> Somente fora do prazo
            </label>
            <div class="flex flex-wrap items-center gap-4 text-sm">
                <label class="flex items-center gap-2 text-slate-700">
                    <input v-model="filtros.vista" type="checkbox" true-value="quadro" false-value="" /> Quadro por status
                </label>
                <a :href="relatorio" class="text-brand underline">Resumo da fila em CSV</a>
                <span class="mr-auto text-slate-600">{{ chamados.total }} {{ chamados.total === 1 ? 'resultado' : 'resultados' }}</span>
                <Link href="/chamados" class="font-medium text-brand">Limpar</Link>
                <button class="rounded-lg bg-brand px-4 py-2 font-semibold text-white hover:bg-brand-dark">Filtrar</button>
            </div>
        </form>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="chamados.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" />
                    </svg>
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Nenhum chamado encontrado</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">
                    {{ Object.keys(props.filtros).length ? 'Tente outros filtros ou limpe a busca.' : pode('chamados') ? 'Comece registrando uma nova solicitação de atendimento.' : 'Nenhum chamado disponível para as suas áreas.' }}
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
                <section v-if="props.filtros.vista === 'quadro'" class="p-4">
                    <p class="mb-3 text-xs text-slate-600">Chamados desta página agrupados por status</p>
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div v-for="status in ['aberto', 'em_andamento', 'concluido', 'cancelado']" :key="status" class="space-y-3 rounded-xl bg-slate-50 p-3">
                            <h2><ChamadoBadge tipo="status" :valor="status" /></h2>
                            <Link v-for="item in chamados.data.filter(c => c.status === status)" :key="item.id" :href="'/chamados/' + item.id" class="block rounded-lg border border-slate-200 bg-white p-3 hover:border-brand">
                                <p class="mb-2 break-words text-sm font-semibold text-slate-900">#{{ item.id }} · {{ item.titulo }}</p>
                                <ChamadoBadge tipo="prioridade" :valor="item.prioridade" />
                                <p class="mt-2 text-xs text-slate-600">{{ item.tecnico?.name ?? 'Sem técnico' }}</p>
                            </Link>
                        </div>
                    </div>
                </section>
                <template v-else>
                <ul class="divide-y divide-slate-100 md:hidden">
                    <li v-for="chamado in chamados.data" :key="`mobile-${chamado.id}`" class="space-y-2.5 p-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <ChamadoBadge tipo="status" :valor="chamado.status" />
                            <ChamadoBadge tipo="prioridade" :valor="chamado.prioridade" />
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
                            <span v-if="chamado.tecnico">Técnico: {{ chamado.tecnico.name }}</span>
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
                                    <ChamadoBadge tipo="prioridade" :valor="chamado.prioridade" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <ChamadoBadge tipo="status" :valor="chamado.status" />
                                    <p v-if="chamado.tecnico || chamado.atendimento?.tecnico" class="mt-1 text-xs text-slate-400">
                                        por {{ chamado.tecnico?.name ?? chamado.atendimento?.tecnico?.name }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                    {{ formatDateTimeBR(chamado.created_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                </template>
                <div v-if="chamados.last_page > 1" class="border-t border-slate-100 px-5 py-4">
                    <Pagination :links="chamados.links" :from="chamados.from" :to="chamados.to" :total="chamados.total" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
