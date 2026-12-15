<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import FlashBanner from '@/Components/FlashBanner.vue';
import { usePermissions } from '@/composables/usePermissions';

defineProps<{
    title?: string;
}>();

const { modulosDisponiveis, moduloAtivo, pode, podeQualquer, rotaAtiva } = usePermissions();

const cadastrosOpen = ref(false);
const mobileMenuOpen = ref(false);
const mobileCadastrosOpen = ref(false);
const dropdownRef = ref<HTMLElement | null>(null);
const headerRef = ref<HTMLElement | null>(null);

const navLink = 'shrink-0 rounded-lg px-3 py-2 text-sm transition';
const navActive = 'bg-brand-light font-semibold text-brand';
const navIdle = 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900';
const mobileNavLink = 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-sm transition';
const dropdownLink = 'flex items-center px-4 py-2 text-sm transition';
const dropdownActive = 'bg-brand-light font-semibold text-brand';
const dropdownIdle = 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900';

const temChamados = computed(() => podeQualquer(['chamados', 'atendimentos']));
const temCadastros = computed(() => podeQualquer(['definicoes', 'unidades', 'setores', 'areas', 'checklists']));
const cadastrosAtivo = computed(() =>
    rotaAtiva('definicoes.*', 'unidades.*', 'setores.*', 'areas.*', 'tipos-checklists.*'),
);

function toggleMobileMenu(): void {
    mobileMenuOpen.value = !mobileMenuOpen.value;

    if (mobileMenuOpen.value && cadastrosAtivo.value) {
        mobileCadastrosOpen.value = true;
    }
}

function fecharMenus(): void {
    cadastrosOpen.value = false;
    mobileMenuOpen.value = false;
}

function trocarModulo(event: Event): void {
    const target = event.target as HTMLSelectElement;
    fecharMenus();
    router.post('/modulos', { modulo: target.value });
}

function sair(): void {
    fecharMenus();
    router.post('/logout');
}

function handleDocumentClick(event: MouseEvent): void {
    const target = event.target as Node;

    if (cadastrosOpen.value && dropdownRef.value && !dropdownRef.value.contains(target)) {
        cadastrosOpen.value = false;
    }

    if (mobileMenuOpen.value && headerRef.value && !headerRef.value.contains(target)) {
        mobileMenuOpen.value = false;
    }
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        fecharMenus();
    }
}

let removeNavigateListener: (() => void) | null = null;

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleKeydown);
    removeNavigateListener = router.on('navigate', () => {
        fecharMenus();
    });
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
    document.removeEventListener('keydown', handleKeydown);
    removeNavigateListener?.();
});
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen bg-brand-soft font-sans text-slate-900 antialiased">
        <header ref="headerRef" class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-8">
                <div class="flex items-center gap-6">
                    <Link
                        href="/dashboard"
                        class="inline-flex shrink-0 items-center"
                        aria-label="Tichama — painel"
                        @click="fecharMenus"
                    >
                        <img src="/images/tichama-logo.svg" alt="Tichama" class="h-8 w-auto sm:h-10">
                    </Link>

                    <nav class="hidden items-center gap-1 md:flex" aria-label="Navegação principal">
                        <Link
                            href="/dashboard"
                            :class="[navLink, rotaAtiva('dashboard') ? navActive : navIdle]"
                        >
                            Painel
                        </Link>

                        <Link
                            v-if="temChamados"
                            href="/chamados"
                            :class="[navLink, rotaAtiva('chamados.*', 'atendimentos.*') ? navActive : navIdle]"
                        >
                            Chamados
                        </Link>

                        <Link
                            v-if="pode('ativos')"
                            href="/ativos"
                            :class="[navLink, rotaAtiva('ativos.*', 'tipos-ativos.*') ? navActive : navIdle]"
                        >
                            Ativos
                        </Link>

                        <Link
                            v-if="pode('materiais')"
                            href="/materiais"
                            :class="[navLink, rotaAtiva('materiais.*') ? navActive : navIdle]"
                        >
                            Materiais
                        </Link>

                        <Link
                            v-if="pode('checklists')"
                            href="/checklists"
                            :class="[navLink, rotaAtiva('checklists.*') ? navActive : navIdle]"
                        >
                            Checklists
                        </Link>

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
                                class="absolute left-0 top-full z-40 mt-1 w-52 overflow-hidden rounded-xl border border-slate-200 bg-white py-1.5 shadow-xl shadow-slate-900/10"
                            >
                                <Link
                                    v-if="pode('definicoes')"
                                    href="/definicoes"
                                    :class="[dropdownLink, rotaAtiva('definicoes.*') ? dropdownActive : dropdownIdle]"
                                    @click="cadastrosOpen = false"
                                >
                                    Definições
                                </Link>
                                <Link
                                    v-if="pode('areas')"
                                    href="/areas"
                                    :class="[dropdownLink, rotaAtiva('areas.*') ? dropdownActive : dropdownIdle]"
                                    @click="cadastrosOpen = false"
                                >
                                    Áreas
                                </Link>
                                <Link
                                    v-if="pode('unidades')"
                                    href="/unidades"
                                    :class="[dropdownLink, rotaAtiva('unidades.*') ? dropdownActive : dropdownIdle]"
                                    @click="cadastrosOpen = false"
                                >
                                    Unidades
                                </Link>
                                <Link
                                    v-if="pode('setores')"
                                    href="/setores"
                                    :class="[dropdownLink, rotaAtiva('setores.*') ? dropdownActive : dropdownIdle]"
                                    @click="cadastrosOpen = false"
                                >
                                    Setores
                                </Link>
                                <Link
                                    v-if="pode('checklists')"
                                    href="/tipos-checklists"
                                    :class="[dropdownLink, rotaAtiva('tipos-checklists.*') ? dropdownActive : dropdownIdle]"
                                    @click="cadastrosOpen = false"
                                >
                                    Tipos de checklist
                                </Link>
                            </div>
                        </div>
                    </nav>
                </div>

                <div class="hidden items-center gap-3 md:flex">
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

                    <img src="/images/hfm-logo.jpg" alt="HFM" class="hidden h-9 w-auto rounded-md ring-1 ring-slate-900/5 lg:block">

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

                <button
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-xs transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-brand/10 md:hidden"
                    :aria-expanded="mobileMenuOpen"
                    aria-controls="mobile-nav-menu"
                    aria-label="Abrir menu principal"
                    @click="toggleMobileMenu"
                >
                    <svg
                        v-if="!mobileMenuOpen"
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.8"
                        stroke="currentColor"
                        aria-hidden="true"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <svg
                        v-else
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.8"
                        stroke="currentColor"
                        aria-hidden="true"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                    <span>{{ mobileMenuOpen ? 'Fechar' : 'Menu' }}</span>
                </button>
            </div>

            <div
                v-show="mobileMenuOpen"
                id="mobile-nav-menu"
                class="border-t border-slate-200/80 bg-white px-4 pb-4 pt-3 shadow-lg shadow-slate-900/5 md:hidden"
            >
                <nav class="space-y-1" aria-label="Navegação mobile">
                    <Link
                        href="/dashboard"
                        :class="[mobileNavLink, rotaAtiva('dashboard') ? navActive : navIdle]"
                        @click="fecharMenus"
                    >
                        Painel
                    </Link>

                    <Link
                        v-if="temChamados"
                        href="/chamados"
                        :class="[mobileNavLink, rotaAtiva('chamados.*', 'atendimentos.*') ? navActive : navIdle]"
                        @click="fecharMenus"
                    >
                        Chamados
                    </Link>

                    <Link
                        v-if="pode('ativos')"
                        href="/ativos"
                        :class="[mobileNavLink, rotaAtiva('ativos.*', 'tipos-ativos.*') ? navActive : navIdle]"
                        @click="fecharMenus"
                    >
                        Ativos
                    </Link>

                    <Link
                        v-if="pode('materiais')"
                        href="/materiais"
                        :class="[mobileNavLink, rotaAtiva('materiais.*') ? navActive : navIdle]"
                        @click="fecharMenus"
                    >
                        Materiais
                    </Link>

                    <Link
                        v-if="pode('checklists')"
                        href="/checklists"
                        :class="[mobileNavLink, rotaAtiva('checklists.*') ? navActive : navIdle]"
                        @click="fecharMenus"
                    >
                        Checklists
                    </Link>

                    <div v-if="temCadastros" class="pt-1">
                        <button
                            type="button"
                            :aria-expanded="mobileCadastrosOpen"
                            :class="[mobileNavLink, cadastrosAtivo ? navActive : navIdle, 'cursor-pointer']"
                            @click="mobileCadastrosOpen = !mobileCadastrosOpen"
                        >
                            <span>Cadastros</span>
                            <svg
                                class="h-4 w-4 transition-transform duration-150"
                                :class="{ 'rotate-180': mobileCadastrosOpen }"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                                stroke="currentColor"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div v-show="mobileCadastrosOpen" class="mt-1 space-y-1 border-l-2 border-slate-100 pl-3 ml-3">
                            <Link
                                v-if="pode('definicoes')"
                                href="/definicoes"
                                :class="[mobileNavLink, rotaAtiva('definicoes.*') ? navActive : navIdle]"
                                @click="fecharMenus"
                            >
                                Definições
                            </Link>
                            <Link
                                v-if="pode('areas')"
                                href="/areas"
                                :class="[mobileNavLink, rotaAtiva('areas.*') ? navActive : navIdle]"
                                @click="fecharMenus"
                            >
                                Áreas
                            </Link>
                            <Link
                                v-if="pode('unidades')"
                                href="/unidades"
                                :class="[mobileNavLink, rotaAtiva('unidades.*') ? navActive : navIdle]"
                                @click="fecharMenus"
                            >
                                Unidades
                            </Link>
                            <Link
                                v-if="pode('setores')"
                                href="/setores"
                                :class="[mobileNavLink, rotaAtiva('setores.*') ? navActive : navIdle]"
                                @click="fecharMenus"
                            >
                                Setores
                            </Link>
                            <Link
                                v-if="pode('checklists')"
                                href="/tipos-checklists"
                                :class="[mobileNavLink, rotaAtiva('tipos-checklists.*') ? navActive : navIdle]"
                                @click="fecharMenus"
                            >
                                Tipos de checklist
                            </Link>
                        </div>
                    </div>
                </nav>

                <div class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                    <div v-if="modulosDisponiveis.length > 1">
                        <label for="modulo-selecionado-mobile" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Módulo
                        </label>
                        <select
                            id="modulo-selecionado-mobile"
                            name="modulo"
                            :value="moduloAtivo ?? ''"
                            class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-700 shadow-xs outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10"
                            @change="trocarModulo"
                        >
                            <option v-for="modulo in modulosDisponiveis" :key="modulo.key" :value="modulo.key">
                                {{ modulo.label }}
                            </option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <img src="/images/hfm-logo.jpg" alt="HFM" class="h-8 w-auto rounded-md ring-1 ring-slate-900/5">

                        <button
                            type="button"
                            class="inline-flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-xs transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                            @click="sair"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                            Sair
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-5 sm:px-8 sm:py-10">
            <FlashBanner />
            <slot />
        </main>
    </div>
</template>
