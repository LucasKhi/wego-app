<script setup>
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    ChevronRight,
    Compass,
    ShieldCheck,
    SlidersHorizontal,
    Star,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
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
    womenOnly: {
        type: Boolean,
        default: false,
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

const page = usePage();
const canUseWomenOnly = computed(() => Boolean(page.props.auth?.user?.can_use_women_only));
const filtersOpen = ref(false);
const radiusOptions = [3, 5, 10, 15];

const selectedRoutine = computed(
    () => props.userRoutines.find((r) => r.id === props.selectedRoutineId) ?? props.userRoutines[0] ?? null,
);

const selectedDepartureFormatted = computed(() => {
    const raw = String(selectedRoutine.value?.departure_time || '').slice(0, 5);
    return raw ? raw.replace(':', 'h') : '--h--';
});

function filterBy(routineId, radius, womenOnlyValue = props.womenOnly) {
    const query = { routine_id: routineId, radius_km: radius };
    if (canUseWomenOnly.value) {
        query.women_only = womenOnlyValue ? 1 : 0;
    }

    router.get(
        route('matches.index'),
        query,
        { preserveState: true, replace: true },
    );
}

function formatBrl(value) {
    return Number(value ?? 0).toLocaleString('pt-BR', {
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

function formatTimeShort(raw) {
    const clean = String(raw || '').slice(0, 5);
    return clean ? clean.replace(':', 'h') : '--h--';
}

function formatRating(value) {
    return Number(value || 0)
        .toFixed(1)
        .replace('.', ',');
}

function avatarTone(index) {
    return index % 2 === 0 ? 'primary' : 'sage';
}
</script>

<template>
    <Head title="Motoristas compatíveis" />

    <AuthenticatedLayout :hide-mobile-header="true">
        <section class="mx-auto w-full max-w-2xl space-y-4 px-4 pt-4 pb-8 md:px-0 md:pt-2">
            <!-- Top Clean Header (Print F) -->
            <header class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2.5">
                    <Link
                        :href="route('routines.index')"
                        aria-label="Voltar para o início"
                        class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:bg-pastel-lavender hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    >
                        <ArrowLeft class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                    </Link>
                    <h1 class="truncate font-display text-xl font-extrabold tracking-tight text-ink">
                        Motoristas compatíveis
                    </h1>
                </div>

                <button
                    v-if="userRoutines.length > 0"
                    type="button"
                    @click="filtersOpen = !filtersOpen"
                    :aria-expanded="filtersOpen"
                    aria-label="Filtrar rotina e raio"
                    class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-primary transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="filtersOpen ? 'bg-pastel-lavender' : ''"
                >
                    <SlidersHorizontal class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                </button>
            </header>

            <!-- No active routines -->
            <div
                v-if="userRoutines.length === 0"
                class="rounded-xl border border-dashed border-primary/30 bg-white px-6 py-10 text-center shadow-wego-card"
            >
                <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                    aria-hidden="true"
                >
                    <Compass class="h-7 w-7" :stroke-width="2" />
                </div>
                <h2 class="wego-title mt-4">Crie uma rotina primeiro</h2>
                <div class="mt-5 flex justify-center">
                    <Link :href="route('routines.index')" class="w-full sm:w-auto">
                        <WeGoButton size="lg" class="w-full sm:w-auto">
                            Ir para o início
                        </WeGoButton>
                    </Link>
                </div>
            </div>

            <template v-else>
                <!-- Lavender Filter Summary Banner (Print F) -->
                <div
                    class="flex items-center gap-2.5 rounded-xl bg-primary-tint px-3.5 py-2.5 text-sm font-semibold text-primary"
                >
                    <CheckCircle2 class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                    <span class="min-w-0 truncate">
                        Filtro: desvio até {{ radiusKm }} km · chegada ~{{ selectedDepartureFormatted }}
                        <template v-if="womenOnly && canUseWomenOnly"> · apenas mulheres</template>
                    </span>
                </div>

                <!-- Collapsible Routine & Radius Filter Panel -->
                <div
                    v-if="filtersOpen"
                    class="wego-glass-surface space-y-3 rounded-xl border border-line bg-white/95 p-3.5 shadow-wego-card"
                >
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
                                {{ formatTimeShort(routine.departure_time) }}
                            </span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line/70 pt-3">
                        <span class="text-xs font-bold text-ink-soft">Raio de busca</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="r in radiusOptions"
                                :key="r"
                                type="button"
                                @click="filterBy(selectedRoutineId, r)"
                                :aria-pressed="radiusKm === r"
                                class="min-h-[40px] min-w-[54px] touch-manipulation rounded-full border px-3 py-1.5 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                :class="
                                    radiusKm === r
                                        ? 'border-primary bg-primary text-white shadow-wego-card'
                                        : 'border-line bg-white text-ink hover:border-primary/40 hover:bg-pastel-lavender'
                                "
                            >
                                {{ r }} km
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="canUseWomenOnly"
                        class="border-t border-line/70 pt-3"
                    >
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="womenOnly"
                            @click="filterBy(selectedRoutineId, radiusKm, !womenOnly)"
                            class="flex min-h-[44px] w-full touch-manipulation items-center justify-between gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                womenOnly
                                    ? 'border-primary bg-primary-tint text-primary'
                                    : 'border-line bg-surface text-ink-soft hover:border-primary/40 hover:text-ink'
                            "
                        >
                            <span class="inline-flex items-center gap-2">
                                <ShieldCheck class="h-4 w-4 shrink-0" :stroke-width="2.1" aria-hidden="true" />
                                <span>Apenas mulheres</span>
                            </span>
                            <span
                                class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                                :class="womenOnly ? 'bg-primary' : 'bg-line'"
                                aria-hidden="true"
                            >
                                <span
                                    class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"
                                    :class="womenOnly ? 'translate-x-4' : 'translate-x-0.5'"
                                />
                            </span>
                        </button>
                    </div>
                </div>

                <!-- No matches found -->
                <div
                    v-if="matches.length === 0"
                    class="rounded-xl border border-line bg-white px-6 py-10 text-center shadow-wego-card"
                >
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl border border-sky-ink/15 bg-pastel-sky text-sky-ink shadow-sm"
                        aria-hidden="true"
                    >
                        <Compass class="h-6 w-6" :stroke-width="2" />
                    </div>
                    <h2 class="wego-title mt-3.5">Nenhum motorista neste raio</h2>
                    <p class="wego-support mx-auto mt-1 text-xs">
                        Toque no ícone de filtro acima para ampliar o raio para 10 km ou 15 km.
                    </p>
                </div>

                <!-- Clean Driver Match Cards (Print F) -->
                <div v-else class="space-y-3">
                    <Link
                        v-for="(match, index) in matches"
                        :key="match.candidate_routine.id"
                        :href="
                            route('matches.show', {
                                routine: match.candidate_routine.id,
                                source_routine_id: selectedRoutineId,
                            })
                        "
                        class="flex items-center gap-3.5 rounded-xl border border-line bg-white p-4 shadow-wego-card transition hover:border-primary/40 hover:bg-pastel-lavender/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 active:scale-[0.99]"
                    >
                        <WeGoAvatar
                            :name="match.candidate_routine.user?.name || 'WeGo'"
                            size="md"
                            :tone="avatarTone(index)"
                        />

                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-center gap-2">
                                <h2 class="truncate font-display text-base font-extrabold text-ink">
                                    {{ match.candidate_routine.user?.name }}
                                </h2>
                                <span class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-ink-soft">
                                    <Star
                                        class="h-3.5 w-3.5 fill-wego-star text-wego-star"
                                        aria-hidden="true"
                                    />
                                    {{ formatRating(match.candidate_routine.user?.rating_avg) }}
                                </span>
                            </div>

                            <p class="truncate text-xs font-medium text-ink-soft">
                                Chega ~{{ formatTimeShort(match.candidate_routine.departure_time) }} ·
                                desvio {{ formatKm(match.pickup_detour_km ?? match.origin_distance_km) }} km ·
                                <strong class="font-bold text-accent-deep">
                                    {{
                                        formatBrl(
                                            match.cost_split?.total_passenger_brl ??
                                                match.cost_split?.per_person_per_trip_brl ??
                                                0,
                                        )
                                    }}
                                </strong>
                            </p>

                            <p class="text-xs font-bold text-primary">
                                Solicitar carona →
                            </p>
                        </div>

                        <ChevronRight class="h-4 w-4 shrink-0 text-ink-soft" aria-hidden="true" />
                    </Link>
                </div>
            </template>
        </section>
    </AuthenticatedLayout>
</template>
