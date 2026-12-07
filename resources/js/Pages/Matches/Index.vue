<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronRight,
    Clock,
    Compass,
    MapPin,
    Navigation,
    Plus,
    Route,
    ShieldCheck,
    Star,
    Users,
    Wallet,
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

function detourHeadline(detourKm) {
    const value = Number(detourKm ?? 0);
    if (value > 0) {
        return `Raio de desvio do motorista: até ${formatKm(value)} km`;
    }
    return 'Trajeto fixo (0 km de desvio)';
}
</script>

<template>
    <Head title="Rotas Compatíveis" />

    <AuthenticatedLayout>
        <section class="space-y-5">
            <header class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <h1 class="wego-display">Rotas Compatíveis</h1>
                    <p class="wego-support mt-1">
                        Combinações por proximidade, dias em comum, janela de horário, vagas e raio
                        de desvio do motorista.
                    </p>
                </div>
                <span
                    v-if="userRoutines.length > 0"
                    class="inline-flex min-h-[32px] shrink-0 items-center self-start rounded-full border border-primary/20 bg-pastel-lavender px-3 py-1 text-xs font-bold text-primary-deep sm:self-auto"
                >
                    {{ matches.length }}
                    {{ matches.length === 1 ? 'combinação' : 'combinações' }}
                </span>
            </header>

            <!-- No active routines -->
            <div
                v-if="userRoutines.length === 0"
                class="wego-card-calm border-dashed border-primary/30 px-6 py-10 text-center"
            >
                <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                    aria-hidden="true"
                >
                    <Compass class="h-7 w-7" :stroke-width="2" />
                </div>
                <h2 class="wego-title mt-4">Cadastre uma rotina primeiro</h2>
                <p class="wego-support mx-auto mt-1.5">
                    Para descobrir caronas compatíveis na Grande Vitória, precisamos saber seu
                    trajeto, papel (motorista ou passageiro) e horários.
                </p>
                <div class="mt-6 flex justify-center">
                    <Link :href="route('routines.create')" class="w-full sm:w-auto">
                        <WeGoButton size="lg" class="w-full sm:w-auto">
                            <Plus class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                            Nova rotina
                        </WeGoButton>
                    </Link>
                </div>
            </div>

            <template v-else>
                <!-- Routine Switcher & Radius Filter (Subtle Liquid Glass bar) -->
                <div class="wego-glass-surface space-y-4 rounded-wego-card p-4">
                    <div class="space-y-2">
                        <span class="block text-xs font-bold uppercase tracking-wide text-ink-soft">
                            Sua rotina ativa
                        </span>
                        <div class="flex gap-2.5 overflow-x-auto pb-1">
                            <button
                                v-for="routine in userRoutines"
                                :key="routine.id"
                                type="button"
                                @click="filterBy(routine.id, radiusKm)"
                                :aria-pressed="selectedRoutineId === routine.id"
                                class="min-h-[54px] shrink-0 touch-manipulation rounded-2xl border px-4 py-2.5 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-1"
                                :class="
                                    selectedRoutineId === routine.id
                                        ? 'border-primary bg-primary text-white shadow-wego-card'
                                        : 'border-line bg-white/95 text-ink hover:border-primary/40 hover:bg-pastel-lavender/60'
                                "
                            >
                                <span class="block text-sm font-bold leading-snug">
                                    {{ routine.title }}
                                </span>
                                <span
                                    class="mt-0.5 block text-xs"
                                    :class="
                                        selectedRoutineId === routine.id
                                            ? 'text-white/90'
                                            : 'text-ink-soft'
                                    "
                                >
                                    {{ routine.departure_time }} · {{ routine.role_label }}
                                    <template
                                        v-if="
                                            routine.role_in_routine === 'driver' &&
                                            Number(routine.detour_radius_km ?? 0) > 0
                                        "
                                    >
                                        · Desvio {{ formatKm(routine.detour_radius_km) }} km
                                    </template>
                                </span>
                            </button>
                        </div>
                    </div>

                    <div
                        class="flex flex-col gap-2.5 border-t border-line/80 pt-3.5 md:flex-row md:items-center md:justify-between"
                    >
                        <span class="text-xs font-bold uppercase tracking-wide text-ink-soft">
                            Raio máximo de busca
                        </span>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="r in radiusOptions"
                                :key="r"
                                type="button"
                                @click="filterBy(selectedRoutineId, r)"
                                :aria-pressed="radiusKm === r"
                                class="min-h-[44px] min-w-[60px] touch-manipulation rounded-full border px-4 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                :class="
                                    radiusKm === r
                                        ? 'border-primary bg-primary text-white shadow-wego-card'
                                        : 'wego-glass-pill text-ink hover:border-primary/40 hover:text-primary-deep'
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
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl border border-sky-ink/15 bg-pastel-sky text-sky-ink shadow-sm"
                        aria-hidden="true"
                    >
                        <Compass class="h-6 w-6" :stroke-width="2" />
                    </div>
                    <h2 class="wego-title mt-3.5">Nenhuma rota compatível neste raio</h2>
                    <p class="wego-support mx-auto mt-1.5">
                        Tente ampliar o raio de busca para 10 km ou 15 km, ou ajuste a tolerância de
                        horário na sua rotina.
                    </p>
                </div>

                <!-- Matches List (1 col mobile, 2 cols lg+) -->
                <div v-else class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <article
                        v-for="match in matches"
                        :key="match.candidate_routine.id"
                        class="wego-card-calm wego-interactive-lift flex min-w-0 flex-col justify-between p-4 sm:p-5"
                    >
                        <div class="min-w-0">
                            <!-- Person Header + Compatibility Score -->
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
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
                                                title="Perfil verificado"
                                            />
                                        </div>
                                        <p class="truncate text-xs text-ink-soft">
                                            {{
                                                match.candidate_routine.user?.organization_name ||
                                                'Comunidade WeGo'
                                            }}
                                        </p>
                                        <div
                                            class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-ink"
                                        >
                                            <span
                                                class="inline-flex items-center gap-1 rounded-full bg-pastel-butter px-2 py-0.5 font-bold text-amber-900"
                                            >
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
                                            <span class="text-ink-soft">
                                                {{
                                                    match.candidate_routine.user?.trips_count || 0
                                                }}
                                                caronas
                                            </span>
                                            <span
                                                class="inline-flex items-center gap-1 font-semibold text-primary-deep"
                                            >
                                                <Users class="h-3.5 w-3.5" aria-hidden="true" />
                                                {{ match.available_seats }}
                                                {{ match.available_seats === 1 ? 'vaga' : 'vagas' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <span
                                    class="inline-flex min-h-[28px] shrink-0 items-center rounded-full border border-accent-deep/25 bg-pastel-sage px-3 py-1 text-xs font-extrabold text-accent-deep"
                                >
                                    {{ match.compatibility_score }}% match
                                </span>
                            </div>

                            <!-- Driver Detour Radius Highlight (Pastel Butter + icon & text) -->
                            <div
                                class="mt-3.5 flex flex-wrap items-center justify-between gap-2 rounded-wego-input border px-3.5 py-2.5 text-xs"
                                :class="
                                    Number(match.driver_detour_radius_km ?? 0) > 0
                                        ? 'border-warn/25 bg-pastel-butter/85 text-amber-900'
                                        : 'border-line bg-surface text-ink'
                                "
                            >
                                <span class="inline-flex min-w-0 items-center gap-2 font-bold">
                                    <Route
                                        class="h-4 w-4 shrink-0"
                                        :class="
                                            Number(match.driver_detour_radius_km ?? 0) > 0
                                                ? 'text-warn'
                                                : 'text-ink-soft'
                                        "
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    <span class="break-words">
                                        {{ detourHeadline(match.driver_detour_radius_km) }}
                                    </span>
                                </span>
                                <WeGoBadgeStatus
                                    v-if="Number(match.driver_detour_radius_km ?? 0) > 0"
                                    size="sm"
                                    :tone="match.within_driver_detour ? 'confirmado' : 'pendente'"
                                    :label="
                                        match.within_driver_detour
                                            ? 'Dentro do desvio'
                                            : 'Fora do desvio preferido'
                                    "
                                />
                            </div>

                            <!-- Masked Route Info -->
                            <div
                                class="mt-3 space-y-2 rounded-wego-input border border-line/90 bg-surface p-3.5 text-xs"
                            >
                                <div class="flex min-w-0 items-center justify-between gap-2">
                                    <span class="min-w-0 truncate font-semibold text-ink">
                                        {{ match.candidate_routine.origin_label }}
                                    </span>
                                    <span
                                        class="shrink-0 rounded-full bg-pastel-lavender px-2 py-0.5 text-[11px] font-bold text-primary-deep"
                                    >
                                        {{ formatKm(match.origin_distance_km) }} km
                                    </span>
                                </div>
                                <div class="flex min-w-0 items-center justify-between gap-2 text-ink">
                                    <span class="inline-flex min-w-0 items-center gap-1.5 truncate">
                                        <MapPin
                                            class="h-3.5 w-3.5 shrink-0 text-sky-ink"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        <span class="truncate">
                                            {{ match.candidate_routine.destination_label }}
                                        </span>
                                    </span>
                                    <span class="shrink-0 text-[11px] font-semibold text-ink-soft">
                                        {{ formatKm(match.destination_distance_km) }} km
                                    </span>
                                </div>
                                <div
                                    v-if="match.suggested_meeting_point?.label"
                                    class="flex min-w-0 items-center gap-1.5 border-t border-line/80 pt-2 text-xs text-ink-soft"
                                >
                                    <Navigation
                                        class="h-3.5 w-3.5 shrink-0 text-primary"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    <span class="truncate">
                                        {{ match.suggested_meeting_point.label }}
                                    </span>
                                </div>
                            </div>

                            <!-- Common Days & Time -->
                            <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2">
                                <DayChips :days="match.common_days" :options="dayOptions" compact />
                                <span
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-ink"
                                >
                                    <Clock
                                        class="h-4 w-4 text-primary"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    {{ match.candidate_routine.departure_time }}
                                    <span class="font-medium text-ink-soft">
                                        ({{ match.time_diff_minutes }}m dif.)
                                    </span>
                                </span>
                            </div>
                        </div>

                        <!-- Rateio + CTA (>= 44px touch target) -->
                        <div
                            class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4"
                        >
                            <div class="min-w-0">
                                <span
                                    class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wide text-ink-soft"
                                >
                                    <Wallet
                                        class="h-3.5 w-3.5 text-accent-deep"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    Rateio estimado
                                </span>
                                <span class="font-display text-base font-extrabold text-ink">
                                    {{ formatBrl(match.cost_split.per_person_per_trip_brl) }}
                                    <span class="font-body text-xs font-medium text-ink-soft">
                                        / viagem
                                    </span>
                                </span>
                            </div>

                            <Link
                                :href="
                                    route('matches.show', {
                                        routine: match.candidate_routine.id,
                                        source_routine_id: selectedRoutineId,
                                    })
                                "
                                class="inline-flex min-h-[44px] touch-manipulation items-center justify-center gap-1.5 rounded-wego-btn bg-primary px-4 py-2 text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas active:scale-[0.985]"
                            >
                                <span>Ver detalhes</span>
                                <ChevronRight class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            </Link>
                        </div>
                    </article>
                </div>
            </template>
        </section>
    </AuthenticatedLayout>
</template>
