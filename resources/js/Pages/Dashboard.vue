<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Compass, Route, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => Boolean(user.value?.is_admin || user.value?.role === 'ADMIN'));
</script>

<template>
    <Head title="Início" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="wego-display">
                Olá{{ user?.name ? `, ${user.name.split(' ')[0]}` : '' }}
            </h1>
        </template>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Link
                :href="route('routines.index')"
                class="wego-card-calm wego-interactive-lift flex min-h-[76px] touch-manipulation items-center justify-between gap-3 p-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                        aria-hidden="true"
                    >
                        <Route class="h-6 w-6" :stroke-width="2" />
                    </div>
                    <span class="wego-title truncate">Minhas rotinas</span>
                </div>
                <ArrowRight class="h-5 w-5 shrink-0 text-ink-soft" :stroke-width="2" aria-hidden="true" />
            </Link>

            <Link
                :href="route('matches.index')"
                class="wego-card-calm wego-interactive-lift flex min-h-[76px] touch-manipulation items-center justify-between gap-3 p-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-accent-deep/15 bg-pastel-sage text-accent-deep shadow-sm"
                        aria-hidden="true"
                    >
                        <Compass class="h-6 w-6" :stroke-width="2" />
                    </div>
                    <span class="wego-title truncate">Buscar caronas</span>
                </div>
                <ArrowRight class="h-5 w-5 shrink-0 text-ink-soft" :stroke-width="2" aria-hidden="true" />
            </Link>

            <Link
                v-if="isAdmin"
                :href="route('admin.dashboard')"
                class="wego-card-calm wego-interactive-lift flex min-h-[76px] touch-manipulation items-center justify-between gap-3 border-primary/20 bg-pastel-lavender/50 p-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 sm:col-span-2"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-white/90 text-primary shadow-sm"
                        aria-hidden="true"
                    >
                        <ShieldCheck class="h-6 w-6" :stroke-width="2" />
                    </div>
                    <span class="wego-title truncate text-primary-deep">Painel Admin</span>
                </div>
                <ArrowRight class="h-5 w-5 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
            </Link>
        </div>
    </AuthenticatedLayout>
</template>
