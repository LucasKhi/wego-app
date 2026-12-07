<script setup>
import WeGoLogo from '@/Components/DesignSystem/WeGoLogo.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarCheck2,
    Car,
    CheckCircle2,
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
</script>

<template>
    <Head title="Carona Solidária Recorrente" />

    <div class="min-h-screen bg-surface text-ink">
        <!-- Hero Section -->
        <div class="wego-hero-gradient relative overflow-hidden text-white">
            <div
                class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-accent/20 blur-3xl"
                aria-hidden="true"
            />
            <div
                class="pointer-events-none absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-white/10 blur-3xl"
                aria-hidden="true"
            />

            <div class="relative mx-auto max-w-5xl px-5 pb-16 pt-6 sm:px-6 md:pb-20 md:pt-8">
                <header class="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        :href="route('welcome')"
                        class="inline-flex items-center gap-2.5 rounded-xl bg-white/95 px-3 py-1.5 shadow-wego-card transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary-deep"
                    >
                        <WeGoLogo size="sm" />
                    </Link>

                    <nav
                        v-if="canLogin"
                        aria-label="Acesso à plataforma"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <template v-if="user">
                            <Link
                                v-if="isAdmin"
                                :href="route('admin.dashboard')"
                                class="inline-flex items-center gap-1.5 rounded-wego-btn border border-white/30 bg-white/15 px-3.5 py-2 text-xs font-semibold text-white backdrop-blur transition hover:bg-white/25 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            >
                                <ShieldCheck class="h-4 w-4 text-accent-tint" aria-hidden="true" />
                                Painel Admin
                            </Link>
                            <Link
                                :href="route('routines.index')"
                                class="inline-flex items-center gap-1.5 rounded-wego-btn bg-white px-4 py-2 text-xs font-bold text-primary-deep shadow-sm transition hover:bg-primary-tint focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            >
                                Acessar Minhas Rotinas
                                <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                            </Link>
                        </template>

                        <template v-else>
                            <Link
                                :href="route('login')"
                                class="rounded-wego-btn px-4 py-2 text-xs font-semibold text-white transition hover:bg-white/15 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            >
                                Entrar
                            </Link>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="rounded-wego-btn bg-accent px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-accent-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            >
                                Criar conta grátis
                            </Link>
                        </template>
                    </nav>
                </header>

                <div class="mt-12 max-w-3xl space-y-6 md:mt-16">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-white backdrop-blur"
                    >
                        <ShieldCheck class="h-4 w-4 text-accent-tint" aria-hidden="true" />
                        <span>Mobilidade Colaborativa · Comunidade com e-mail verificado</span>
                    </div>

                    <h1
                        class="font-display text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl md:text-5xl"
                    >
                        Sua rotina diária compartilhada com segurança, flexibilidade e economia.
                    </h1>

                    <p class="max-w-2xl font-body text-sm leading-relaxed text-white/90 sm:text-base">
                        Com uma única conta no WeGo, você pode <strong>oferecer caronas</strong> nos dias
                        em que dirige e <strong>solicitar caronas</strong> nos dias em que prefere ir como
                        passageiro — tudo com verificação de e-mail em duas etapas, rateio solidário
                        transparente e privacidade LGPD por padrão.
                    </p>

                    <div class="flex flex-col gap-3 pt-2 sm:flex-row">
                        <template v-if="user">
                            <Link
                                :href="route('routines.index')"
                                class="inline-flex items-center justify-center gap-2 rounded-wego-btn bg-accent px-6 py-3.5 text-sm font-bold text-white shadow-wego-hero transition hover:bg-accent-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary-deep"
                            >
                                Ir para Minhas Rotinas
                                <ArrowRight class="h-4 w-4" aria-hidden="true" />
                            </Link>
                            <Link
                                v-if="isAdmin"
                                :href="route('admin.dashboard')"
                                class="inline-flex items-center justify-center gap-2 rounded-wego-btn border border-white/30 bg-white/15 px-6 py-3.5 text-sm font-bold text-white backdrop-blur transition hover:bg-white/25 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary-deep"
                            >
                                <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                                Abrir Painel Admin
                            </Link>
                        </template>

                        <template v-else>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="inline-flex items-center justify-center gap-2 rounded-wego-btn bg-accent px-6 py-3.5 text-sm font-bold text-white shadow-wego-hero transition hover:bg-accent-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary-deep"
                            >
                                Começar gratuitamente
                                <ArrowRight class="h-4 w-4" aria-hidden="true" />
                            </Link>
                            <Link
                                :href="route('login')"
                                class="inline-flex items-center justify-center gap-2 rounded-wego-btn border border-white/30 bg-white/10 px-6 py-3.5 text-sm font-bold text-white backdrop-blur transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary-deep"
                            >
                                Já tenho conta
                            </Link>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Value Propositions -->
        <main class="mx-auto max-w-5xl px-5 py-12 sm:px-6 md:py-16">
            <div class="max-w-2xl">
                <h2 class="font-display text-2xl font-extrabold tracking-tight text-ink">
                    Feito para a sua rotina real
                </h2>
                <p class="mt-2 font-body text-sm leading-relaxed text-ink-soft">
                    Sem cadastros duplicados nem burocracia: gerencie trajetos casa–trabalho e
                    casa–faculdade com total controle.
                </p>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <article
                    class="rounded-wego-card border border-line bg-wego-bg p-5 shadow-wego-card transition hover:border-primary/30"
                >
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-tint text-primary"
                    >
                        <Users class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <h3 class="mt-4 font-display text-base font-extrabold text-ink">
                        Ofereça e peça caronas
                    </h3>
                    <p class="mt-1.5 font-body text-xs leading-relaxed text-ink-soft">
                        O mesmo usuário pode cadastrar rotinas como motorista e como passageiro na mesma
                        conta, alternando conforme sua semana.
                    </p>
                </article>

                <article
                    class="rounded-wego-card border border-line bg-wego-bg p-5 shadow-wego-card transition hover:border-primary/30"
                >
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-accent-tint text-accent-deep"
                    >
                        <SlidersHorizontal class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <h3 class="mt-4 font-display text-base font-extrabold text-ink">
                        Raio de desvio claro
                    </h3>
                    <p class="mt-1.5 font-body text-xs leading-relaxed text-ink-soft">
                        Motoristas definem quantos quilômetros aceitam desviar do trajeto, deixando tudo
                        transparente para passageiros interessados.
                    </p>
                </article>

                <article
                    class="rounded-wego-card border border-line bg-wego-bg p-5 shadow-wego-card transition hover:border-primary/30"
                >
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-tint text-primary"
                    >
                        <Wallet class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <h3 class="mt-4 font-display text-base font-extrabold text-ink">
                        Rateio justo e transparente
                    </h3>
                    <p class="mt-1.5 font-body text-xs leading-relaxed text-ink-soft">
                        Divisão solidária de combustível e manutenção calculada automaticamente no
                        servidor, sem surpresas.
                    </p>
                </article>

                <article
                    class="rounded-wego-card border border-line bg-wego-bg p-5 shadow-wego-card transition hover:border-primary/30"
                >
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-accent-tint text-accent-deep"
                    >
                        <ShieldCheck class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <h3 class="mt-4 font-display text-base font-extrabold text-ink">
                        Segurança e privacidade
                    </h3>
                    <p class="mt-1.5 font-body text-xs leading-relaxed text-ink-soft">
                        Verificação de e-mail por código de 6 dígitos, confirmação mútua de presença e
                        endereços aproximados antes do aceite.
                    </p>
                </article>
            </div>

            <!-- How it works strip -->
            <section
                class="mt-10 rounded-wego-showcase border border-line bg-wego-bg p-6 shadow-wego-card sm:p-8"
            >
                <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                    <div class="space-y-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-accent-tint px-3 py-1 text-xs font-bold text-accent-deep"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" aria-hidden="true" />
                            Comece em poucos minutos
                        </span>
                        <h2 class="font-display text-xl font-extrabold text-ink">
                            Como funciona o WeGo
                        </h2>
                        <ul class="mt-3 space-y-2 text-sm text-ink-soft">
                            <li class="flex items-center gap-2">
                                <Car class="h-4 w-4 shrink-0 text-primary" aria-hidden="true" />
                                <span>Crie sua conta com senha forte e confirme seu e-mail.</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <Route class="h-4 w-4 shrink-0 text-primary" aria-hidden="true" />
                                <span>Cadastre sua rotina de motorista ou passageiro com dias e horários.</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <CalendarCheck2 class="h-4 w-4 shrink-0 text-primary" aria-hidden="true" />
                                <span>Encontre trajetos compatíveis, combine pontos de encontro e confirme presença.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="flex shrink-0 flex-col gap-2.5 sm:flex-row md:flex-col">
                        <Link
                            v-if="user"
                            :href="route('routines.index')"
                            class="inline-flex items-center justify-center gap-2 rounded-wego-btn bg-primary px-6 py-3 text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                        >
                            Ir para Minhas Rotinas
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                        <template v-else>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="inline-flex items-center justify-center gap-2 rounded-wego-btn bg-primary px-6 py-3 text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                            >
                                Criar minha conta
                                <ArrowRight class="h-4 w-4" aria-hidden="true" />
                            </Link>
                            <Link
                                :href="route('login')"
                                class="inline-flex items-center justify-center rounded-wego-btn border border-primary bg-wego-bg px-6 py-3 text-sm font-semibold text-primary transition hover:bg-primary-tint focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                            >
                                Entrar na conta
                            </Link>
                        </template>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-line bg-wego-bg py-6">
            <div
                class="mx-auto flex max-w-5xl flex-col items-center justify-between gap-2 px-5 text-xs text-ink-soft sm:flex-row sm:px-6"
            >
                <p class="font-medium text-ink">WeGo · Carona Solidária Recorrente</p>
                <p>Privacidade LGPD · Comunidade Verificada</p>
            </div>
        </footer>
    </div>
</template>
