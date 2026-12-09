<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoConfirmModal from '@/Components/DesignSystem/WeGoConfirmModal.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import Modal from '@/Components/Modal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { generateIdempotencyKey } from '@/utils/idempotency';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Calendar,
    Car,
    Check,
    CheckCheck,
    ChevronRight,
    Phone,
    Star,
    X,
} from 'lucide-vue-next';
import { ref } from 'vue';

defineProps({
    rideRequests: {
        type: Array,
        required: true,
    },
    trips: {
        type: Array,
        required: true,
    },
    dayOptions: {
        type: Array,
        required: true,
    },
});

const activeTab = ref('requests');
const reviewingTrip = ref(null);
const reportingTrip = ref(null);
const pendingConfirm = ref(null);
const confirmingAction = ref(false);

const reviewForm = useForm({
    ride_trip_id: null,
    rating: 5,
    comment: '',
});

const incidentForm = useForm({
    ride_trip_id: null,
    reported_user_id: null,
    category: 'no_show',
    description: '',
});

function respondRequest(requestId, decision, idempotencyKey = null, callbacks = {}) {
    router.post(
        route('ride-requests.respond', requestId),
        { decision },
        {
            headers: {
                'Idempotency-Key':
                    idempotencyKey ?? generateIdempotencyKey(`resp_${requestId}_${decision}`),
            },
            preserveScroll: true,
            ...callbacks,
        },
    );
}

function tripAction(tripId, actionName, idempotencyKey = null, callbacks = {}) {
    const routeName = `ride-trips.${actionName}`;
    router.post(
        route(routeName, tripId),
        {},
        {
            headers: {
                'Idempotency-Key':
                    idempotencyKey ?? generateIdempotencyKey(`trip_${tripId}_${actionName}`),
            },
            preserveScroll: true,
            ...callbacks,
        },
    );
}

function openRequestConfirmModal(req, decision) {
    const counterpartName = req.is_driver
        ? req.passenger_routine.user?.name || 'o(a) passageiro(a)'
        : req.driver_routine.user?.name || 'o(a) motorista';

    if (decision === 'reject') {
        pendingConfirm.value = {
            kind: 'request',
            id: req.id,
            decision: 'reject',
            idempotencyKey: generateIdempotencyKey(`resp_${req.id}_reject`),
            tone: 'danger',
            title: 'Recusar solicitação?',
            description: `Recusar o pedido de carona com ${counterpartName}?`,
            confirmLabel: 'Sim, recusar',
            cancelLabel: 'Voltar',
        };
        return;
    }

    pendingConfirm.value = {
        kind: 'request',
        id: req.id,
        decision: 'cancel',
        idempotencyKey: generateIdempotencyKey(`resp_${req.id}_cancel`),
        tone: 'danger',
        title: 'Cancelar combinação?',
        description: `Cancelar a combinação com ${counterpartName}?`,
        confirmLabel: 'Sim, cancelar',
        cancelLabel: 'Manter',
    };
}

function openTripCancelModal(trip) {
    const counterpartName = trip.counterpart?.name || 'seu parceiro';

    pendingConfirm.value = {
        kind: 'trip',
        id: trip.id,
        actionName: 'cancel',
        idempotencyKey: generateIdempotencyKey(`trip_${trip.id}_cancel`),
        tone: 'danger',
        title: 'Cancelar viagem?',
        description: `Cancelar a viagem de ${trip.scheduled_date} às ${trip.departure_time} com ${counterpartName}?`,
        confirmLabel: 'Sim, cancelar',
        cancelLabel: 'Manter',
    };
}

function closeConfirmModal() {
    if (confirmingAction.value) return;
    pendingConfirm.value = null;
}

function executePendingConfirm() {
    if (!pendingConfirm.value || confirmingAction.value) return;

    const current = pendingConfirm.value;
    confirmingAction.value = true;

    const callbacks = {
        onFinish: () => {
            confirmingAction.value = false;
        },
        onSuccess: () => {
            pendingConfirm.value = null;
        },
    };

    if (current.kind === 'request') {
        respondRequest(current.id, current.decision, current.idempotencyKey, callbacks);
        return;
    }

    tripAction(current.id, current.actionName, current.idempotencyKey, callbacks);
}

function openReviewModal(trip) {
    reviewingTrip.value = trip;
    reviewForm.clearErrors();
    reviewForm.ride_trip_id = trip.id;
    reviewForm.rating = 5;
    reviewForm.comment = '';
}

function closeReviewModal() {
    reviewingTrip.value = null;
    reviewForm.clearErrors();
}

function submitReview() {
    reviewForm.post(route('reviews.store'), {
        preserveScroll: true,
        onSuccess: () => {
            closeReviewModal();
        },
    });
}

function openReportModal(trip) {
    reportingTrip.value = trip;
    incidentForm.clearErrors();
    incidentForm.ride_trip_id = trip.id;
    incidentForm.reported_user_id = trip.counterpart?.id ?? null;
    incidentForm.category = 'no_show';
    incidentForm.description = '';
}

function closeReportModal() {
    reportingTrip.value = null;
    incidentForm.clearErrors();
}

function submitIncident() {
    incidentForm.post(route('incidents.store'), {
        preserveScroll: true,
        onSuccess: () => {
            closeReportModal();
        },
    });
}

function formatBrl(value) {
    return Number(value ?? 0).toLocaleString('pt-BR', {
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

function statusBadgeTone(status) {
    switch (status) {
        case 'accepted':
        case 'confirmed':
        case 'arrived':
        case 'in_progress':
        case 'completed':
            return 'confirmado';
        case 'pending':
        case 'scheduled':
            return 'pendente';
        default:
            return 'cancelado';
    }
}
</script>

<template>
    <Head title="Minhas caronas" />

    <AuthenticatedLayout>
        <section class="space-y-4">
            <header>
                <h1 class="wego-display">Minhas caronas</h1>
            </header>

            <!-- Segmented Control -->
            <div
                role="tablist"
                aria-label="Seções de caronas"
                class="wego-glass-surface grid grid-cols-2 gap-1.5 rounded-wego-card p-1.5"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'requests'"
                    @click="activeTab = 'requests'"
                    class="min-h-[48px] touch-manipulation rounded-wego-input px-3 py-2 text-sm font-bold transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="
                        activeTab === 'requests'
                            ? 'bg-primary text-white shadow-wego-card'
                            : 'text-ink-soft hover:bg-pastel-lavender/60 hover:text-ink'
                    "
                >
                    Solicitações ({{ rideRequests.length }})
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'trips'"
                    @click="activeTab = 'trips'"
                    class="min-h-[48px] touch-manipulation rounded-wego-input px-3 py-2 text-sm font-bold transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="
                        activeTab === 'trips'
                            ? 'bg-primary text-white shadow-wego-card'
                            : 'text-ink-soft hover:bg-pastel-lavender/60 hover:text-ink'
                    "
                >
                    Viagens ({{ trips.length }})
                </button>
            </div>

            <!-- Requests Tab -->
            <div v-if="activeTab === 'requests'" role="tabpanel" class="space-y-3.5">
                <div
                    v-if="rideRequests.length === 0"
                    class="wego-card-calm border-dashed border-primary/30 px-6 py-10 text-center"
                >
                    <div
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                        aria-hidden="true"
                    >
                        <Car class="h-7 w-7" :stroke-width="2" />
                    </div>
                    <h2 class="wego-title mt-4">Nenhuma solicitação</h2>
                </div>

                <article
                    v-for="req in rideRequests"
                    :key="req.id"
                    class="wego-card-calm wego-interactive-lift min-w-0 space-y-3.5 p-4 sm:p-5"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <WeGoAvatar
                                :name="
                                    (req.is_driver
                                        ? req.passenger_routine.user?.name
                                        : req.driver_routine.user?.name) || 'WeGo'
                                "
                                size="md"
                                :tone="req.is_driver ? 'sky' : 'primary'"
                            />
                            <div class="min-w-0">
                                <h2 class="truncate font-display text-base font-extrabold text-ink">
                                    {{
                                        req.is_driver
                                            ? req.passenger_routine.user?.name
                                            : req.driver_routine.user?.name
                                    }}
                                </h2>
                                <p class="text-xs text-ink-soft">
                                    {{ req.driver_routine.departure_time }} ·
                                    <strong class="font-bold text-ink">
                                        {{ formatBrl(req.estimated_cost_split) }}
                                    </strong>
                                </p>
                            </div>
                        </div>

                        <WeGoBadgeStatus
                            size="sm"
                            :tone="statusBadgeTone(req.status)"
                            :label="req.status_label"
                        />
                    </div>

                    <!-- Vertical Route Connector -->
                    <div class="space-y-2.5 rounded-wego-input border border-line/80 bg-surface p-3.5">
                        <div class="flex gap-3">
                            <div class="flex flex-col items-center py-1" aria-hidden="true">
                                <span class="h-2.5 w-2.5 rounded-full bg-primary" />
                                <span class="my-1 w-0.5 flex-1 rounded-full bg-line" />
                                <span class="h-2.5 w-2.5 rounded-[2px] bg-sky-ink" />
                            </div>
                            <div class="min-w-0 flex-1 space-y-2 text-sm">
                                <p class="truncate font-semibold text-ink">
                                    {{ req.meeting_point_label }}
                                </p>
                                <p class="truncate font-semibold text-ink">
                                    {{ req.driver_routine.destination_label }}
                                </p>
                            </div>
                        </div>

                        <!-- Contact & Plate revealed ONLY after ACCEPTED -->
                        <div
                            v-if="req.status === 'accepted'"
                            class="flex flex-wrap items-center gap-x-4 gap-y-1.5 border-t border-line pt-2.5 text-xs font-bold text-primary-deep"
                        >
                            <span
                                v-if="req.driver_routine.vehicle?.plate"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Car class="h-4 w-4 text-primary" :stroke-width="2" aria-hidden="true" />
                                {{ req.driver_routine.vehicle.model }} ({{ req.driver_routine.vehicle.plate }})
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-accent-deep">
                                <Phone class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                                {{
                                    req.is_driver
                                        ? req.passenger_routine.user?.phone
                                        : req.driver_routine.user?.phone
                                }}
                            </span>
                        </div>
                    </div>

                    <DayChips :days="req.selected_days" :options="dayOptions" compact />

                    <!-- Transparent Pricing Summary (Ride Request) -->
                    <div
                        v-if="req.pricing && req.pricing.base_contribution_brl !== undefined"
                        class="rounded-xl border border-line/80 bg-surface px-3.5 py-2.5 text-xs"
                    >
                        <div v-if="!req.is_driver" class="space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-ink-soft">
                                <span>
                                    {{ formatKm(req.pricing.shared_distance_km) }} km
                                    <template v-if="req.pricing.base_rate_per_km_formatted">
                                        · R$ {{ formatRatePerKm(req.pricing.base_rate_per_km_formatted) }}/km
                                    </template>
                                </span>
                                <span
                                    v-if="req.pricing.minimum_applied"
                                    class="rounded-lg bg-pastel-butter px-2 py-0.5 text-[11px] font-bold text-warn"
                                >
                                    Mínimo aplicado
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-ink-soft">
                                    Base {{ formatBrl(req.pricing.base_contribution_brl) }} + taxa
                                    {{ formatPercent(req.pricing.service_fee_percent) }}%
                                    ({{ formatBrl(req.pricing.service_fee_brl) }})
                                </span>
                                <strong class="font-display text-sm font-extrabold text-accent-deep">
                                    {{ formatBrl(req.pricing.total_passenger_brl) }}
                                </strong>
                            </div>
                        </div>

                        <div v-else class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-ink-soft">
                                {{ formatKm(req.pricing.shared_distance_km) }} km · taxa app
                                {{ formatBrl(req.pricing.app_receives_brl ?? req.pricing.service_fee_brl) }}
                            </span>
                            <strong class="font-display text-sm font-extrabold text-accent-deep">
                                Você recebe {{ formatBrl(req.pricing.driver_receives_brl ?? req.pricing.base_contribution_brl) }}
                            </strong>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div
                        class="flex flex-col gap-2 border-t border-line pt-3.5 sm:flex-row"
                    >
                        <Link
                            :href="route('ride-requests.show', req.id)"
                            class="inline-flex min-h-[44px] touch-manipulation items-center justify-center gap-1.5 rounded-xl border border-primary/30 bg-pastel-lavender/60 px-4 py-2 text-sm font-bold text-primary transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            <span>Ver solicitação</span>
                            <ChevronRight class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                        </Link>

                        <WeGoButton
                            v-if="req.can_respond"
                            variant="accent"
                            size="md"
                            class="flex-1"
                            @click="respondRequest(req.id, 'accept')"
                        >
                            <Check class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            Aceitar
                        </WeGoButton>

                        <WeGoButton
                            v-if="req.can_respond"
                            variant="danger"
                            size="md"
                            class="flex-1"
                            @click="openRequestConfirmModal(req, 'reject')"
                        >
                            <X class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            Recusar
                        </WeGoButton>

                        <WeGoButton
                            v-if="req.can_cancel && !req.can_respond"
                            variant="danger"
                            size="md"
                            class="flex-1"
                            @click="openRequestConfirmModal(req, 'cancel')"
                        >
                            Cancelar combinação
                        </WeGoButton>
                    </div>
                </article>
            </div>

            <!-- Trips Tab -->
            <div v-else role="tabpanel" class="space-y-3.5">
                <div
                    v-if="trips.length === 0"
                    class="wego-card-calm border-dashed border-primary/30 px-6 py-10 text-center"
                >
                    <div
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-xl border border-sky-ink/15 bg-pastel-sky text-sky-ink shadow-sm"
                        aria-hidden="true"
                    >
                        <Calendar class="h-7 w-7" :stroke-width="2" />
                    </div>
                    <h2 class="wego-title mt-4">Nenhuma viagem agendada</h2>
                </div>

                <article
                    v-for="trip in trips"
                    :key="trip.id"
                    class="wego-card-calm wego-interactive-lift min-w-0 space-y-3.5 p-4 sm:p-5"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <WeGoAvatar
                                :name="trip.counterpart?.name || 'WeGo'"
                                size="md"
                                tone="primary"
                            />
                            <div class="min-w-0">
                                <h2 class="truncate font-display text-base font-extrabold text-ink">
                                    {{ trip.counterpart?.name }}
                                </h2>
                                <p class="text-xs font-semibold text-ink-soft">
                                    {{ trip.scheduled_date }} · {{ trip.departure_time }}
                                </p>
                            </div>
                        </div>

                        <WeGoBadgeStatus
                            size="sm"
                            :tone="statusBadgeTone(trip.status)"
                            :label="trip.status_label"
                        />
                    </div>

                    <!-- Vertical Route Connector -->
                    <div class="flex gap-3 rounded-wego-input border border-line/80 bg-surface p-3.5">
                        <div class="flex flex-col items-center py-1" aria-hidden="true">
                            <span class="h-2.5 w-2.5 rounded-full bg-primary" />
                            <span class="my-1 w-0.5 flex-1 rounded-full bg-line" />
                            <span class="h-2.5 w-2.5 rounded-[2px] bg-sky-ink" />
                        </div>
                        <div class="min-w-0 flex-1 space-y-2 text-sm">
                            <p class="truncate font-semibold text-ink">
                                {{ trip.meeting_point_label }}
                            </p>
                            <p class="truncate font-semibold text-ink">
                                {{ trip.destination_label }}
                            </p>
                        </div>
                    </div>

                    <!-- Compact Confirmation Chips -->
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span
                            class="inline-flex min-h-[26px] items-center gap-1 rounded-full border px-2.5 py-0.5"
                            :class="
                                trip.driver_confirmed
                                    ? 'border-accent-deep/25 bg-pastel-sage text-accent-deep'
                                    : 'border-line bg-surface text-ink-soft'
                            "
                        >
                            <Check class="h-3.5 w-3.5" :stroke-width="2.2" aria-hidden="true" />
                            Motorista
                        </span>
                        <span
                            class="inline-flex min-h-[26px] items-center gap-1 rounded-full border px-2.5 py-0.5"
                            :class="
                                trip.passenger_confirmed
                                    ? 'border-accent-deep/25 bg-pastel-sage text-accent-deep'
                                    : 'border-line bg-surface text-ink-soft'
                            "
                        >
                            <Check class="h-3.5 w-3.5" :stroke-width="2.2" aria-hidden="true" />
                            Passageiro
                        </span>

                        <span
                            v-if="Number(trip.pricing?.refund_amount_brl ?? 0) > 0"
                            class="inline-flex min-h-[26px] items-center rounded-lg bg-pastel-butter px-2.5 py-0.5 text-xs font-bold text-warn"
                        >
                            Estorno: {{ formatBrl(trip.pricing.refund_amount_brl) }}
                        </span>
                    </div>

                    <!-- Passenger Pricing Breakdown on Trip -->
                    <div
                        v-if="!trip.is_driver && trip.pricing && trip.pricing.base_contribution_brl !== undefined"
                        class="space-y-1 rounded-xl border border-line/80 bg-surface px-3.5 py-2.5 text-xs"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 text-ink-soft">
                            <span>
                                {{ formatKm(trip.pricing.shared_distance_km) }} km
                                <template v-if="trip.pricing.base_rate_per_km_formatted">
                                    · R$ {{ formatRatePerKm(trip.pricing.base_rate_per_km_formatted) }}/km
                                </template>
                            </span>
                            <span
                                v-if="trip.pricing.minimum_applied"
                                class="rounded-lg bg-pastel-butter px-2 py-0.5 text-[11px] font-bold text-warn"
                            >
                                Mínimo aplicado
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-ink-soft">
                                Base {{ formatBrl(trip.pricing.base_contribution_brl) }} + taxa
                                {{ formatPercent(trip.pricing.service_fee_percent) }}%
                                ({{ formatBrl(trip.pricing.service_fee_brl) }})
                            </span>
                            <strong class="font-display text-sm font-extrabold text-accent-deep">
                                {{ formatBrl(trip.pricing.total_passenger_brl) }}
                            </strong>
                        </div>
                    </div>

                    <!-- Driver Consolidated Financial Summary on Trip -->
                    <div
                        v-if="trip.is_driver && trip.driver_trip_summary"
                        class="space-y-2 rounded-xl border border-accent-deep/20 bg-pastel-sage/50 p-3.5 text-xs"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-display text-xs font-extrabold text-ink">
                                Resumo financeiro da viagem
                            </span>
                            <span class="font-semibold text-ink-soft">
                                <template v-if="trip.driver_trip_summary.driver_route_distance_km">
                                    {{ formatKm(trip.driver_trip_summary.driver_route_distance_km) }} km ·
                                </template>
                                {{ trip.driver_trip_summary.passengers_count }}
                                {{
                                    trip.driver_trip_summary.passengers_count === 1
                                        ? 'passageiro'
                                        : 'passageiros'
                                }}
                            </span>
                        </div>

                        <div
                            v-if="trip.driver_trip_summary.passengers?.length"
                            class="space-y-1 border-t border-accent-deep/15 pt-2"
                        >
                            <div
                                v-for="(passenger, idx) in trip.driver_trip_summary.passengers"
                                :key="idx"
                                class="flex items-center justify-between gap-2 text-ink"
                            >
                                <span class="min-w-0 truncate font-medium">
                                    {{ passenger.name }} · {{ formatKm(passenger.shared_distance_km) }} km
                                </span>
                                <span class="shrink-0 font-bold">
                                    {{ formatBrl(passenger.base_contribution_brl) }}
                                </span>
                            </div>
                        </div>

                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-t border-accent-deep/15 pt-2"
                        >
                            <span class="font-display text-sm font-extrabold text-accent-deep">
                                Motorista: {{ formatBrl(trip.driver_trip_summary.driver_total_brl) }}
                            </span>
                            <span class="font-semibold text-ink-soft">
                                App: {{ formatBrl(trip.driver_trip_summary.app_total_brl) }}
                            </span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-wrap items-center gap-2 border-t border-line pt-3.5">
                        <Link
                            :href="route('ride-trips.show', trip.id)"
                            class="inline-flex min-h-[44px] min-w-[140px] flex-1 touch-manipulation items-center justify-center gap-1.5 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            <span>Abrir viagem</span>
                            <ChevronRight class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                        </Link>

                        <WeGoButton
                            v-if="trip.can_confirm && !trip.my_confirmed"
                            variant="secondary"
                            size="sm"
                            @click="tripAction(trip.id, 'confirm')"
                        >
                            <CheckCheck class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            Confirmar
                        </WeGoButton>

                        <WeGoButton
                            v-if="trip.can_complete"
                            variant="accent"
                            size="sm"
                            class="min-w-[130px] flex-1"
                            @click="tripAction(trip.id, 'complete')"
                        >
                            Concluir
                        </WeGoButton>

                        <button
                            v-if="trip.can_review"
                            type="button"
                            @click="openReviewModal(trip)"
                            class="inline-flex min-h-[44px] touch-manipulation items-center justify-center gap-1.5 rounded-wego-btn border border-warn/30 bg-pastel-butter px-4 py-2 text-xs font-bold text-amber-900 shadow-wego-card transition hover:border-warn/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-warn/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas active:scale-[0.985]"
                        >
                            <Star class="h-4 w-4 fill-wego-star text-wego-star" aria-hidden="true" />
                            Avaliar
                        </button>

                        <WeGoButton
                            v-if="trip.can_cancel"
                            variant="secondary"
                            size="sm"
                            @click="openTripCancelModal(trip)"
                        >
                            Cancelar
                        </WeGoButton>

                        <button
                            type="button"
                            @click="openReportModal(trip)"
                            class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-wego-btn border border-line bg-white text-ink-soft transition hover:border-danger/40 hover:bg-pastel-rose hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            title="Relatar ocorrência"
                            aria-label="Relatar ocorrência"
                        >
                            <AlertTriangle class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                        </button>
                    </div>
                </article>
            </div>
        </section>

        <!-- Review Modal (Modal.vue) -->
        <Modal
            :show="Boolean(reviewingTrip)"
            max-width="md"
            :title="
                reviewingTrip
                    ? `Avaliar ${reviewingTrip.counterpart?.name}`
                    : 'Avaliar viagem'
            "
            @close="closeReviewModal"
        >
            <form v-if="reviewingTrip" @submit.prevent="submitReview" class="space-y-4 p-5 sm:p-6">
                <div
                    class="flex justify-center gap-2 py-1"
                    role="radiogroup"
                    aria-label="Nota da viagem"
                >
                    <button
                        v-for="n in 5"
                        :key="n"
                        type="button"
                        @click="reviewForm.rating = n"
                        :aria-label="`${n} ${n === 1 ? 'estrela' : 'estrelas'}`"
                        :aria-pressed="reviewForm.rating === n"
                        class="inline-flex h-12 w-12 touch-manipulation items-center justify-center rounded-xl border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :class="
                            n <= reviewForm.rating
                                ? 'border-warn/30 bg-pastel-butter'
                                : 'border-line bg-surface hover:bg-pastel-lavender/60'
                        "
                    >
                        <Star
                            class="h-7 w-7 transition"
                            :class="
                                n <= reviewForm.rating
                                    ? 'fill-wego-star text-wego-star'
                                    : 'text-ink-soft/45'
                            "
                        />
                    </button>
                </div>
                <p v-if="reviewForm.errors.rating" role="alert" class="text-center text-xs font-semibold text-danger">
                    {{ reviewForm.errors.rating }}
                </p>

                <div>
                    <label for="review-comment" class="wego-label block">
                        Comentário (opcional)
                    </label>
                    <textarea
                        id="review-comment"
                        v-model="reviewForm.comment"
                        rows="3"
                        placeholder="Como foi a viagem?"
                        class="mt-1.5 w-full rounded-wego-input border border-line bg-surface px-4 py-3 text-base text-ink placeholder:text-ink-soft/75 transition focus:border-primary focus:bg-wego-bg focus:outline-none focus:ring-2 focus:ring-primary/20"
                    />
                    <p v-if="reviewForm.errors.comment" role="alert" class="mt-1.5 text-xs font-semibold text-danger">
                        {{ reviewForm.errors.comment }}
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-2.5 sm:flex-row">
                    <WeGoButton variant="secondary" block @click="closeReviewModal">
                        Fechar
                    </WeGoButton>
                    <WeGoButton type="submit" block :loading="reviewForm.processing">
                        Enviar
                    </WeGoButton>
                </div>
            </form>
        </Modal>

        <!-- Incident Report Modal (Modal.vue) -->
        <Modal
            :show="Boolean(reportingTrip)"
            max-width="md"
            title="Relatar ocorrência"
            @close="closeReportModal"
        >
            <form
                v-if="reportingTrip"
                @submit.prevent="submitIncident"
                class="space-y-4 p-5 sm:p-6"
            >
                <WeGoInfoBanner
                    v-if="incidentForm.errors.reported_user_id"
                    tone="danger"
                    :description="incidentForm.errors.reported_user_id"
                />

                <div>
                    <label for="incident-category" class="wego-label block">Categoria</label>
                    <select
                        id="incident-category"
                        v-model="incidentForm.category"
                        class="mt-1.5 min-h-[48px] w-full rounded-wego-input border border-line bg-surface px-4 text-base text-ink transition focus:border-primary focus:bg-wego-bg focus:outline-none focus:ring-2 focus:ring-primary/20"
                    >
                        <option value="no_show">Não comparecimento</option>
                        <option value="safety">Segurança</option>
                        <option value="conduct">Conduta</option>
                        <option value="route_deviation">Desvio de rota</option>
                        <option value="other">Outro</option>
                    </select>
                    <p
                        v-if="incidentForm.errors.category"
                        role="alert"
                        class="mt-1.5 text-xs font-semibold text-danger"
                    >
                        {{ incidentForm.errors.category }}
                    </p>
                </div>

                <div>
                    <label for="incident-description" class="wego-label block">Descrição</label>
                    <textarea
                        id="incident-description"
                        v-model="incidentForm.description"
                        rows="3"
                        required
                        minlength="10"
                        placeholder="Descreva o ocorrido (mín. 10 caracteres)"
                        class="mt-1.5 w-full rounded-wego-input border border-line bg-surface px-4 py-3 text-base text-ink placeholder:text-ink-soft/75 transition focus:border-primary focus:bg-wego-bg focus:outline-none focus:ring-2 focus:ring-primary/20"
                    />
                    <p
                        v-if="incidentForm.errors.description"
                        role="alert"
                        class="mt-1.5 text-xs font-semibold text-danger"
                    >
                        {{ incidentForm.errors.description }}
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-2.5 sm:flex-row">
                    <WeGoButton variant="secondary" block @click="closeReportModal">
                        Cancelar
                    </WeGoButton>
                    <WeGoButton
                        type="submit"
                        variant="danger"
                        block
                        :loading="incidentForm.processing"
                    >
                        Enviar relato
                    </WeGoButton>
                </div>
            </form>
        </Modal>

        <!-- Centered Confirmation Popup -->
        <WeGoConfirmModal
            :show="Boolean(pendingConfirm)"
            :tone="pendingConfirm?.tone || 'danger'"
            :title="pendingConfirm?.title || 'Confirmar ação?'"
            :description="pendingConfirm?.description || ''"
            :confirm-label="pendingConfirm?.confirmLabel || 'Confirmar'"
            :cancel-label="pendingConfirm?.cancelLabel || 'Cancelar'"
            :processing="confirmingAction"
            @confirm="executePendingConfirm"
            @close="closeConfirmModal"
        />
    </AuthenticatedLayout>
</template>
