<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import LocationMapPicker from '@/Components/Map/LocationMapPicker.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { generateIdempotencyKey } from '@/utils/idempotency';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Car,
    CheckCircle2,
    Route,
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

const isViewerDriver = computed(() => props.sourceRoutine.role_in_routine === 'driver');
const costSplit = computed(() => props.evaluation.cost_split ?? {});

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

function formatRatePerKm(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num)) return '0,000000';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: 6,
        maximumFractionDigits: 6,
    });
}

function formatPercent(value) {
    const num = Number(value ?? 12);
    if (Number.isNaN(num)) return '12';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 2,
    });
}
</script>

<template>
    <Head title="Detalhes da carona" />

    <AuthenticatedLayout>
        <header class="mb-5 flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    :href="route('matches.index', { routine_id: sourceRoutine.id })"
                    aria-label="Voltar para Caronas compatíveis"
                    class="wego-glass-pill inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:border-primary/40 hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                >
                    <ArrowLeft class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                </Link>
                <h1 class="wego-display truncate">Detalhes da carona</h1>
            </div>

            <span
                class="inline-flex min-h-[30px] shrink-0 items-center rounded-full border border-accent-deep/25 bg-pastel-sage px-3 py-1 text-xs font-extrabold text-accent-deep"
            >
                {{ evaluation.compatibility_score }}%
            </span>
        </header>

        <div class="space-y-4">
            <!-- Compact Driver / User Profile Card -->
            <section class="wego-card-calm space-y-3 p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <WeGoAvatar
                            :name="targetRoutine.user?.name || 'WeGo'"
                            size="md"
                            :tone="targetRoutine.role_in_routine === 'driver' ? 'primary' : 'sky'"
                        />
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h2 class="truncate font-display text-base font-extrabold text-ink">
                                    {{ targetRoutine.user?.name }}
                                </h2>
                                <ShieldCheck
                                    v-if="targetRoutine.user?.is_verified"
                                    class="h-4 w-4 shrink-0 text-accent-deep"
                                    :stroke-width="2.2"
                                    title="Verificado"
                                />
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-ink-soft">
                                <span class="inline-flex items-center gap-1 font-bold text-ink">
                                    <Star
                                        class="h-3.5 w-3.5 fill-wego-star text-wego-star"
                                        aria-hidden="true"
                                    />
                                    {{ Number(targetRoutine.user?.rating_avg || 0).toFixed(1) }}
                                </span>
                                <span>·</span>
                                <span>{{ targetRoutine.user?.trips_count || 0 }} viagens</span>
                            </div>
                        </div>
                    </div>

                    <span class="shrink-0 font-display text-xl font-extrabold text-ink">
                        {{ targetRoutine.departure_time }}
                    </span>
                </div>

                <div
                    v-if="targetRoutine.vehicle"
                    class="flex flex-wrap items-center gap-2 rounded-wego-input border border-line/80 bg-surface px-3.5 py-2.5 text-xs text-ink"
                >
                    <Car class="h-4 w-4 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
                    <span class="font-bold">{{ targetRoutine.vehicle.model }}</span>
                    <span class="text-ink-soft">· {{ targetRoutine.vehicle.color }}</span>
                    <span
                        v-if="targetRoutine.vehicle.plate"
                        class="ml-auto rounded-lg bg-white px-2 py-0.5 font-mono font-bold text-ink"
                    >
                        {{ targetRoutine.vehicle.plate }}
                    </span>
                </div>
            </section>

            <!-- Route + Clean Map -->
            <section class="wego-card-calm space-y-3.5 p-4 sm:p-5">
                <div class="flex items-stretch gap-3">
                    <div class="flex flex-col items-center py-1" aria-hidden="true">
                        <span class="h-2.5 w-2.5 rounded-full bg-primary" />
                        <span class="my-1 w-0.5 flex-1 rounded-full bg-line" />
                        <span class="h-2.5 w-2.5 rounded-[2px] bg-sky-ink" />
                    </div>
                    <div class="min-w-0 flex-1 space-y-2 text-sm">
                        <p class="truncate font-semibold text-ink">
                            {{ targetRoutine.origin_label }}
                        </p>
                        <p class="truncate font-semibold text-ink">
                            {{ targetRoutine.destination_label }}
                        </p>
                    </div>
                    <WeGoBadgeStatus
                        v-if="targetRoutine.origin_is_masked"
                        size="sm"
                        tone="info"
                        label="LGPD"
                        class="self-start"
                    />
                </div>

                <LocationMapPicker
                    :lat="form.meeting_lat"
                    :lng="form.meeting_lng"
                    :interactive="!existingRequest"
                    marker-label="Ponto de encontro"
                    marker-color="#5B2D8E"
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
                        color: '#1E5B94',
                    }"
                    height-class="h-56 sm:h-64"
                    @pick="onPickMeetingPoint"
                />
            </section>

            <!-- 3 Direct Metrics Strip: Desvio | Vagas | Rateio -->
            <section class="grid grid-cols-3 gap-2.5">
                <div
                    class="flex min-w-0 flex-col items-center justify-center rounded-wego-card border border-warn/25 bg-pastel-butter/75 p-3.5 text-center shadow-wego-card"
                >
                    <Route class="h-5 w-5 text-warn" :stroke-width="2" aria-hidden="true" />
                    <span class="mt-1.5 font-display text-sm font-extrabold text-ink sm:text-base">
                        {{ formatKm(evaluation.pickup_detour_km ?? evaluation.origin_distance_km) }} km
                    </span>
                    <span class="text-[11px] font-semibold text-amber-900">
                        {{ driverDetourRadiusKm > 0 ? `Desvio (máx ${formatKm(driverDetourRadiusKm)} km)` : 'Trajeto fixo' }}
                    </span>
                </div>

                <div
                    class="flex min-w-0 flex-col items-center justify-center rounded-wego-card border border-primary/20 bg-pastel-lavender/80 p-3.5 text-center shadow-wego-card"
                >
                    <Users class="h-5 w-5 text-primary" :stroke-width="2" aria-hidden="true" />
                    <span class="mt-1.5 font-display text-base font-extrabold text-ink">
                        {{ evaluation.available_seats }}
                    </span>
                    <span class="text-xs font-semibold text-primary-deep">
                        {{ evaluation.available_seats === 1 ? 'Vaga' : 'Vagas' }}
                    </span>
                </div>

                <div
                    class="flex min-w-0 flex-col items-center justify-center rounded-wego-card border border-accent-deep/20 bg-pastel-sage/80 p-3.5 text-center shadow-wego-card"
                >
                    <Wallet class="h-5 w-5 text-accent-deep" :stroke-width="2" aria-hidden="true" />
                    <span class="mt-1.5 font-display text-base font-extrabold text-accent-deep">
                        {{
                            formatBrl(
                                isViewerDriver
                                    ? (costSplit.driver_receives_brl ??
                                          costSplit.base_contribution_brl ??
                                          costSplit.per_person_per_trip_brl)
                                    : (costSplit.total_passenger_brl ??
                                          costSplit.per_person_per_trip_brl),
                            )
                        }}
                    </span>
                    <span class="text-xs font-semibold text-ink-soft">
                        {{ isViewerDriver ? 'Você recebe' : 'Total' }}
                    </span>
                </div>
            </section>

            <!-- Transparent Pricing Breakdown (Passenger & Driver Views) -->
            <section
                v-if="costSplit.base_contribution_brl !== undefined"
                class="wego-card-calm space-y-2.5 rounded-xl p-4 sm:p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display text-sm font-extrabold text-ink">
                        {{ isViewerDriver ? 'Resumo financeiro (motorista)' : 'Detalhamento do valor' }}
                    </h2>
                    <span
                        v-if="!isViewerDriver && costSplit.minimum_applied"
                        class="rounded-lg bg-pastel-butter px-2 py-0.5 text-[11px] font-bold text-warn"
                    >
                        Mínimo aplicado
                    </span>
                </div>

                <!-- Passenger Breakdown -->
                <div v-if="!isViewerDriver" class="space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-soft">Distância individual</span>
                        <span class="font-bold text-ink">
                            {{ formatKm(costSplit.shared_distance_km ?? costSplit.estimated_road_km) }} km
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-soft">Tarifa por km</span>
                        <span class="font-semibold text-ink">
                            R$ {{ formatRatePerKm(costSplit.base_rate_per_km_formatted ?? costSplit.base_rate_per_km_brl) }}/km
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-soft">Contribuição-base (motorista)</span>
                        <span class="font-bold text-ink">
                            {{ formatBrl(costSplit.base_contribution_brl) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-soft">
                            Taxa de serviço do app ({{ formatPercent(costSplit.service_fee_percent) }}%)
                        </span>
                        <span class="font-bold text-ink">
                            {{ formatBrl(costSplit.service_fee_brl) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-line pt-2.5 text-sm">
                        <span class="font-display font-extrabold text-ink">Total a pagar</span>
                        <span class="font-display text-base font-extrabold text-accent-deep">
                            {{ formatBrl(costSplit.total_passenger_brl ?? costSplit.per_person_per_trip_brl) }}
                        </span>
                    </div>
                </div>

                <!-- Driver Breakdown -->
                <div v-else class="space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-soft">Distância total da viagem</span>
                        <span class="font-bold text-ink">
                            {{ formatKm(costSplit.driver_route_distance_km ?? costSplit.shared_distance_km) }} km
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-soft">Trecho compartilhado</span>
                        <span class="font-bold text-ink">
                            {{ formatKm(costSplit.shared_distance_km ?? costSplit.estimated_road_km) }} km
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-soft">Taxa adicional do app ({{ formatPercent(costSplit.service_fee_percent) }}%)</span>
                        <span class="font-semibold text-ink">
                            {{ formatBrl(costSplit.app_receives_brl ?? costSplit.service_fee_brl) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-line pt-2.5 text-sm">
                        <span class="font-display font-extrabold text-ink">Você recebe (100% integral)</span>
                        <span class="font-display text-base font-extrabold text-accent-deep">
                            {{ formatBrl(costSplit.driver_receives_brl ?? costSplit.base_contribution_brl) }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Incompatibility Reasons (only when incompatible) -->
            <WeGoInfoBanner
                v-if="!evaluation.compatible && evaluation.reasons?.length"
                tone="warn"
                title="Combinação indisponível"
            >
                <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs font-medium text-ink">
                    <li v-for="(reason, idx) in evaluation.reasons" :key="idx">
                        {{ reason }}
                    </li>
                </ul>
            </WeGoInfoBanner>

            <!-- Existing Request OR Request Form -->
            <WeGoInfoBanner
                v-if="existingRequest"
                tone="primary"
                :title="`Solicitação ${existingRequest.status_label.toLowerCase()}`"
                :description="`${existingRequest.meeting_point_label} · ${formatBrl(existingRequest.estimated_cost_split)}`"
            >
                <template #icon>
                    <CheckCircle2 class="h-6 w-6" :stroke-width="2" />
                </template>
                <div class="mt-3">
                    <Link :href="route('rides.index')" class="inline-block w-full sm:w-auto">
                        <WeGoButton size="md" class="w-full sm:w-auto">
                            Ver minhas caronas
                        </WeGoButton>
                    </Link>
                </div>
            </WeGoInfoBanner>

            <form
                v-else
                @submit.prevent="submitRequest"
                class="wego-card-calm space-y-4 p-4 sm:p-5"
            >
                <div>
                    <label class="wego-label block">Dias</label>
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
                        class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                        {{ form.errors.selected_days }}
                    </p>
                </div>

                <div>
                    <label for="meeting_point_label" class="wego-label block">
                        Ponto de encontro
                    </label>
                    <input
                        id="meeting_point_label"
                        v-model="form.meeting_point_label"
                        type="text"
                        :aria-invalid="Boolean(form.errors.meeting_point_label)"
                        class="mt-1.5 min-h-[48px] w-full rounded-wego-input border px-4 text-base text-ink transition focus:bg-wego-bg focus:outline-none focus:ring-2"
                        :class="
                            form.errors.meeting_point_label
                                ? 'border-danger bg-pastel-rose/40 focus:border-danger focus:ring-danger/20'
                                : 'border-line bg-surface focus:border-primary focus:ring-primary/20'
                        "
                        required
                    />
                    <p
                        v-if="form.errors.meeting_point_label"
                        role="alert"
                        class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                        {{ form.errors.meeting_point_label }}
                    </p>
                </div>

                <WeGoInfoBanner
                    v-if="form.errors.compatibility || form.errors.ride_request"
                    tone="danger"
                    :description="form.errors.compatibility || form.errors.ride_request"
                />

                <WeGoButton
                    type="submit"
                    size="lg"
                    block
                    :loading="form.processing"
                    :disabled="!evaluation.compatible"
                >
                    {{ form.processing ? 'Enviando...' : 'Solicitar carona' }}
                </WeGoButton>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
