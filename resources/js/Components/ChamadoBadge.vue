<script setup lang="ts">
import { prioridadeClasses, prioridadeLabel, statusChamadoClasses, statusChamadoLabel } from '@/utils/formatters';

defineProps<{ tipo: 'status' | 'prioridade'; valor: string }>();
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
        :class="tipo === 'status' ? statusChamadoClasses(valor) : prioridadeClasses(valor)"
    >
        <span v-if="tipo === 'prioridade'" class="sr-only">Prioridade&#160;</span>
        {{ tipo === 'status' ? statusChamadoLabel(valor) : prioridadeLabel(valor) }}
    </span>
</template>
