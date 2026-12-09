<script setup>
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoConfirmModal from '@/Components/DesignSystem/WeGoConfirmModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { generateIdempotencyKey } from '@/utils/idempotency';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import L from 'leaflet';
import {
    ArrowLeft,
    Car,
    Check,
    CheckCircle2,
    ChevronRight,
    Coins,
    MapPin,
    Share2,
    Star,
    XCircle,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    trip: {
        type: Object,
        required: true,
    },
    dayOptions: {
        type: Array,
        default: () => [],
    },
});

const processingAction = ref(false);
const showBoardingPreview = ref(false);
const cancelModalOpen = ref(false);
const shareFeedback = ref('');

// Boarding form (driver types 4 digits; passenger sends their code)
const boardForm = useForm({
    boarding_code: props.trip.is_driver ? '' : (props.trip.boarding_code || ''),
});

// Mutual review form (Screen N/O)
const reviewTagOptions = ['Pontualidade', 'Direção segura', 'Boa conversa', 'Carro limpo'];
const reviewForm = useForm({
    ride_trip_id: props.trip.id,
    rating: 5,
    tags: ['Pontualidade', 'Direção segura'],
    comment: '',
    redirect_home: true,
});

// Live route map state (Screen M)
const tripMapEl = ref(null);
let tripMap = null;
let routeAbortController = null;
const durationLabel = ref('18 min');

const driverParticipant = computed(
    () => props.trip.participants?.find((p) => p.is_driver) ?? null,
);

const driverName = computed(
    () => driverParticipant.value?.name || props.trip.counterpart?.name || 'Motorista',
);

const counterpartName = computed(() => props.trip.counterpart?.name || 'Participante');

const formattedDeparture = computed(() => {
    const raw = String(props.trip.departure_time || '').slice(0, 5);
    return raw ? raw.replace(':', 'h') : '--h--';
});

const vehicleTitle = computed(() => {
    const v = props.trip.vehicle;
    if (!v) return 'Veículo confirmado';
    return [v.model, v.color].filter(Boolean).join(' · ');
});

const vehicleShort = computed(() => {
    const v = props.trip.vehicle;
    if (!v) return '';
    return [v.model, v.color].filter(Boolean).join(' ');
});

const boardingDigits = computed(() => {
    const code = String(props.trip.boarding_code || '0000')
        .padStart(4, '0')
        .slice(0, 4);
    return code.split('');
});

const currentStage = computed(() => {
    if (props.trip.status === 'cancelled') return 'cancelled';
    if (props.trip.status === 'completed') return 'review';
    if (props.trip.status === 'in_progress') return 'in_progress';
    if (props.trip.status === 'arrived') return 'boarding';
    if (showBoardingPreview.value && !props.trip.is_driver) return 'boarding';
    return 'scheduled';
});

const pageTitle = computed(() => {
    switch (currentStage.value) {
        case 'boarding':
            return 'Carro chegou ao ponto';
        case 'in_progress':
            return 'Em viagem';
        case 'review':
            return 'Como foi a carona?';
        case 'cancelled':
            return 'Viagem cancelada';
        default:
            return 'Carona agendada';
    }
});

const ratingDescriptor = computed(() => {
    const map = {
        5: 'Excelente',
        4: 'Muito boa',
        3: 'Boa',
        2: 'Regular',
        1: 'Precisa melhorar',
    };
    return `${map[reviewForm.rating] || 'Excelente'} · ${reviewForm.rating} de 5`;
});

const participantNamesSummary = computed(() => {
    const names = (props.trip.participants || [])
        .map((p) => String(p.name || '').trim().split(/\s+/)[0])
        .filter(Boolean);
    if (names.length === 0) return counterpartName.value;
    if (names.length === 1) return names[0];
    if (names.length === 2) return `${names[0]} e ${names[1]}`;
    return `${names.slice(0, -1).join(', ')} e ${names[names.length - 1]}`;
});

const rateioAmount = computed(() => {
    if (props.trip.is_driver) {
        return (
            props.trip.driver_trip_summary?.driver_total_brl ??
            props.trip.pricing?.driver_receives_brl ??
            props.trip.estimated_cost_split ??
            0
        );
    }
    return props.trip.pricing?.total_passenger_brl ?? props.trip.estimated_cost_split ?? 0;
});

function shortPlace(label) {
    const raw = String(label || '').trim();
    if (!raw) return '—';
    return raw.split(',')[0].trim();
}

function formatBrl(value) {
    return Number(value ?? 0).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

function formatRating(value) {
    return Number(value || 0)
        .toFixed(1)
        .replace('.', ',');
}

function avatarToneFor(index, isDriver) {
    if (isDriver) return 'primary';
    return index % 2 === 1 ? 'sage' : 'butter';
}

function handleBackClick() {
    if (showBoardingPreview.value && props.trip.status !== 'arrived') {
        showBoardingPreview.value = false;
        return;
    }
    router.visit(route('rides.index'));
}

function markArrived() {
    if (processingAction.value) return;
    processingAction.value = true;
    router.post(
        route('ride-trips.arrive', props.trip.id),
        {},
        {
            headers: {
                'Idempotency-Key': generateIdempotencyKey(`trip_${props.trip.id}_arrive`),
            },
            preserveScroll: true,
            onFinish: () => {
                processingAction.value = false;
            },
        },
    );
}

function openPassengerArrivalTracker() {
    showBoardingPreview.value = true;
    router.reload({
        only: ['trip'],
        preserveScroll: true,
    });
}

function submitBoarding() {
    if (boardForm.processing) return;

    if (!props.trip.is_driver) {
        boardForm.boarding_code = props.trip.boarding_code || '';
    } else {
        boardForm.boarding_code = String(boardForm.boarding_code || '').replace(/\D/g, '').slice(0, 4);
    }

    boardForm.post(route('ride-trips.board', props.trip.id), {
        headers: {
            'Idempotency-Key': generateIdempotencyKey(`trip_${props.trip.id}_board`),
        },
        preserveScroll: true,
        onSuccess: () => {
            showBoardingPreview.value = false;
        },
    });
}

function completeTrip() {
    if (processingAction.value) return;
    processingAction.value = true;
    router.post(
        route('ride-trips.complete', props.trip.id),
        {},
        {
            headers: {
                'Idempotency-Key': generateIdempotencyKey(`trip_${props.trip.id}_complete`),
            },
            preserveScroll: true,
            onFinish: () => {
                processingAction.value = false;
            },
        },
    );
}

function confirmCancelTrip() {
    if (processingAction.value) return;
    processingAction.value = true;
    router.post(
        route('ride-trips.cancel', props.trip.id),
        {},
        {
            headers: {
                'Idempotency-Key': generateIdempotencyKey(`trip_${props.trip.id}_cancel`),
            },
            preserveScroll: true,
            onFinish: () => {
                processingAction.value = false;
                cancelModalOpen.value = false;
            },
        },
    );
}

async function shareTrip() {
    shareFeedback.value = '';
    const origin = shortPlace(props.trip.meeting_point_label);
    const dest = shortPlace(props.trip.destination_label);
    const text = `Estou em viagem pelo WeGo: ${origin} → ${dest} (${vehicleShort.value || 'carona confirmada'}).`;
    const url = typeof window !== 'undefined' ? window.location.href : '';

    try {
        if (typeof navigator !== 'undefined' && typeof navigator.share === 'function') {
            await navigator.share({
                title: 'WeGo · Em viagem',
                text,
                url,
            });
            shareFeedback.value = 'Trajeto compartilhado com sucesso.';
            return;
        }
        if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(`${text} ${url}`.trim());
            shareFeedback.value = 'Link do trajeto copiado para a área de transferência.';
            return;
        }
        shareFeedback.value = 'Copie o endereço da barra do navegador para compartilhar.';
    } catch {
        // User cancelled native share sheet
    }
}

function toggleReviewTag(tag) {
    const idx = reviewForm.tags.indexOf(tag);
    if (idx >= 0) {
        reviewForm.tags.splice(idx, 1);
    } else if (reviewForm.tags.length < 6) {
        reviewForm.tags.push(tag);
    }
}

function submitReview() {
    reviewForm.ride_trip_id = props.trip.id;
    reviewForm.post(route('reviews.store'), {
        preserveScroll: true,
    });
}

function destroyTripMap() {
    if (routeAbortController) {
        routeAbortController.abort();
        routeAbortController = null;
    }
    if (tripMap) {
        tripMap.remove();
        tripMap = null;
    }
}

async function initInProgressMap() {
    destroyTripMap();
    await nextTick();
    if (!tripMapEl.value) return;

    const startLat = Number(props.trip.meeting_point?.lat ?? props.trip.origin?.lat ?? -20.2976);
    const startLng = Number(props.trip.meeting_point?.lng ?? props.trip.origin?.lng ?? -40.2958);
    const endLat = Number(props.trip.destination?.lat ?? props.trip.driver_destination?.lat ?? -20.3297);
    const endLng = Number(props.trip.destination?.lng ?? props.trip.driver_destination?.lng ?? -40.2925);

    tripMap = L.map(tripMapEl.value, {
        center: [(startLat + endLat) / 2, (startLng + endLng) / 2],
        zoom: 13,
        zoomControl: false,
        attributionControl: false,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
    }).addTo(tripMap);

    let coords = [
        [startLat, startLng],
        [endLat, endLng],
    ];

    try {
        routeAbortController = new AbortController();
        const url = `https://router.project-osrm.org/route/v1/driving/${startLng},${startLat};${endLng},${endLat}?overview=full&geometries=geojson`;
        const res = await fetch(url, {
            signal: routeAbortController.signal,
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const data = await res.json();
            const routeData = data?.routes?.[0];
            if (routeData?.geometry?.coordinates?.length) {
                coords = routeData.geometry.coordinates.map(([lng, lat]) => [lat, lng]);
            }
            if (typeof routeData?.duration === 'number' && routeData.duration > 0) {
                const mins = Math.max(1, Math.round(routeData.duration / 60));
                durationLabel.value = `${mins} min`;
            }
        }
    } catch {
        // Fallback straight line
    }

    if (!tripMap) return;

    const polyline = L.polyline(coords, {
        color: '#5B2D8E',
        weight: 5,
        opacity: 0.95,
        lineCap: 'round',
        lineJoin: 'round',
    }).addTo(tripMap);

    L.circleMarker([startLat, startLng], {
        radius: 6,
        color: '#FFFFFF',
        weight: 2,
        fillColor: '#5B2D8E',
        fillOpacity: 1,
    }).addTo(tripMap);

    L.circleMarker([endLat, endLng], {
        radius: 6,
        color: '#FFFFFF',
        weight: 2,
        fillColor: '#3FAE49',
        fillOpacity: 1,
    }).addTo(tripMap);

    tripMap.fitBounds(polyline.getBounds(), { padding: [36, 36] });
}

onMounted(() => {
    if (currentStage.value === 'in_progress') {
        initInProgressMap();
    }
});

watch(currentStage, (stage) => {
    if (stage === 'in_progress') {
        initInProgressMap();
    } else {
        destroyTripMap();
    }
});

onBeforeUnmount(() => {
    destroyTripMap();
});
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout :hide-mobile-header="true">
        <section class="mx-auto w-full max-w-lg space-y-5 px-4 pt-4 pb-8 md:px-0 md:pt-2">
            <!-- Top Clean Header -->
            <header class="flex items-center gap-3">
                <button
                    type="button"
                    aria-label="Voltar"
                    @click="handleBackClick"
                    class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:bg-pastel-lavender hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                >
                    <ArrowLeft class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                </button>
                <h1 class="truncate font-display text-xl font-extrabold tracking-tight text-ink">
                    {{ pageTitle }}
                </h1>
            </header>

            <!-- ============================================================ -->
            <!-- TELA J: Carona agendada (scheduled / confirmed)              -->
            <!-- ============================================================ -->
            <template v-if="currentStage === 'scheduled'">
                <div>
                    <span
                        class="inline-flex min-h-[34px] items-center gap-2 rounded-full bg-pastel-sage px-3.5 py-1.5 text-xs font-bold text-accent-deep"
                    >
                        <CheckCircle2 class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                        Aceita · detalhes liberados
                    </span>
                </div>

                <!-- Vehicle Card -->
                <div class="flex items-center gap-3.5 rounded-xl bg-surface p-4">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-sm"
                        aria-hidden="true"
                    >
                        <Car class="h-6 w-6" :stroke-width="2" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="truncate font-display text-base font-extrabold text-ink">
                            {{ vehicleTitle }}
                        </h2>
                        <p class="mt-0.5 text-xs font-semibold text-primary">
                            <template v-if="trip.vehicle?.plate">
                                Placa {{ trip.vehicle.plate }} ·
                            </template>
                            saída {{ formattedDeparture }}
                        </p>
                    </div>
                </div>

                <!-- Participants Card -->
                <div class="space-y-3.5 rounded-xl border border-line bg-white p-4 shadow-wego-card">
                    <h3 class="font-display text-sm font-extrabold text-ink">
                        Participantes da carona
                    </h3>

                    <div class="space-y-3">
                        <div
                            v-for="(participant, index) in trip.participants"
                            :key="`${participant.id}-${index}`"
                            class="flex items-center gap-3"
                        >
                            <WeGoAvatar
                                :name="participant.name"
                                size="sm"
                                :tone="avatarToneFor(index, participant.is_driver)"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-ink">
                                    {{ participant.name }}
                                </p>
                                <p class="text-xs text-ink-soft">
                                    <template v-if="participant.is_me">
                                        Você · {{ participant.role_label }}
                                    </template>
                                    <template v-else>
                                        {{ participant.role_label }} · {{ formatRating(participant.rating_avg) }} ★
                                    </template>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Meeting Point Card -->
                <div class="flex items-center gap-2.5 rounded-xl bg-surface p-3.5 text-sm">
                    <MapPin class="h-4 w-4 shrink-0 text-primary" :stroke-width="2.2" aria-hidden="true" />
                    <p class="min-w-0 truncate font-medium text-ink">
                        Ponto de encontro: {{ shortPlace(trip.meeting_point_label) }} ·
                        {{ formattedDeparture }}
                    </p>
                </div>

                <!-- Transparent Pricing Summary -->
                <div
                    v-if="!trip.is_driver && trip.pricing"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line bg-white px-4 py-3 text-xs"
                >
                    <span class="text-ink-soft">
                        Base {{ formatBrl(trip.pricing.base_contribution_brl) }} + taxa
                        {{ trip.pricing.service_fee_percent }}%
                    </span>
                    <strong class="font-display text-sm font-extrabold text-accent-deep">
                        {{ formatBrl(trip.pricing.total_passenger_brl) }}
                    </strong>
                </div>

                <div
                    v-else-if="trip.is_driver && trip.driver_trip_summary"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-accent-deep/20 bg-pastel-sage/60 px-4 py-3 text-xs"
                >
                    <span class="font-medium text-ink">
                        {{ trip.driver_trip_summary.passengers_count }}
                        {{ trip.driver_trip_summary.passengers_count === 1 ? 'passageiro' : 'passageiros' }}
                        · taxa app {{ formatBrl(trip.driver_trip_summary.app_total_brl) }}
                    </span>
                    <strong class="font-display text-sm font-extrabold text-accent-deep">
                        Você recebe {{ formatBrl(trip.driver_trip_summary.driver_total_brl) }}
                    </strong>
                </div>

                <!-- Primary CTA -->
                <div class="space-y-2.5 pt-1">
                    <WeGoButton
                        v-if="trip.is_driver && trip.can_arrive"
                        size="lg"
                        block
                        :loading="processingAction"
                        @click="markArrived"
                    >
                        Cheguei ao ponto
                    </WeGoButton>

                    <WeGoButton
                        v-else-if="!trip.is_driver"
                        size="lg"
                        block
                        @click="openPassengerArrivalTracker"
                    >
                        Acompanhar chegada
                    </WeGoButton>

                    <button
                        v-if="trip.can_cancel"
                        type="button"
                        @click="cancelModalOpen = true"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-bold text-ink-soft transition hover:border-danger/40 hover:bg-pastel-rose hover:text-danger"
                    >
                        Cancelar viagem
                    </button>
                </div>
            </template>

            <!-- ============================================================ -->
            <!-- TELA K/L: Carro chegou ao ponto + Código de embarque         -->
            <!-- ============================================================ -->
            <template v-else-if="currentStage === 'boarding'">
                <div>
                    <span
                        class="inline-flex min-h-[34px] items-center gap-2 rounded-full bg-pastel-sage px-3.5 py-1.5 text-xs font-bold text-accent-deep"
                    >
                        <CheckCircle2 class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                        {{
                            trip.status === 'arrived'
                                ? `${driverName} chegou${vehicleShort ? ` · ${vehicleShort}` : ''}`
                                : `Aguardando chegada${vehicleShort ? ` · ${vehicleShort}` : ''}`
                        }}
                    </span>
                </div>

                <!-- Passenger View: 4-digit code display -->
                <template v-if="!trip.is_driver">
                    <div class="rounded-xl bg-primary p-5 text-center text-white shadow-wego-card">
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/80">
                            Seu código de embarque
                        </p>

                        <div
                            class="mt-4 flex items-center justify-center gap-3"
                            aria-label="Código de embarque de 4 dígitos"
                        >
                            <span
                                v-for="(digit, idx) in boardingDigits"
                                :key="idx"
                                class="flex h-16 w-14 items-center justify-center rounded-xl bg-white font-display text-3xl font-extrabold text-primary shadow-sm"
                            >
                                {{ digit }}
                            </span>
                        </div>

                        <p class="mx-auto mt-4 max-w-xs text-xs leading-relaxed text-white/90">
                            Informe este código ao motorista para confirmar o embarque.
                        </p>
                    </div>

                    <!-- Driver / Car / Meeting Point Card -->
                    <div
                        class="flex items-center gap-3.5 rounded-xl border border-line bg-white p-4 shadow-wego-card"
                    >
                        <WeGoAvatar :name="driverName" size="md" tone="primary" />
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h2 class="truncate font-display text-base font-extrabold text-ink">
                                    {{ driverName }}
                                </h2>
                                <span class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-ink-soft">
                                    <Star
                                        class="h-3.5 w-3.5 fill-wego-star text-wego-star"
                                        aria-hidden="true"
                                    />
                                    {{ formatRating(driverParticipant?.rating_avg ?? trip.counterpart?.rating_avg) }}
                                </span>
                            </div>
                            <p v-if="trip.vehicle" class="truncate text-xs text-ink-soft">
                                {{ vehicleShort }} · {{ trip.vehicle.plate }}
                            </p>
                            <p class="truncate text-xs font-semibold text-primary">
                                {{ shortPlace(trip.meeting_point_label) }}
                            </p>
                        </div>
                        <ChevronRight class="h-4 w-4 shrink-0 text-ink-soft" aria-hidden="true" />
                    </div>

                    <p
                        v-if="boardForm.errors.boarding_code"
                        role="alert"
                        class="rounded-xl border border-danger/25 bg-pastel-rose px-3.5 py-2.5 text-xs font-semibold text-danger"
                    >
                        {{ boardForm.errors.boarding_code }}
                    </p>

                    <WeGoButton
                        size="lg"
                        block
                        :loading="boardForm.processing"
                        @click="submitBoarding"
                    >
                        Confirmar embarque
                    </WeGoButton>
                </template>

                <!-- Driver View: Enter 4-digit boarding code -->
                <form v-else @submit.prevent="submitBoarding" class="space-y-4">
                    <div class="rounded-xl bg-primary p-5 text-center text-white shadow-wego-card">
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/80">
                            Validar código de embarque
                        </p>

                        <div class="mx-auto mt-4 max-w-[220px]">
                            <label for="driver-boarding-code" class="sr-only">
                                Código de embarque (4 dígitos)
                            </label>
                            <input
                                id="driver-boarding-code"
                                v-model="boardForm.boarding_code"
                                type="text"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                maxlength="4"
                                placeholder="0000"
                                class="w-full rounded-xl border-0 bg-white px-4 py-3.5 text-center font-display text-2xl font-extrabold tracking-[0.35em] text-primary placeholder:text-primary/30 focus:outline-none focus:ring-2 focus:ring-white/80"
                            />
                        </div>

                        <p class="mx-auto mt-3.5 max-w-xs text-xs leading-relaxed text-white/90">
                            Digite os 4 dígitos informados por {{ counterpartName }} para iniciar a
                            viagem.
                        </p>
                    </div>

                    <p
                        v-if="boardForm.errors.boarding_code"
                        role="alert"
                        class="rounded-xl border border-danger/25 bg-pastel-rose px-3.5 py-2.5 text-xs font-semibold text-danger"
                    >
                        {{ boardForm.errors.boarding_code }}
                    </p>

                    <div
                        class="flex items-center gap-3.5 rounded-xl border border-line bg-white p-4 shadow-wego-card"
                    >
                        <WeGoAvatar :name="counterpartName" size="md" tone="sky" />
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate font-display text-base font-extrabold text-ink">
                                {{ counterpartName }}
                            </h2>
                            <p class="truncate text-xs font-semibold text-primary">
                                {{ shortPlace(trip.meeting_point_label) }}
                            </p>
                        </div>
                    </div>

                    <WeGoButton type="submit" size="lg" block :loading="boardForm.processing">
                        Confirmar embarque
                    </WeGoButton>
                </form>
            </template>

            <!-- ============================================================ -->
            <!-- TELA M: Em viagem (in_progress)                              -->
            <!-- ============================================================ -->
            <template v-else-if="currentStage === 'in_progress'">
                <!-- Live Leaflet Map with OSRM Purple Route -->
                <div
                    class="relative h-72 w-full overflow-hidden rounded-xl border border-line bg-surface shadow-wego-card"
                >
                    <div ref="tripMapEl" class="wego-trip-map h-full w-full" />

                    <div
                        class="pointer-events-none absolute left-3 top-3 z-[420] inline-flex items-center rounded-full bg-ink/90 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm"
                    >
                        Chegada estimada · {{ durationLabel }}
                    </div>
                </div>

                <!-- Route & Confirmed Participants Card -->
                <div class="rounded-xl bg-surface p-4">
                    <h2 class="font-display text-base font-extrabold text-ink">
                        {{ shortPlace(trip.meeting_point_label) }} →
                        {{ shortPlace(trip.destination_label) }}
                    </h2>
                    <p class="mt-1 text-xs font-medium text-ink-soft">
                        Embarque confirmado · {{ participantNamesSummary }}
                    </p>
                </div>

                <!-- Actions -->
                <div class="space-y-3">
                    <WeGoButton
                        v-if="trip.is_driver && trip.can_complete"
                        size="lg"
                        block
                        :loading="processingAction"
                        @click="completeTrip"
                    >
                        Encerrar carona (Motorista)
                    </WeGoButton>

                    <button
                        type="button"
                        @click="shareTrip"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center gap-2 rounded-xl border-2 border-primary bg-white px-5 py-3 text-base font-bold text-primary transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 active:scale-[0.985]"
                    >
                        <Share2 class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                        Compartilhar trajeto
                    </button>

                    <p
                        v-if="shareFeedback"
                        role="status"
                        class="rounded-xl border border-accent-deep/20 bg-pastel-sage px-3.5 py-2 text-center text-xs font-semibold text-accent-deep"
                    >
                        {{ shareFeedback }}
                    </p>
                </div>
            </template>

            <!-- ============================================================ -->
            <!-- TELA N/O: Como foi a carona? (completed)                     -->
            <!-- ============================================================ -->
            <template v-else-if="currentStage === 'review'">
                <p class="-mt-2 text-sm text-ink-soft">
                    Viagem encerrada · Avaliação mútua ({{ counterpartName }})
                </p>

                <div
                    v-if="trip.already_reviewed"
                    class="space-y-4 rounded-xl border border-accent-deep/25 bg-pastel-sage p-5 text-center"
                >
                    <CheckCircle2
                        class="mx-auto h-10 w-10 text-accent-deep"
                        :stroke-width="2"
                        aria-hidden="true"
                    />
                    <h2 class="font-display text-lg font-extrabold text-ink">
                        Avaliação já enviada!
                    </h2>
                    <p class="text-sm text-ink-soft">
                        Obrigado por fortalecer a comunidade WeGo.
                    </p>
                    <Link :href="route('routines.index')" class="block w-full pt-1">
                        <WeGoButton size="lg" block>
                            Voltar para a Home
                        </WeGoButton>
                    </Link>
                </div>

                <form v-else @submit.prevent="submitReview" class="space-y-5">
                    <!-- 5 Tactile Stars -->
                    <div class="space-y-2 text-center">
                        <div
                            class="flex items-center justify-center gap-2"
                            role="radiogroup"
                            aria-label="Nota da carona"
                        >
                            <button
                                v-for="n in 5"
                                :key="n"
                                type="button"
                                @click="reviewForm.rating = n"
                                :aria-label="`${n} ${n === 1 ? 'estrela' : 'estrelas'}`"
                                :aria-pressed="reviewForm.rating === n"
                                class="inline-flex h-12 w-12 touch-manipulation items-center justify-center rounded-xl transition hover:bg-pastel-butter/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            >
                                <Star
                                    class="h-9 w-9 transition"
                                    :stroke-width="1.8"
                                    :class="
                                        n <= reviewForm.rating
                                            ? 'fill-wego-star text-wego-star'
                                            : 'text-line'
                                    "
                                />
                            </button>
                        </div>

                        <p class="font-display text-sm font-extrabold text-ink">
                            {{ ratingDescriptor }}
                        </p>

                        <p v-if="reviewForm.errors.rating" role="alert" class="text-xs font-semibold text-danger">
                            {{ reviewForm.errors.rating }}
                        </p>
                    </div>

                    <!-- O que funcionou? (Tags) -->
                    <div class="space-y-2.5">
                        <h2 class="font-display text-sm font-extrabold text-ink">
                            O que funcionou?
                        </h2>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="tag in reviewTagOptions"
                                :key="tag"
                                type="button"
                                @click="toggleReviewTag(tag)"
                                :aria-pressed="reviewForm.tags.includes(tag)"
                                class="inline-flex min-h-[40px] touch-manipulation items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                :class="
                                    reviewForm.tags.includes(tag)
                                        ? 'border-accent bg-pastel-sage text-accent-deep'
                                        : 'border-line bg-surface text-ink-soft hover:border-primary/40 hover:text-ink'
                                "
                            >
                                <Check
                                    v-if="reviewForm.tags.includes(tag)"
                                    class="h-3.5 w-3.5 shrink-0"
                                    :stroke-width="2.5"
                                    aria-hidden="true"
                                />
                                <span>{{ tag }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Optional Comment -->
                    <div>
                        <label for="trip-review-comment" class="sr-only">
                            Deixe um comentário para o grupo (opcional)
                        </label>
                        <textarea
                            id="trip-review-comment"
                            v-model="reviewForm.comment"
                            rows="3"
                            placeholder="Deixe um comentário para o grupo (opcional)..."
                            class="w-full rounded-xl border border-line bg-surface px-4 py-3 text-base text-ink placeholder:text-ink-soft/80 transition focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                        />
                        <p v-if="reviewForm.errors.comment" role="alert" class="mt-1 text-xs font-semibold text-danger">
                            {{ reviewForm.errors.comment }}
                        </p>
                    </div>

                    <!-- Rateio de hoje (Green Pastel Card) -->
                    <div
                        class="flex items-center justify-between gap-3 rounded-xl bg-pastel-sage p-4"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/80 text-accent-deep"
                                aria-hidden="true"
                            >
                                <Coins class="h-5 w-5" :stroke-width="2" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-sm font-extrabold text-accent-deep">
                                    Rateio de hoje
                                </p>
                                <p class="text-xs font-medium text-ink">
                                    {{ formatBrl(rateioAmount) }} combinados com {{ counterpartName }}
                                </p>
                            </div>
                        </div>
                        <span
                            class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-accent-deep"
                        >
                            <CheckCircle2 class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            Combinado
                        </span>
                    </div>

                    <!-- Submit + Skip -->
                    <div class="space-y-2.5">
                        <WeGoButton type="submit" size="lg" block :loading="reviewForm.processing">
                            Enviar avaliação
                        </WeGoButton>

                        <Link
                            :href="route('routines.index')"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl text-sm font-semibold text-ink-soft transition hover:text-primary"
                        >
                            Avaliar depois
                        </Link>
                    </div>
                </form>
            </template>

            <!-- Cancelled State -->
            <div v-else class="flex flex-col items-center py-6 text-center">
                <div
                    class="flex h-20 w-20 items-center justify-center rounded-full bg-pastel-rose text-danger"
                    aria-hidden="true"
                >
                    <XCircle class="h-9 w-9" :stroke-width="2" />
                </div>
                <h2 class="mt-5 font-display text-2xl font-extrabold text-ink">
                    Viagem cancelada
                </h2>
                <p class="mt-2 max-w-sm text-sm text-ink-soft">
                    Esta viagem foi cancelada.
                    <template v-if="Number(trip.pricing?.refund_amount_brl ?? 0) > 0">
                        Estorno integral registrado: {{ formatBrl(trip.pricing.refund_amount_brl) }}.
                    </template>
                </p>
                <div class="mt-7 w-full">
                    <Link :href="route('rides.index')" class="block w-full">
                        <WeGoButton size="lg" block>
                            Voltar para Minhas caronas
                        </WeGoButton>
                    </Link>
                </div>
            </div>
        </section>

        <WeGoConfirmModal
            :show="cancelModalOpen"
            tone="danger"
            title="Cancelar viagem?"
            :description="`Deseja cancelar a viagem das ${formattedDeparture} com ${counterpartName}?`"
            confirm-label="Sim, cancelar"
            cancel-label="Manter"
            :processing="processingAction"
            @confirm="confirmCancelTrip"
            @close="cancelModalOpen = false"
        />
    </AuthenticatedLayout>
</template>

<style scoped>
.wego-trip-map :deep(.leaflet-tile-pane) {
    filter: saturate(0.75) brightness(1.04) contrast(0.95);
}
</style>
