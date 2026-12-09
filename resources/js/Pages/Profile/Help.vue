<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Clock, Coins, ShieldCheck } from 'lucide-vue-next';

const guidelines = [
    {
        icon: ShieldCheck,
        title: 'Privacidade (LGPD)',
        description:
            'Nunca exibimos endereços residenciais exatos; use pontos de encontro públicos.',
    },
    {
        icon: Clock,
        title: 'Pontualidade e tolerância',
        description: 'Respeite a janela combinada e avise imprevistos com antecedência.',
    },
    {
        icon: Coins,
        title: 'Rateio solidário',
        description: 'Apenas divisão estimada de despesas de deslocamento, sem fins comerciais.',
    },
];
</script>

<template>
    <Head title="Ajuda e regras" />

    <AuthenticatedLayout :hide-mobile-header="true">
        <div
            class="mx-auto w-full max-w-lg space-y-4 px-4 pb-10 md:max-w-xl md:px-0"
            style="padding-top: max(1rem, env(safe-area-inset-top, 0px));"
        >
            <!-- Top bar limpa (← Ajuda e regras) -->
            <header class="flex items-center gap-2">
                <Link
                    :href="route('profile.edit')"
                    class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    aria-label="Voltar para o perfil"
                >
                    <ArrowLeft class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                </Link>
                <h1 class="truncate font-display text-xl font-extrabold text-ink">
                    Ajuda e regras
                </h1>
            </header>

            <!-- 3 cards de regras da comunidade (fiel ao print C4) -->
            <div class="space-y-3">
                <article
                    v-for="item in guidelines"
                    :key="item.title"
                    class="flex items-start gap-3.5 rounded-xl bg-surface p-4 sm:p-5"
                >
                    <component
                        :is="item.icon"
                        class="mt-0.5 h-6 w-6 shrink-0 text-primary"
                        :stroke-width="2"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 space-y-1">
                        <h2 class="font-display text-base font-extrabold text-ink">
                            {{ item.title }}
                        </h2>
                        <p class="font-body text-sm leading-relaxed text-ink-soft">
                            {{ item.description }}
                        </p>
                    </div>
                </article>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
