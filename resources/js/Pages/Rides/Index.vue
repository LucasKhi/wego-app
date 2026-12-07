<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import Modal from '@/Components/Modal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { generateIdempotencyKey } from '@/utils/idempotency';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Calendar,
    Car,
    Check,
    CheckCheck,
    CheckCircle2,
    Clock,
    MapPin,
    Phone,
    Star,
    X,
    XCircle,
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

function statusIconTileClass(status) {
    switch (status) {
        case 'accepted':
        case 'confirmed':
        case 'completed':
            return 'border-accent-deep/20 bg-pastel-sage text-accent-deep';
        case 'pending':
        case 'scheduled':
            return 'border-warn/20 bg-pastel-butter text-warn';
        default:
            return 'border-danger/20 bg-pastel-rose text-danger';
    }
}
</script>

<template>
    <Head title="Minhas Caronas" />

    <AuthenticatedLayout>
        <section class="space-y-5">
            <header>
                <h1 class="wego-display">Minhas Caronas</h1>
                <p class="wego-support mt-1">
                    Acompanhe solicitações recorrentes, confirme presença e gerencie suas próximas
                    viagens.
                </p>
            </header>

            <!-- Segmented Tabs (Subtle Liquid Glass, >= 48px touch targets) -->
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
                    Próximas viagens ({{ trips.length }})
                </button>
            </div>

            <!-- Requests Tab -->
            <div v-if="activeTab === 'requests'" role="tabpanel" class="space-y-4">
                <div
                    v-if="rideRequests.length === 0"
                    class="wego-card-calm border-dashed border-primary/30 px-6 py-10 text-center"
                >
                    <div
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                        aria-hidden="true"
                    >
                        <Car class="h-7 w-7" :stroke-width="2" />
                    </div>
                    <h2 class="wego-title mt-4">Nenhuma solicitação por enquanto</h2>
                    <p class="wego-support mx-auto mt-1.5">
                        Quando você solicitar ou receber um pedido de carona compatível, ele
                        aparecerá aqui.
                    </p>
                </div>

                <article
                    v-for="req in rideRequests"
                    :key="req.id"
                    class="wego-card-calm wego-interactive-lift min-w-0 p-4 sm:p-5"
                >
                    <div class="flex items-start gap-3.5">
                        <!-- Large 48x48 status icon tile -->
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
                            :class="statusIconTileClass(req.status)"
                            aria-hidden="true"
                        >
                            <CheckCircle2
                                v-if="req.status === 'accepted'"
                                class="h-6 w-6"
                                :stroke-width="2"
                            />
                            <Clock
                                v-else-if="req.status === 'pending'"
                                class="h-6 w-6"
                                :stroke-width="2"
                            />
                            <XCircle v-else class="h-6 w-6" :stroke-width="2" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <WeGoBadgeStatus
                                    size="sm"
                                    :tone="statusBadgeTone(req.status)"
                                    :label="req.status_label"
                                />

                                <span
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-pastel-lavender px-3 py-1 text-xs font-bold text-primary-deep"
                                >
                                    <Clock
                                        class="h-3.5 w-3.5 text-primary"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    {{ req.driver_routine.departure_time }}
                                </span>
                            </div>

                            <h2 class="mt-2 truncate font-display text-base font-extrabold text-ink">
                                {{
                                    req.is_driver
                                        ? req.passenger_routine.user?.name
                                        : req.driver_routine.user?.name
                                }}
                            </h2>
                            <p class="mt-0.5 font-body text-xs text-ink-soft">
                                {{ req.is_driver ? 'Passageiro(a)' : 'Motorista' }} ·
                                <strong class="font-bold text-ink">
                                    {{ formatBrl(req.estimated_cost_split) }}
                                </strong>
                                /viagem
                            </p>
                        </div>
                    </div>

                    <div
                        class="mt-4 space-y-2 rounded-wego-input border border-line/90 bg-surface p-3.5 text-xs"
                    >
                        <div class="flex min-w-0 items-start gap-2 font-semibold text-ink">
                            <MapPin
                                class="mt-0.5 h-4 w-4 shrink-0 text-primary"
                                :stroke-width="2"
                                aria-hidden="true"
                            />
                            <span class="break-words">{{ req.meeting_point_label }}</span>
                        </div>
                        <div class="pl-6 text-xs text-ink-soft">
                            Destino:
                            <span class="font-semibold text-ink">
                                {{ req.driver_routine.destination_label }}
                            </span>
                        </div>

                        <!-- Contact & Vehicle Plate revealed ONLY after server confirms ACCEPTED -->
                        <div
                            v-if="req.status === 'accepted'"
                            class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line pt-2.5 text-xs font-bold text-primary-deep"
                        >
                            <span
                                v-if="req.driver_routine.vehicle?.plate"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Car class="h-4 w-4 text-primary" :stroke-width="2" aria-hidden="true" />
                                {{ req.driver_routine.vehicle.model }}
                                ({{ req.driver_routine.vehicle.plate }})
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

                    <div class="mt-3.5">
                        <DayChips :days="req.selected_days" :options="dayOptions" compact />
                    </div>

                    <!-- Tactile Actions (>= 44px-48px touch targets) -->
                    <div
                        v-if="req.can_respond || req.can_cancel"
                        class="mt-4 flex flex-col gap-2.5 border-t border-line pt-4 sm:flex-row"
                    >
                        <WeGoButton
                            v-if="req.can_respond"
                            variant="accent"
                            size="md"
                            class="flex-1"
                            @click="respondRequest(req.id, 'accept')"
                        >
                            <Check class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            Aceitar solicitação
                        </WeGoButton>

                        <WeGoButton
                            v-if="req.can_respond"
                            variant="danger"
                            size="md"
                            class="flex-1"
                            @click="respondRequest(req.id, 'reject')"
                        >
                            <X class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            Recusar
                        </WeGoButton>

                        <WeGoButton
                            v-if="req.can_cancel && !req.can_respond"
                            variant="danger"
                            size="md"
                            block
                            @click="respondRequest(req.id, 'cancel')"
                        >
                            Cancelar combinação
                        </WeGoButton>
                    </div>
                </article>
            </div>

            <!-- Trips Tab -->
            <div v-else role="tabpanel" class="space-y-4">
                <div
                    v-if="trips.length === 0"
                    class="wego-card-calm border-dashed border-primary/30 px-6 py-10 text-center"
                >
                    <div
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-sky-ink/15 bg-pastel-sky text-sky-ink shadow-sm"
                        aria-hidden="true"
                    >
                        <Calendar class="h-7 w-7" :stroke-width="2" />
                    </div>
                    <h2 class="wego-title mt-4">Nenhuma viagem agendada</h2>
                    <p class="wego-support mx-auto mt-1.5">
                        Assim que uma solicitação for aceita, as viagens dos próximos 14 dias serão
                        geradas automaticamente aqui.
                    </p>
                </div>

                <article
                    v-for="trip in trips"
                    :key="trip.id"
                    class="wego-card-calm wego-interactive-lift min-w-0 p-4 sm:p-5"
                >
                    <div class="flex items-start gap-3.5">
                        <!-- Large 48x48 status icon tile -->
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
                            :class="statusIconTileClass(trip.status)"
                            aria-hidden="true"
                        >
                            <CheckCircle2
                                v-if="trip.status === 'confirmed' || trip.status === 'completed'"
                                class="h-6 w-6"
                                :stroke-width="2"
                            />
                            <Calendar
                                v-else-if="trip.status === 'scheduled'"
                                class="h-6 w-6"
                                :stroke-width="2"
                            />
                            <XCircle v-else class="h-6 w-6" :stroke-width="2" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-ink">
                                        <Calendar
                                            class="h-3.5 w-3.5 text-primary"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        {{ trip.scheduled_date }}
                                    </span>
                                    <span
                                        class="rounded-full bg-pastel-lavender px-2.5 py-0.5 text-xs font-bold text-primary-deep"
                                    >
                                        {{ trip.departure_time }}
                                    </span>
                                </div>

                                <WeGoBadgeStatus
                                    size="sm"
                                    :tone="statusBadgeTone(trip.status)"
                                    :label="trip.status_label"
                                />
                            </div>

                            <p class="mt-1.5 text-sm text-ink-soft">
                                Com
                                <strong class="font-bold text-ink">
                                    {{ trip.counterpart?.name }}
                                </strong>
                            </p>
                        </div>
                    </div>

                    <div
                        class="mt-3.5 flex min-w-0 items-start gap-2 rounded-wego-input border border-line/80 bg-surface px-3.5 py-2.5 text-xs font-medium text-ink"
                    >
                        <MapPin
                            class="mt-0.5 h-4 w-4 shrink-0 text-primary"
                            :stroke-width="2"
                            aria-hidden="true"
                        />
                        <span class="break-words">
                            {{ trip.meeting_point_label }} → {{ trip.destination_label }}
                        </span>
                    </div>

                    <!-- Dual Confirmation Status -->
                    <div class="mt-3.5 flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span
                            class="inline-flex min-h-[28px] items-center gap-1.5 rounded-full border px-3 py-1"
                            :class="
                                trip.driver_confirmed
                                    ? 'border-accent-deep/25 bg-pastel-sage text-accent-deep'
                                    : 'border-line bg-surface text-ink-soft'
                            "
                        >
                            <Check class="h-3.5 w-3.5" :stroke-width="2.2" aria-hidden="true" />
                            Motorista {{ trip.driver_confirmed ? 'confirmou' : 'pendente' }}
                        </span>
                        <span
                            class="inline-flex min-h-[28px] items-center gap-1.5 rounded-full border px-3 py-1"
                            :class="
                                trip.passenger_confirmed
                                    ? 'border-accent-deep/25 bg-pastel-sage text-accent-deep'
                                    : 'border-line bg-surface text-ink-soft'
                            "
                        >
                            <Check class="h-3.5 w-3.5" :stroke-width="2.2" aria-hidden="true" />
                            Passageiro {{ trip.passenger_confirmed ? 'confirmou' : 'pendente' }}
                        </span>
                    </div>

                    <!-- Trip Actions (>= 44px-48px tactile controls) -->
                    <div class="mt-4 flex flex-wrap items-center gap-2.5 border-t border-line pt-4">
                        <WeGoButton
                            v-if="trip.can_confirm && !trip.my_confirmed"
                            variant="primary"
                            size="sm"
                            class="min-w-[160px] flex-1"
                            @click="tripAction(trip.id, 'confirm')"
                        >
                            <CheckCheck class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                            Confirmar presença
                        </WeGoButton>

                        <WeGoButton
                            v-if="trip.can_complete"
                            variant="accent"
                            size="sm"
                            class="min-w-[150px] flex-1"
                            @click="tripAction(trip.id, 'complete')"
                        >
                            Concluir viagem
                        </WeGoButton>

                        <button
                            v-if="trip.can_review"
                            type="button"
                            @click="openReviewModal(trip)"
                            class="inline-flex min-h-[44px] touch-manipulation items-center justify-center gap-1.5 rounded-wego-btn border border-warn/30 bg-pastel-butter px-4 py-2 text-xs font-bold text-amber-900 shadow-wego-card transition hover:border-warn/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-warn/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas active:scale-[0.985]"
                        >
                            <Star class="h-4 w-4 fill-wego-star text-wego-star" aria-hidden="true" />
                            Avaliar viagem
                        </button>

                        <WeGoButton
                            v-if="trip.can_cancel"
                            variant="secondary"
                            size="sm"
                            @click="tripAction(trip.id, 'cancel')"
                        >
                            Cancelar
                        </WeGoButton>

                        <button
                            type="button"
                            @click="openReportModal(trip)"
                            class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-wego-btn border border-line bg-white text-ink-soft transition hover:border-danger/40 hover:bg-pastel-rose hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            title="Relatar ocorrência de segurança"
                            aria-label="Relatar ocorrência de segurança"
                        >
                            <AlertTriangle class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                        </button>
                    </div>
                </article>
            </div>
        </section>

        <!-- Review Modal (Mobile Bottom Sheet -> Centered Liquid Glass Dialog via Modal.vue) -->
        <Modal
            :show="Boolean(reviewingTrip)"
            max-width="md"
            :title="
                reviewingTrip
                    ? `Avaliar viagem com ${reviewingTrip.counterpart?.name}`
                    : 'Avaliar viagem'
            "
            @close="closeReviewModal"
        >
            <form v-if="reviewingTrip" @submit.prevent="submitReview" class="space-y-5 p-5 sm:p-6">
                <p class="wego-support">
                    Sua avaliação fortalece a confiança e o cuidado mútuo na comunidade WeGo.
                </p>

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
                        :aria-label="`Avaliar com ${n} ${n === 1 ? 'estrela' : 'estrelas'}`"
                        :aria-pressed="reviewForm.rating === n"
                        class="inline-flex h-12 w-12 touch-manipulation items-center justify-center rounded-2xl border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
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
                        placeholder="Conte como foi a pontualidade, comunicação e trajeto..."
                        class="mt-1.5 w-full rounded-wego-input border border-line bg-surface px-4 py-3 text-base text-ink placeholder:text-ink-soft/75 transition focus:border-primary focus:bg-wego-bg focus:outline-none focus:ring-2 focus:ring-primary/20"
                    />
                    <p v-if="reviewForm.errors.comment" role="alert" class="mt-1.5 text-xs font-semibold text-danger">
                        {{ reviewForm.errors.comment }}
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row">
                    <WeGoButton variant="secondary" block @click="closeReviewModal">
                        Fechar
                    </WeGoButton>
                    <WeGoButton type="submit" block :loading="reviewForm.processing">
                        Enviar avaliação
                    </WeGoButton>
                </div>
            </form>
        </Modal>

        <!-- Incident Report Modal (Mobile Bottom Sheet -> Centered Liquid Glass Dialog via Modal.vue) -->
        <Modal
            :show="Boolean(reportingTrip)"
            max-width="md"
            title="Relatar ocorrência de segurança"
            @close="closeReportModal"
        >
            <form
                v-if="reportingTrip"
                @submit.prevent="submitIncident"
                class="space-y-4 p-5 sm:p-6"
            >
                <p class="wego-support">
                    O relato é confidencial e analisado pela equipe de moderação do WeGo.
                </p>

                <WeGoInfoBanner
                    v-if="incidentForm.errors.reported_user_id"
                    tone="danger"
                    :description="incidentForm.errors.reported_user_id"
                />

                <div>
                    <label for="incident-category" class="wego-label block">
                        Categoria da ocorrência
                    </label>
                    <select
                        id="incident-category"
                        v-model="incidentForm.category"
                        class="mt-1.5 min-h-[48px] w-full rounded-wego-input border border-line bg-surface px-4 text-base text-ink transition focus:border-primary focus:bg-wego-bg focus:outline-none focus:ring-2 focus:ring-primary/20"
                    >
                        <option value="no_show">Não comparecimento (No-show)</option>
                        <option value="safety">Segurança no trajeto</option>
                        <option value="conduct">Conduta inadequada</option>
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
                    <label for="incident-description" class="wego-label block">
                        Descrição do ocorrido
                    </label>
                    <textarea
                        id="incident-description"
                        v-model="incidentForm.description"
                        rows="3"
                        required
                        minlength="10"
                        placeholder="Descreva o ocorrido com detalhes (mínimo de 10 caracteres)..."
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

                <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row">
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
        </Modal>
    </AuthenticatedLayout>
</template>
