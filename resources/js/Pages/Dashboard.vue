<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
</script>

<template>
    <Head title="Painel" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="wego-display">Painel</h1>
        </template>

        <div class="rounded-wego-card border border-line bg-wego-bg p-6 shadow-wego-card">
            <p class="font-body text-sm text-ink">
                Você entrou na sua conta WeGo com sucesso.
            </p>

            <div class="mt-4">
                <Link
                    :href="route('routines.index')"
                    class="inline-flex items-center gap-2 rounded-wego-btn bg-primary px-5 py-2.5 text-xs font-bold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                >
                    Ir para Minhas Rotinas
                    <ArrowRight class="h-4 w-4" aria-hidden="true" />
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
