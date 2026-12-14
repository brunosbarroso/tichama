<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    bodyClass?: string;
}>();
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen bg-brand-soft font-sans text-slate-900 antialiased" :class="bodyClass">
        <slot />
    </div>
</template>
