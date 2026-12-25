<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types';

defineProps<{
    links: PaginationLink[];
    from?: number | null;
    to?: number | null;
    total?: number;
}>();

function formatLabel(label: string): string {
    return label
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/Previous/i, 'Anterior')
        .replace(/Next/i, 'Próxima');
}
</script>

<template>
    <div v-if="links.length > 3" class="mt-6 flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p v-if="total !== undefined && from !== null && to !== null" class="text-sm text-slate-500">
            Mostrando <span class="font-semibold text-slate-700">{{ from }}</span> a
            <span class="font-semibold text-slate-700">{{ to }}</span> de
            <span class="font-semibold text-slate-700">{{ total }}</span> registros
        </p>

        <nav class="flex flex-wrap items-center gap-1" aria-label="Paginação">
            <template v-for="(link, index) in links" :key="index">
                <span
                    v-if="!link.url"
                    class="inline-flex min-w-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm text-slate-500"
                >
                    {{ formatLabel(link.label) }}
                </span>
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    class="inline-flex min-w-9 items-center justify-center rounded-lg border px-3 py-1.5 text-sm font-medium transition"
                    :class="
                        link.active
                            ? 'border-brand bg-brand text-white shadow-sm'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900'
                    "
                >
                    {{ formatLabel(link.label) }}
                </Link>
            </template>
        </nav>
    </div>
</template>
