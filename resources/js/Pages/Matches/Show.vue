<script setup>
import DayChips from '@/Components/DayChips.vue';
import LocationMapPicker from '@/Components/Map/LocationMapPicker.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { generateIdempotencyKey } from '@/utils/idempotency';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Car,
    CheckCircle2,
    Clock,
    Route,
    Shield,
    ShieldCheck,
    Star,
    Users,
    Wallet,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    sourceRoutine: {
        type: Object,
        required: true,
    },
    targetRoutine: {
        type: Object,
        required: true,
    },
    evaluation: {
        type: Object,
        required: true,
    },
    existingRequest: {
        type: Object,
        default: null,
    },
    dayOptions: {
        type: Array,
        required: true,
    },
});

const idempotencyKey = ref(generateIdempotencyKey('req'));

const form = useForm({
    driver_routine_id: props.evaluation.driver_routine_id,
    passenger_routine_id: props.evaluation.passenger_routine_id,
    selected_days: [...(props.evaluation.common_days ?? [])],
    meeting_point_label: props.evaluation.suggested_meeting_point.label,
    meeting_lat: props.evaluation.suggested_meeting_point.lat,
    meeting_lng: props.evaluation.suggested_meeting_point.lng,
});

const driverDetourRadiusKm = computed(() => {
    if (
        props.evaluation.driver_detour_radius_km !== undefined &&
        props.evaluation.driver_detour_radius_km !== null
    ) {
        return Number(props.evaluation.driver_detour_radius_km);
    }

    if (props.targetRoutine.role_in_routine === 'driver') {
        return Number(props.targetRoutine.detour_radius_km ?? 0);
    }

    return Number(props.sourceRoutine.detour_radius_km ?? 0);
});

const withinDriverDetour = computed(() => props.evaluation.within_driver_detour ?? true);

// Regenerate idempotency key only when the user intentionally changes request parameters
watch(
    () => [form.selected_days, form.meeting_point_label, form.meeting_lat, form.meeting_lng],
    () => {
        idempotencyKey.value = generateIdempotencyKey('req');
    },
    { deep: true },
);

function onPickMeetingPoint({ lat, lng }) {
    form.meeting_lat = lat;
    form.meeting_lng = lng;
}

function submitRequest() {
    form.post(route('ride-requests.store'), {
        headers: {
            'Idempotency-Key': idempotencyKey.value,
        },
        preserveScroll: true,
    });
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
</script>

<template>
    <Head :title="`Compatibilidade · ${targetRoutine.user?.name}`" />

    <AuthenticatedLayout>
        <div class="mb-5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <Link
                    :href="route('matches.index', { routine_id: sourceRoutine.id })"
                    aria-label="Voltar para Rotas Compatíveis"
                    class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:border-teal-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Link>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-slate-900">
                        {{ targetRoutine.user?.name }}
                    </h1>
                    <p class="text-xs text-slate-600">
                        {{ targetRoutine.user?.organization_name || 'Comunidade WeGo' }} ·
                        {{ targetRoutine.role_label }}
                    </p>
                </div>
            </div>

            <span
                class="shrink-0 rounded-2xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-extrabold text-emerald-800"
            >
                {{ evaluation.compatibility_score }}% match
            </span>
        </div>

        <div class="space-y-4">
            <!-- Profile & Vehicle Summary -->
            <section class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-700">
                        <span class="inline-flex items-center gap-1 font-bold text-amber-700">
                            <Star class="h-4 w-4 fill-amber-400 text-amber-500" />
                            {{ Number(targetRoutine.user?.rating_avg || 0).toFixed(1) }}
                        </span>
                        <span>{{ targetRoutine.user?.trips_count || 0 }} viagens</span>
                        <span
                            v-if="targetRoutine.user?.is_verified"
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200/80"
                        >
                            <ShieldCheck class="h-3.5 w-3.5" />
                            Perfil verificado
                        </span>
                    </div>

                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-800">
                        <Clock class="h-3.5 w-3.5 text-teal-700" />
                        Saída {{ targetRoutine.departure_time }}
                        <span class="font-normal text-slate-500">
                            (±{{ targetRoutine.time_tolerance_minutes }} min)
                        </span>
                    </span>
                </div>

                <div
                    v-if="targetRoutine.vehicle"
                    class="mt-3 flex flex-wrap items-center gap-2 rounded-2xl border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-800"
                >
                    <Car class="h-4 w-4 text-teal-700" />
                    <span class="font-bold">{{ targetRoutine.vehicle.model }}</span>
                    <span class="text-slate-600">· {{ targetRoutine.vehicle.color }}</span>
                    <span
                        v-if="targetRoutine.vehicle.plate"
                        class="ml-auto font-mono font-bold text-slate-900"
                    >
                        {{ targetRoutine.vehicle.plate }}
                    </span>
                    <span v-else class="ml-auto text-[11px] font-medium text-slate-500">
                        Placa exibida após aceite
                    </span>
                </div>
            </section>

            <!-- Driver Detour Radius & Route Flexibility -->
            <section
                class="rounded-3xl border p-4 shadow-sm"
                :class="
                    driverDetourRadiusKm > 0
                        ? 'border-teal-200/90 bg-teal-50/60'
                        : 'border-slate-200/90 bg-white'
                "
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="flex items-start gap-2.5">
                        <span
                            class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                            :class="
                                driverDetourRadiusKm > 0
                                    ? 'bg-teal-700 text-white'
                                    : 'bg-slate-100 text-slate-700'
                            "
                        >
                            <Route class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">
                                {{
                                    driverDetourRadiusKm > 0
                                        ? `Raio de desvio do motorista: até ${formatKm(driverDetourRadiusKm)} km`
                                        : 'Trajeto fixo (0 km de desvio)'
                                }}
                            </h2>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-700">
                                {{
                                    driverDetourRadiusKm > 0
                                        ? `O motorista aceita desviar até ${formatKm(driverDetourRadiusKm)} km da rota original para buscar ou deixar passageiros no ponto combinado.`
                                        : 'O motorista segue o trajeto principal sem desvios extras. Combine um ponto de encontro ao longo da rota.'
                                }}
                            </p>
                        </div>
                    </div>

                    <span
                        v-if="driverDetourRadiusKm > 0"
                        class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold"
                        :class="
                            withinDriverDetour
                                ? 'bg-emerald-100 text-emerald-900'
                                : 'bg-amber-100 text-amber-900'
                        "
                    >
                        <CheckCircle2 v-if="withinDriverDetour" class="h-3.5 w-3.5" />
                        <AlertCircle v-else class="h-3.5 w-3.5" />
                        {{
                            withinDriverDetour
                                ? 'Dentro do desvio aceito'
                                : 'Acima do desvio informado'
                        }}
                    </span>
                </div>

                <div class="mt-3 grid grid-cols-3 gap-2 text-center text-[11px]">
                    <div class="rounded-xl border border-slate-200/70 bg-white/90 p-2.5">
                        <span class="block text-slate-600">Dist. origens</span>
                        <span class="mt-0.5 block font-bold text-slate-900">
                            {{ formatKm(evaluation.origin_distance_km) }} km
                        </span>
                    </div>
                    <div class="rounded-xl border border-slate-200/70 bg-white/90 p-2.5">
                        <span class="block text-slate-600">Dist. destinos</span>
                        <span class="mt-0.5 block font-bold text-slate-900">
                            {{ formatKm(evaluation.destination_distance_km) }} km
                        </span>
                    </div>
                    <div class="rounded-xl border border-slate-200/70 bg-white/90 p-2.5">
                        <span class="block text-slate-600">Vagas livres</span>
                        <span class="mt-0.5 inline-flex items-center gap-1 font-bold text-teal-800">
                            <Users class="h-3 w-3" />
                            {{ evaluation.available_seats }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Interactive Map for Approximate Region & Meeting Point -->
            <section class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm">
                <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-600">
                        Ponto de encontro aproximado
                    </h2>
                    <span
                        v-if="targetRoutine.origin_is_masked"
                        class="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-teal-800"
                    >
                        <Shield class="h-3.5 w-3.5" />
                        Região protegida (LGPD)
                    </span>
                </div>

                <LocationMapPicker
                    :lat="form.meeting_lat"
                    :lng="form.meeting_lng"
                    :interactive="!existingRequest"
                    marker-label="Ponto de encontro sugerido"
                    :privacy-circle-center="
                        targetRoutine.origin_is_masked
                            ? {
                                  lat: targetRoutine.origin_lat,
                                  lng: targetRoutine.origin_lng,
                                  radiusMeters: 400,
                              }
                            : null
                    "
                    :secondary-point="{
                        lat: targetRoutine.destination_lat,
                        lng: targetRoutine.destination_lng,
                        label: targetRoutine.destination_label,
                    }"
                    height-class="h-60"
                    @pick="onPickMeetingPoint"
                />

                <p class="mt-2.5 text-xs leading-relaxed text-slate-600">
                    Origem aproximada:
                    <strong class="text-slate-900">{{ targetRoutine.origin_label }}</strong>
                    →
                    <strong class="text-slate-900">{{ targetRoutine.destination_label }}</strong>
                </p>
            </section>

            <!-- Transparent Server-Side Cost Split -->
            <section class="rounded-3xl border border-emerald-200/90 bg-emerald-50/70 p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <Wallet class="h-5 w-5 text-emerald-700" />
                        <h2 class="text-sm font-bold text-emerald-950">
                            Rateio Solidário Transparente
                        </h2>
                    </div>
                    <span class="text-lg font-extrabold text-emerald-900">
                        {{ formatBrl(evaluation.cost_split.per_person_per_trip_brl) }}
                        <span class="text-xs font-medium text-emerald-800">/ viagem</span>
                    </span>
                </div>
                <p class="mt-1.5 text-xs leading-relaxed text-emerald-950/85">
                    {{ evaluation.cost_split.formula_summary }}
                </p>
                <div class="mt-3 grid grid-cols-3 gap-2 text-center text-[11px]">
                    <div class="rounded-xl border border-emerald-200/70 bg-white/90 p-2.5">
                        <span class="block text-slate-600">Distância est.</span>
                        <span class="mt-0.5 block font-bold text-slate-900">
                            {{ formatKm(evaluation.cost_split.estimated_road_km) }} km
                        </span>
                    </div>
                    <div class="rounded-xl border border-emerald-200/70 bg-white/90 p-2.5">
                        <span class="block text-slate-600">Custo total</span>
                        <span class="mt-0.5 block font-bold text-slate-900">
                            {{ formatBrl(evaluation.cost_split.total_trip_cost_brl) }}
                        </span>
                    </div>
                    <div class="rounded-xl border border-emerald-200/70 bg-white/90 p-2.5">
                        <span class="block text-slate-600">Semanal est.</span>
                        <span class="mt-0.5 block font-bold text-emerald-900">
                            {{ formatBrl(evaluation.cost_split.weekly_estimate_brl) }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Incompatibility Reasons Notice -->
            <div
                v-if="!evaluation.compatible && evaluation.reasons?.length"
                role="alert"
                class="flex items-start gap-2.5 rounded-3xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950 shadow-sm"
            >
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
                <div>
                    <p class="font-bold">Esta combinação apresenta restrições no momento:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4 text-amber-900">
                        <li v-for="(reason, idx) in evaluation.reasons" :key="idx">
                            {{ reason }}
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Existing Request Banner OR Request Form -->
            <div
                v-if="existingRequest"
                class="rounded-3xl border border-teal-200 bg-teal-50 p-5 text-center shadow-sm"
            >
                <CheckCircle2 class="mx-auto h-6 w-6 text-teal-700" />
                <p class="mt-2 text-sm font-bold text-teal-950">
                    Solicitação {{ existingRequest.status_label.toLowerCase() }}
                </p>
                <p class="mt-1 text-xs text-teal-900">
                    Ponto combinado: {{ existingRequest.meeting_point_label }} ·
                    {{ formatBrl(existingRequest.estimated_cost_split) }}/viagem
                </p>
                <Link
                    :href="route('rides.index')"
                    class="mt-3.5 inline-flex items-center justify-center rounded-xl bg-teal-700 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                >
                    Ir para Caronas Agendadas
                </Link>
            </div>

            <form
                v-else
                @submit.prevent="submitRequest"
                class="space-y-4 rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm sm:p-5"
            >
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-slate-600">
                        Selecione os dias em comum
                    </label>
                    <div class="mt-2.5">
                        <DayChips
                            v-model="form.selected_days"
                            :options="dayOptions"
                            :allowed-days="evaluation.common_days"
                            selectable
                        />
                    </div>
                    <p
                        v-if="form.errors.selected_days"
                        role="alert"
                        class="mt-1.5 flex items-center gap-1 text-xs font-medium text-rose-700"
                    >
                        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                        {{ form.errors.selected_days }}
                    </p>
                </div>

                <div>
                    <label
                        for="meeting_point_label"
                        class="block text-xs font-semibold text-slate-800"
                    >
                        Descrição do ponto de encontro
                    </label>
                    <input
                        id="meeting_point_label"
                        v-model="form.meeting_point_label"
                        type="text"
                        :aria-invalid="Boolean(form.errors.meeting_point_label)"
                        class="mt-1.5 w-full rounded-2xl text-sm text-slate-900 transition focus:border-teal-600 focus:ring-teal-600"
                        :class="
                            form.errors.meeting_point_label
                                ? 'border-rose-400 bg-rose-50/40'
                                : 'border-slate-300 bg-white'
                        "
                        required
                    />
                    <p
                        v-if="form.errors.meeting_point_label"
                        role="alert"
                        class="mt-1.5 flex items-center gap-1 text-xs font-medium text-rose-700"
                    >
                        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                        {{ form.errors.meeting_point_label }}
                    </p>
                </div>

                <div
                    v-if="form.errors.compatibility || form.errors.ride_request"
                    role="alert"
                    class="flex items-start gap-2 rounded-2xl border border-rose-200 bg-rose-50 p-3 text-xs font-medium text-rose-800"
                >
                    <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                    <span>{{ form.errors.compatibility || form.errors.ride_request }}</span>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || !evaluation.compatible"
                    class="w-full rounded-2xl bg-teal-700 py-3.5 text-sm font-bold text-white shadow-md transition hover:bg-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ form.processing ? 'Enviando solicitação...' : 'Solicitar carona solidária' }}
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
