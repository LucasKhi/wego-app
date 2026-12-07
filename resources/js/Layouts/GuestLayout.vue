<script setup>
import WeGoLogo from '@/Components/DesignSystem/WeGoLogo.vue';
import { Link } from '@inertiajs/vue3';
import { ShieldCheck } from 'lucide-vue-next';
</script>

<template>
    <div
        class="relative flex min-h-[100dvh] flex-col items-center justify-center bg-gradient-to-b from-pastel-lavender/45 via-canvas to-pastel-sage/35 px-4 py-8 text-ink sm:px-6"
        style="
            padding-top: calc(2rem + env(safe-area-inset-top, 0px));
            padding-bottom: calc(2rem + env(safe-area-inset-bottom, 0px));
        "
    >
        <a href="#conteudo-principal" class="skip-link">
            Pular para o conteúdo principal
        </a>

        <div class="relative z-10 flex w-full max-w-[460px] min-w-0 flex-col items-center">
            <Link
                :href="route('welcome')"
                class="inline-flex min-h-[48px] items-center rounded-2xl px-3 py-2 transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                aria-label="Voltar para a página inicial do WeGo"
            >
                <WeGoLogo size="lg" />
            </Link>

            <p class="mt-2 text-center font-body text-wego-support font-medium text-ink-soft">
                Carona solidária recorrente · Comunidade verificada
            </p>

            <main
                id="conteudo-principal"
                tabindex="-1"
                class="wego-glass-surface mt-6 w-full min-w-0 rounded-wego-showcase px-5 py-6 focus:outline-none sm:px-8 sm:py-8"
            >
                <slot />
            </main>

            <div
                class="mt-6 flex items-center justify-center gap-2 text-center font-body text-xs font-medium text-ink-soft"
            >
                <ShieldCheck
                    class="h-4 w-4 shrink-0 text-accent-deep"
                    :stroke-width="2"
                    aria-hidden="true"
                />
                <span>Seus dados são protegidos com privacidade por padrão (LGPD).</span>
            </div>
        </div>
    </div>
</template>
