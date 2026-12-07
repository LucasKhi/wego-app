<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { generateIdempotencyKey } from '@/utils/idempotency';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Calendar,
    Car,
    Check,
    CheckCheck,
    Clock,
    MapPin,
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

function respondRequest(requestId, decision) {
    router.post(
        route('ride-requests.respond', requestId),
        { decision },
        {
            headers: {
                'Idempotency-Key': generateIdempotencyKey(`resp_${requestId}_${decision}`),
            },
            preserveScroll: true,
        },
    );
}

function tripAction(tripId, actionName) {
    const routeName = `ride-trips.${actionName}`;
    router.post(
        route(routeName, tripId),
        {},
        {
            headers: {
                'Idempotency-Key': generateIdempotencyKey(`trip_${tripId}_${actionName}`),
            },
            preserveScroll: true,
        },
    );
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
    return Number(value).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

function statusBadgeTone(status) {
    switch (status) {
        case 'accepted':
        case 'confirmed':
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
    <Head title="Minhas Caronas" />

    <AuthenticatedLayout>
        <section class="space-y-5">
            <header>
                <h1 class="wego-display">Minhas Caronas</h1>
                <p class="mt-1 font-body text-sm text-ink-soft">
                    Acompanhe solicitações recorrentes, confirme presença e gerencie suas próximas viagens.
                </p>
            </header>

            <!-- Segmented Tabs -->
            <div
                role="tablist"
                aria-label="Seções de caronas"
                class="grid grid-cols-2 gap-1 rounded-wego-card border border-line bg-wego-bg p-1 shadow-wego-card"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'requests'"
                    @click="activeTab = 'requests'"
                    class="rounded-wego-input py-2.5 text-xs font-bold transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="
                        activeTab === 'requests'
                            ? 'bg-primary text-white shadow-sm'
                            : 'text-ink-soft hover:bg-surface hover:text-ink'
                    "
                >
                    Solicitações ({{ rideRequests.length }})
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'trips'"
                    @click="activeTab = 'trips'"
                    class="rounded-wego-input py-2.5 text-xs font-bold transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="
                        activeTab === 'trips'
                            ? 'bg-primary text-white shadow-sm'
                            : 'text-ink-soft hover:bg-surface hover:text-ink'
                    "
                >
                    Próximas viagens ({{ trips.length }})
                </button>
            </div>

            <!-- Requests Tab -->
            <div v-if="activeTab === 'requests'" role="tabpanel" class="space-y-3.5">
                <div
                    v-if="rideRequests.length === 0"
                    class="rounded-wego-card border border-dashed border-primary/30 bg-wego-bg p-8 text-center shadow-wego-card"
                >
                    <p class="font-display text-base font-extrabold text-ink">
                        Nenhuma solicitação por enquanto
                    </p>
                    <p class="mt-1 font-body text-xs text-ink-soft">
                        Quando você solicitar ou receber um pedido de carona compatível, ele aparecerá aqui.
                    </p>
                </div>

                <article
                    v-for="req in rideRequests"
                    :key="req.id"
                    class="rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card transition hover:border-primary/25 sm:p-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <WeGoBadgeStatus
                                :tone="statusBadgeTone(req.status)"
                                :label="req.status_label"
                            />
                            <h2 class="mt-2 truncate font-display text-base font-extrabold text-ink">
                                {{
                                    req.is_driver
                                        ? req.passenger_routine.user?.name
                                        : req.driver_routine.user?.name
                                }}
                            </h2>
                            <p class="mt-0.5 font-body text-xs text-ink-soft">
                                {{ req.is_driver ? 'Passageiro(a)' : 'Motorista' }} ·
                                <strong class="font-semibold text-ink">
                                    {{ formatBrl(req.estimated_cost_split) }}
                                </strong>
                                /viagem
                            </p>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-primary-tint px-3 py-1 text-xs font-bold text-primary-deep"
                        >
                            <Clock class="h-3.5 w-3.5 text-primary" aria-hidden="true" />
                            {{ req.driver_routine.departure_time }}
                        </span>
                    </div>

                    <div class="mt-3.5 space-y-2 rounded-wego-input border border-line/80 bg-surface p-3.5 text-xs">
                        <div class="flex items-start gap-2 font-medium text-ink">
                            <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-primary" aria-hidden="true" />
                            <span>{{ req.meeting_point_label }}</span>
                        </div>
                        <div class="pl-6 text-xs text-ink-soft">
                            Destino: <span class="font-medium text-ink">{{ req.driver_routine.destination_label }}</span>
                        </div>

                        <!-- Contact & Vehicle Plate revealed ONLY after server confirms ACCEPTED -->
                        <div
                            v-if="req.status === 'accepted'"
                            class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line pt-2.5 text-xs font-semibold text-primary-deep"
                        >
                            <span
                                v-if="req.driver_routine.vehicle?.plate"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Car class="h-4 w-4 text-primary" aria-hidden="true" />
                                {{ req.driver_routine.vehicle.model }} ({{ req.driver_routine.vehicle.plate }})
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <Phone class="h-4 w-4 text-accent-deep" aria-hidden="true" />
                                {{
                                    req.is_driver
                                        ? req.passenger_routine.user?.phone
                                        : req.driver_routine.user?.phone
                                }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3.5">
                        <DayChips :days="req.selected_days" :options="dayOptions" compact />
                    </div>

                    <!-- Actions -->
                    <div
                        v-if="req.can_respond || req.can_cancel"
                        class="mt-4 flex flex-wrap gap-2.5 border-t border-line pt-3.5"
                    >
                        <button
                            v-if="req.can_respond"
                            type="button"
                            @click="respondRequest(req.id, 'accept')"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-wego-btn bg-accent px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-accent-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/60 focus-visible:ring-offset-2"
                        >
                            <Check class="h-4 w-4" aria-hidden="true" />
                            Aceitar solicitação
                        </button>
                        <button
                            v-if="req.can_respond"
                            type="button"
                            @click="respondRequest(req.id, 'reject')"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-wego-btn border border-line bg-wego-bg px-4 py-2.5 text-xs font-bold text-ink transition hover:border-danger/40 hover:bg-danger-tint hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/40 focus-visible:ring-offset-2"
                        >
                            <X class="h-4 w-4" aria-hidden="true" />
                            Recusar
                        </button>
                        <button
                            v-if="req.can_cancel && !req.can_respond"
                            type="button"
                            @click="respondRequest(req.id, 'cancel')"
                            class="w-full rounded-wego-btn border border-danger/30 bg-danger-tint px-4 py-2.5 text-xs font-bold text-danger transition hover:bg-danger hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50 focus-visible:ring-offset-2"
                        >
                            Cancelar combinação
                        </button>
                    </div>
                </article>
            </div>

            <!-- Trips Tab -->
            <div v-else role="tabpanel" class="space-y-3.5">
                <div
                    v-if="trips.length === 0"
                    class="rounded-wego-card border border-dashed border-primary/30 bg-wego-bg p-8 text-center shadow-wego-card"
                >
                    <p class="font-display text-base font-extrabold text-ink">
                        Nenhuma viagem agendada
                    </p>
                    <p class="mt-1 font-body text-xs text-ink-soft">
                        Assim que uma solicitação for aceita, as viagens dos próximos 14 dias serão geradas automaticamente aqui.
                    </p>
                </div>

                <article
                    v-for="trip in trips"
                    :key="trip.id"
                    class="rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card transition hover:border-primary/25 sm:p-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-ink">
                                    <Calendar class="h-3.5 w-3.5 text-primary" aria-hidden="true" />
                                    {{ trip.scheduled_date }}
                                </span>
                                <span
                                    class="rounded-full bg-primary-tint px-2.5 py-0.5 text-xs font-bold text-primary-deep"
                                >
                                    {{ trip.departure_time }}
                                </span>
                            </div>
                            <p class="mt-1.5 text-sm text-ink-soft">
                                Com <strong class="font-bold text-ink">{{ trip.counterpart?.name }}</strong>
                            </p>
                        </div>

                        <WeGoBadgeStatus
                            :tone="statusBadgeTone(trip.status)"
                            :label="trip.status_label"
                        />
                    </div>

                    <div class="mt-3 flex items-start gap-2 rounded-wego-input bg-surface px-3 py-2.5 text-xs text-ink">
                        <MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary" aria-hidden="true" />
                        <span>{{ trip.meeting_point_label }} → {{ trip.destination_label }}</span>
                    </div>

                    <!-- Dual Confirmation Status -->
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1"
                            :class="
                                trip.driver_confirmed
                                    ? 'border-accent/30 bg-accent-tint text-accent-deep'
                                    : 'border-line bg-surface text-ink-soft'
                            "
                        >
                            <Check class="h-3.5 w-3.5" aria-hidden="true" />
                            Motorista {{ trip.driver_confirmed ? 'confirmou' : 'pendente' }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1"
                            :class="
                                trip.passenger_confirmed
                                    ? 'border-accent/30 bg-accent-tint text-accent-deep'
                                    : 'border-line bg-surface text-ink-soft'
                            "
                        >
                            <Check class="h-3.5 w-3.5" aria-hidden="true" />
                            Passageiro {{ trip.passenger_confirmed ? 'confirmou' : 'pendente' }}
                        </span>
                    </div>

                    <!-- Trip Actions -->
                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-3.5">
                        <button
                            v-if="trip.can_confirm && !trip.my_confirmed"
                            type="button"
                            @click="tripAction(trip.id, 'confirm')"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-wego-btn bg-primary px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                        >
                            <CheckCheck class="h-4 w-4" aria-hidden="true" />
                            Confirmar presença
                        </button>

                        <button
                            v-if="trip.can_complete"
                            type="button"
                            @click="tripAction(trip.id, 'complete')"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-wego-btn bg-accent px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-accent-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/50 focus-visible:ring-offset-2"
                        >
                            Concluir viagem
                        </button>

                        <button
                            v-if="trip.can_review"
                            type="button"
                            @click="openReviewModal(trip)"
                            class="inline-flex items-center gap-1.5 rounded-wego-btn border border-warn/30 bg-warn-tint px-3.5 py-2.5 text-xs font-bold text-amber-900 transition hover:bg-amber-200/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-warn/50 focus-visible:ring-offset-2"
                        >
                            <Star class="h-3.5 w-3.5" aria-hidden="true" />
                            Avaliar viagem
                        </button>

                        <button
                            v-if="trip.can_cancel"
                            type="button"
                            @click="tripAction(trip.id, 'cancel')"
                            class="rounded-wego-btn border border-line bg-wego-bg px-3.5 py-2.5 text-xs font-semibold text-ink transition hover:border-danger/30 hover:bg-danger-tint hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/40 focus-visible:ring-offset-2"
                        >
                            Cancelar
                        </button>

                        <button
                            type="button"
                            @click="openReportModal(trip)"
                            class="rounded-wego-btn border border-line bg-wego-bg p-2.5 text-ink-soft transition hover:border-danger/30 hover:bg-danger-tint hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/40 focus-visible:ring-offset-2"
                            title="Relatar ocorrência de segurança"
                            aria-label="Relatar ocorrência de segurança"
                        >
                            <AlertTriangle class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>
                </article>
            </div>
        </section>

        <!-- Review Modal -->
        <div
            v-if="reviewingTrip"
            role="dialog"
            aria-modal="true"
            aria-labelledby="review-modal-title"
            class="fixed inset-0 z-50 flex items-end justify-center bg-ink/55 p-4 backdrop-blur-sm md:items-center"
            @click.self="closeReviewModal"
        >
            <form
                @submit.prevent="submitReview"
                class="w-full max-w-md space-y-4 rounded-wego-showcase border border-line bg-wego-bg p-6 shadow-xl"
            >
                <div>
                    <h3 id="review-modal-title" class="font-display text-lg font-extrabold text-ink">
                        Avaliar viagem com {{ reviewingTrip.counterpart?.name }}
                    </h3>
                    <p class="mt-1 text-xs text-ink-soft">
                        Sua avaliação fortalece a confiança na comunidade WeGo.
                    </p>
                </div>

                <div class="flex justify-center gap-1.5 py-1" role="radiogroup" aria-label="Nota da viagem">
                    <button
                        v-for="n in 5"
                        :key="n"
                        type="button"
                        @click="reviewForm.rating = n"
                        :aria-label="`Avaliar com ${n} ${n === 1 ? 'estrela' : 'estrelas'}`"
                        :aria-pressed="reviewForm.rating === n"
                        class="rounded-xl p-2 transition hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    >
                        <Star
                            class="h-8 w-8 transition"
                            :class="
                                n <= reviewForm.rating
                                    ? 'fill-wego-star text-wego-star'
                                    : 'text-line hover:text-wego-star/60'
                            "
                        />
                    </button>
                </div>
                <p v-if="reviewForm.errors.rating" class="text-center text-xs font-semibold text-danger">
                    {{ reviewForm.errors.rating }}
                </p>

                <div>
                    <label for="review-comment" class="block text-xs font-semibold text-ink">
                        Comentário (opcional)
                    </label>
                    <textarea
                        id="review-comment"
                        v-model="reviewForm.comment"
                        rows="3"
                        placeholder="Conte como foi a pontualidade, comunicação e trajeto..."
                        class="mt-1.5 w-full rounded-wego-input border border-line bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/80 transition focus:border-primary focus:bg-wego-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/25"
                    />
                    <p v-if="reviewForm.errors.comment" class="mt-1 text-xs font-semibold text-danger">
                        {{ reviewForm.errors.comment }}
                    </p>
                </div>

                <div class="flex gap-2.5 pt-1">
                    <WeGoButton variant="secondary" block @click="closeReviewModal">
                        Fechar
                    </WeGoButton>
                    <WeGoButton type="submit" block :loading="reviewForm.processing">
                        Enviar avaliação
                    </WeGoButton>
                </div>
            </form>
        </div>

        <!-- Incident Report Modal -->
        <div
            v-if="reportingTrip"
            role="dialog"
            aria-modal="true"
            aria-labelledby="incident-modal-title"
            class="fixed inset-0 z-50 flex items-end justify-center bg-ink/55 p-4 backdrop-blur-sm md:items-center"
            @click.self="closeReportModal"
        >
            <form
                @submit.prevent="submitIncident"
                class="w-full max-w-md space-y-4 rounded-wego-showcase border border-line bg-wego-bg p-6 shadow-xl"
            >
                <div>
                    <h3 id="incident-modal-title" class="font-display text-lg font-extrabold text-ink">
                        Relatar ocorrência de segurança
                    </h3>
                    <p class="mt-1 text-xs text-ink-soft">
                        O relato é confidencial e analisado pela equipe de moderação do WeGo.
                    </p>
                </div>

                <WeGoInfoBanner
                    v-if="incidentForm.errors.reported_user_id"
                    tone="danger"
                    :description="incidentForm.errors.reported_user_id"
                />

                <div>
                    <label for="incident-category" class="block text-xs font-semibold text-ink">
                        Categoria da ocorrência
                    </label>
                    <select
                        id="incident-category"
                        v-model="incidentForm.category"
                        class="mt-1.5 h-[44px] w-full rounded-wego-input border border-line bg-surface px-3.5 text-sm text-ink transition focus:border-primary focus:bg-wego-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/25"
                    >
                        <option value="no_show">Não comparecimento (No-show)</option>
                        <option value="safety">Segurança no trajeto</option>
                        <option value="conduct">Conduta inadequada</option>
                        <option value="route_deviation">Desvio de rota</option>
                        <option value="other">Outro</option>
                    </select>
                    <p v-if="incidentForm.errors.category" class="mt-1 text-xs font-semibold text-danger">
                        {{ incidentForm.errors.category }}
                    </p>
                </div>

                <div>
                    <label for="incident-description" class="block text-xs font-semibold text-ink">
                        Descrição do ocorrido
                    </label>
                    <textarea
                        id="incident-description"
                        v-model="incidentForm.description"
                        rows="3"
                        required
                        minlength="10"
                        placeholder="Descreva o ocorrido com detalhes (mínimo de 10 caracteres)..."
                        class="mt-1.5 w-full rounded-wego-input border border-line bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/80 transition focus:border-primary focus:bg-wego-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/25"
                    />
                    <p v-if="incidentForm.errors.description" class="mt-1 text-xs font-semibold text-danger">
                        {{ incidentForm.errors.description }}
                    </p>
                </div>

                <div class="flex gap-2.5 pt-1">
                    <WeGoButton variant="secondary" block @click="closeReportModal">
                        Cancelar
                    </WeGoButton>
                    <WeGoButton
                        type="submit"
                        variant="danger"
                        block
                        :loading="incidentForm.processing"
                    >
                        Registrar relato
                    </WeGoButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
