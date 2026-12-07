<script setup>
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoLogo from '@/Components/DesignSystem/WeGoLogo.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarCheck2,
    Car,
    CheckCircle2,
    MapPin,
    Route,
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

const benefits = [
    {
        title: 'Ofereça e peça caronas',
        description:
            'Uma única conta permite cadastrar rotinas como motorista nos dias em que você dirige e como passageiro quando preferir dividir o trajeto.',
        icon: Users,
        tileClasses: 'border-primary/15 bg-pastel-lavender text-primary',
    },
    {
        title: 'Raio de desvio transparente',
        description:
            'Quem dirige informa exatamente quantos quilômetros aceita desviar do caminho, evitando surpresas e tornando a combinação mais justa.',
        icon: SlidersHorizontal,
        tileClasses: 'border-warn/20 bg-pastel-butter text-warn',
    },
    {
        title: 'Rateio solidário sem sustos',
        description:
            'A divisão de combustível e manutenção é estimada com clareza pelo sistema antes de você confirmar a viagem.',
        icon: Wallet,
        tileClasses: 'border-accent-deep/15 bg-pastel-sage text-accent-deep',
    },
    {
        title: 'Privacidade LGPD por padrão',
        description:
            'Verificação de e-mail em duas etapas, confirmação mútua de presença e pontos aproximados exibidos antes do aceite.',
        icon: ShieldCheck,
        tileClasses: 'border-sky-ink/15 bg-pastel-sky text-sky-ink',
    },
];

const steps = [
    {
        number: '1',
        title: 'Crie sua conta verificada',
        description:
            'Cadastre-se com senha forte e confirme seu endereço de e-mail com o código de 6 dígitos.',
        icon: ShieldCheck,
        tileClasses: 'border-primary/15 bg-pastel-lavender text-primary',
    },
    {
        number: '2',
        title: 'Defina sua rotina semanal',
        description:
            'Informe origem, destino, dias da semana, horário e se vai dirigir (com raio de desvio) ou ir de carona.',
        icon: Route,
        tileClasses: 'border-sky-ink/15 bg-pastel-sky text-sky-ink',
    },
    {
        number: '3',
        title: 'Combine e confirme presença',
        description:
            'Encontre pessoas compatíveis com o seu trajeto, alinhe o ponto de encontro e acompanhe suas viagens.',
        icon: CalendarCheck2,
        tileClasses: 'border-accent-deep/15 bg-pastel-sage text-accent-deep',
    },
];
</script>

<template>
    <Head title="Carona Solidária Recorrente" />

    <div class="flex min-h-[100dvh] flex-col bg-canvas text-ink">
        <a href="#conteudo-principal" class="skip-link">
            Pular para o conteúdo principal
        </a>

        <!-- Sticky Liquid Glass Top Bar -->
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
                            <span class="hidden sm:inline">Painel Admin</span>
                            <span class="sm:hidden">Admin</span>
                        </Link>

                        <Link
                            :href="route('routines.index')"
                            class="inline-flex min-h-[44px] touch-manipulation items-center gap-1.5 rounded-wego-btn bg-primary px-3.5 text-xs font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:px-5 sm:text-sm"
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
                            class="inline-flex min-h-[44px] touch-manipulation items-center rounded-wego-btn bg-primary px-3.5 text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:px-5"
                        >
                            Criar conta
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main id="conteudo-principal" tabindex="-1" class="flex-1 focus:outline-none">
            <!-- Calm Editorial Hero -->
            <section
                class="border-b border-line/80 bg-gradient-to-b from-pastel-lavender/45 via-canvas to-canvas"
            >
                <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:py-16">
                    <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-10">
                        <div class="min-w-0 space-y-5 lg:col-span-7">
                            <div
                                class="wego-glass-pill inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-xs font-semibold text-ink sm:text-sm"
                            >
                                <ShieldCheck
                                    class="h-4 w-4 shrink-0 text-accent-deep"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                                <span>Mobilidade solidária · Comunidade verificada</span>
                            </div>

                            <h1
                                class="font-display font-extrabold tracking-tight text-ink"
                                style="
                                    font-size: clamp(1.75rem, 1.35rem + 2vw, 2.85rem);
                                    line-height: 1.15;
                                "
                            >
                                Compartilhe a sua rotina diária com calma, clareza e economia.
                            </h1>

                            <p class="wego-prose font-body text-base leading-relaxed text-ink-soft sm:text-lg">
                                Com uma única conta no WeGo, você
                                <strong class="font-semibold text-ink">oferece caronas</strong> nos
                                dias em que dirige e
                                <strong class="font-semibold text-ink">solicita caronas</strong> nos
                                dias em que prefere ir como passageiro — com verificação de e-mail,
                                rateio justo e privacidade LGPD por padrão.
                            </p>

                            <div class="flex flex-col gap-3 pt-2 sm:flex-row sm:flex-wrap">
                                <template v-if="user">
                                    <Link
                                        :href="route('routines.index')"
                                        class="inline-flex min-h-[52px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-7 text-base font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:w-auto"
                                    >
                                        <span>Ir para Minhas Rotinas</span>
                                        <ArrowRight class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                    </Link>

                                    <Link
                                        v-if="isAdmin"
                                        :href="route('admin.dashboard')"
                                        class="inline-flex min-h-[52px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn border-[1.5px] border-primary/80 bg-white/95 px-7 text-base font-semibold text-primary-deep transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:w-auto"
                                    >
                                        <ShieldCheck class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                        <span>Abrir Painel Admin</span>
                                    </Link>
                                </template>

                                <template v-else>
                                    <Link
                                        v-if="canRegister"
                                        :href="route('register')"
                                        class="inline-flex min-h-[52px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-7 text-base font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:w-auto"
                                    >
                                        <span>Começar gratuitamente</span>
                                        <ArrowRight class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                    </Link>

                                    <Link
                                        :href="route('login')"
                                        class="inline-flex min-h-[52px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn border-[1.5px] border-primary/80 bg-white/95 px-7 text-base font-semibold text-primary-deep transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:w-auto"
                                    >
                                        <span>Já tenho conta</span>
                                    </Link>
                                </template>
                            </div>
                        </div>

                        <!-- Domain-Authentic Calm Preview Card -->
                        <div class="min-w-0 lg:col-span-5">
                            <div class="wego-glass-surface rounded-wego-showcase p-5 sm:p-6">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <div
                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                                            aria-hidden="true"
                                        >
                                            <Car class="h-6 w-6" :stroke-width="2" />
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-display text-base font-extrabold text-ink">
                                                Casa → Campus / Trabalho
                                            </p>
                                            <p class="font-body text-xs text-ink-soft">
                                                Seg a Sex · Saída às 07:30
                                            </p>
                                        </div>
                                    </div>

                                    <WeGoBadgeStatus tone="confirmado" label="Verificado" size="sm" />
                                </div>

                                <div class="mt-4 space-y-2.5 rounded-2xl border border-line bg-canvas/85 p-3.5">
                                    <div class="flex items-center gap-2.5 text-sm text-ink">
                                        <MapPin
                                            class="h-4 w-4 shrink-0 text-primary"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        <span class="truncate font-medium">
                                            Ponto aproximado revelado antes do aceite
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 pt-1">
                                        <WeGoBadgeStatus tone="motorista" label="Motorista" size="sm" />
                                        <WeGoBadgeStatus tone="passageiro" label="Passageiro" size="sm" />
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full border border-warn/20 bg-pastel-butter px-2.5 py-0.5 text-[11px] font-semibold text-amber-900"
                                        >
                                            Desvio máx. 3 km
                                        </span>
                                    </div>
                                </div>

                                <div
                                    class="mt-4 flex items-center justify-between gap-3 rounded-2xl border border-accent-deep/15 bg-pastel-sage/75 px-4 py-3"
                                >
                                    <div class="flex items-center gap-2 text-xs font-semibold text-accent-deep">
                                        <CheckCircle2
                                            class="h-4 w-4 shrink-0"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        <span>Rateio solidário transparente</span>
                                    </div>
                                    <span class="font-display text-sm font-extrabold text-accent-deep">
                                        LGPD
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Value Propositions -->
            <section class="mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-16">
                <div class="wego-prose">
                    <h2 class="wego-display">Feito para a sua rotina real</h2>
                    <p class="wego-body mt-2 text-ink-soft">
                        Sem cadastros duplicados nem telas confusas: organize trajetos recorrentes
                        casa–trabalho e casa–faculdade com previsibilidade.
                    </p>
                </div>

                <div class="mt-7 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <article
                        v-for="item in benefits"
                        :key="item.title"
                        class="wego-card-calm wego-interactive-lift flex min-w-0 flex-col gap-3.5 p-5 sm:p-6"
                    >
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
                            :class="item.tileClasses"
                            aria-hidden="true"
                        >
                            <component :is="item.icon" class="h-6 w-6" :stroke-width="2" />
                        </div>

                        <div>
                            <h3 class="wego-title">{{ item.title }}</h3>
                            <p class="wego-support mt-1.5 leading-relaxed">
                                {{ item.description }}
                            </p>
                        </div>
                    </article>
                </div>
            </section>

            <!-- How it works (3 calm steps) -->
            <section class="mx-auto max-w-5xl px-4 pb-14 sm:px-6 sm:pb-16">
                <div class="wego-card-calm rounded-wego-showcase p-5 sm:p-8">
                    <div class="wego-prose">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-accent-deep/20 bg-pastel-sage px-3 py-1 text-xs font-semibold text-accent-deep"
                        >
                            <CheckCircle2 class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                            <span>Comece em poucos minutos</span>
                        </span>

                        <h2 class="wego-display mt-3">Como funciona o WeGo</h2>
                    </div>

                    <ol class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                        <li
                            v-for="step in steps"
                            :key="step.number"
                            class="flex min-w-0 flex-col gap-3 rounded-wego-card border border-line bg-canvas/85 p-4 sm:p-5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
                                    :class="step.tileClasses"
                                    aria-hidden="true"
                                >
                                    <component :is="step.icon" class="h-6 w-6" :stroke-width="2" />
                                </div>
                                <span
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-line bg-white font-display text-sm font-extrabold text-primary-deep"
                                    aria-hidden="true"
                                >
                                    {{ step.number }}
                                </span>
                            </div>

                            <div>
                                <h3 class="font-display text-base font-extrabold text-ink">
                                    {{ step.title }}
                                </h3>
                                <p class="wego-support mt-1 leading-relaxed">
                                    {{ step.description }}
                                </p>
                            </div>
                        </li>
                    </ol>

                    <div
                        class="mt-7 flex flex-col gap-3 border-t border-line pt-6 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="wego-support font-medium text-ink">
                            Pronto para transformar o seu trajeto diário?
                        </p>

                        <div class="flex flex-col gap-2.5 sm:flex-row">
                            <Link
                                v-if="user"
                                :href="route('routines.index')"
                                class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-6 text-wego-button font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:w-auto"
                            >
                                <span>Ir para Minhas Rotinas</span>
                                <ArrowRight class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                            </Link>

                            <template v-else>
                                <Link
                                    v-if="canRegister"
                                    :href="route('register')"
                                    class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-6 text-wego-button font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:w-auto"
                                >
                                    <span>Criar minha conta</span>
                                    <ArrowRight class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                                </Link>
                                <Link
                                    :href="route('login')"
                                    class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center rounded-wego-btn border-[1.5px] border-primary/80 bg-white/95 px-6 text-wego-button font-semibold text-primary-deep transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:w-auto"
                                >
                                    Entrar na conta
                                </Link>
                            </template>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer
            class="border-t border-line bg-white/85 py-6"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom, 0px));"
        >
            <div
                class="mx-auto flex max-w-5xl flex-col items-center justify-between gap-2 px-4 text-center font-body text-xs text-ink-soft sm:flex-row sm:px-6 sm:text-left"
            >
                <p class="font-semibold text-ink">WeGo · Carona Solidária Recorrente</p>
                <p>Privacidade LGPD · Comunidade Verificada</p>
            </div>
        </footer>
    </div>
</template>
