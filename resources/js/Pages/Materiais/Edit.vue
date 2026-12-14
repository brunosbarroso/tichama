<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialForm from './MaterialForm.vue';
import type { AreaItem, MaterialItem } from '@/types';

defineProps<{
    material: MaterialItem;
    areas: AreaItem[];
    tiposSelecionados: number[];
}>();
</script>

<template>
    <AppLayout title="Editar material">
        <div class="mb-6">
            <Link href="/materiais" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Voltar para materiais
            </Link>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Editar material</h1>
            <p class="mt-1 text-sm text-slate-500">Atualize os dados do material {{ material.nome }}.</p>
        </div>

        <MaterialForm :material="material" :areas="areas" :tipos-selecionados="tiposSelecionados" submit-label="Salvar alterações" />
    </AppLayout>
</template>
