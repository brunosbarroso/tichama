<script setup lang="ts">
defineProps<{
    message?: string | null;
    id?: string;
}>();
</script>

<template>
    <p
        v-if="message"
        :id="id"
        role="alert"
        aria-live="assertive"
        class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-red-600"
    >
        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <span>{{ message }}</span>
    </p>
</template>
