<script setup>
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Clock } from 'lucide-vue-next';

defineProps({
    trips: {
        type: Array,
        default: () => [],
    },
});

const weekDayShort = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

function formatTime(timeStr) {
    if (!timeStr) return '--h--';
    const [hh = '00', mm = '00'] = String(timeStr).split(':');
    return `${hh}h${mm}`;
}

function formatDateLabel(dateStr) {
    if (!dateStr) return '—';
    const match = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) return dateStr;

    const target = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const diffDays = Math.round((today - target) / 86400000);

    if (diffDays === 0) return 'Hoje';
    if (diffDays === 1) return 'Ontem';
    if (diffDays > 1 && diffDays < 7) {
        return weekDayShort[target.getDay()];
    }

    return `${match[3]}/${match[2]}`;
}

function formatBrl(value) {
    return Number(value ?? 0).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}
</script>

<template>
    <Head title="Histórico de caronas" />

    <AuthenticatedLayout :hide-mobile-header="true">
        <div
            class="mx-auto w-full max-w-lg space-y-4 px-4 pb-10 md:max-w-xl md:px-0"
            style="padding-top: max(1rem, env(safe-area-inset-top, 0px));"
        >
            <!-- Top bar limpa (← Histórico de caronas) -->
            <header class="flex items-center gap-2">
                <Link
                    :href="route('profile.edit')"
                    class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    aria-label="Voltar para o perfil"
                >
                    <ArrowLeft class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                </Link>
                <h1 class="truncate font-display text-xl font-extrabold text-ink">
                    Histórico de caronas
                </h1>
            </header>

            <!-- Estado vazio -->
            <section
                v-if="trips.length === 0"
                class="flex flex-col items-center rounded-xl border border-line bg-white px-6 py-10 text-center shadow-wego-card"
            >
                <span
                    class="inline-flex h-12 w-12 items-center justify-center rounded-xl border border-primary/15 bg-pastel-lavender text-primary"
                    aria-hidden="true"
                >
                    <Clock class="h-6 w-6" :stroke-width="2" />
                </span>
                <p class="mt-3 font-display text-base font-extrabold text-ink">
                    Nenhuma carona no histórico
                </p>
                <p class="mt-1 font-body text-sm text-ink-soft">
                    Suas viagens concluídas e canceladas aparecerão aqui.
                </p>
            </section>

            <!-- Lista de caronas concluídas / canceladas (fiel ao print C3) -->
            <div v-else class="space-y-3">
                <article
                    v-for="trip in trips"
                    :key="trip.id"
                    class="space-y-1.5 rounded-xl border border-line bg-white p-4 shadow-wego-card"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-body text-xs font-semibold text-ink-soft">
                            {{ formatDateLabel(trip.scheduled_date) }} ·
                            {{ formatTime(trip.departure_time) }}
                        </span>

                        <WeGoBadgeStatus
                            :tone="trip.status === 'completed' ? 'confirmado' : 'cancelado'"
                            size="sm"
                            :label="trip.status === 'completed' ? 'Concluída' : 'Cancelada'"
                        />
                    </div>

                    <h2 class="font-display text-base font-extrabold text-ink">
                        {{ trip.origin_label }} → {{ trip.destination_label }}
                    </h2>

                    <p class="font-body text-sm text-ink-soft">
                        com {{ trip.counterpart_name }}
                        <template v-if="trip.status === 'completed' && Number(trip.amount_brl) > 0">
                            · {{ formatBrl(trip.amount_brl) }}
                        </template>
                    </p>
                </article>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
