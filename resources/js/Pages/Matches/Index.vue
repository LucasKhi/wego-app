<script setup>
import DayChips from '@/Components/DayChips.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronRight,
    Clock,
    Compass,
    MapPin,
    Plus,
    ShieldCheck,
    Star,
    Wallet,
} from 'lucide-vue-next';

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
    matches: {
        type: Array,
        required: true,
    },
    dayOptions: {
        type: Array,
        required: true,
    },
});

const radiusOptions = [3, 5, 10];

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
</script>

<template>
    <Head title="Rotas Compatíveis" />

    <AuthenticatedLayout>
        <section class="space-y-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Rotas Compatíveis</h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Combinações por proximidade, dias em comum, janela de horário e vagas.
                </p>
            </div>

            <!-- No active routines -->
            <div
                v-if="userRoutines.length === 0"
                class="rounded-3xl border border-dashed border-slate-300 bg-white p-8 text-center"
            >
                <Compass class="mx-auto h-8 w-8 text-teal-700" />
                <h2 class="mt-3 text-base font-bold text-slate-900">Cadastre uma rotina primeiro</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Para descobrir caronas compatíveis na Grande Vitória, precisamos saber sua rota e
                    horários.
                </p>
                <Link
                    :href="route('routines.create')"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-2xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white"
                >
                    <Plus class="h-4 w-4" />
                    Nova rotina
                </Link>
            </div>

            <template v-else>
                <!-- Routine Switcher & Radius Filter -->
                <div class="space-y-2.5 rounded-3xl border border-slate-200/90 bg-white p-3.5 shadow-sm">
                    <div class="flex gap-2 overflow-x-auto pb-1">
                        <button
                            v-for="routine in userRoutines"
                            :key="routine.id"
                            type="button"
                            @click="filterBy(routine.id, radiusKm)"
                            class="shrink-0 rounded-2xl border px-3 py-2 text-left text-xs font-semibold transition"
                            :class="
                                selectedRoutineId === routine.id
                                    ? 'border-teal-600 bg-teal-700 text-white shadow-sm'
                                    : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                            "
                        >
                            <span class="block">{{ routine.title }}</span>
                            <span
                                class="block text-[10px] font-normal"
                                :class="
                                    selectedRoutineId === routine.id ? 'text-teal-100' : 'text-slate-400'
                                "
                            >
                                {{ routine.departure_time }} · {{ routine.role_label }}
                            </span>
                        </button>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-100 pt-2.5">
                        <span class="text-[11px] font-semibold text-slate-500">Raio máximo de busca</span>
                        <div class="flex gap-1.5">
                            <button
                                v-for="r in radiusOptions"
                                :key="r"
                                type="button"
                                @click="filterBy(selectedRoutineId, r)"
                                class="rounded-full px-2.5 py-1 text-[11px] font-bold transition"
                                :class="
                                    radiusKm === r
                                        ? 'bg-teal-100 text-teal-800'
                                        : 'bg-slate-100 text-slate-500 hover:bg-slate-200'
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
                    class="rounded-3xl border border-slate-200 bg-white p-8 text-center"
                >
                    <p class="text-sm font-bold text-slate-800">Nenhuma rota compatível neste raio</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Tente ampliar o raio de busca para 10 km ou ajustar a tolerância de horário.
                    </p>
                </div>

                <!-- Matches List -->
                <div v-else class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                    <article
                        v-for="match in matches"
                        :key="match.candidate_routine.id"
                        class="flex flex-col justify-between rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm transition hover:border-teal-300"
                    >
                        <div>
                            <!-- Person Header + Compatibility Score -->
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h2 class="truncate text-sm font-bold text-slate-900">
                                            {{ match.candidate_routine.user?.name }}
                                        </h2>
                                        <ShieldCheck
                                            v-if="match.candidate_routine.user?.is_verified"
                                            class="h-4 w-4 shrink-0 text-emerald-600"
                                            title="Verificado"
                                        />
                                    </div>
                                    <p class="truncate text-[11px] text-slate-500">
                                        {{ match.candidate_routine.user?.organization_name || 'Comunidade WeGo' }}
                                    </p>
                                    <div class="mt-1 flex items-center gap-2 text-[11px] text-slate-600">
                                        <span class="inline-flex items-center gap-0.5 font-semibold text-amber-600">
                                            <Star class="h-3 w-3 fill-amber-400 text-amber-400" />
                                            {{ Number(match.candidate_routine.user?.rating_avg || 0).toFixed(1) }}
                                        </span>
                                        <span>·</span>
                                        <span>{{ match.candidate_routine.user?.trips_count || 0 }} caronas</span>
                                    </div>
                                </div>

                                <span
                                    class="shrink-0 rounded-2xl bg-emerald-50 px-2.5 py-1 text-xs font-extrabold text-emerald-700"
                                >
                                    {{ match.compatibility_score }}% match
                                </span>
                            </div>

                            <!-- Masked Route Info -->
                            <div class="mt-3 space-y-1.5 rounded-2xl bg-slate-50 p-3 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate font-medium text-slate-800">
                                        {{ match.candidate_routine.origin_label }}
                                    </span>
                                    <span class="shrink-0 text-[11px] font-semibold text-teal-700">
                                        {{ match.origin_distance_km }} km
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2 text-slate-600">
                                    <span class="inline-flex items-center gap-1 truncate">
                                        <MapPin class="h-3 w-3 shrink-0 text-sky-600" />
                                        {{ match.candidate_routine.destination_label }}
                                    </span>
                                    <span class="shrink-0 text-[11px] text-slate-400">
                                        {{ match.destination_distance_km }} km
                                    </span>
                                </div>
                            </div>

                            <!-- Common Days & Time -->
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                <DayChips :days="match.common_days" :options="dayOptions" compact />
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700">
                                    <Clock class="h-3.5 w-3.5 text-teal-700" />
                                    {{ match.candidate_routine.departure_time }}
                                    <span class="text-[10px] font-normal text-slate-400">
                                        ({{ match.time_diff_minutes }}m dif.)
                                    </span>
                                </span>
                            </div>
                        </div>

                        <!-- Rateio + CTA -->
                        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                            <div>
                                <span class="flex items-center gap-1 text-[10px] font-semibold uppercase text-slate-400">
                                    <Wallet class="h-3 w-3 text-emerald-600" />
                                    Rateio estimado
                                </span>
                                <span class="text-sm font-extrabold text-slate-900">
                                    {{ formatBrl(match.cost_split.per_person_per_trip_brl) }}
                                    <span class="text-[11px] font-normal text-slate-500">/ viagem</span>
                                </span>
                            </div>

                            <Link
                                :href="
                                    route('matches.show', {
                                        routine: match.candidate_routine.id,
                                        source_routine_id: selectedRoutineId,
                                    })
                                "
                                class="inline-flex items-center gap-1 rounded-xl bg-teal-700 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800"
                            >
                                Detalhes
                                <ChevronRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </article>
                </div>
            </template>
        </section>
    </AuthenticatedLayout>
</template>
