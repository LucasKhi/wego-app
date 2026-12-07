<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Car,
    Clock,
    Compass,
    MapPin,
    PauseCircle,
    PlayCircle,
    Plus,
    Route,
    Trash2,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    routines: {
        type: Array,
        required: true,
    },
    dayOptions: {
        type: Array,
        required: true,
    },
});

const driverCount = computed(
    () => props.routines.filter((routine) => routine.role_in_routine === 'driver').length,
);
const passengerCount = computed(
    () => props.routines.filter((routine) => routine.role_in_routine === 'passenger').length,
);

function formatKm(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num)) return '0';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 1,
    });
}

function detourBadgeLabel(detourKm) {
    const value = Number(detourKm ?? 0);
    return value > 0 ? `Desvio máx. ${formatKm(value)} km` : 'Trajeto fixo (0 km de desvio)';
}

function toggleRoutine(routineId) {
    router.patch(route('routines.toggle', routineId), {}, { preserveScroll: true });
}

function removeRoutine(routine) {
    if (!confirm(`Remover a rotina "${routine.title}"?`)) return;
    router.delete(route('routines.destroy', routine.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Minhas Rotinas" />

    <AuthenticatedLayout>
        <template #header-action>
            <Link
                :href="route('routines.create')"
                class="inline-flex min-h-[44px] touch-manipulation items-center gap-1.5 rounded-wego-btn bg-primary px-3.5 py-2 text-xs font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas active:scale-[0.985]"
            >
                <Plus class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                <span>Nova rotina</span>
            </Link>
        </template>

        <section class="space-y-5">
            <!-- Section Intro -->
            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <h1 class="wego-display">Minhas Rotinas</h1>
                    <p class="wego-support mt-1">
                        Cadastre seus trajetos recorrentes para oferecer ou buscar caronas na mesma
                        conta.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex min-h-[32px] items-center rounded-full border border-line bg-white/95 px-3 py-1 text-xs font-bold text-ink shadow-wego-card"
                    >
                        {{ routines.length }} {{ routines.length === 1 ? 'rotina' : 'rotinas' }}
                    </span>
                    <WeGoBadgeStatus
                        v-if="driverCount > 0"
                        tone="motorista"
                        :label="`${driverCount} motorista`"
                    />
                    <WeGoBadgeStatus
                        v-if="passengerCount > 0"
                        tone="passageiro"
                        :label="`${passengerCount} passageiro`"
                    />
                </div>
            </header>

            <!-- Dual-role capability banner (calm pastel lavender + large 48x48 icon) -->
            <WeGoInfoBanner
                tone="primary"
                title="Uma conta, dois papéis quando precisar"
                description="Você pode cadastrar rotinas oferecendo carona (motorista) e também buscando carona (passageiro) conforme o dia ou trajeto."
            >
                <template #icon>
                    <Car class="h-6 w-6" :stroke-width="2" />
                </template>
                <div class="mt-3">
                    <Link :href="route('routines.create')" class="inline-block w-full sm:w-auto">
                        <WeGoButton variant="primary" size="sm" class="w-full sm:w-auto">
                            <Plus class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            Cadastrar novo trajeto
                        </WeGoButton>
                    </Link>
                </div>
            </WeGoInfoBanner>

            <!-- Empty State -->
            <div
                v-if="routines.length === 0"
                class="wego-card-calm border-dashed border-primary/30 px-6 py-10 text-center"
            >
                <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                    aria-hidden="true"
                >
                    <Car class="h-7 w-7" :stroke-width="2" />
                </div>
                <h2 class="wego-title mt-4">Nenhuma rotina cadastrada</h2>
                <p class="wego-support mx-auto mt-1.5">
                    Informe seu trajeto habitual como motorista (com seu raio máximo de desvio) ou
                    como passageiro para encontrar pessoas no mesmo corredor e horário.
                </p>
                <div class="mt-6 flex justify-center">
                    <Link :href="route('routines.create')" class="w-full sm:w-auto">
                        <WeGoButton size="lg" class="w-full sm:w-auto">
                            <Plus class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                            Criar primeira rotina
                        </WeGoButton>
                    </Link>
                </div>
            </div>

            <!-- Routines Grid (1 col mobile 320px-390px, 2 cols lg+) -->
            <div v-else class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <article
                    v-for="routine in routines"
                    :key="routine.id"
                    class="wego-card-calm wego-interactive-lift flex min-w-0 flex-col justify-between p-4 sm:p-5"
                    :class="routine.is_active ? '' : 'opacity-80'"
                >
                    <div class="min-w-0">
                        <!-- Card Header with Large 48x48 Pastel Icon -->
                        <div class="flex items-start gap-3.5">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
                                :class="
                                    routine.role_in_routine === 'driver'
                                        ? 'border-primary/15 bg-pastel-lavender text-primary'
                                        : 'border-sky-ink/15 bg-pastel-sky text-sky-ink'
                                "
                                aria-hidden="true"
                            >
                                <Car
                                    v-if="routine.role_in_routine === 'driver'"
                                    class="h-6 w-6"
                                    :stroke-width="2"
                                />
                                <Users v-else class="h-6 w-6" :stroke-width="2" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <WeGoBadgeStatus
                                        size="sm"
                                        :tone="
                                            routine.role_in_routine === 'driver'
                                                ? 'motorista'
                                                : 'passageiro'
                                        "
                                        :label="routine.role_label"
                                    />

                                    <span
                                        class="inline-flex items-center gap-1 rounded-full border border-line bg-surface px-2.5 py-1 text-xs font-bold text-ink"
                                    >
                                        <Clock
                                            class="h-3.5 w-3.5 text-primary"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        <span>{{ routine.departure_time }}</span>
                                        <span class="font-medium text-ink-soft">
                                            ±{{ routine.time_tolerance_minutes }}m
                                        </span>
                                    </span>
                                </div>

                                <h2 class="wego-title mt-2 break-words">
                                    {{ routine.title }}
                                </h2>
                            </div>
                        </div>

                        <!-- Driver Detour Radius Badge (Pastel Butter) & Vehicle -->
                        <div
                            v-if="routine.role_in_routine === 'driver'"
                            class="mt-3.5 flex flex-wrap items-center gap-2"
                        >
                            <span
                                class="inline-flex min-h-[28px] items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold"
                                :class="
                                    Number(routine.detour_radius_km ?? 0) > 0
                                        ? 'border-warn/25 bg-pastel-butter text-amber-900'
                                        : 'border-line bg-surface text-ink-soft'
                                "
                            >
                                <Route class="h-3.5 w-3.5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                {{ detourBadgeLabel(routine.detour_radius_km) }}
                            </span>

                            <span
                                v-if="routine.vehicle"
                                class="inline-flex min-h-[28px] items-center rounded-full border border-line bg-surface px-3 py-1 text-xs font-semibold text-ink-soft"
                            >
                                {{ routine.vehicle.model }} · {{ routine.vehicle.color }}
                            </span>
                        </div>

                        <!-- Origin -> Destination Timeline -->
                        <div
                            class="mt-3.5 space-y-2.5 rounded-wego-input border border-line/90 bg-surface p-3.5 text-xs"
                        >
                            <div class="flex min-w-0 items-start gap-2.5">
                                <span
                                    class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-primary ring-4 ring-pastel-lavender"
                                    aria-hidden="true"
                                />
                                <div class="min-w-0 flex-1">
                                    <span
                                        class="block text-[11px] font-bold uppercase tracking-wide text-ink-soft"
                                    >
                                        Origem
                                    </span>
                                    <span class="block break-words text-sm font-semibold text-ink">
                                        {{ routine.origin_label }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex min-w-0 items-start gap-2.5 border-t border-line/70 pt-2.5">
                                <MapPin
                                    class="mt-0.5 h-4 w-4 shrink-0 text-sky-ink"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                                <div class="min-w-0 flex-1">
                                    <span
                                        class="block text-[11px] font-bold uppercase tracking-wide text-ink-soft"
                                    >
                                        Destino
                                    </span>
                                    <span class="block break-words text-sm font-semibold text-ink">
                                        {{ routine.destination_label }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Days & Seats -->
                        <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2.5">
                            <DayChips :days="routine.days_of_week" :options="dayOptions" compact />
                            <span
                                class="inline-flex min-h-[28px] items-center rounded-full border border-line bg-white px-2.5 py-0.5 text-xs font-bold text-ink"
                            >
                                <template v-if="routine.role_in_routine === 'driver'">
                                    {{ routine.available_seats }}/{{ routine.seats }} vagas
                                </template>
                                <template v-else>
                                    {{ routine.seats }}
                                    {{ routine.seats === 1 ? 'lugar' : 'lugares' }}
                                </template>
                            </span>
                        </div>
                    </div>

                    <!-- Tactile Card Actions (>= 44px touch targets, zero hover dependency) -->
                    <div
                        class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-4"
                    >
                        <Link
                            v-if="routine.is_active"
                            :href="route('matches.index', { routine_id: routine.id })"
                            class="inline-flex min-h-[44px] min-w-0 flex-1 touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-4 py-2 text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas active:scale-[0.985]"
                        >
                            <Compass class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                            <span class="truncate">Ver compatíveis</span>
                        </Link>
                        <span
                            v-else
                            class="inline-flex min-h-[44px] min-w-0 flex-1 items-center justify-center rounded-wego-btn border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft"
                        >
                            Rotina pausada
                        </span>

                        <button
                            type="button"
                            @click="toggleRoutine(routine.id)"
                            class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-wego-btn border border-line bg-white text-ink transition hover:border-primary/40 hover:bg-pastel-lavender hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            :title="routine.is_active ? 'Pausar rotina' : 'Reativar rotina'"
                            :aria-label="routine.is_active ? 'Pausar rotina' : 'Reativar rotina'"
                        >
                            <PauseCircle
                                v-if="routine.is_active"
                                class="h-5 w-5"
                                :stroke-width="2"
                                aria-hidden="true"
                            />
                            <PlayCircle
                                v-else
                                class="h-5 w-5 text-accent-deep"
                                :stroke-width="2"
                                aria-hidden="true"
                            />
                        </button>

                        <button
                            type="button"
                            @click="removeRoutine(routine)"
                            class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-wego-btn border border-line bg-white text-ink-soft transition hover:border-danger/40 hover:bg-pastel-rose hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            title="Remover rotina"
                            aria-label="Remover rotina"
                        >
                            <Trash2 class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                        </button>
                    </div>
                </article>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
