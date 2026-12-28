<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FieldError from '@/Components/FieldError.vue';
import { usePermissions } from '@/composables/usePermissions';
import { CHAMADO_PRIORIDADES } from '@/utils/formatters';
import type { AreaItem, UnidadeItem } from '@/types';

interface SimpleOption {
    id: number;
    nome: string;
}

interface AtivoOption {
    id: number;
    descricao: string;
    tipo: string;
}

const props = defineProps<{
    areas: AreaItem[];
    unidades: UnidadeItem[];
    setores: SimpleOption[];
    ativos: AtivoOption[];
    definicoes: SimpleOption[];
    ehUsuarioRestrito: boolean;
    unidadeSelecionada: number | null;
    setorSelecionado: number | null;
}>();

const { pode } = usePermissions();

const form = useForm({
    area_id: '' as number | '',
    unidade_id: props.unidadeSelecionada ?? ('' as number | ''),
    setor_id: props.setorSelecionado ?? ('' as number | ''),
    definicao_problema_id: '' as number | '',
    ativo_id: '' as number | '',
    titulo: '',
    descricao: '',
    prioridade: 'media',
});

const setoresDisponiveis = ref<SimpleOption[]>([...props.setores]);
const ativosDisponiveis = ref<AtivoOption[]>([...props.ativos]);
const definicoesDisponiveis = ref<SimpleOption[]>([...props.definicoes]);

const carregandoSetores = ref(false);
const carregandoAreaDados = ref(false);

const camposFaltantesRestrito = computed(() => {
    const faltantes: string[] = [];
    if (!props.unidadeSelecionada) {
        faltantes.push('unidade');
    }
    if (!props.setorSelecionado) {
        faltantes.push('setor');
    }
    return faltantes;
});

const erroSetor = ref(false);
const erroArea = ref(false);
const repetirSetor = ref(0);
const repetirArea = ref(0);

async function carregar<T>(url: string, signal: AbortSignal): Promise<T[]> {
    const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error('Falha de consulta');
    return response.json();
}

watch([() => form.unidade_id, repetirSetor], async ([id], _, limpar) => {
    if (props.ehUsuarioRestrito) return;
    form.setor_id = '';
    setoresDisponiveis.value = [];
    erroSetor.value = false;
    carregandoSetores.value = !!id;
    if (!id) return;
    const controller = new AbortController();
    limpar(() => controller.abort());
    const { signal } = controller;
    try {
        const dados = await carregar<SimpleOption>('/unidades/' + id + '/setores', signal);
        if (!signal.aborted) setoresDisponiveis.value = dados;
    } catch {
        if (!signal.aborted) erroSetor.value = true;
    } finally {
        if (!signal.aborted) carregandoSetores.value = false;
    }
});

watch([() => form.area_id, repetirArea], async ([id], _, limpar) => {
    form.ativo_id = '';
    form.definicao_problema_id = '';
    ativosDisponiveis.value = [];
    definicoesDisponiveis.value = [];
    erroArea.value = false;
    carregandoAreaDados.value = !!id;
    if (!id) return;
    const controller = new AbortController();
    limpar(() => controller.abort());
    const { signal } = controller;
    try {
        const [ativos, definicoes] = await Promise.all([
            carregar<AtivoOption>('/areas/' + id + '/ativos', signal),
            carregar<SimpleOption>('/areas/' + id + '/definicoes', signal),
        ]);
        if (signal.aborted) return;
        ativosDisponiveis.value = ativos;
        definicoesDisponiveis.value = definicoes;
    } catch {
        if (!signal.aborted) erroArea.value = true;
    } finally {
        if (!signal.aborted) carregandoAreaDados.value = false;
    }
});

function haAlteracoes(): boolean {
    return form.isDirty && !form.processing && !form.wasSuccessful;
}

function avisarSaida(event: BeforeUnloadEvent): void {
    if (haAlteracoes()) {
        event.preventDefault();
        event.returnValue = true;
    }
}

const removerAviso = router.on('before', (event) => {
    if (event.detail.visit.method === 'get' && haAlteracoes()) {
        return window.confirm('Descartar as alterações e sair do formulário?');
    }
});
if (typeof window !== 'undefined') window.addEventListener('beforeunload', avisarSaida);
onUnmounted(() => {
    removerAviso();
    window.removeEventListener('beforeunload', avisarSaida);
});

function submit(): void {
    form.post('/chamados', {
        onError: async () => {
            await nextTick();
            document.querySelector<HTMLElement>('form [aria-invalid="true"]:not(:disabled)')?.focus();
        },
    });
}
</script>

<template>
    <AppLayout title="Novo chamado">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <Link href="/chamados" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Voltar para chamados
                </Link>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Abrir chamado</h1>
                <p class="mt-1 text-sm text-slate-500">Selecione a área responsável e informe onde o atendimento será realizado.</p>
            </div>
        </div>

        <form class="space-y-6" @submit.prevent="submit">
            <div
                v-if="ehUsuarioRestrito && camposFaltantesRestrito.length > 0"
                class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800"
            >
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <p>
                    Seu cadastro não possui {{ camposFaltantesRestrito.join(' e ') }}
                    definido{{ camposFaltantesRestrito.length > 1 ? 's' : '' }}.
                    Procure um administrador para atualizar seus dados antes de abrir um chamado.
                </p>
            </div>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Direcionamento</h2>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-3">
                    <div>
                        <label for="area_id" class="mb-2 block text-sm font-semibold text-slate-700">
                            Área <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="area_id"
                            v-model="form.area_id"
                            :aria-invalid="!!form.errors.area_id"
                            :aria-describedby="form.errors.area_id ? 'erro-area_id' : undefined"
                            name="area_id"
                            required
                            autofocus
                            class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                            :class="form.errors.area_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                        >
                            <option value="">Selecione a área</option>
                            <option v-for="area in areas" :key="area.id" :value="area.id">{{ area.nome }}</option>
                        </select>
                        <p v-if="erroArea" role="alert" class="mt-2 text-sm text-red-700">
                            Falha ao carregar os equipamentos e problemas.
                            <button type="button" class="font-semibold underline" @click="repetirArea++">Tentar novamente</button>
                        </p>
                        <FieldError id="erro-area_id" :message="form.errors.area_id" />
                    </div>

                    <div>
                        <label for="unidade_id" class="mb-2 block text-sm font-semibold text-slate-700">
                            Unidade <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="unidade_id"
                            v-model="form.unidade_id"
                            :aria-invalid="!!form.errors.unidade_id"
                            :aria-describedby="form.errors.unidade_id ? 'erro-unidade_id' : undefined"
                            name="unidade_id"
                            required
                            :disabled="ehUsuarioRestrito"
                            class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60"
                            :class="form.errors.unidade_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                        >
                            <option value="">Selecione a unidade</option>
                            <option v-for="unidade in unidades" :key="unidade.id" :value="unidade.id">{{ unidade.nome }}</option>
                        </select>
                        <p v-if="erroSetor" role="alert" class="mt-2 text-sm text-red-700">
                            Falha ao carregar os setores.
                            <button type="button" class="font-semibold underline" @click="repetirSetor++">Tentar novamente</button>
                        </p>
                        <FieldError id="erro-unidade_id" :message="form.errors.unidade_id" />
                        <p v-if="ehUsuarioRestrito" class="mt-1.5 text-xs text-slate-400">Definida pelo seu cadastro de usuário.</p>
                    </div>

                    <div>
                        <label for="setor_id" class="mb-2 block text-sm font-semibold text-slate-700">
                            Setor <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="setor_id"
                            v-model="form.setor_id"
                            :aria-invalid="!!form.errors.setor_id"
                            :aria-describedby="form.errors.setor_id ? 'erro-setor_id' : undefined"
                            name="setor_id"
                            required
                            :disabled="ehUsuarioRestrito || !form.unidade_id || carregandoSetores || setoresDisponiveis.length === 0"
                            class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60"
                            :class="form.errors.setor_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                        >
                            <option value="">
                                <template v-if="!form.unidade_id">Selecione a unidade primeiro</template>
                                <template v-else-if="carregandoSetores">Carregando setores...</template>
                                <template v-else-if="setoresDisponiveis.length === 0">{{ erroSetor ? 'Setores indisponíveis' : 'Nenhum setor cadastrado' }}</template>
                                <template v-else>Selecione o setor</template>
                            </option>
                            <option v-for="setor in setoresDisponiveis" :key="setor.id" :value="setor.id">{{ setor.nome }}</option>
                        </select>
                        <FieldError id="erro-setor_id" :message="form.errors.setor_id" />
                        <p v-if="ehUsuarioRestrito" class="mt-1.5 text-xs text-slate-400">Definido pelo seu cadastro de usuário.</p>
                        <p v-else class="mt-1.5 text-xs text-slate-400">Os setores são carregados conforme a unidade escolhida.</p>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="definicao_problema_id" class="mb-2 block text-sm font-semibold text-slate-700">
                            Tipo do problema <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="definicao_problema_id"
                            v-model="form.definicao_problema_id"
                            :aria-invalid="!!form.errors.definicao_problema_id"
                            :aria-describedby="form.errors.definicao_problema_id ? 'erro-definicao_problema_id' : undefined"
                            name="definicao_problema_id"
                            required
                            :disabled="!form.area_id || carregandoAreaDados || definicoesDisponiveis.length === 0"
                            class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60"
                            :class="form.errors.definicao_problema_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                        >
                            <option value="">
                                <template v-if="!form.area_id">Selecione a área primeiro</template>
                                <template v-else-if="carregandoAreaDados">Carregando definições...</template>
                                <template v-else-if="definicoesDisponiveis.length === 0">{{ erroArea ? 'Consulta indisponível' : 'Nenhuma definição cadastrada para esta área' }}</template>
                                <template v-else>Selecione o tipo</template>
                            </option>
                            <option v-for="definicao in definicoesDisponiveis" :key="definicao.id" :value="definicao.id">
                                {{ definicao.nome }}
                            </option>
                        </select>
                        <FieldError id="erro-definicao_problema_id" :message="form.errors.definicao_problema_id" />
                        <p class="mt-1.5 text-xs text-slate-400">
                            Os tipos são carregados a partir das definições de problema da área escolhida.
                            <Link v-if="pode('definicoes')" href="/definicoes/create" class="font-medium text-brand hover:underline">
                                Cadastre uma definição
                            </Link>
                            <template v-if="pode('definicoes')">.</template>
                        </p>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="ativo_id" class="mb-2 block text-sm font-semibold text-slate-700">
                            Ativo <span class="text-xs font-normal text-slate-400">(opcional)</span>
                        </label>
                        <select
                            id="ativo_id"
                            v-model="form.ativo_id"
                            :aria-invalid="!!form.errors.ativo_id"
                            :aria-describedby="form.errors.ativo_id ? 'erro-ativo_id' : undefined"
                            name="ativo_id"
                            :disabled="!form.area_id || carregandoAreaDados"
                            class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60"
                            :class="form.errors.ativo_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                        >
                            <option value="">
                                <template v-if="!form.area_id">Selecione a área primeiro</template>
                                <template v-else-if="carregandoAreaDados">Carregando ativos...</template>
                                <template v-else-if="ativosDisponiveis.length === 0">{{ erroArea ? 'Consulta indisponível' : 'Nenhum ativo cadastrado' }}</template>
                                <template v-else>Nenhum ativo específico</template>
                            </option>
                            <option v-for="ativo in ativosDisponiveis" :key="ativo.id" :value="ativo.id">
                                {{ ativo.descricao }} — {{ ativo.tipo }}
                            </option>
                        </select>
                        <FieldError id="erro-ativo_id" :message="form.errors.ativo_id" />
                        <p class="mt-1.5 text-xs text-slate-400">Os ativos são carregados de acordo com a área escolhida.</p>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Detalhes do chamado</h2>
                </div>

                <div class="space-y-5 p-6">
                    <div>
                        <label for="titulo" class="mb-2 block text-sm font-semibold text-slate-700">
                            Título <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="titulo"
                            v-model="form.titulo"
                            :aria-invalid="!!form.errors.titulo"
                            :aria-describedby="form.errors.titulo ? 'erro-titulo' : undefined"
                            name="titulo"
                            type="text"
                            required
                            maxlength="150"
                            placeholder="Resuma o problema em poucas palavras"
                            class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                            :class="form.errors.titulo ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                        >
                        <FieldError id="erro-titulo" :message="form.errors.titulo" />
                    </div>

                    <div>
                        <label for="descricao" class="mb-2 block text-sm font-semibold text-slate-700">
                            Descrição <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            id="descricao"
                            v-model="form.descricao"
                            :aria-invalid="!!form.errors.descricao"
                            :aria-describedby="form.errors.descricao ? 'erro-descricao' : undefined"
                            name="descricao"
                            rows="5"
                            required
                            maxlength="5000"
                            placeholder="Descreva o problema, o local exato e o que já foi verificado."
                            class="block w-full resize-y rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                            :class="form.errors.descricao ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                        ></textarea>
                        <FieldError id="erro-descricao" :message="form.errors.descricao" />
                    </div>

                    <div class="sm:max-w-xs">
                        <label for="prioridade" class="mb-2 block text-sm font-semibold text-slate-700">
                            Prioridade <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="prioridade"
                            v-model="form.prioridade"
                            :aria-invalid="!!form.errors.prioridade"
                            :aria-describedby="form.errors.prioridade ? 'erro-prioridade' : undefined"
                            name="prioridade"
                            required
                            class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                            :class="form.errors.prioridade ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                        >
                            <option v-for="(rotulo, valor) in CHAMADO_PRIORIDADES" :key="valor" :value="valor">
                                {{ rotulo }}
                            </option>
                        </select>
                        <p class="mt-2 text-xs text-slate-600">Alta para trabalho interrompido, média para impacto parcial e baixa para pedidos sem urgência.</p>
                        <FieldError id="erro-prioridade" :message="form.errors.prioridade" />
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <Link
                    href="/chamados"
                    class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                >
                    Cancelar
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing || carregandoSetores || carregandoAreaDados"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    {{ form.processing ? 'Abrindo...' : 'Abrir chamado' }}
                </button>
            </div>
        </form>
    </AppLayout>
</template>
