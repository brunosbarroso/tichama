<script setup lang="ts">
withDefaults(
    defineProps<{
        id: string;
        busca: string;
        placeholder?: string;
        temFiltros: boolean;
    }>(),
    {
        placeholder: 'Buscar',
    },
);

const emit = defineEmits<{
    'update:busca': [value: string];
    submit: [];
    limpar: [];
}>();
</script>

<template>
    <form class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" role="search" @submit.prevent="emit('submit')">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end">
            <div class="lg:min-w-52 lg:flex-1">
                <label :for="`filtro-${id}-q`" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Buscar
                </label>
                <input
                    :id="`filtro-${id}-q`"
                    :value="busca"
                    name="q"
                    type="search"
                    :placeholder="placeholder"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-500 focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                    @input="emit('update:busca', ($event.target as HTMLInputElement).value)"
                >
            </div>

            <slot />

            <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-1">
                <button
                    type="submit"
                    class="inline-flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand/20 transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/20 lg:flex-initial"
                >
                    Filtrar
                </button>
                <button
                    v-if="temFiltros"
                    type="button"
                    class="cursor-pointer rounded-xl px-3 py-2.5 text-sm font-medium text-slate-600 hover:text-brand focus:outline-none focus:ring-4 focus:ring-brand/10"
                    @click="emit('limpar')"
                >
                    Limpar
                </button>
            </div>
        </div>
    </form>
</template>
