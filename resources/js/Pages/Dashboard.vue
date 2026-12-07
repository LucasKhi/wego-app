<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, Compass, Route, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => Boolean(user.value?.is_admin || user.value?.role === 'ADMIN'));
</script>

<template>
    <Head title="Painel" />

    <AuthenticatedLayout>
        <template #header>
            <div class="min-w-0">
                <h1 class="wego-display">Painel</h1>
                <p class="wego-support mt-1">
                    Escolha por onde começar na sua rotina solidária de hoje.
                </p>
            </div>
        </template>

        <div class="space-y-5">
            <section class="wego-card-calm p-5 sm:p-6">
                <div class="flex items-start gap-3.5">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-accent-deep/15 bg-pastel-sage text-accent-deep shadow-sm"
                        aria-hidden="true"
                    >
                        <CheckCircle2 class="h-6 w-6" :stroke-width="2" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="wego-title">
                            Olá{{ user?.name ? `, ${user.name}` : '' }}!
                        </h2>
                        <p class="wego-support mt-1">
                            Você entrou na sua conta WeGo com sucesso. Acesse suas rotinas ou
                            procure caronas compatíveis com o seu trajeto.
                        </p>
                    </div>
                </div>

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <Link
                        :href="route('routines.index')"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-6 text-wego-button font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:w-auto"
                    >
                        <Route class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                        <span>Ir para Minhas Rotinas</span>
                        <ArrowRight class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                    </Link>

                    <Link
                        :href="route('matches.index')"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn border-[1.5px] border-primary/80 bg-white/95 px-6 text-wego-button font-semibold text-primary-deep transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:w-auto"
                    >
                        <Compass class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                        <span>Buscar caronas</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        :href="route('admin.dashboard')"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center gap-2 rounded-wego-btn border border-primary/20 bg-pastel-lavender px-6 text-wego-button font-semibold text-primary-deep transition hover:bg-primary hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:w-auto"
                    >
                        <ShieldCheck class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                        <span>Painel Admin</span>
                    </Link>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
