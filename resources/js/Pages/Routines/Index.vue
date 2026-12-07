<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoConfirmModal from '@/Components/DesignSystem/WeGoConfirmModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Car,
    Compass,
    PauseCircle,
    PlayCircle,
    Plus,
    Route,
    Trash2,
    Users,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps({
    routines: {
        type: Array,
        required: true,
    },
    dayOptions: {
        type: Array,
        required: true,
    },
});

const routineToRemove = ref(null);
const removingRoutine = ref(false);

const removeModalDescription = computed(() => {
    if (!routineToRemove.value) return '';
    return `Remover "${routineToRemove.value.title}"? Essa ação não pode ser desfeita.`;
});

function formatKm(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num)) return '0';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 1,
    });
}

function detourPillLabel(detourKm) {
    const value = Number(detourKm ?? 0);
    return value > 0 ? `Desvio ≤ ${formatKm(value)} km` : 'Sem desvio';
}

function toggleRoutine(routineId) {
    router.patch(route('routines.toggle', routineId), {}, { preserveScroll: true });
}

function openRemoveModal(routine) {
    routineToRemove.value = routine;
}

function closeRemoveModal() {
    if (removingRoutine.value) return;
    routineToRemove.value = null;
}

function confirmRemoveRoutine() {
    if (!routineToRemove.value || removingRoutine.value) return;
    removingRoutine.value = true;
    router.delete(route('routines.destroy', routineToRemove.value.id), {
        preserveScroll: true,
        onFinish: () => {
            removingRoutine.value = false;
        },
        onSuccess: () => {
            routineToRemove.value = null;
        },
    });
}
</script>

<template>
    <Head title="Minhas rotinas" />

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

        <section class="space-y-4">
            <header class="flex items-center justify-between gap-3">
                <h1 class="wego-display">Minhas rotinas</h1>
                <Link :href="route('routines.create')" class="hidden sm:inline-block">
                    <WeGoButton size="sm">
                        <Plus class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                        Nova rotina
                    </WeGoButton>
                </Link>
            </header>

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
                <div class="mt-5 flex justify-center">
                    <Link :href="route('routines.create')" class="w-full sm:w-auto">
                        <WeGoButton size="lg" class="w-full sm:w-auto">
                            <Plus class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                            Nova rotina
                        </WeGoButton>
                    </Link>
                </div>
            </div>

            <!-- BlaBlaCar-style Clean Routine Cards -->
            <div v-else class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <article
                    v-for="routine in routines"
                    :key="routine.id"
                    class="wego-card-calm wego-interactive-lift flex min-w-0 flex-col justify-between p-4 sm:p-5"
                    :class="routine.is_active ? '' : 'opacity-75'"
                >
                    <div class="min-w-0 space-y-3.5">
                        <!-- Header: Icon + Title + Departure Time -->
                        <div class="flex items-start gap-3">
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
                                <div class="flex items-start justify-between gap-2">
                                    <h2 class="wego-title min-w-0 truncate">
                                        {{ routine.title }}
                                    </h2>
                                    <span class="shrink-0 font-display text-lg font-extrabold leading-none text-ink">
                                        {{ routine.departure_time }}
                                    </span>
                                </div>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                    <WeGoBadgeStatus
                                        size="sm"
                                        :tone="
                                            routine.role_in_routine === 'driver'
                                                ? 'motorista'
                                                : 'passageiro'
                                        "
                                        :label="
                                            routine.role_in_routine === 'driver'
                                                ? 'Motorista'
                                                : 'Passageiro'
                                        "
                                    />
                                    <span class="text-xs font-semibold text-ink-soft">
                                        ±{{ routine.time_tolerance_minutes }} min
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Vertical Route Connector: ● Origin -> ■ Destination -->
                        <div class="flex gap-3 rounded-wego-input border border-line/80 bg-surface p-3.5">
                            <div class="flex flex-col items-center py-1" aria-hidden="true">
                                <span class="h-2.5 w-2.5 rounded-full bg-primary" />
                                <span class="my-1 w-0.5 flex-1 rounded-full bg-line" />
                                <span class="h-2.5 w-2.5 rounded-[2px] bg-sky-ink" />
                            </div>
                            <div class="min-w-0 flex-1 space-y-2.5 text-sm">
                                <p class="truncate font-semibold text-ink">
                                    {{ routine.origin_label }}
                                </p>
                                <p class="truncate font-semibold text-ink">
                                    {{ routine.destination_label }}
                                </p>
                            </div>
                        </div>

                        <!-- Days + Short Meta Pills -->
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <DayChips :days="routine.days_of_week" :options="dayOptions" compact />

                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    v-if="routine.role_in_routine === 'driver'"
                                    class="inline-flex min-h-[26px] items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                    :class="
                                        Number(routine.detour_radius_km ?? 0) > 0
                                            ? 'border-warn/25 bg-pastel-butter text-amber-900'
                                            : 'border-line bg-surface text-ink-soft'
                                    "
                                >
                                    <Route class="h-3.5 w-3.5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                    {{ detourPillLabel(routine.detour_radius_km) }}
                                </span>

                                <span
                                    class="inline-flex min-h-[26px] items-center rounded-full border border-line bg-white px-2.5 py-0.5 text-xs font-bold text-ink"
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
                    </div>

                    <!-- Actions -->
                    <div class="mt-4 flex items-center gap-2 border-t border-line pt-3.5">
                        <Link
                            v-if="routine.is_active"
                            :href="route('matches.index', { routine_id: routine.id })"
                            class="inline-flex min-h-[44px] min-w-0 flex-1 touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-4 py-2 text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas active:scale-[0.985]"
                        >
                            <Compass class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                            <span class="truncate">Ver caronas</span>
                        </Link>
                        <span
                            v-else
                            class="inline-flex min-h-[44px] min-w-0 flex-1 items-center justify-center rounded-wego-btn border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft"
                        >
                            Pausada
                        </span>

                        <button
                            type="button"
                            @click="toggleRoutine(routine.id)"
                            class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-wego-btn border border-line bg-white text-ink transition hover:border-primary/40 hover:bg-pastel-lavender hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            :title="routine.is_active ? 'Pausar rotina' : 'Ativar rotina'"
                            :aria-label="routine.is_active ? 'Pausar rotina' : 'Ativar rotina'"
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
                            @click="openRemoveModal(routine)"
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

        <!-- Centered Confirmation Popup -->
        <WeGoConfirmModal
            :show="Boolean(routineToRemove)"
            tone="danger"
            title="Remover rotina?"
            :description="removeModalDescription"
            confirm-label="Sim, remover"
            cancel-label="Cancelar"
            :processing="removingRoutine"
            @confirm="confirmRemoveRoutine"
            @close="closeRemoveModal"
        >
            <template #icon>
                <Trash2 class="h-7 w-7" :stroke-width="2" />
            </template>
        </WeGoConfirmModal>
    </AuthenticatedLayout>
</template>
