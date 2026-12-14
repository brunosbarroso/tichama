<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import UnidadeForm from './UnidadeForm.vue';
</script>

<template>
    <AppLayout title="Nova unidade">
        <div class="mb-6">
            <Link href="/unidades" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Voltar para unidades
            </Link>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Nova unidade</h1>
            <p class="mt-1 text-sm text-slate-500">Depois de cadastrar a unidade, vincule seus setores.</p>
        </div>

        <UnidadeForm submit-label="Cadastrar unidade" />
    </AppLayout>
</template>
