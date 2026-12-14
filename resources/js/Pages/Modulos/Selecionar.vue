<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import type { ModuloConfig } from '@/types';

defineProps<{
    modulos: ModuloConfig[];
}>();

const { user } = usePermissions();

function abrirModulo(chave: string): void {
    router.post('/modulos', { modulo: chave });
}
</script>

<template>
    <AppLayout title="Escolher módulo">
        <div class="mb-8 text-center">
            <p class="text-sm font-medium text-slate-500">Olá, {{ user?.name }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Escolha um módulo para começar</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-slate-500">
                Você tem acesso a mais de um módulo. Selecione abaixo qual deseja abrir. Você poderá trocar de módulo a qualquer momento pelo seletor no topo das telas.
            </p>
        </div>

        <div
            v-if="modulos.length === 0"
            class="mx-auto max-w-xl rounded-2xl border border-dashed border-slate-300 bg-white/70 p-8 text-center"
        >
            <h2 class="text-base font-semibold text-slate-900">Nenhum módulo disponível</h2>
            <p class="mt-1 text-sm text-slate-500">Seu usuário ainda não possui acesso a nenhum módulo. Procure um administrador.</p>
        </div>

        <div v-else class="mx-auto grid max-w-3xl gap-5 sm:grid-cols-2">
            <button
                v-for="modulo in modulos"
                :key="modulo.key"
                type="button"
                class="group flex h-full w-full cursor-pointer flex-col rounded-2xl border border-slate-200 bg-white p-6 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-brand/30 hover:shadow-lg hover:shadow-brand/10 focus:outline-none focus:ring-4 focus:ring-brand/10"
                @click="abrirModulo(modulo.key)"
            >
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-brand-light text-brand">
                    <svg
                        v-if="modulo.key === 'checklist'"
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.8"
                        stroke="currentColor"
                        aria-hidden="true"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2.25-12H6.75A2.25 2.25 0 0 0 4.5 6.25v11.5A2.25 2.25 0 0 0 6.75 20h10.5a2.25 2.25 0 0 0 2.25-2.25V6.25A2.25 2.25 0 0 0 17.25 4Z" />
                    </svg>
                    <svg
                        v-else
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.8"
                        stroke="currentColor"
                        aria-hidden="true"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" />
                    </svg>
                </span>

                <h2 class="mt-4 text-lg font-semibold text-slate-900">{{ modulo.label }}</h2>
                <p class="mt-1 flex-1 text-sm leading-6 text-slate-500">{{ modulo.descricao }}</p>

                <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand">
                    Abrir módulo
                    <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </span>
            </button>
        </div>

        <p class="mt-8 text-center text-sm text-slate-500">
            <Link href="/dashboard" class="font-medium text-brand hover:underline">Ir para o painel</Link>
        </p>
    </AppLayout>
</template>
