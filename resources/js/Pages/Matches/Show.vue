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
    Clock,
    Route,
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
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    :href="route('matches.index', { routine_id: sourceRoutine.id })"
                    aria-label="Voltar para Rotas Compatíveis"
                    class="wego-glass-pill inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-2xl text-ink transition hover:border-primary/40 hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                >
                    <ArrowLeft class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                </Link>
                <WeGoAvatar
                    :name="targetRoutine.user?.name || 'WeGo'"
                    size="md"
                    :tone="targetRoutine.role_in_routine === 'driver' ? 'primary' : 'sky'"
                />
                <div class="min-w-0">
                    <h1 class="wego-title truncate">
                        {{ targetRoutine.user?.name }}
                    </h1>
                    <p class="truncate text-xs text-ink-soft">
                        {{ targetRoutine.user?.organization_name || 'Comunidade WeGo' }} ·
                        {{ targetRoutine.role_label }}
                    </p>
                </div>
            </div>

            <span
                class="inline-flex min-h-[32px] shrink-0 items-center rounded-full border border-accent-deep/25 bg-pastel-sage px-3.5 py-1 text-xs font-extrabold text-accent-deep"
            >
                {{ evaluation.compatibility_score }}% match
            </span>
        </div>

        <div class="space-y-5">
            <!-- Profile & Vehicle Summary -->
            <section class="wego-card-calm p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 text-xs text-ink">
                        <span
                            class="inline-flex min-h-[28px] items-center gap-1 rounded-full bg-pastel-butter px-2.5 py-1 font-bold text-amber-900"
                        >
                            <Star
                                class="h-3.5 w-3.5 fill-wego-star text-wego-star"
                                aria-hidden="true"
                            />
                            {{ Number(targetRoutine.user?.rating_avg || 0).toFixed(1) }}
                        </span>
                        <span class="font-medium text-ink-soft">
                            {{ targetRoutine.user?.trips_count || 0 }} viagens
                        </span>
                        <WeGoBadgeStatus
                            v-if="targetRoutine.user?.is_verified"
                            size="sm"
                            tone="confirmado"
                            label="Perfil verificado"
                        />
                    </div>

                    <span
                        class="inline-flex min-h-[28px] items-center gap-1.5 rounded-full bg-pastel-lavender px-3 py-1 text-xs font-bold text-primary-deep"
                    >
                        <Clock class="h-3.5 w-3.5 text-primary" :stroke-width="2" aria-hidden="true" />
                        Saída {{ targetRoutine.departure_time }}
                        <span class="font-medium text-ink-soft">
                            (±{{ targetRoutine.time_tolerance_minutes }}m)
                        </span>
                    </span>
                </div>

                <div
                    v-if="targetRoutine.vehicle"
                    class="mt-3.5 flex flex-wrap items-center gap-2.5 rounded-wego-input border border-line/80 bg-surface px-3.5 py-3 text-xs text-ink"
                >
                    <Car class="h-4 w-4 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
                    <span class="font-bold">{{ targetRoutine.vehicle.model }}</span>
                    <span class="text-ink-soft">· {{ targetRoutine.vehicle.color }}</span>
                    <span
                        v-if="targetRoutine.vehicle.plate"
                        class="ml-auto rounded-lg bg-white px-2.5 py-1 font-mono text-xs font-bold text-ink shadow-sm"
                    >
                        {{ targetRoutine.vehicle.plate }}
                    </span>
                    <span v-else class="ml-auto text-xs font-medium text-ink-soft">
                        Placa exibida após aceite
                    </span>
                </div>
            </section>

            <!-- Driver Detour Radius & Route Flexibility (Pastel Butter + Large 48x48 Icon) -->
            <section
                class="rounded-wego-card border p-4 shadow-wego-card sm:p-5"
                :class="
                    driverDetourRadiusKm > 0
                        ? 'border-warn/25 bg-pastel-butter/75'
                        : 'border-line bg-white/95'
                "
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
                            :class="
                                driverDetourRadiusKm > 0
                                    ? 'border-warn/20 bg-white/90 text-warn'
                                    : 'border-line bg-surface text-ink-soft'
                            "
                            aria-hidden="true"
                        >
                            <Route class="h-6 w-6" :stroke-width="2" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="font-display text-base font-extrabold text-ink">
                                {{
                                    driverDetourRadiusKm > 0
                                        ? `Raio de desvio do motorista: até ${formatKm(driverDetourRadiusKm)} km`
                                        : 'Trajeto fixo (0 km de desvio)'
                                }}
                            </h2>
                            <p class="wego-prose mt-1 text-xs leading-relaxed text-ink">
                                {{
                                    driverDetourRadiusKm > 0
                                        ? `O motorista aceita desviar até ${formatKm(driverDetourRadiusKm)} km da rota original para buscar ou deixar passageiros no ponto combinado.`
                                        : 'O motorista segue o trajeto principal sem desvios extras. Combine um ponto de encontro ao longo da rota.'
                                }}
                            </p>
                        </div>
                    </div>

                    <WeGoBadgeStatus
                        v-if="driverDetourRadiusKm > 0"
                        size="sm"
                        :tone="withinDriverDetour ? 'confirmado' : 'pendente'"
                        :label="
                            withinDriverDetour
                                ? 'Dentro do desvio aceito'
                                : 'Acima do desvio informado'
                        "
                        class="self-start"
                    />
                </div>

                <div class="mt-4 grid grid-cols-3 gap-2.5 text-center">
                    <div class="rounded-wego-input border border-line/80 bg-white/90 p-3">
                        <span class="block text-[11px] font-semibold text-ink-soft">
                            Dist. origens
                        </span>
                        <span class="mt-0.5 block font-display text-sm font-extrabold text-ink">
                            {{ formatKm(evaluation.origin_distance_km) }} km
                        </span>
                    </div>
                    <div class="rounded-wego-input border border-line/80 bg-white/90 p-3">
                        <span class="block text-[11px] font-semibold text-ink-soft">
                            Dist. destinos
                        </span>
                        <span class="mt-0.5 block font-display text-sm font-extrabold text-ink">
                            {{ formatKm(evaluation.destination_distance_km) }} km
                        </span>
                    </div>
                    <div class="rounded-wego-input border border-line/80 bg-white/90 p-3">
                        <span class="block text-[11px] font-semibold text-ink-soft">
                            Vagas livres
                        </span>
                        <span
                            class="mt-0.5 inline-flex items-center justify-center gap-1 font-display text-sm font-extrabold text-primary-deep"
                        >
                            <Users class="h-3.5 w-3.5" aria-hidden="true" />
                            {{ evaluation.available_seats }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Interactive Map for Approximate Region & Meeting Point -->
            <section class="wego-card-calm p-4 sm:p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wide text-primary-deep">
                        Ponto de encontro aproximado
                    </h2>
                    <WeGoBadgeStatus
                        v-if="targetRoutine.origin_is_masked"
                        size="sm"
                        tone="info"
                        label="Região protegida (LGPD)"
                    />
                </div>

                <LocationMapPicker
                    :lat="form.meeting_lat"
                    :lng="form.meeting_lng"
                    :interactive="!existingRequest"
                    marker-label="Ponto de encontro sugerido"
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
                    height-class="h-64 sm:h-72"
                    @pick="onPickMeetingPoint"
                />

                <p class="mt-3 text-xs leading-relaxed text-ink-soft">
                    Origem aproximada:
                    <strong class="font-semibold text-ink">{{ targetRoutine.origin_label }}</strong>
                    →
                    <strong class="font-semibold text-ink">{{ targetRoutine.destination_label }}</strong>
                </p>
            </section>

            <!-- Transparent Server-Side Cost Split (Pastel Sage + Large 48x48 Icon) -->
            <section
                class="rounded-wego-card border border-accent-deep/20 bg-pastel-sage/80 p-4 shadow-wego-card sm:p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-accent-deep/15 bg-white/90 text-accent-deep shadow-sm"
                            aria-hidden="true"
                        >
                            <Wallet class="h-6 w-6" :stroke-width="2" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="font-display text-base font-extrabold text-ink">
                                Rateio Solidário Transparente
                            </h2>
                            <p class="text-xs text-ink-soft">
                                Divisão justa de despesas, sem tarifa ou comissão.
                            </p>
                        </div>
                    </div>

                    <div class="text-right">
                        <span class="font-display text-xl font-extrabold text-accent-deep">
                            {{ formatBrl(evaluation.cost_split.per_person_per_trip_brl) }}
                        </span>
                        <span class="block text-xs font-semibold text-ink-soft">/ viagem</span>
                    </div>
                </div>

                <p class="wego-prose mt-3 text-xs leading-relaxed text-ink">
                    {{ evaluation.cost_split.formula_summary }}
                </p>

                <div class="mt-3.5 grid grid-cols-3 gap-2.5 text-center">
                    <div class="rounded-wego-input border border-accent-deep/15 bg-white/90 p-3">
                        <span class="block text-[11px] font-semibold text-ink-soft">
                            Distância est.
                        </span>
                        <span class="mt-0.5 block font-display text-sm font-extrabold text-ink">
                            {{ formatKm(evaluation.cost_split.estimated_road_km) }} km
                        </span>
                    </div>
                    <div class="rounded-wego-input border border-accent-deep/15 bg-white/90 p-3">
                        <span class="block text-[11px] font-semibold text-ink-soft">
                            Custo total
                        </span>
                        <span class="mt-0.5 block font-display text-sm font-extrabold text-ink">
                            {{ formatBrl(evaluation.cost_split.total_trip_cost_brl) }}
                        </span>
                    </div>
                    <div class="rounded-wego-input border border-accent-deep/15 bg-white/90 p-3">
                        <span class="block text-[11px] font-semibold text-ink-soft">
                            Semanal est.
                        </span>
                        <span
                            class="mt-0.5 block font-display text-sm font-extrabold text-accent-deep"
                        >
                            {{ formatBrl(evaluation.cost_split.weekly_estimate_brl) }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Incompatibility Reasons Notice -->
            <WeGoInfoBanner
                v-if="!evaluation.compatible && evaluation.reasons?.length"
                tone="warn"
                title="Esta combinação apresenta restrições no momento"
            >
                <ul class="mt-1.5 list-disc space-y-1 pl-4 text-xs font-medium text-ink">
                    <li v-for="(reason, idx) in evaluation.reasons" :key="idx">
                        {{ reason }}
                    </li>
                </ul>
            </WeGoInfoBanner>

            <!-- Existing Request Banner OR Request Form -->
            <WeGoInfoBanner
                v-if="existingRequest"
                tone="primary"
                :title="`Solicitação ${existingRequest.status_label.toLowerCase()}`"
                :description="`Ponto combinado: ${existingRequest.meeting_point_label} · ${formatBrl(existingRequest.estimated_cost_split)}/viagem`"
            >
                <template #icon>
                    <CheckCircle2 class="h-6 w-6" :stroke-width="2" />
                </template>
                <div class="mt-3">
                    <Link :href="route('rides.index')" class="inline-block w-full sm:w-auto">
                        <WeGoButton size="md" class="w-full sm:w-auto">
                            Ir para Minhas Caronas
                        </WeGoButton>
                    </Link>
                </div>
            </WeGoInfoBanner>

            <form
                v-else
                @submit.prevent="submitRequest"
                class="wego-card-calm space-y-5 p-4 sm:p-6"
            >
                <div>
                    <label class="font-display text-sm font-extrabold uppercase tracking-wide text-primary-deep">
                        Selecione os dias em comum
                    </label>
                    <div class="mt-3">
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
                        class="mt-2 flex items-center gap-1.5 text-xs font-semibold text-danger"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                        {{ form.errors.selected_days }}
                    </p>
                </div>

                <div>
                    <label for="meeting_point_label" class="wego-label block">
                        Descrição do ponto de encontro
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
                    {{ form.processing ? 'Enviando solicitação...' : 'Solicitar carona solidária' }}
                </WeGoButton>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
