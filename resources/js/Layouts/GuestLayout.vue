<script setup>
import WeGoLogo from '@/Components/DesignSystem/WeGoLogo.vue';
import { Link } from '@inertiajs/vue3';
import { ShieldCheck } from 'lucide-vue-next';
</script>

<template>
    <div
        class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-primary-tint via-surface to-accent-tint/60 px-4 py-10 text-ink sm:px-6"
    >
        <!-- Subtle decorative brand aura -->
        <div
            class="pointer-events-none absolute -top-24 left-1/2 h-72 w-72 -translate-x-1/2 rounded-full bg-primary/10 blur-3xl"
            aria-hidden="true"
        />
        <div
            class="pointer-events-none absolute -bottom-24 right-0 h-72 w-72 rounded-full bg-accent/10 blur-3xl"
            aria-hidden="true"
        />

        <div class="relative z-10 flex w-full max-w-[440px] flex-col items-center">
            <Link
                :href="route('welcome')"
                class="rounded-2xl px-3 py-2 transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                aria-label="Voltar para a página inicial do WeGo"
            >
                <WeGoLogo size="lg" />
            </Link>

            <p class="mt-2 text-center font-body text-xs font-medium text-ink-soft">
                Carona solidária recorrente · Comunidade verificada
            </p>

            <div
                class="mt-6 w-full rounded-wego-showcase border border-line bg-wego-bg px-6 py-7 shadow-wego-dock sm:px-8"
            >
                <slot />
            </div>

            <div class="mt-6 flex items-center gap-1.5 text-center text-xs font-medium text-ink-soft">
                <ShieldCheck class="h-4 w-4 text-accent-deep" aria-hidden="true" />
                <span>Seus dados são protegidos com privacidade por padrão (LGPD).</span>
            </div>
        </div>
    </div>
</template>
