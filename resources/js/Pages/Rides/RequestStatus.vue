<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoConfirmModal from '@/Components/DesignSystem/WeGoConfirmModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { generateIdempotencyKey } from '@/utils/idempotency';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Car,
    Check,
    CheckCircle2,
    ChevronRight,
    Clock,
    Star,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    rideRequest: {
        type: Object,
        required: true,
    },
    dayOptions: {
        type: Array,
        required: true,
    },
});

const processingAction = ref(false);
const pendingConfirm = ref(null);

const driverName = computed(() => props.rideRequest.driver_routine?.user?.name || 'Motorista');
const passengerName = computed(() => props.rideRequest.passenger_routine?.user?.name || 'Passageiro');
const counterpartName = computed(() =>
    props.rideRequest.is_driver ? passengerName.value : driverName.value,
);
const driverFirstName = computed(() => {
    const parts = String(driverName.value).trim().split(/\s+/);
    return parts[0] || 'o motorista';
});
const counterpartRating = computed(() => {
    const raw = props.rideRequest.is_driver
        ? props.rideRequest.passenger_routine?.user?.rating_avg
        : props.rideRequest.driver_routine?.user?.rating_avg;
    return Number(raw || 0)
        .toFixed(1)
        .replace('.', ',');
});

const pageTitle = computed(() => {
    if (props.rideRequest.status === 'rejected') return 'Notificação';
    if (props.rideRequest.status === 'accepted') return 'Carona aceita';
    if (props.rideRequest.status === 'cancelled') return 'Solicitação cancelada';
    return 'Solicitação enviada';
});

const formattedDeparture = computed(() => {
    const raw = String(props.rideRequest.driver_routine?.departure_time || '').slice(0, 5);
    return raw ? raw.replace(':', 'h') : '--h--';
});

const createdAtLabel = computed(() => {
    if (!props.rideRequest.created_at) return 'Agora';
    const d = new Date(props.rideRequest.created_at);
    if (Number.isNaN(d.getTime())) return 'Hoje';
    const hh = String(d.getHours()).padStart(2, '0');
    const mm = String(d.getMinutes()).padStart(2, '0');
    const today = new Date();
    const isToday =
        d.getDate() === today.getDate() &&
        d.getMonth() === today.getMonth() &&
        d.getFullYear() === today.getFullYear();
    if (isToday) return `Hoje · ${hh}h${mm}`;
    const dd = String(d.getDate()).padStart(2, '0');
    const mo = String(d.getMonth() + 1).padStart(2, '0');
    return `${dd}/${mo} · ${hh}h${mm}`;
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

function formatKm(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num)) return '0';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 1,
    });
}

function respond(decision, idempotencyKey = null, onDone = null) {
    if (processingAction.value) return;
    processingAction.value = true;

    router.post(
        route('ride-requests.respond', props.rideRequest.id),
        { decision },
        {
            headers: {
                'Idempotency-Key':
                    idempotencyKey ??
                    generateIdempotencyKey(`req_${props.rideRequest.id}_${decision}`),
            },
            preserveScroll: true,
            onFinish: () => {
                processingAction.value = false;
                if (typeof onDone === 'function') onDone();
            },
        },
    );
}

function openRejectConfirm() {
    pendingConfirm.value = {
        decision: 'reject',
        idempotencyKey: generateIdempotencyKey(`req_${props.rideRequest.id}_reject`),
        title: 'Recusar solicitação?',
        description: `Deseja recusar a solicitação de carona de ${passengerName.value}?`,
        confirmLabel: 'Sim, recusar',
        cancelLabel: 'Voltar',
    };
}

function openCancelConfirm() {
    pendingConfirm.value = {
        decision: 'cancel',
        idempotencyKey: generateIdempotencyKey(`req_${props.rideRequest.id}_cancel`),
        title: 'Cancelar solicitação?',
        description: `Deseja cancelar sua solicitação de carona com ${counterpartName.value}?`,
        confirmLabel: 'Sim, cancelar',
        cancelLabel: 'Manter',
    };
}

function closeConfirm() {
    if (processingAction.value) return;
    pendingConfirm.value = null;
}

function confirmPending() {
    if (!pendingConfirm.value) return;
    const { decision, idempotencyKey } = pendingConfirm.value;
    respond(decision, idempotencyKey, () => {
        pendingConfirm.value = null;
    });
}
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout :hide-mobile-header="true">
        <section class="mx-auto w-full max-w-lg space-y-5 px-4 pt-4 pb-8 md:px-0 md:pt-2">
            <!-- Top Clean Header -->
            <header class="flex items-center gap-3">
                <Link
                    :href="rideRequest.status === 'rejected' ? route('matches.index') : route('rides.index')"
                    aria-label="Voltar"
                    class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:bg-pastel-lavender hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                >
                    <ArrowLeft class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                </Link>
                <h1 class="truncate font-display text-xl font-extrabold tracking-tight text-ink">
                    {{ pageTitle }}
                </h1>
            </header>

            <!-- TELA I: Carona recusada -->
            <div
                v-if="rideRequest.status === 'rejected'"
                class="flex flex-col items-center py-6 text-center"
            >
                <div
                    class="flex h-20 w-20 items-center justify-center rounded-full bg-pastel-rose text-danger"
                    aria-hidden="true"
                >
                    <XCircle class="h-9 w-9" :stroke-width="2" />
                </div>

                <h2 class="mt-5 font-display text-2xl font-extrabold tracking-tight text-ink">
                    Carona recusada
                </h2>

                <p class="mt-2.5 max-w-sm text-sm leading-relaxed text-ink-soft">
                    {{ driverName }} não poderá fazer esse desvio hoje. Escolha outro motorista
                    compatível na mesma rota.
                </p>

                <div class="mt-8 w-full space-y-3">
                    <Link :href="route('matches.index')" class="block w-full">
                        <WeGoButton size="lg" block>
                            Abrir lista de motoristas
                        </WeGoButton>
                    </Link>

                    <Link
                        :href="route('routines.index')"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center rounded-xl border-2 border-primary bg-white px-5 py-3 text-base font-bold text-primary transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 active:scale-[0.985]"
                    >
                        Voltar para a Home
                    </Link>
                </div>
            </div>

            <!-- TELA G: Solicitação enviada (Pending) -->
            <template v-else-if="rideRequest.status === 'pending'">
                <div>
                    <span
                        class="inline-flex min-h-[34px] items-center gap-2 rounded-full bg-pastel-butter px-3.5 py-1.5 text-xs font-bold text-warn"
                    >
                        <Clock class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                        {{
                            rideRequest.can_respond
                                ? 'Nova solicitação aguardando sua resposta'
                                : 'Aguardando resposta do motorista'
                        }}
                    </span>
                </div>

                <!-- Driver / Route Card -->
                <div
                    class="flex items-center gap-3.5 rounded-xl border border-line bg-white p-4 shadow-wego-card"
                >
                    <WeGoAvatar
                        :name="counterpartName"
                        size="md"
                        :tone="rideRequest.is_driver ? 'sky' : 'primary'"
                    />
                    <div class="min-w-0 flex-1 space-y-0.5">
                        <div class="flex items-center gap-2">
                            <h2 class="truncate font-display text-base font-extrabold text-ink">
                                {{ counterpartName }}
                            </h2>
                            <span class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-ink-soft">
                                <Star
                                    class="h-3.5 w-3.5 fill-wego-star text-wego-star"
                                    aria-hidden="true"
                                />
                                {{ counterpartRating }}
                            </span>
                        </div>
                        <p class="truncate text-xs font-medium text-ink-soft">
                            Chega ~{{ formattedDeparture }}
                            <template v-if="Number(rideRequest.driver_routine?.detour_radius_km ?? 0) > 0">
                                · desvio até {{ formatKm(rideRequest.driver_routine.detour_radius_km) }} km
                            </template>
                        </p>
                        <p class="truncate text-xs font-semibold text-primary">
                            {{ shortPlace(rideRequest.meeting_point_label) }} →
                            {{ shortPlace(rideRequest.dropoff_label || rideRequest.driver_routine?.destination_label) }}
                        </p>
                    </div>
                    <ChevronRight class="h-4 w-4 shrink-0 text-ink-soft" aria-hidden="true" />
                </div>

                <!-- Timeline Card -->
                <div class="space-y-4 rounded-xl bg-surface p-4">
                    <div class="flex items-start gap-3">
                        <span
                            class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-pastel-sage text-accent-deep"
                            aria-hidden="true"
                        >
                            <Check class="h-4 w-4" :stroke-width="2.4" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-ink">Solicitação enviada</p>
                            <p class="text-xs text-ink-soft">{{ createdAtLabel }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span
                            class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-pastel-butter text-warn"
                            aria-hidden="true"
                        >
                            <Clock class="h-4 w-4" :stroke-width="2.2" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-ink">
                                {{
                                    rideRequest.can_respond
                                        ? 'Aguardando sua confirmação'
                                        : `Aguardando aceite de ${driverFirstName}`
                                }}
                            </p>
                            <p class="text-xs text-ink-soft">
                                {{
                                    rideRequest.can_respond
                                        ? 'Aceite para liberar os detalhes do embarque.'
                                        : 'Você será notificado assim que houver resposta'
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Days & Transparent Pricing -->
                <div class="space-y-3 rounded-xl border border-line bg-white p-4">
                    <DayChips
                        v-if="rideRequest.selected_days?.length"
                        :days="rideRequest.selected_days"
                        :options="dayOptions"
                        compact
                    />

                    <div
                        v-if="rideRequest.pricing"
                        class="flex flex-wrap items-center justify-between gap-2 border-t border-line/70 pt-3 text-xs"
                    >
                        <span class="text-ink-soft">
                            <template v-if="!rideRequest.is_driver">
                                Base {{ formatBrl(rideRequest.pricing.base_contribution_brl) }} + taxa
                                {{ rideRequest.pricing.service_fee_percent }}%
                            </template>
                            <template v-else>
                                {{ formatKm(rideRequest.pricing.shared_distance_km) }} km · taxa app
                                {{ formatBrl(rideRequest.pricing.service_fee_brl) }}
                            </template>
                        </span>
                        <strong class="font-display text-sm font-extrabold text-accent-deep">
                            {{
                                rideRequest.is_driver
                                    ? `Você recebe ${formatBrl(rideRequest.pricing.driver_receives_brl ?? rideRequest.pricing.base_contribution_brl)}`
                                    : formatBrl(rideRequest.pricing.total_passenger_brl)
                            }}
                        </strong>
                    </div>
                </div>

                <!-- Actions -->
                <div v-if="rideRequest.can_respond" class="space-y-3 pt-1">
                    <WeGoButton
                        size="lg"
                        block
                        :loading="processingAction"
                        @click="respond('accept')"
                    >
                        Aceitar carona
                    </WeGoButton>

                    <button
                        type="button"
                        :disabled="processingAction"
                        @click="openRejectConfirm"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center rounded-xl border-2 border-danger bg-white px-5 py-3 text-base font-bold text-danger transition hover:bg-pastel-rose focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/40 active:scale-[0.985] disabled:opacity-60"
                    >
                        Recusar
                    </button>
                </div>

                <div v-else-if="rideRequest.can_cancel" class="pt-1">
                    <button
                        type="button"
                        :disabled="processingAction"
                        @click="openCancelConfirm"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center rounded-xl border-2 border-primary bg-white px-5 py-3 text-base font-bold text-primary transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 active:scale-[0.985] disabled:opacity-60"
                    >
                        Cancelar solicitação
                    </button>
                </div>
            </template>

            <!-- Accepted State -->
            <template v-else-if="rideRequest.status === 'accepted'">
                <div
                    class="flex items-center gap-2.5 rounded-xl border border-accent-deep/20 bg-pastel-sage px-4 py-3 text-sm font-bold text-accent-deep"
                >
                    <CheckCircle2 class="h-5 w-5 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                    <span>Carona aceita! Os detalhes do embarque já estão liberados.</span>
                </div>

                <div
                    v-if="rideRequest.vehicle"
                    class="flex items-center gap-3.5 rounded-xl bg-surface p-4"
                >
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary text-white"
                        aria-hidden="true"
                    >
                        <Car class="h-6 w-6" :stroke-width="2" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate font-display text-base font-extrabold text-ink">
                            {{ rideRequest.vehicle.model }} · {{ rideRequest.vehicle.color }}
                        </p>
                        <p class="text-xs font-semibold text-primary">
                            Placa {{ rideRequest.vehicle.plate }} · saída {{ formattedDeparture }}
                        </p>
                    </div>
                </div>

                <div class="space-y-3 pt-2">
                    <Link
                        :href="
                            rideRequest.next_trip_id
                                ? route('ride-trips.show', rideRequest.next_trip_id)
                                : route('rides.index')
                        "
                        class="block w-full"
                    >
                        <WeGoButton size="lg" block>
                            Abrir carona agendada
                        </WeGoButton>
                    </Link>

                    <Link
                        :href="route('rides.index')"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center rounded-xl border border-line bg-white px-5 py-3 text-sm font-bold text-ink transition hover:bg-surface"
                    >
                        Ver todas as caronas
                    </Link>
                </div>
            </template>

            <!-- Cancelled State -->
            <div v-else class="flex flex-col items-center py-6 text-center">
                <div
                    class="flex h-20 w-20 items-center justify-center rounded-full bg-surface text-ink-soft"
                    aria-hidden="true"
                >
                    <XCircle class="h-9 w-9" :stroke-width="2" />
                </div>
                <h2 class="mt-5 font-display text-2xl font-extrabold text-ink">
                    Solicitação cancelada
                </h2>
                <p class="mt-2 max-w-sm text-sm text-ink-soft">
                    Esta solicitação foi cancelada e não possui viagens ativas.
                </p>
                <div class="mt-7 w-full space-y-3">
                    <Link :href="route('matches.index')" class="block w-full">
                        <WeGoButton size="lg" block>
                            Buscar outro motorista
                        </WeGoButton>
                    </Link>
                    <Link
                        :href="route('routines.index')"
                        class="inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center rounded-xl border-2 border-primary bg-white px-5 py-3 text-base font-bold text-primary transition hover:bg-pastel-lavender"
                    >
                        Voltar para a Home
                    </Link>
                </div>
            </div>
        </section>

        <WeGoConfirmModal
            :show="Boolean(pendingConfirm)"
            tone="danger"
            :title="pendingConfirm?.title || ''"
            :description="pendingConfirm?.description || ''"
            :confirm-label="pendingConfirm?.confirmLabel || 'Confirmar'"
            :cancel-label="pendingConfirm?.cancelLabel || 'Voltar'"
            :processing="processingAction"
            @confirm="confirmPending"
            @close="closeConfirm"
        />
    </AuthenticatedLayout>
</template>
