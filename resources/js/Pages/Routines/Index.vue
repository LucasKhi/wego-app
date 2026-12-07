<script setup>
import DayChips from '@/Components/DayChips.vue';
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
                class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2 active:scale-95"
            >
                <Plus class="h-4 w-4" />
                <span>Nova rotina</span>
            </Link>
        </template>

        <section class="space-y-4">
            <!-- Section Intro -->
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">Minhas Rotinas</h1>
                    <p class="mt-0.5 text-xs text-slate-600">
                        Cadastre seus trajetos recorrentes para oferecer ou pedir caronas na mesma
                        conta.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span
                        class="rounded-full bg-slate-200/90 px-2.5 py-1 text-xs font-semibold text-slate-800"
                    >
                        {{ routines.length }} {{ routines.length === 1 ? 'rotina' : 'rotinas' }}
                    </span>
                    <span
                        v-if="driverCount > 0"
                        class="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-800"
                    >
                        <Car class="h-3.5 w-3.5" />
                        {{ driverCount }} motorista
                    </span>
                    <span
                        v-if="passengerCount > 0"
                        class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-800"
                    >
                        <Users class="h-3.5 w-3.5" />
                        {{ passengerCount }} passageiro
                    </span>
                </div>
            </div>

            <!-- Dual-role capability notice -->
            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/90 bg-white px-4 py-3 text-xs shadow-sm"
            >
                <div class="flex items-center gap-2.5 text-slate-700">
                    <span
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700"
                    >
                        <Car class="h-4 w-4" />
                    </span>
                    <p class="leading-relaxed">
                        <strong class="text-slate-900">Flexibilidade total:</strong> você pode criar
                        rotinas <strong>oferecendo carona (motorista)</strong> e também
                        <strong>buscando carona (passageiro)</strong> conforme o dia ou trajeto.
                    </p>
                </div>
                <Link
                    :href="route('routines.create')"
                    class="inline-flex shrink-0 items-center gap-1 rounded-xl border border-teal-200 bg-teal-50 px-3 py-1.5 font-semibold text-teal-800 transition hover:border-teal-300 hover:bg-teal-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                >
                    <Plus class="h-3.5 w-3.5" />
                    Cadastrar trajeto
                </Link>
            </div>

            <!-- Empty State -->
            <div
                v-if="routines.length === 0"
                class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center shadow-sm"
            >
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700"
                >
                    <Car class="h-6 w-6" />
                </div>
                <h2 class="mt-4 text-base font-bold text-slate-900">Nenhuma rotina cadastrada</h2>
                <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-slate-600">
                    Informe seu trajeto habitual como motorista (com seu raio de desvio) ou como
                    passageiro para o WeGo sugerir pessoas no mesmo corredor e horário.
                </p>
                <Link
                    :href="route('routines.create')"
                    class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                >
                    <Plus class="h-4 w-4" />
                    Criar primeira rotina
                </Link>
            </div>

            <!-- Routines Grid (1 col mobile 390px, 2 cols desktop) -->
            <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <article
                    v-for="routine in routines"
                    :key="routine.id"
                    class="flex flex-col justify-between rounded-3xl border bg-white p-4 shadow-sm transition hover:border-teal-300/80 hover:shadow-md"
                    :class="
                        routine.is_active
                            ? 'border-slate-200/90'
                            : 'border-slate-200/70 bg-slate-50/50 opacity-80'
                    "
                >
                    <div>
                        <!-- Top Badges -->
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold"
                                :class="
                                    routine.role_in_routine === 'driver'
                                        ? 'bg-teal-50 text-teal-900 ring-1 ring-inset ring-teal-200/80'
                                        : 'bg-sky-50 text-sky-900 ring-1 ring-inset ring-sky-200/80'
                                "
                            >
                                <Car v-if="routine.role_in_routine === 'driver'" class="h-3.5 w-3.5" />
                                <Users v-else class="h-3.5 w-3.5" />
                                {{ routine.role_label }}
                            </span>

                            <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-800">
                                <Clock class="h-3.5 w-3.5 text-teal-700" />
                                <span>{{ routine.departure_time }}</span>
                                <span class="text-[11px] font-medium text-slate-500">
                                    ±{{ routine.time_tolerance_minutes }} min
                                </span>
                            </div>
                        </div>

                        <h2 class="mt-2.5 text-base font-bold text-slate-900">
                            {{ routine.title }}
                        </h2>

                        <!-- Driver Detour Radius Badge & Vehicle -->
                        <div
                            v-if="routine.role_in_routine === 'driver'"
                            class="mt-2 flex flex-wrap items-center gap-1.5"
                        >
                            <span
                                class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold"
                                :class="
                                    Number(routine.detour_radius_km ?? 0) > 0
                                        ? 'bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-200/90'
                                        : 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200'
                                "
                            >
                                <Route class="h-3.5 w-3.5 shrink-0" />
                                {{ detourBadgeLabel(routine.detour_radius_km) }}
                            </span>

                            <span
                                v-if="routine.vehicle"
                                class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-700"
                            >
                                {{ routine.vehicle.model }} · {{ routine.vehicle.color }}
                            </span>
                        </div>

                        <!-- Origin -> Destination Timeline -->
                        <div class="mt-3 space-y-2 rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs">
                            <div class="flex items-start gap-2">
                                <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-teal-600" />
                                <div class="min-w-0">
                                    <span
                                        class="block text-[10px] font-bold uppercase tracking-wide text-slate-500"
                                    >
                                        Origem
                                    </span>
                                    <span class="block truncate font-medium text-slate-900">
                                        {{ routine.origin_label }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-start gap-2">
                                <MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0 text-sky-700" />
                                <div class="min-w-0">
                                    <span
                                        class="block text-[10px] font-bold uppercase tracking-wide text-slate-500"
                                    >
                                        Destino
                                    </span>
                                    <span class="block truncate font-medium text-slate-900">
                                        {{ routine.destination_label }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Days & Seats -->
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <DayChips :days="routine.days_of_week" :options="dayOptions" compact />
                            <span class="text-xs font-semibold text-slate-700">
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

                    <!-- Card Actions -->
                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                        <Link
                            v-if="routine.is_active"
                            :href="route('matches.index', { routine_id: routine.id })"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-teal-700 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                        >
                            <Compass class="h-3.5 w-3.5" />
                            Ver compatíveis
                        </Link>
                        <span
                            v-else
                            class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600"
                        >
                            Rotina pausada
                        </span>

                        <button
                            type="button"
                            @click="toggleRoutine(routine.id)"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 p-2 text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                            :title="routine.is_active ? 'Pausar rotina' : 'Reativar rotina'"
                            :aria-label="routine.is_active ? 'Pausar rotina' : 'Reativar rotina'"
                        >
                            <PauseCircle v-if="routine.is_active" class="h-4 w-4" />
                            <PlayCircle v-else class="h-4 w-4 text-emerald-700" />
                        </button>

                        <button
                            type="button"
                            @click="removeRoutine(routine)"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 p-2 text-slate-500 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
                            title="Remover rotina"
                            aria-label="Remover rotina"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </article>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
