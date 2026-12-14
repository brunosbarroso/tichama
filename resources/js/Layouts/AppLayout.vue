<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLink from '@/Components/AppLink.vue';
import FlashBanner from '@/Components/FlashBanner.vue';
import { usePermissions } from '@/composables/usePermissions';

/**
 * Prefixos de rotas já migrados para Inertia.
 * Conforme cada módulo for migrado nas próximas fases, adicione o prefixo aqui
 * para trocar a navegação de <a> (Blade) para <Link> (SPA Inertia).
 */
const INERTIA_MIGRATED_PREFIXES = new Set<string>(['dashboard', 'unidades', 'setores', 'areas', 'chamados', 'ativos', 'materiais', 'definicoes']);

defineProps<{
    title?: string;
}>();

const { modulosDisponiveis, moduloAtivo, pode, podeQualquer, rotaAtiva } = usePermissions();

const cadastrosOpen = ref(false);
const dropdownRef = ref<HTMLElement | null>(null);

const navLink = 'shrink-0 rounded-lg px-3 py-2 text-sm transition';
const navActive = 'bg-brand-light font-semibold text-brand';
const navIdle = 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900';
const dropdownLink = 'flex items-center px-4 py-2 text-sm transition';
const dropdownActive = 'bg-brand-light font-semibold text-brand';
const dropdownIdle = 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900';

const temChamados = computed(() => podeQualquer(['chamados', 'atendimentos']));
const temCadastros = computed(() => podeQualquer(['definicoes', 'unidades', 'setores', 'areas']));
const cadastrosAtivo = computed(() => rotaAtiva('definicoes.*', 'unidades.*', 'setores.*', 'areas.*'));

function usaInertia(prefixo: string): boolean {
    return INERTIA_MIGRATED_PREFIXES.has(prefixo);
}

function trocarModulo(event: Event): void {
    const target = event.target as HTMLSelectElement;
    router.post('/modulos', { modulo: target.value });
}

function sair(): void {
    router.post('/logout');
}

function handleDocumentClick(event: MouseEvent): void {
    if (cadastrosOpen.value && dropdownRef.value && !dropdownRef.value.contains(event.target as Node)) {
        cadastrosOpen.value = false;
    }
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        cadastrosOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen bg-brand-soft font-sans text-slate-900 antialiased">
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-5 py-3 sm:px-8">
                <AppLink href="/dashboard" :inertia="usaInertia('dashboard')" class="inline-flex items-center" aria-label="Tichama — painel">
                    <img src="/images/tichama-logo.svg" alt="Tichama" class="h-10 w-auto">
                </AppLink>

                <nav class="order-3 flex w-full flex-wrap items-center gap-1 sm:order-2 sm:w-auto" aria-label="Navegação principal">
                    <AppLink
                        href="/dashboard"
                        :inertia="usaInertia('dashboard')"
                        :class="[navLink, rotaAtiva('dashboard') ? navActive : navIdle]"
                    >
                        Painel
                    </AppLink>

                    <AppLink
                        v-if="temChamados"
                        href="/chamados"
                        :inertia="usaInertia('chamados')"
                        :class="[navLink, rotaAtiva('chamados.*', 'atendimentos.*') ? navActive : navIdle]"
                    >
                        Chamados
                    </AppLink>

                    <AppLink
                        v-if="pode('ativos')"
                        href="/ativos"
                        :inertia="usaInertia('ativos')"
                        :class="[navLink, rotaAtiva('ativos.*', 'tipos-ativos.*') ? navActive : navIdle]"
                    >
                        Ativos
                    </AppLink>

                    <AppLink
                        v-if="pode('materiais')"
                        href="/materiais"
                        :inertia="usaInertia('materiais')"
                        :class="[navLink, rotaAtiva('materiais.*') ? navActive : navIdle]"
                    >
                        Materiais
                    </AppLink>

                    <AppLink
                        v-if="pode('checklists')"
                        href="/checklists"
                        :inertia="usaInertia('checklists')"
                        :class="[navLink, rotaAtiva('checklists.*') ? navActive : navIdle]"
                    >
                        Checklists
                    </AppLink>

                    <div v-if="temCadastros" ref="dropdownRef" class="relative shrink-0">
                        <button
                            type="button"
                            :aria-expanded="cadastrosOpen"
                            :class="[navLink, cadastrosAtivo ? navActive : navIdle, 'flex cursor-pointer items-center gap-1.5']"
                            @click="cadastrosOpen = !cadastrosOpen"
                        >
                            Cadastros
                            <svg
                                class="h-3.5 w-3.5 transition-transform duration-150"
                                :class="{ 'rotate-180': cadastrosOpen }"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                                stroke="currentColor"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div
                            v-show="cadastrosOpen"
                            class="absolute right-0 top-full z-40 mt-1 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1.5 shadow-xl shadow-slate-900/10 sm:left-0 sm:right-auto"
                        >
                            <AppLink
                                v-if="pode('definicoes')"
                                href="/definicoes"
                                :inertia="usaInertia('definicoes')"
                                :class="[dropdownLink, rotaAtiva('definicoes.*') ? dropdownActive : dropdownIdle]"
                                @click="cadastrosOpen = false"
                            >
                                Definições
                            </AppLink>
                            <AppLink
                                v-if="pode('areas')"
                                href="/areas"
                                :inertia="usaInertia('areas')"
                                :class="[dropdownLink, rotaAtiva('areas.*') ? dropdownActive : dropdownIdle]"
                                @click="cadastrosOpen = false"
                            >
                                Áreas
                            </AppLink>
                            <AppLink
                                v-if="pode('unidades')"
                                href="/unidades"
                                :inertia="usaInertia('unidades')"
                                :class="[dropdownLink, rotaAtiva('unidades.*') ? dropdownActive : dropdownIdle]"
                                @click="cadastrosOpen = false"
                            >
                                Unidades
                            </AppLink>
                            <AppLink
                                v-if="pode('setores')"
                                href="/setores"
                                :inertia="usaInertia('setores')"
                                :class="[dropdownLink, rotaAtiva('setores.*') ? dropdownActive : dropdownIdle]"
                                @click="cadastrosOpen = false"
                            >
                                Setores
                            </AppLink>
                        </div>
                    </div>
                </nav>

                <div class="order-2 ml-auto flex items-center gap-3 sm:order-3">
                    <div v-if="modulosDisponiveis.length > 1">
                        <label for="modulo-selecionado" class="sr-only">Módulo</label>
                        <select
                            id="modulo-selecionado"
                            name="modulo"
                            :value="moduloAtivo ?? ''"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-600 shadow-sm outline-none transition hover:border-slate-300 focus:border-brand focus:ring-4 focus:ring-brand/10"
                            @change="trocarModulo"
                        >
                            <option v-for="modulo in modulosDisponiveis" :key="modulo.key" :value="modulo.key">
                                {{ modulo.label }}
                            </option>
                        </select>
                    </div>

                    <img src="/images/hfm-logo.jpg" alt="HFM" class="hidden h-9 w-auto rounded-md ring-1 ring-slate-900/5 sm:block">

                    <button
                        type="button"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-brand/10"
                        @click="sair"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                        Sair
                    </button>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-5 py-8 sm:px-8 sm:py-10">
            <FlashBanner />
            <slot />
        </main>
    </div>
</template>
