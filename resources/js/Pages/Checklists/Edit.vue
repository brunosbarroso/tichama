<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ChecklistForm from './ChecklistForm.vue';
import type { AreaItem, ChecklistItem, TipoChecklistItem, UnidadeItem } from '@/types';

defineProps<{
    checklist: ChecklistItem;
    areas: AreaItem[];
    tipos: TipoChecklistItem[];
    unidades: UnidadeItem[];
    setores: Array<{ id: number; nome: string }>;
}>();
</script>

<template>
    <AppLayout title="Editar checklist">
        <div class="mb-6">
            <Link
                :href="`/checklists/${checklist.id}`"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Voltar para o checklist
            </Link>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Editar checklist #{{ checklist.id }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Atualize os dados gerais e o status. Os itens são gerenciados na tela do checklist.
            </p>
        </div>

        <ChecklistForm
            :checklist="checklist"
            :areas="areas"
            :tipos="tipos"
            :unidades="unidades"
            :setores="setores"
            submit-label="Salvar alterações"
            :mostrar-itens="false"
            :mostrar-status="true"
        />
    </AppLayout>
</template>
