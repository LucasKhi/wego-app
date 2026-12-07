<script setup>
import DayChips from '@/Components/DayChips.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CheckCircle2,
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
        <section class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">
                        Rotas Compatíveis
                    </h1>
                    <p class="mt-0.5 text-xs text-slate-600">
                        Combinações por proximidade, dias em comum, janela de horário, vagas e raio
                        de desvio do motorista.
                    </p>
                </div>
                <span
                    v-if="userRoutines.length > 0"
                    class="rounded-full bg-slate-200/90 px-2.5 py-1 text-xs font-semibold text-slate-800"
                >
                    {{ matches.length }}
                    {{ matches.length === 1 ? 'combinação' : 'combinações' }}
                </span>
            </div>

            <!-- No active routines -->
            <div
                v-if="userRoutines.length === 0"
                class="rounded-3xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm"
            >
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700"
                >
                    <Compass class="h-6 w-6" />
                </div>
                <h2 class="mt-3 text-base font-bold text-slate-900">
                    Cadastre uma rotina primeiro
                </h2>
                <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-slate-600">
                    Para descobrir caronas compatíveis na Grande Vitória, precisamos saber seu
                    trajeto, papel (motorista ou passageiro) e horários.
                </p>
                <Link
                    :href="route('routines.create')"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-2xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                >
                    <Plus class="h-4 w-4" />
                    Nova rotina
                </Link>
            </div>

            <template v-else>
                <!-- Routine Switcher & Radius Filter -->
                <div
                    class="space-y-3 rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm"
                >
                    <div class="flex gap-2 overflow-x-auto pb-1">
                        <button
                            v-for="routine in userRoutines"
                            :key="routine.id"
                            type="button"
                            @click="filterBy(routine.id, radiusKm)"
                            :aria-pressed="selectedRoutineId === routine.id"
                            class="shrink-0 rounded-2xl border px-3.5 py-2 text-left text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-1"
                            :class="
                                selectedRoutineId === routine.id
                                    ? 'border-teal-700 bg-teal-700 text-white shadow-sm'
                                    : 'border-slate-200 bg-slate-50 text-slate-800 hover:border-slate-300 hover:bg-slate-100'
                            "
                        >
                            <span class="block">{{ routine.title }}</span>
                            <span
                                class="mt-0.5 block text-[11px] font-normal"
                                :class="
                                    selectedRoutineId === routine.id
                                        ? 'text-teal-100'
                                        : 'text-slate-500'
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

                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3"
                    >
                        <span class="text-xs font-semibold text-slate-700">
                            Raio máximo de busca
                        </span>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="r in radiusOptions"
                                :key="r"
                                type="button"
                                @click="filterBy(selectedRoutineId, r)"
                                :aria-pressed="radiusKm === r"
                                class="rounded-full px-3 py-1 text-xs font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                                :class="
                                    radiusKm === r
                                        ? 'bg-teal-700 text-white shadow-sm'
                                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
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
                    class="rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm"
                >
                    <Compass class="mx-auto h-7 w-7 text-slate-400" />
                    <p class="mt-2.5 text-sm font-bold text-slate-900">
                        Nenhuma rota compatível neste raio
                    </p>
                    <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-slate-600">
                        Tente ampliar o raio de busca para 10 km ou 15 km, ou ajuste a tolerância de
                        horário na sua rotina.
                    </p>
                </div>

                <!-- Matches List -->
                <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <article
                        v-for="match in matches"
                        :key="match.candidate_routine.id"
                        class="flex flex-col justify-between rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm transition hover:border-teal-400 hover:shadow-md"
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
                                            title="Perfil verificado"
                                        />
                                    </div>
                                    <p class="truncate text-xs text-slate-600">
                                        {{
                                            match.candidate_routine.user?.organization_name ||
                                            'Comunidade WeGo'
                                        }}
                                    </p>
                                    <div
                                        class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-700"
                                    >
                                        <span
                                            class="inline-flex items-center gap-0.5 font-semibold text-amber-700"
                                        >
                                            <Star class="h-3.5 w-3.5 fill-amber-400 text-amber-500" />
                                            {{
                                                Number(
                                                    match.candidate_routine.user?.rating_avg || 0,
                                                ).toFixed(1)
                                            }}
                                        </span>
                                        <span class="text-slate-300">·</span>
                                        <span>
                                            {{ match.candidate_routine.user?.trips_count || 0 }}
                                            caronas
                                        </span>
                                        <span class="text-slate-300">·</span>
                                        <span class="inline-flex items-center gap-1 font-medium">
                                            <Users class="h-3 w-3 text-teal-700" />
                                            {{ match.available_seats }}
                                            {{ match.available_seats === 1 ? 'vaga' : 'vagas' }}
                                        </span>
                                    </div>
                                </div>

                                <span
                                    class="shrink-0 rounded-2xl border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-extrabold text-emerald-800"
                                >
                                    {{ match.compatibility_score }}% match
                                </span>
                            </div>

                            <!-- Driver Detour Radius Highlight -->
                            <div
                                class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl border px-3 py-2 text-xs"
                                :class="
                                    Number(match.driver_detour_radius_km ?? 0) > 0
                                        ? 'border-teal-200/90 bg-teal-50/70 text-teal-950'
                                        : 'border-slate-200 bg-slate-50 text-slate-800'
                                "
                            >
                                <span class="inline-flex items-center gap-1.5 font-bold">
                                    <Route class="h-3.5 w-3.5 shrink-0 text-teal-700" />
                                    {{ detourHeadline(match.driver_detour_radius_km) }}
                                </span>
                                <span
                                    v-if="Number(match.driver_detour_radius_km ?? 0) > 0"
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold"
                                    :class="
                                        match.within_driver_detour
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-amber-100 text-amber-900'
                                    "
                                >
                                    <CheckCircle2
                                        v-if="match.within_driver_detour"
                                        class="h-3 w-3"
                                    />
                                    {{
                                        match.within_driver_detour
                                            ? 'Dentro do desvio'
                                            : 'Fora do desvio preferido'
                                    }}
                                </span>
                            </div>

                            <!-- Masked Route Info -->
                            <div
                                class="mt-3 space-y-1.5 rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate font-semibold text-slate-900">
                                        {{ match.candidate_routine.origin_label }}
                                    </span>
                                    <span class="shrink-0 text-[11px] font-bold text-teal-800">
                                        {{ formatKm(match.origin_distance_km) }} km
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2 text-slate-700">
                                    <span class="inline-flex items-center gap-1 truncate">
                                        <MapPin class="h-3 w-3 shrink-0 text-sky-700" />
                                        {{ match.candidate_routine.destination_label }}
                                    </span>
                                    <span class="shrink-0 text-[11px] font-medium text-slate-500">
                                        {{ formatKm(match.destination_distance_km) }} km
                                    </span>
                                </div>
                                <div
                                    v-if="match.suggested_meeting_point?.label"
                                    class="flex items-center gap-1.5 border-t border-slate-200/80 pt-1.5 text-[11px] text-slate-600"
                                >
                                    <Navigation class="h-3 w-3 shrink-0 text-teal-700" />
                                    <span class="truncate">
                                        {{ match.suggested_meeting_point.label }}
                                    </span>
                                </div>
                            </div>

                            <!-- Common Days & Time -->
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                <DayChips :days="match.common_days" :options="dayOptions" compact />
                                <span
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-slate-800"
                                >
                                    <Clock class="h-3.5 w-3.5 text-teal-700" />
                                    {{ match.candidate_routine.departure_time }}
                                    <span class="text-[11px] font-normal text-slate-500">
                                        ({{ match.time_diff_minutes }} min dif.)
                                    </span>
                                </span>
                            </div>
                        </div>

                        <!-- Rateio + CTA -->
                        <div
                            class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-3"
                        >
                            <div>
                                <span
                                    class="flex items-center gap-1 text-[10px] font-bold uppercase tracking-wide text-slate-500"
                                >
                                    <Wallet class="h-3 w-3 text-emerald-700" />
                                    Rateio estimado
                                </span>
                                <span class="text-sm font-extrabold text-slate-900">
                                    {{ formatBrl(match.cost_split.per_person_per_trip_brl) }}
                                    <span class="text-[11px] font-medium text-slate-600">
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
                                class="inline-flex items-center gap-1 rounded-xl bg-teal-700 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                            >
                                Ver detalhes
                                <ChevronRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </article>
                </div>
            </template>
        </section>
    </AuthenticatedLayout>
</template>
