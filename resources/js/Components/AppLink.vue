<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

withDefaults(
    defineProps<{
        href: string;
        inertia?: boolean;
    }>(),
    {
        inertia: true,
    },
);
</script>

<template>
    <Link v-if="inertia" :href="href">
        <slot />
    </Link>
    <a v-else :href="href">
        <slot />
    </a>
</template>
