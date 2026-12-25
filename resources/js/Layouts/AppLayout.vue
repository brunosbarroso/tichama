<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppHeader from '@/Components/AppHeader.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import FlashBanner from '@/Components/FlashBanner.vue';

defineProps<{
    title?: string;
}>();
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen bg-brand-soft font-sans text-slate-900 antialiased">
        <a
            href="#conteudo-principal"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[80] focus:rounded-xl focus:bg-brand focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg focus:outline-none focus:ring-4 focus:ring-brand/30"
        >
            Pular para o conteúdo
        </a>

        <AppHeader />

        <main
            id="conteudo-principal"
            tabindex="-1"
            class="mx-auto max-w-6xl px-4 py-5 focus:outline-none sm:px-8 sm:py-10"
        >
            <FlashBanner />
            <slot />
        </main>

        <ConfirmDialog />
    </div>
</template>
