<script setup lang="ts">
import { ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import FieldError from '@/Components/FieldError.vue';
import { ATIVO_PROPRIEDADES, toDateInputValue } from '@/utils/formatters';
import type { AreaItem, AtivoItem, TipoAtivoOption, UnidadeItem } from '@/types';

interface SimpleOption {
    id: number;
    nome: string;
}

const props = defineProps<{
    ativo?: AtivoItem | null;
    areas: AreaItem[];
    tipos: TipoAtivoOption[];
    unidades: UnidadeItem[];
    setores: SimpleOption[];
    submitLabel: string;
}>();

const form = useForm({
    area_id: props.ativo?.area_id ?? ('' as number | ''),
    tipo_ativo_id: props.ativo?.tipo_ativo_id ?? ('' as number | ''),
    unidade_id: props.ativo?.unidade_id ?? ('' as number | ''),
    setor_id: props.ativo?.setor_id ?? ('' as number | ''),
    descricao: props.ativo?.descricao ?? '',
    propriedade: props.ativo?.propriedade ?? 'proprio',
    data_garantia: toDateInputValue(props.ativo?.data_garantia),
});

const tiposDisponiveis = ref<SimpleOption[]>([...props.tipos]);
const setoresDisponiveis = ref<SimpleOption[]>([...props.setores]);
const carregandoTipos = ref(false);
const carregandoSetores = ref(false);

watch(
    () => form.area_id,
    async (areaId) => {
        form.tipo_ativo_id = '';
        tiposDisponiveis.value = [];

        if (!areaId) {
            return;
        }

        carregandoTipos.value = true;
        try {
            const response = await fetch(`/areas/${areaId}/tipos-ativos`, {
                headers: { Accept: 'application/json' },
            });
            if (response.ok) {
                tiposDisponiveis.value = await response.json();
            }
        } catch {
            tiposDisponiveis.value = [];
        } finally {
            carregandoTipos.value = false;
        }
    },
);

watch(
    () => form.unidade_id,
    async (unidadeId) => {
        form.setor_id = '';
        setoresDisponiveis.value = [];

        if (!unidadeId) {
            return;
        }

        carregandoSetores.value = true;
        try {
            const response = await fetch(`/unidades/${unidadeId}/setores`, {
                headers: { Accept: 'application/json' },
            });
            if (response.ok) {
                setoresDisponiveis.value = await response.json();
            }
        } catch {
            setoresDisponiveis.value = [];
        } finally {
            carregandoSetores.value = false;
        }
    },
);

function submit(): void {
    if (props.ativo) {
        form.put(`/ativos/${props.ativo.id}`);
    } else {
        form.post('/ativos');
    }
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Dados do ativo</h2>
            </div>

            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <div>
                    <label for="area_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        Área <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="area_id"
                        v-model="form.area_id"
                        name="area_id"
                        required
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.area_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                        <option value="">Selecione a área</option>
                        <option v-for="area in areas" :key="area.id" :value="area.id">{{ area.nome }}</option>
                    </select>
                    <FieldError :message="form.errors.area_id" />
                    <p class="mt-1.5 text-xs text-slate-500">Os ativos são filtrados por esta área ao abrir um chamado.</p>
                </div>

                <div>
                    <label for="tipo_ativo_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        Tipo do ativo <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="tipo_ativo_id"
                        v-model="form.tipo_ativo_id"
                        name="tipo_ativo_id"
                        required
                        :disabled="!form.area_id || carregandoTipos || tiposDisponiveis.length === 0"
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60"
                        :class="form.errors.tipo_ativo_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                        <option value="">
                            <template v-if="!form.area_id">Selecione a área primeiro</template>
                            <template v-else-if="carregandoTipos">Carregando tipos...</template>
                            <template v-else-if="tiposDisponiveis.length === 0">Nenhum tipo cadastrado para esta área</template>
                            <template v-else>Selecione o tipo</template>
                        </option>
                        <option v-for="tipo in tiposDisponiveis" :key="tipo.id" :value="tipo.id">{{ tipo.nome }}</option>
                    </select>
                    <FieldError :message="form.errors.tipo_ativo_id" />
                    <p class="mt-1.5 text-xs text-slate-500">
                        Os tipos são carregados conforme a área escolhida.
                        <Link href="/tipos-ativos/create" class="font-medium text-brand hover:underline">Cadastre um novo tipo</Link>.
                    </p>
                </div>

                <div>
                    <label for="unidade_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        Unidade <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="unidade_id"
                        v-model="form.unidade_id"
                        name="unidade_id"
                        required
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.unidade_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                        <option value="">Selecione a unidade</option>
                        <option v-for="unidade in unidades" :key="unidade.id" :value="unidade.id">{{ unidade.nome }}</option>
                    </select>
                    <FieldError :message="form.errors.unidade_id" />
                </div>

                <div>
                    <label for="setor_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        Setor <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="setor_id"
                        v-model="form.setor_id"
                        name="setor_id"
                        required
                        :disabled="!form.unidade_id || carregandoSetores || setoresDisponiveis.length === 0"
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10 disabled:cursor-not-allowed disabled:opacity-60"
                        :class="form.errors.setor_id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                        <option value="">
                            <template v-if="!form.unidade_id">Selecione a unidade primeiro</template>
                            <template v-else-if="carregandoSetores">Carregando setores...</template>
                            <template v-else-if="setoresDisponiveis.length === 0">Nenhum setor cadastrado</template>
                            <template v-else>Selecione o setor</template>
                        </option>
                        <option v-for="setor in setoresDisponiveis" :key="setor.id" :value="setor.id">{{ setor.nome }}</option>
                    </select>
                    <FieldError :message="form.errors.setor_id" />
                    <p class="mt-1.5 text-xs text-slate-500">Os setores são carregados conforme a unidade escolhida.</p>
                </div>

                <div class="sm:col-span-2">
                    <label for="descricao" class="mb-2 block text-sm font-semibold text-slate-700">
                        Descrição <span class="text-red-500">*</span>
                    </label>
                    <textarea
                        id="descricao"
                        v-model="form.descricao"
                        name="descricao"
                        rows="4"
                        required
                        maxlength="2000"
                        placeholder="Descreva o ativo, modelo, patrimônio ou qualquer detalhe que ajude a identificá-lo."
                        class="block w-full resize-y rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.descricao ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    ></textarea>
                    <FieldError :message="form.errors.descricao" />
                </div>

                <div class="sm:col-span-2">
                    <span class="mb-2 block text-sm font-semibold text-slate-700">
                        Propriedade <span class="text-red-500">*</span>
                    </span>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label
                            v-for="(rotulo, valor) in ATIVO_PROPRIEDADES"
                            :key="valor"
                            class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm font-semibold shadow-sm transition hover:border-slate-300"
                            :class="
                                form.propriedade === valor
                                    ? 'border-brand bg-brand-light text-brand'
                                    : 'border-slate-200 bg-slate-50/70 text-slate-700'
                            "
                        >
                            <input
                                v-model="form.propriedade"
                                type="radio"
                                name="propriedade"
                                :value="valor"
                                required
                                class="h-4 w-4 border-slate-300 text-brand focus:ring-brand/30"
                            >
                            {{ rotulo }}
                        </label>
                    </div>
                    <FieldError :message="form.errors.propriedade" />
                </div>

                <div>
                    <label for="data_garantia" class="mb-2 block text-sm font-semibold text-slate-700">Data da garantia</label>
                    <input
                        id="data_garantia"
                        v-model="form.data_garantia"
                        type="date"
                        name="data_garantia"
                        class="block w-full rounded-xl border px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                        :class="form.errors.data_garantia ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/70'"
                    >
                    <FieldError :message="form.errors.data_garantia" />
                    <p class="mt-1.5 text-xs text-slate-500">Data de término da garantia (opcional).</p>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link
                href="/ativos"
                class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
            >
                Cancelar
            </Link>
            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
            >
                {{ form.processing ? 'Salvando...' : submitLabel }}
            </button>
        </div>
    </form>
</template>
