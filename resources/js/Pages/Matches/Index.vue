<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronRight,
    Compass,
    Plus,
    Route,
    ShieldCheck,
    Star,
    Users,
} from 'lucide-vue-next';

defineProps({
    userRoutines: {
        type: Array,
        required: true,
    },
    selectedRoutineId: {
        type: Number,
        default: null,
    },
    radiusKm: {
        type: Number,
        default: 5,
    },
    matches: {
        type: Array,
        required: true,
    },
    dayOptions: {
        type: Array,
        required: true,
    },
});

const radiusOptions = [3, 5, 10, 15];

function filterBy(routineId, radius) {
    router.get(
        route('matches.index'),
        { routine_id: routineId, radius_km: radius },
        { preserveState: true, replace: true },
    );
}

function formatBrl(value) {
    return Number(value).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

function formatKm(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num)) return '0';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 1,
    });
}

function formatPercent(value) {
    const num = Number(value ?? 12);
    if (Number.isNaN(num)) return '12';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 2,
    });
}

function detourShortLabel(detourKm) {
    const value = Number(detourKm ?? 0);
    return value > 0 ? `≤ ${formatKm(value)} km` : '0 km';
}
</script>

<template>
    <Head title="Caronas compatíveis" />

    <AuthenticatedLayout>
        <section class="space-y-4">
            <header class="flex items-center justify-between gap-3">
                <h1 class="wego-display">Caronas compatíveis</h1>
                <span
                    v-if="userRoutines.length > 0"
                    class="inline-flex min-h-[30px] shrink-0 items-center rounded-full border border-primary/20 bg-pastel-lavender px-3 py-1 text-xs font-bold text-primary-deep"
                >
                    {{ matches.length }}
                </span>
            </header>

            <!-- No active routines -->
            <div
                v-if="userRoutines.length === 0"
                class="wego-card-calm border-dashed border-primary/30 px-6 py-10 text-center"
            >
                <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                    aria-hidden="true"
                >
                    <Compass class="h-7 w-7" :stroke-width="2" />
                </div>
                <h2 class="wego-title mt-4">Crie uma rotina primeiro</h2>
                <div class="mt-5 flex justify-center">
                    <Link :href="route('routines.create')" class="w-full sm:w-auto">
                        <WeGoButton size="lg" class="w-full sm:w-auto">
                            <Plus class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                            Nova rotina
                        </WeGoButton>
                    </Link>
                </div>
            </div>

            <template v-else>
                <!-- Compact Liquid Glass Filter Bar -->
                <div class="wego-glass-surface space-y-3 rounded-wego-card p-3.5">
                    <div class="flex gap-2 overflow-x-auto pb-0.5">
                        <button
                            v-for="routine in userRoutines"
                            :key="routine.id"
                            type="button"
                            @click="filterBy(routine.id, radiusKm)"
                            :aria-pressed="selectedRoutineId === routine.id"
                            class="min-h-[44px] shrink-0 touch-manipulation rounded-xl border px-3.5 py-2 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                selectedRoutineId === routine.id
                                    ? 'border-primary bg-primary text-white shadow-wego-card'
                                    : 'border-line bg-white text-ink hover:border-primary/40 hover:bg-pastel-lavender/60'
                            "
                        >
                            <span class="block text-xs font-bold leading-snug">
                                {{ routine.title }}
                            </span>
                            <span
                                class="block text-[11px]"
                                :class="
                                    selectedRoutineId === routine.id
                                        ? 'text-white/85'
                                        : 'text-ink-soft'
                                "
                            >
                                {{ routine.departure_time }}
                            </span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line/70 pt-3">
                        <span class="text-xs font-bold text-ink-soft">Raio</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="r in radiusOptions"
                                :key="r"
                                type="button"
                                @click="filterBy(selectedRoutineId, r)"
                                :aria-pressed="radiusKm === r"
                                class="min-h-[44px] min-w-[54px] touch-manipulation rounded-full border px-3.5 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                :class="
                                    radiusKm === r
                                        ? 'border-primary bg-primary text-white shadow-wego-card'
                                        : 'border-line bg-white/90 text-ink hover:border-primary/40 hover:bg-pastel-lavender'
                                "
                            >
                                {{ r }} km
                            </button>
                        </div>
                    </div>
                </div>

                <!-- No matches found -->
                <div
                    v-if="matches.length === 0"
                    class="wego-card-calm px-6 py-10 text-center"
                >
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl border border-sky-ink/15 bg-pastel-sky text-sky-ink shadow-sm"
                        aria-hidden="true"
                    >
                        <Compass class="h-6 w-6" :stroke-width="2" />
                    </div>
                    <h2 class="wego-title mt-3.5">Nenhuma carona neste raio</h2>
                    <p class="wego-support mx-auto mt-1 text-xs">
                        Tente ampliar o raio para 10 km ou 15 km.
                    </p>
                </div>

                <!-- BlaBlaCar-style Clean Match Cards -->
                <div v-else class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <article
                        v-for="match in matches"
                        :key="match.candidate_routine.id"
                        class="wego-card-calm wego-interactive-lift flex min-w-0 flex-col justify-between p-4 sm:p-5"
                    >
                        <div class="min-w-0 space-y-3.5">
                            <!-- Driver / Candidate Header -->
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <WeGoAvatar
                                        :name="match.candidate_routine.user?.name || 'WeGo'"
                                        size="md"
                                        :tone="
                                            match.candidate_routine.role_in_routine === 'driver'
                                                ? 'primary'
                                                : 'sky'
                                        "
                                    />
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <h2 class="truncate font-display text-base font-extrabold text-ink">
                                                {{ match.candidate_routine.user?.name }}
                                            </h2>
                                            <ShieldCheck
                                                v-if="match.candidate_routine.user?.is_verified"
                                                class="h-4 w-4 shrink-0 text-accent-deep"
                                                :stroke-width="2.2"
                                                title="Verificado"
                                            />
                                        </div>
                                        <div class="mt-0.5 flex items-center gap-2 text-xs text-ink-soft">
                                            <span class="inline-flex items-center gap-1 font-bold text-ink">
                                                <Star
                                                    class="h-3.5 w-3.5 fill-wego-star text-wego-star"
                                                    aria-hidden="true"
                                                />
                                                {{
                                                    Number(
                                                        match.candidate_routine.user?.rating_avg ||
                                                            0,
                                                    ).toFixed(1)
                                                }}
                                            </span>
                                            <span>·</span>
                                            <span>
                                                {{ match.candidate_routine.user?.trips_count || 0 }}
                                                viagens
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <span
                                    class="inline-flex min-h-[28px] shrink-0 items-center rounded-full border border-accent-deep/25 bg-pastel-sage px-3 py-1 text-xs font-extrabold text-accent-deep"
                                >
                                    {{ match.compatibility_score }}%
                                </span>
                            </div>

                            <!-- Time + Vertical Route Connector: ● Origin -> ■ Destination -->
                            <div class="flex items-stretch gap-3 rounded-wego-input border border-line/80 bg-surface p-3.5">
                                <div class="flex shrink-0 flex-col justify-between text-right">
                                    <span class="font-display text-base font-extrabold leading-none text-ink">
                                        {{ match.candidate_routine.departure_time }}
                                    </span>
                                    <span class="text-[11px] font-semibold text-ink-soft">
                                        {{ formatKm(match.pickup_detour_km ?? match.origin_distance_km) }} km
                                    </span>
                                </div>

                                <div class="flex flex-col items-center py-0.5" aria-hidden="true">
                                    <span class="h-2.5 w-2.5 rounded-full bg-primary" />
                                    <span class="my-1 w-0.5 flex-1 rounded-full bg-line" />
                                    <span class="h-2.5 w-2.5 rounded-[2px] bg-sky-ink" />
                                </div>

                                <div class="min-w-0 flex-1 space-y-2.5 text-sm">
                                    <p class="truncate font-semibold text-ink">
                                        {{ match.candidate_routine.origin_label }}
                                    </p>
                                    <p class="truncate font-semibold text-ink">
                                        {{ match.candidate_routine.destination_label }}
                                    </p>
                                </div>
                            </div>

                            <!-- Common Days -->
                            <DayChips :days="match.common_days" :options="dayOptions" compact />
                        </div>

                        <!-- Bottom Strip: Short Pills (Detour, Seats, Distance, Total) + Direct CTA -->
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2.5 border-t border-line pt-3.5">
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="inline-flex min-h-[28px] items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                        :class="
                                            Number(match.driver_detour_radius_km ?? 0) > 0
                                                ? 'border-warn/25 bg-pastel-butter text-amber-900'
                                                : 'border-line bg-surface text-ink-soft'
                                        "
                                        :title="`Desvio no trajeto: ${formatKm(match.pickup_detour_km ?? match.origin_distance_km)} km · máx ${detourShortLabel(match.driver_detour_radius_km)}`"
                                    >
                                        <Route class="h-3.5 w-3.5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                        Desvio: {{ formatKm(match.pickup_detour_km ?? match.origin_distance_km) }} km · máx
                                        {{ detourShortLabel(match.driver_detour_radius_km) }}
                                    </span>

                                    <span
                                        class="inline-flex min-h-[28px] items-center gap-1 rounded-full border border-line bg-surface px-2.5 py-0.5 text-xs font-bold text-ink"
                                    >
                                        <Users class="h-3.5 w-3.5 text-primary" aria-hidden="true" />
                                        {{ match.available_seats }}
                                        {{ match.available_seats === 1 ? 'vaga' : 'vagas' }}
                                    </span>

                                    <span
                                        class="inline-flex min-h-[28px] items-center rounded-full border border-accent-deep/20 bg-pastel-sage px-2.5 py-0.5 font-display text-xs font-extrabold text-accent-deep"
                                    >
                                        {{
                                            formatBrl(
                                                match.cost_split.total_passenger_brl ??
                                                    match.cost_split.per_person_per_trip_brl,
                                            )
                                        }}
                                    </span>
                                </div>

                                <p
                                    v-if="match.cost_split.base_contribution_brl !== undefined"
                                    class="text-[11px] font-medium text-ink-soft"
                                >
                                    {{ formatKm(match.cost_split.shared_distance_km ?? match.cost_split.estimated_road_km) }} km ·
                                    base {{ formatBrl(match.cost_split.base_contribution_brl) }} + taxa
                                    {{ formatPercent(match.cost_split.service_fee_percent) }}%
                                </p>
                            </div>

                            <Link
                                :href="
                                    route('matches.show', {
                                        routine: match.candidate_routine.id,
                                        source_routine_id: selectedRoutineId,
                                    })
                                "
                                class="inline-flex min-h-[44px] touch-manipulation items-center justify-center gap-1 rounded-wego-btn bg-primary px-4 py-2 text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas active:scale-[0.985]"
                            >
                                <span>Ver</span>
                                <ChevronRight class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            </Link>
                        </div>
                    </article>
                </div>
            </template>
        </section>
    </AuthenticatedLayout>
</template>
