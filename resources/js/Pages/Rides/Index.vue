<script setup>
import DayChips from '@/Components/DayChips.vue';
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
    reviewForm.ride_trip_id = trip.id;
    reviewForm.rating = 5;
    reviewForm.comment = '';
}

function submitReview() {
    reviewForm.post(route('reviews.store'), {
        preserveScroll: true,
        onSuccess: () => {
            reviewingTrip.value = null;
        },
    });
}

function openReportModal(trip) {
    reportingTrip.value = trip;
    incidentForm.ride_trip_id = trip.id;
    incidentForm.reported_user_id = trip.counterpart?.id ?? null;
    incidentForm.category = 'no_show';
    incidentForm.description = '';
}

function submitIncident() {
    incidentForm.post(route('incidents.store'), {
        preserveScroll: true,
        onSuccess: () => {
            reportingTrip.value = null;
        },
    });
}

function formatBrl(value) {
    return Number(value).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

function statusPillClass(status) {
    switch (status) {
        case 'accepted':
        case 'confirmed':
        case 'completed':
            return 'bg-emerald-50 text-emerald-700';
        case 'pending':
        case 'scheduled':
            return 'bg-amber-50 text-amber-700';
        default:
            return 'bg-slate-100 text-slate-600';
    }
}
</script>

<template>
    <Head title="Caronas Agendadas" />

    <AuthenticatedLayout>
        <section class="space-y-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Caronas Agendadas</h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Gerencie solicitações recorrentes e confirme presença nas próximas viagens.
                </p>
            </div>

            <!-- Segmented Tabs -->
            <div class="grid grid-cols-2 rounded-2xl bg-slate-200/70 p-1 text-xs font-bold">
                <button
                    type="button"
                    @click="activeTab = 'requests'"
                    class="rounded-xl py-2 transition"
                    :class="
                        activeTab === 'requests'
                            ? 'bg-white text-teal-800 shadow-sm'
                            : 'text-slate-600 hover:text-slate-900'
                    "
                >
                    Solicitações ({{ rideRequests.length }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'trips'"
                    class="rounded-xl py-2 transition"
                    :class="
                        activeTab === 'trips'
                            ? 'bg-white text-teal-800 shadow-sm'
                            : 'text-slate-600 hover:text-slate-900'
                    "
                >
                    Próximas viagens ({{ trips.length }})
                </button>
            </div>

            <!-- Requests Tab -->
            <div v-if="activeTab === 'requests'" class="space-y-3">
                <div
                    v-if="rideRequests.length === 0"
                    class="rounded-3xl border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500"
                >
                    Você ainda não possui solicitações de carona.
                </div>

                <article
                    v-for="req in rideRequests"
                    :key="req.id"
                    class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span
                                class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                :class="statusPillClass(req.status)"
                            >
                                {{ req.status_label }}
                            </span>
                            <h2 class="mt-1.5 text-sm font-bold text-slate-900">
                                {{
                                    req.is_driver
                                        ? req.passenger_routine.user?.name
                                        : req.driver_routine.user?.name
                                }}
                            </h2>
                            <p class="text-[11px] text-slate-500">
                                {{ req.is_driver ? 'Passageiro(a)' : 'Motorista' }} ·
                                {{ formatBrl(req.estimated_cost_split) }}/viagem
                            </p>
                        </div>

                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700">
                            <Clock class="h-3.5 w-3.5 text-teal-700" />
                            {{ req.driver_routine.departure_time }}
                        </span>
                    </div>

                    <div class="mt-3 space-y-1.5 rounded-2xl bg-slate-50 p-3 text-xs">
                        <div class="flex items-start gap-1.5 text-slate-700">
                            <MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0 text-teal-700" />
                            <span>{{ req.meeting_point_label }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500">
                            Destino: {{ req.driver_routine.destination_label }}
                        </div>

                        <!-- Contact & Vehicle Plate revealed ONLY after server confirms ACCEPTED -->
                        <div
                            v-if="req.status === 'accepted'"
                            class="mt-2 flex flex-wrap items-center gap-3 border-t border-slate-200/70 pt-2 text-[11px] font-semibold text-teal-900"
                        >
                            <span
                                v-if="req.driver_routine.vehicle?.plate"
                                class="inline-flex items-center gap-1"
                            >
                                <Car class="h-3.5 w-3.5 text-teal-700" />
                                {{ req.driver_routine.vehicle.model }} ({{ req.driver_routine.vehicle.plate }})
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <Phone class="h-3.5 w-3.5 text-teal-700" />
                                {{
                                    req.is_driver
                                        ? req.passenger_routine.user?.phone
                                        : req.driver_routine.user?.phone
                                }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3">
                        <DayChips :days="req.selected_days" :options="dayOptions" compact />
                    </div>

                    <!-- Actions -->
                    <div
                        v-if="req.can_respond || req.can_cancel"
                        class="mt-4 flex gap-2 border-t border-slate-100 pt-3"
                    >
                        <button
                            v-if="req.can_respond"
                            type="button"
                            @click="respondRequest(req.id, 'accept')"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-teal-700 py-2.5 text-xs font-bold text-white transition hover:bg-teal-800"
                        >
                            <Check class="h-4 w-4" />
                            Aceitar
                        </button>
                        <button
                            v-if="req.can_respond"
                            type="button"
                            @click="respondRequest(req.id, 'reject')"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50"
                        >
                            <X class="h-4 w-4" />
                            Recusar
                        </button>
                        <button
                            v-if="req.can_cancel && !req.can_respond"
                            type="button"
                            @click="respondRequest(req.id, 'cancel')"
                            class="w-full rounded-xl border border-rose-200 bg-rose-50 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100"
                        >
                            Cancelar combinação
                        </button>
                    </div>
                </article>
            </div>

            <!-- Trips Tab -->
            <div v-else class="space-y-3">
                <div
                    v-if="trips.length === 0"
                    class="rounded-3xl border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500"
                >
                    Assim que uma solicitação for aceita, as viagens dos próximos 14 dias aparecerão aqui.
                </div>

                <article
                    v-for="trip in trips"
                    :key="trip.id"
                    class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1 text-xs font-bold text-slate-900">
                                    <Calendar class="h-3.5 w-3.5 text-teal-700" />
                                    {{ trip.scheduled_date }}
                                </span>
                                <span class="text-xs font-semibold text-teal-700">
                                    {{ trip.departure_time }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-600">
                                Com <strong class="text-slate-900">{{ trip.counterpart?.name }}</strong>
                            </p>
                        </div>

                        <span
                            class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                            :class="statusPillClass(trip.status)"
                        >
                            {{ trip.status_label }}
                        </span>
                    </div>

                    <p class="mt-2 text-xs text-slate-500">
                        {{ trip.meeting_point_label }} → {{ trip.destination_label }}
                    </p>

                    <!-- Dual Confirmation Status -->
                    <div class="mt-3 flex items-center gap-2 text-[11px] font-semibold">
                        <span
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1"
                            :class="
                                trip.driver_confirmed
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'bg-slate-100 text-slate-500'
                            "
                        >
                            <Check class="h-3 w-3" />
                            Motorista {{ trip.driver_confirmed ? 'confirmou' : 'pendente' }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1"
                            :class="
                                trip.passenger_confirmed
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'bg-slate-100 text-slate-500'
                            "
                        >
                            <Check class="h-3 w-3" />
                            Passageiro {{ trip.passenger_confirmed ? 'confirmou' : 'pendente' }}
                        </span>
                    </div>

                    <!-- Trip Actions -->
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                        <button
                            v-if="trip.can_confirm && !trip.my_confirmed"
                            type="button"
                            @click="tripAction(trip.id, 'confirm')"
                            class="inline-flex flex-1 items-center justify-center gap-1 rounded-xl bg-teal-700 px-3 py-2 text-xs font-bold text-white"
                        >
                            <CheckCheck class="h-4 w-4" />
                            Confirmar presença
                        </button>

                        <button
                            v-if="trip.can_complete"
                            type="button"
                            @click="tripAction(trip.id, 'complete')"
                            class="inline-flex flex-1 items-center justify-center gap-1 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white"
                        >
                            Concluir viagem
                        </button>

                        <button
                            v-if="trip.can_review"
                            type="button"
                            @click="openReviewModal(trip)"
                            class="inline-flex items-center gap-1 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800"
                        >
                            <Star class="h-3.5 w-3.5" />
                            Avaliar
                        </button>

                        <button
                            v-if="trip.can_cancel"
                            type="button"
                            @click="tripAction(trip.id, 'cancel')"
                            class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-700"
                        >
                            Cancelar
                        </button>

                        <button
                            type="button"
                            @click="openReportModal(trip)"
                            class="rounded-xl border border-slate-200 p-2 text-slate-400 hover:border-rose-200 hover:text-rose-600"
                            title="Relatar incidente de segurança"
                        >
                            <AlertTriangle class="h-4 w-4" />
                        </button>
                    </div>
                </article>
            </div>
        </section>

        <!-- Review Modal -->
        <div
            v-if="reviewingTrip"
            class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 backdrop-blur-xs md:items-center"
        >
            <form
                @submit.prevent="submitReview"
                class="w-full max-w-md space-y-4 rounded-3xl bg-white p-5 shadow-xl"
            >
                <h3 class="text-base font-bold text-slate-900">
                    Avaliar viagem com {{ reviewingTrip.counterpart?.name }}
                </h3>
                <div class="flex justify-center gap-2">
                    <button
                        v-for="n in 5"
                        :key="n"
                        type="button"
                        @click="reviewForm.rating = n"
                        class="rounded-xl p-2"
                    >
                        <Star
                            class="h-7 w-7"
                            :class="
                                n <= reviewForm.rating
                                    ? 'fill-amber-400 text-amber-400'
                                    : 'text-slate-300'
                            "
                        />
                    </button>
                </div>
                <textarea
                    v-model="reviewForm.comment"
                    rows="3"
                    placeholder="Comentário opcional (pontualidade, comunicação...)"
                    class="w-full rounded-2xl border-slate-200 text-sm focus:border-teal-600 focus:ring-teal-600"
                />
                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="reviewingTrip = null"
                        class="flex-1 rounded-xl border border-slate-200 py-2.5 text-xs font-bold text-slate-600"
                    >
                        Fechar
                    </button>
                    <button
                        type="submit"
                        :disabled="reviewForm.processing"
                        class="flex-1 rounded-xl bg-teal-700 py-2.5 text-xs font-bold text-white"
                    >
                        Enviar avaliação
                    </button>
                </div>
            </form>
        </div>

        <!-- Incident Report Modal -->
        <div
            v-if="reportingTrip"
            class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 backdrop-blur-xs md:items-center"
        >
            <form
                @submit.prevent="submitIncident"
                class="w-full max-w-md space-y-4 rounded-3xl bg-white p-5 shadow-xl"
            >
                <h3 class="text-base font-bold text-slate-900">Relatar incidente de segurança</h3>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Categoria</label>
                    <select
                        v-model="incidentForm.category"
                        class="mt-1 w-full rounded-2xl border-slate-200 text-sm"
                    >
                        <option value="no_show">Não comparecimento (No-show)</option>
                        <option value="safety">Segurança no trajeto</option>
                        <option value="conduct">Conduta inadequada</option>
                        <option value="route_deviation">Desvio de rota</option>
                        <option value="other">Outro</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Descrição</label>
                    <textarea
                        v-model="incidentForm.description"
                        rows="3"
                        required
                        minlength="10"
                        placeholder="Descreva o ocorrido com detalhes..."
                        class="mt-1 w-full rounded-2xl border-slate-200 text-sm"
                    />
                </div>
                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="reportingTrip = null"
                        class="flex-1 rounded-xl border border-slate-200 py-2.5 text-xs font-bold text-slate-600"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        :disabled="incidentForm.processing"
                        class="flex-1 rounded-xl bg-rose-600 py-2.5 text-xs font-bold text-white"
                    >
                        Registrar relato
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
