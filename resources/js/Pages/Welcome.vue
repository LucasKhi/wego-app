<script setup>
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoLogo from '@/Components/DesignSystem/WeGoLogo.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    ShieldCheck,
    SlidersHorizontal,
    Users,
    Wallet,
} from 'lucide-vue-next';
import { computed } from 'vue';

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => user.value?.is_admin === true);

const highlights = [
    {
        title: 'Uma só conta',
        description: 'Dirija ou vá de carona quando quiser.',
        icon: Users,
        tileClasses: 'border-primary/15 bg-pastel-lavender text-primary',
    },
    {
        title: 'Desvio claro',
        description: 'Veja até quantos km o motorista desvia.',
        icon: SlidersHorizontal,
        tileClasses: 'border-warn/20 bg-pastel-butter text-warn',
    },
    {
        title: 'Rateio justo',
        description: 'Divisão transparente de custos por trajeto.',
        icon: Wallet,
        tileClasses: 'border-accent-deep/15 bg-pastel-sage text-accent-deep',
    },
];
</script>

<template>
    <Head title="Caronas para sua rotina diária" />

    <div class="flex min-h-[100dvh] flex-col bg-canvas text-ink">
        <a href="#conteudo-principal" class="skip-link">
            Pular para o conteúdo principal
        </a>

        <!-- Clean Sticky Liquid Glass Top Bar -->
        <header
            class="wego-glass-bar sticky top-0 z-30 w-full"
            style="padding-top: env(safe-area-inset-top, 0px);"
        >
            <div
                class="mx-auto flex max-w-5xl items-center justify-between gap-2 px-4 py-2.5 sm:px-6"
            >
                <Link
                    :href="route('welcome')"
                    class="inline-flex min-h-[44px] shrink-0 items-center rounded-2xl px-1.5 transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                    aria-label="Página inicial do WeGo"
                >
                    <WeGoLogo size="sm" />
                </Link>

                <nav
                    v-if="canLogin"
                    aria-label="Acesso à plataforma"
                    class="flex min-w-0 items-center gap-1.5 sm:gap-2.5"
                >
                    <template v-if="user">
                        <Link
                            v-if="isAdmin"
                            :href="route('admin.dashboard')"
                            class="inline-flex min-h-[44px] touch-manipulation items-center gap-1.5 rounded-wego-btn border border-primary/20 bg-pastel-lavender px-3 text-xs font-semibold text-primary-deep transition hover:bg-primary hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 sm:px-4 sm:text-sm"
                        >
                            <ShieldCheck class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                            <span>Admin</span>
                        </Link>

                        <Link
                            :href="route('routines.index')"
                            class="inline-flex min-h-[44px] touch-manipulation items-center gap-1.5 rounded-wego-btn bg-primary px-4 text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:px-5"
                        >
                            <span>Abrir app</span>
                            <ArrowRight class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                        </Link>
                    </template>

                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="inline-flex min-h-[44px] touch-manipulation items-center rounded-wego-btn px-3 text-sm font-semibold text-primary-deep transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 sm:px-4"
                        >
                            Entrar
                        </Link>

                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="inline-flex min-h-[44px] touch-manipulation items-center rounded-wego-btn bg-primary px-4 text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:px-5"
                        >
                            Criar conta
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main id="conteudo-principal" tabindex="-1" class="flex-1 focus:outline-none">
            <!-- Direct Airy Hero -->
            <section
                class="bg-gradient-to-b from-pastel-lavender/45 via-canvas to-canvas"
            >
                <div class="mx-auto max-w-5xl px-4 pb-10 pt-10 sm:px-6 sm:pb-14 sm:pt-14 lg:pt-16">
                    <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-10">
                        <div class="min-w-0 space-y-5 lg:col-span-7">
                            <h1
                                class="font-display font-extrabold tracking-tight text-ink"
                                style="
                                    font-size: clamp(1.85rem, 1.4rem + 2.2vw, 3rem);
                                    line-height: 1.12;
                                "
                            >
                                Caronas para sua rotina diária
                            </h1>

                            <p class="wego-prose font-body text-base leading-relaxed text-ink-soft sm:text-lg">
                                Ofereça ou peça caronas com quem faz o mesmo caminho.
                            </p>

                            <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:flex-wrap">
                                <template v-if="user">
                                    <Link
                                        :href="route('routines.index')"
                                        class="inline-flex min-h-[52px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-7 text-base font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:w-auto"
                                    >
                                        <span>Minhas rotinas</span>
                                        <ArrowRight class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                    </Link>

                                    <Link
                                        v-if="isAdmin"
                                        :href="route('admin.dashboard')"
                                        class="inline-flex min-h-[52px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn border-[1.5px] border-primary/80 bg-white/95 px-7 text-base font-semibold text-primary-deep transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:w-auto"
                                    >
                                        <ShieldCheck class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                        <span>Painel Admin</span>
                                    </Link>
                                </template>

                                <template v-else>
                                    <Link
                                        v-if="canRegister"
                                        :href="route('register')"
                                        class="inline-flex min-h-[52px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-7 text-base font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:w-auto"
                                    >
                                        <span>Começar agora</span>
                                        <ArrowRight class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                    </Link>

                                    <Link
                                        :href="route('login')"
                                        class="inline-flex min-h-[52px] w-full touch-manipulation items-center justify-center rounded-wego-btn border-[1.5px] border-primary/80 bg-white/95 px-7 text-base font-semibold text-primary-deep transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:w-auto"
                                    >
                                        Já tenho conta
                                    </Link>
                                </template>
                            </div>
                        </div>

                        <!-- BlaBlaCar-Style Clean Route Preview Card -->
                        <div class="min-w-0 lg:col-span-5">
                            <div class="wego-glass-surface rounded-wego-showcase p-5 sm:p-6">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="font-display text-2xl font-extrabold text-ink">
                                        07:15
                                    </span>

                                    <span
                                        class="inline-flex items-center rounded-full border border-accent-deep/20 bg-pastel-sage px-3 py-1 font-display text-sm font-extrabold text-accent-deep"
                                    >
                                        R$ 7,50
                                    </span>
                                </div>

                                <!-- Vertical Route Connector -->
                                <div class="mt-4 flex items-stretch gap-3">
                                    <div
                                        class="flex flex-col items-center py-1"
                                        aria-hidden="true"
                                    >
                                        <span class="h-3 w-3 rounded-full bg-primary" />
                                        <span class="my-1 w-0.5 flex-1 rounded-full bg-line" />
                                        <span class="h-3 w-3 rounded-[3px] bg-sky-ink" />
                                    </div>

                                    <div class="min-w-0 flex-1 space-y-3">
                                        <p class="truncate font-display text-base font-extrabold text-ink">
                                            Jardim Camburi
                                        </p>
                                        <p class="truncate font-display text-base font-extrabold text-ink">
                                            UFES
                                        </p>
                                    </div>
                                </div>

                                <div
                                    class="mt-5 flex flex-wrap items-center gap-2 border-t border-line pt-4"
                                >
                                    <WeGoBadgeStatus tone="motorista" label="Motorista" size="sm" />
                                    <span
                                        class="inline-flex min-h-[24px] items-center rounded-full border border-warn/20 bg-pastel-butter px-2.5 py-0.5 text-[11px] font-semibold text-amber-900"
                                    >
                                        Desvio ≤ 3 km
                                    </span>
                                    <WeGoBadgeStatus tone="confirmado" label="Verificado" size="sm" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3 Ultra-Concise Highlights -->
            <section class="mx-auto max-w-5xl px-4 pb-12 pt-4 sm:px-6 sm:pb-16">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <article
                        v-for="item in highlights"
                        :key="item.title"
                        class="wego-card-calm wego-interactive-lift flex min-w-0 items-start gap-3.5 p-5"
                    >
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
                            :class="item.tileClasses"
                            aria-hidden="true"
                        >
                            <component :is="item.icon" class="h-6 w-6" :stroke-width="2" />
                        </div>

                        <div class="min-w-0">
                            <h2 class="wego-title">{{ item.title }}</h2>
                            <p class="wego-support mt-1">
                                {{ item.description }}
                            </p>
                        </div>
                    </article>
                </div>
            </section>
        </main>

        <footer
            class="border-t border-line bg-white/85 py-5"
            style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom, 0px));"
        >
            <div
                class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 font-body text-xs text-ink-soft sm:px-6"
            >
                <p class="font-semibold text-ink">WeGo</p>
                <p>Carona solidária · LGPD</p>
            </div>
        </footer>
    </div>
</template>
