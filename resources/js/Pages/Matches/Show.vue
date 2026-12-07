<script setup>
import DayChips from '@/Components/DayChips.vue';
import LocationMapPicker from '@/Components/Map/LocationMapPicker.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { generateIdempotencyKey } from '@/utils/idempotency';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Car,
    CheckCircle2,
    Clock,
    Shield,
    ShieldCheck,
    Star,
    Wallet,
} from 'lucide-vue-next';
import { ref, watch } from 'vue';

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
</script>

<template>
    <Head :title="`Compatibilidade · ${targetRoutine.user?.name}`" />

    <AuthenticatedLayout>
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <Link
                    :href="route('matches.index', { routine_id: sourceRoutine.id })"
                    class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Link>
                <div>
                    <h1 class="text-base font-bold text-slate-900">{{ targetRoutine.user?.name }}</h1>
                    <p class="text-xs text-slate-500">
                        {{ targetRoutine.user?.organization_name || 'Comunidade WeGo' }}
                    </p>
                </div>
            </div>

            <span class="rounded-2xl bg-emerald-50 px-3 py-1.5 text-xs font-extrabold text-emerald-700">
                {{ evaluation.compatibility_score }}% match
            </span>
        </div>

        <div class="space-y-4">
            <!-- Profile & Vehicle Summary -->
            <div class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-3 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-1 font-bold text-amber-600">
                            <Star class="h-4 w-4 fill-amber-400 text-amber-400" />
                            {{ Number(targetRoutine.user?.rating_avg || 0).toFixed(1) }}
                        </span>
                        <span>{{ targetRoutine.user?.trips_count || 0 }} viagens</span>
                        <span
                            v-if="targetRoutine.user?.is_verified"
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700"
                        >
                            <ShieldCheck class="h-3.5 w-3.5" />
                            Verificado
                        </span>
                    </div>

                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700">
                        <Clock class="h-3.5 w-3.5 text-teal-700" />
                        Saída {{ targetRoutine.departure_time }}
                    </span>
                </div>

                <div
                    v-if="targetRoutine.vehicle"
                    class="mt-3 flex items-center gap-2 rounded-2xl bg-slate-50 px-3 py-2 text-xs text-slate-700"
                >
                    <Car class="h-4 w-4 text-teal-700" />
                    <span class="font-semibold">{{ targetRoutine.vehicle.model }}</span>
                    <span>· {{ targetRoutine.vehicle.color }}</span>
                    <span v-if="targetRoutine.vehicle.plate" class="ml-auto font-mono font-bold text-slate-900">
                        {{ targetRoutine.vehicle.plate }}
                    </span>
                    <span v-else class="ml-auto text-[11px] text-slate-400">Placa após aceite</span>
                </div>
            </div>

            <!-- Interactive Map for Approximate Region & Meeting Point -->
            <div class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm">
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500">
                        Ponto de encontro aproximado
                    </h2>
                    <span
                        v-if="targetRoutine.origin_is_masked"
                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-teal-700"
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

                <p class="mt-2 text-xs text-slate-500">
                    Origem aproximada: <strong class="text-slate-800">{{ targetRoutine.origin_label }}</strong>
                    → <strong class="text-slate-800">{{ targetRoutine.destination_label }}</strong>
                </p>
            </div>

            <!-- Transparent Server-Side Cost Split -->
            <div class="rounded-3xl border border-emerald-200/80 bg-emerald-50/60 p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Wallet class="h-5 w-5 text-emerald-700" />
                        <h2 class="text-sm font-bold text-emerald-950">Rateio Solidário Transparente</h2>
                    </div>
                    <span class="text-lg font-extrabold text-emerald-800">
                        {{ formatBrl(evaluation.cost_split.per_person_per_trip_brl) }}
                        <span class="text-xs font-medium text-emerald-700">/ viagem</span>
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-emerald-900/80">
                    {{ evaluation.cost_split.formula_summary }}
                </p>
                <div class="mt-3 grid grid-cols-3 gap-2 text-center text-[11px]">
                    <div class="rounded-xl bg-white/80 p-2">
                        <span class="block text-slate-500">Distância est.</span>
                        <span class="font-bold text-slate-900">
                            {{ evaluation.cost_split.estimated_road_km }} km
                        </span>
                    </div>
                    <div class="rounded-xl bg-white/80 p-2">
                        <span class="block text-slate-500">Custo total</span>
                        <span class="font-bold text-slate-900">
                            {{ formatBrl(evaluation.cost_split.total_trip_cost_brl) }}
                        </span>
                    </div>
                    <div class="rounded-xl bg-white/80 p-2">
                        <span class="block text-slate-500">Semanal est.</span>
                        <span class="font-bold text-emerald-800">
                            {{ formatBrl(evaluation.cost_split.weekly_estimate_brl) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Existing Request Banner OR Request Form -->
            <div
                v-if="existingRequest"
                class="rounded-3xl border border-teal-200 bg-teal-50 p-4 text-center shadow-sm"
            >
                <CheckCircle2 class="mx-auto h-6 w-6 text-teal-700" />
                <p class="mt-2 text-sm font-bold text-teal-950">
                    Solicitação {{ existingRequest.status_label.toLowerCase() }}
                </p>
                <p class="mt-1 text-xs text-teal-800">
                    Ponto combinado: {{ existingRequest.meeting_point_label }} ·
                    {{ formatBrl(existingRequest.estimated_cost_split) }}/viagem
                </p>
                <Link
                    :href="route('rides.index')"
                    class="mt-3 inline-flex items-center justify-center rounded-xl bg-teal-700 px-4 py-2 text-xs font-bold text-white"
                >
                    Ir para Caronas Agendadas
                </Link>
            </div>

            <form
                v-else
                @submit.prevent="submitRequest"
                class="space-y-4 rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm"
            >
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-slate-500">
                        Selecione os dias em comum
                    </label>
                    <div class="mt-2">
                        <DayChips
                            v-model="form.selected_days"
                            :options="dayOptions"
                            :allowed-days="evaluation.common_days"
                            selectable
                        />
                    </div>
                    <p v-if="form.errors.selected_days" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.selected_days }}
                    </p>
                </div>

                <div>
                    <label for="meeting_point_label" class="block text-xs font-semibold text-slate-700">
                        Descrição do ponto de encontro
                    </label>
                    <input
                        id="meeting_point_label"
                        v-model="form.meeting_point_label"
                        type="text"
                        class="mt-1 w-full rounded-2xl border-slate-200 text-sm focus:border-teal-600 focus:ring-teal-600"
                        required
                    />
                    <p v-if="form.errors.meeting_point_label" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.meeting_point_label }}
                    </p>
                </div>

                <div
                    v-if="form.errors.compatibility || form.errors.ride_request"
                    class="rounded-2xl bg-rose-50 p-3 text-xs font-medium text-rose-700"
                >
                    {{ form.errors.compatibility || form.errors.ride_request }}
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || !evaluation.compatible"
                    class="w-full rounded-2xl bg-teal-700 py-3.5 text-sm font-bold text-white shadow-md transition hover:bg-teal-800 disabled:opacity-50"
                >
                    {{ form.processing ? 'Enviando solicitação...' : 'Solicitar carona solidária' }}
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
