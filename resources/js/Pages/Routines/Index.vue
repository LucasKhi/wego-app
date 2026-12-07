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
    Trash2,
    Users,
} from 'lucide-vue-next';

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
                class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-teal-800 active:scale-95"
            >
                <Plus class="h-4 w-4" />
                <span>Nova rotina</span>
            </Link>
        </template>

        <section class="space-y-4">
            <!-- Section Intro -->
            <div class="flex items-end justify-between">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">Minhas Rotinas</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Cadastre seus trajetos recorrentes para encontrar caronas compatíveis.
                    </p>
                </div>
                <span
                    class="rounded-full bg-slate-200/80 px-2.5 py-1 text-xs font-semibold text-slate-700"
                >
                    {{ routines.length }} {{ routines.length === 1 ? 'rotina' : 'rotinas' }}
                </span>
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
                <p class="mx-auto mt-1 max-w-xs text-xs leading-relaxed text-slate-500">
                    Informe seu trajeto habitual de ida ao trabalho ou faculdade para o WeGo sugerir
                    pessoas no mesmo corredor e horário.
                </p>
                <Link
                    :href="route('routines.create')"
                    class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
                >
                    <Plus class="h-4 w-4" />
                    Criar primeira rotina
                </Link>
            </div>

            <!-- Routines Grid (1 col mobile 390px, 2 cols desktop) -->
            <div v-else class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                <article
                    v-for="routine in routines"
                    :key="routine.id"
                    class="flex flex-col justify-between rounded-3xl border bg-white p-4 shadow-sm transition"
                    :class="routine.is_active ? 'border-slate-200/90' : 'border-slate-200/60 opacity-70'"
                >
                    <div>
                        <!-- Top Badges -->
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold"
                                :class="
                                    routine.role_in_routine === 'driver'
                                        ? 'bg-teal-50 text-teal-800'
                                        : 'bg-sky-50 text-sky-800'
                                "
                            >
                                <Car v-if="routine.role_in_routine === 'driver'" class="h-3.5 w-3.5" />
                                <Users v-else class="h-3.5 w-3.5" />
                                {{ routine.role_label }}
                            </span>

                            <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                <Clock class="h-3.5 w-3.5 text-teal-700" />
                                <span>{{ routine.departure_time }}</span>
                                <span class="text-[11px] font-normal text-slate-400">
                                    ±{{ routine.time_tolerance_minutes }}m
                                </span>
                            </div>
                        </div>

                        <h2 class="mt-2.5 text-base font-bold text-slate-900">
                            {{ routine.title }}
                        </h2>

                        <!-- Origin -> Destination Timeline -->
                        <div class="mt-3 space-y-2 rounded-2xl bg-slate-50 p-3 text-xs">
                            <div class="flex items-start gap-2">
                                <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-teal-600" />
                                <div class="min-w-0">
                                    <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                                        Origem
                                    </span>
                                    <span class="block truncate font-medium text-slate-800">
                                        {{ routine.origin_label }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-start gap-2">
                                <MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0 text-sky-600" />
                                <div class="min-w-0">
                                    <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                                        Destino
                                    </span>
                                    <span class="block truncate font-medium text-slate-800">
                                        {{ routine.destination_label }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Days & Seats -->
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <DayChips :days="routine.days_of_week" :options="dayOptions" compact />
                            <span class="text-xs font-semibold text-slate-600">
                                <template v-if="routine.role_in_routine === 'driver'">
                                    {{ routine.available_seats }}/{{ routine.seats }} vagas
                                </template>
                                <template v-else>
                                    {{ routine.seats }} {{ routine.seats === 1 ? 'lugar' : 'lugares' }}
                                </template>
                            </span>
                        </div>
                    </div>

                    <!-- Card Actions -->
                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                        <Link
                            v-if="routine.is_active"
                            :href="route('matches.index', { routine_id: routine.id })"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-teal-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-teal-800"
                        >
                            <Compass class="h-3.5 w-3.5" />
                            Ver compatíveis
                        </Link>
                        <span
                            v-else
                            class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-500"
                        >
                            Rotina pausada
                        </span>

                        <button
                            type="button"
                            @click="toggleRoutine(routine.id)"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 p-2 text-slate-600 transition hover:bg-slate-50"
                            :title="routine.is_active ? 'Pausar rotina' : 'Reativar rotina'"
                        >
                            <PauseCircle v-if="routine.is_active" class="h-4 w-4" />
                            <PlayCircle v-else class="h-4 w-4 text-emerald-600" />
                        </button>

                        <button
                            type="button"
                            @click="removeRoutine(routine)"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 p-2 text-slate-400 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                            title="Remover rotina"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </article>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
