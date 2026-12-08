<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoConfirmModal from '@/Components/DesignSystem/WeGoConfirmModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    ArrowRight,
    Calculator,
    Calendar,
    Car,
    CheckCircle2,
    Clock,
    Info,
    PauseCircle,
    PlayCircle,
    RefreshCw,
    Route,
    Search,
    Shield,
    ShieldAlert,
    ShieldCheck,
    SlidersHorizontal,
    Star,
    UserRound,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    metrics: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            role: 'ALL',
            routine_status: 'ALL',
        }),
    },
    users: {
        type: Array,
        default: () => [],
    },
    routines: {
        type: Array,
        default: () => [],
    },
    recentTrips: {
        type: Array,
        default: () => [],
    },
    recentRequests: {
        type: Array,
        default: () => [],
    },
    dayOptions: {
        type: Array,
        default: () => [],
    },
    pricingSetting: {
        type: Object,
        default: () => ({
            id: null,
            bus_fare_brl: 5.1,
            reference_distance_km: 7.0,
            base_rate_per_km_brl: 0.728571,
            base_rate_per_km_formatted: '0.728571',
            service_fee_percent: 12.0,
            minimum_contribution_brl: 2.5,
            updated_at: null,
        }),
    },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user ?? null);

const initialTab = (() => {
    if (props.filters?.search || (props.filters?.role && props.filters.role !== 'ALL')) {
        return 'users';
    }
    if (props.filters?.routine_status && props.filters.routine_status !== 'ALL') {
        return 'routines';
    }
    return 'overview';
})();

const activeTab = ref(initialTab);
const searchInput = ref(props.filters?.search ?? '');
const roleFilter = ref(props.filters?.role ?? 'ALL');
const routineStatusFilter = ref(props.filters?.routine_status ?? 'ALL');

const updatingUserId = ref(null);
const pendingUser = ref(null);
const togglingRoutineId = ref(null);
const isFiltering = ref(false);

const pricingForm = useForm({
    bus_fare_brl: props.pricingSetting?.bus_fare_brl ?? 5.1,
    reference_distance_km: props.pricingSetting?.reference_distance_km ?? 7.0,
    service_fee_percent: props.pricingSetting?.service_fee_percent ?? 12.0,
    minimum_contribution_brl: props.pricingSetting?.minimum_contribution_brl ?? 2.5,
});

watch(
    () => props.pricingSetting,
    (next) => {
        if (!next) return;
        pricingForm.bus_fare_brl = next.bus_fare_brl ?? 5.1;
        pricingForm.reference_distance_km = next.reference_distance_km ?? 7.0;
        pricingForm.service_fee_percent = next.service_fee_percent ?? 12.0;
        pricingForm.minimum_contribution_brl = next.minimum_contribution_brl ?? 2.5;
    },
    { deep: true },
);

function parseDecimalInput(raw, fallback = 0) {
    if (typeof raw === 'number') {
        return Number.isFinite(raw) ? raw : fallback;
    }
    const normalized = String(raw ?? '')
        .trim()
        .replace(',', '.');
    const parsed = Number(normalized);
    return Number.isFinite(parsed) ? parsed : fallback;
}

function roundCents(value) {
    return Math.round((value + Number.EPSILON) * 100) / 100;
}

const livePricingPreview = computed(() => {
    const busFare = Math.max(0, parseDecimalInput(pricingForm.bus_fare_brl, 0));
    const refKm = Math.max(0.001, parseDecimalInput(pricingForm.reference_distance_km, 7));
    const feePercent = Math.max(0, parseDecimalInput(pricingForm.service_fee_percent, 0));
    const minContribution = Math.max(0, parseDecimalInput(pricingForm.minimum_contribution_brl, 0));

    const rawBaseRate = busFare / refKm;
    const baseRateSixDecimals = rawBaseRate.toFixed(6).replace('.', ',');

    const simulate = (distanceKm) => {
        const rawContribution = distanceKm * rawBaseRate;
        const minimumApplied = rawContribution < minContribution;
        const baseContribution = roundCents(minimumApplied ? minContribution : rawContribution);
        const serviceFee = roundCents(baseContribution * (feePercent / 100));
        const totalPassenger = roundCents(baseContribution + serviceFee);

        return {
            distanceKm,
            minimumApplied,
            baseContribution,
            serviceFee,
            totalPassenger,
        };
    };

    return {
        feePercent,
        baseRateFormatted: `R$ ${baseRateSixDecimals}/km`,
        shortRide: simulate(2),
        standardRide: simulate(10),
    };
});

function submitPricing() {
    pricingForm.patch(route('admin.pricing.update'), {
        preserveScroll: true,
    });
}

const pendingRoleAction = computed(() => {
    const user = pendingUser.value;
    const isPromoting = user?.role !== 'ADMIN';

    return {
        isPromoting,
        nextRole: isPromoting ? 'ADMIN' : 'USER',
        tone: isPromoting ? 'warn' : 'danger',
        title: isPromoting ? 'Promover a Administrador?' : 'Remover privilégio Admin?',
        description: isPromoting
            ? 'Esta conta terá acesso ao Painel Admin, gestão de usuários e moderação de caronas.'
            : 'Esta conta voltará a atuar apenas como usuário padrão.',
        confirmLabel: isPromoting ? 'Sim, promover' : 'Sim, tornar Usuário',
    };
});

watch(
    () => props.filters,
    (next) => {
        searchInput.value = next?.search ?? '';
        roleFilter.value = next?.role ?? 'ALL';
        routineStatusFilter.value = next?.routine_status ?? 'ALL';
    },
    { deep: true },
);

const tabs = computed(() => [
    {
        id: 'overview',
        label: 'Resumo',
        count: props.recentTrips.length + props.recentRequests.length,
        icon: Activity,
    },
    {
        id: 'users',
        label: 'Usuários',
        count: props.users.length,
        icon: Users,
    },
    {
        id: 'routines',
        label: 'Caronas',
        count: props.routines.length,
        icon: Car,
    },
    {
        id: 'pricing',
        label: 'Precificação',
        count: null,
        icon: SlidersHorizontal,
    },
]);

const roleFilterOptions = [
    { value: 'ALL', label: 'Todos' },
    { value: 'ADMIN', label: 'Admins' },
    { value: 'USER', label: 'Usuários' },
];

const routineStatusOptions = [
    { value: 'ALL', label: 'Todas' },
    { value: 'ACTIVE', label: 'Ativas' },
    { value: 'INACTIVE', label: 'Pausadas' },
];

const hasActiveUserFilters = computed(
    () => Boolean(searchInput.value.trim()) || roleFilter.value !== 'ALL',
);

function onTabKeydown(event, index) {
    if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
    event.preventDefault();
    const total = tabs.value.length;
    const nextIndex =
        event.key === 'ArrowRight' ? (index + 1) % total : (index - 1 + total) % total;
    activeTab.value = tabs.value[nextIndex].id;
    document.getElementById(`tab-${tabs.value[nextIndex].id}`)?.focus();
}

function applyFilters(overrides = {}) {
    const params = {
        search: overrides.search !== undefined ? overrides.search : searchInput.value.trim(),
        role: overrides.role !== undefined ? overrides.role : roleFilter.value,
        routine_status:
            overrides.routine_status !== undefined
                ? overrides.routine_status
                : routineStatusFilter.value,
    };

    const query = {};
    if (params.search) query.search = params.search;
    if (params.role && params.role !== 'ALL') query.role = params.role;
    if (params.routine_status && params.routine_status !== 'ALL') {
        query.routine_status = params.routine_status;
    }

    isFiltering.value = true;
    router.get(route('admin.dashboard'), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            isFiltering.value = false;
        },
    });
}

function clearUserFilters() {
    searchInput.value = '';
    roleFilter.value = 'ALL';
    applyFilters({ search: '', role: 'ALL' });
}

function selectRoleFilter(role) {
    roleFilter.value = role;
    applyFilters({ role });
}

function selectRoutineStatus(status) {
    routineStatusFilter.value = status;
    applyFilters({ routine_status: status });
}

function openRoleConfirm(user) {
    if (isLastAdmin(user) || updatingUserId.value !== null) {
        return;
    }
    pendingUser.value = user;
}

function closeRoleConfirm() {
    if (updatingUserId.value !== null) {
        return;
    }
    pendingUser.value = null;
}

function confirmToggleUserRole() {
    const user = pendingUser.value;
    if (!user || updatingUserId.value !== null) {
        return;
    }

    const nextRole = user.role === 'ADMIN' ? 'USER' : 'ADMIN';
    updatingUserId.value = user.id;

    router.patch(
        route('admin.users.role', user.id),
        { role: nextRole },
        {
            preserveScroll: true,
            onFinish: () => {
                updatingUserId.value = null;
                pendingUser.value = null;
            },
        },
    );
}

function toggleRoutine(routine) {
    togglingRoutineId.value = routine.id;

    router.patch(
        route('admin.routines.toggle', routine.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                togglingRoutineId.value = null;
            },
        },
    );
}

function formatDateBr(dateString) {
    if (!dateString) return '—';
    const match = String(dateString).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (match) {
        return `${match[3]}/${match[2]}/${match[1]}`;
    }
    const parsed = new Date(dateString);
    if (Number.isNaN(parsed.getTime())) return dateString;
    return parsed.toLocaleDateString('pt-BR');
}

function formatBrl(value) {
    return Number(value ?? 0).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

function formatDetourShort(km) {
    const num = Number(km ?? 0);
    if (!Number.isFinite(num) || num <= 0) {
        return '0 km';
    }
    const formatted = Number.isInteger(num) ? String(num) : num.toFixed(1).replace('.', ',');
    return `≤ ${formatted} km`;
}

function mapStatusTone(status) {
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

function isLastAdmin(user) {
    return user.role === 'ADMIN' && Number(props.metrics?.admin_users ?? 0) <= 1;
}
</script>

<template>
    <Head title="Painel Admin" />

    <AuthenticatedLayout>
        <section class="space-y-5">
            <!-- Header compacto e limpo -->
            <header class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-primary/15 bg-pastel-lavender text-primary-deep shadow-sm"
                        aria-hidden="true"
                    >
                        <ShieldCheck class="h-6 w-6" :stroke-width="2" />
                    </span>
                    <div class="flex min-w-0 flex-wrap items-center gap-2">
                        <h1 class="wego-display">Painel Admin</h1>
                        <WeGoBadgeStatus tone="info" size="sm" label="Admin" />
                    </div>
                </div>

                <WeGoButton
                    variant="glass"
                    size="sm"
                    :loading="isFiltering"
                    aria-label="Atualizar painel"
                    title="Atualizar painel"
                    @click="applyFilters()"
                >
                    <RefreshCw
                        v-if="!isFiltering"
                        class="h-4 w-4 text-primary-deep"
                        :stroke-width="2"
                        aria-hidden="true"
                    />
                    <span class="hidden sm:inline">Atualizar</span>
                </WeGoButton>
            </header>

            <!-- 4 KPIs enxutos com ícones 48×48 pastéis -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <article class="wego-card-calm flex min-w-0 items-center gap-3.5 p-4">
                    <span
                        class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-primary/15 bg-pastel-lavender text-primary-deep"
                        aria-hidden="true"
                    >
                        <Users class="h-6 w-6" :stroke-width="2" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-display text-2xl font-extrabold leading-none text-ink">
                            {{ metrics.total_users }}
                        </p>
                        <p class="mt-1 text-xs font-semibold text-ink">Usuários</p>
                        <p class="text-[11px] text-ink-soft">
                            {{ metrics.verified_users }} verificados
                        </p>
                    </div>
                </article>

                <article class="wego-card-calm flex min-w-0 items-center gap-3.5 p-4">
                    <span
                        class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-sky-ink/15 bg-pastel-sky text-sky-ink"
                        aria-hidden="true"
                    >
                        <Car class="h-6 w-6" :stroke-width="2" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-display text-2xl font-extrabold leading-none text-ink">
                            {{ metrics.active_routines }}
                        </p>
                        <p class="mt-1 text-xs font-semibold text-ink">Caronas ativas</p>
                        <p class="text-[11px] text-ink-soft">
                            de {{ metrics.total_routines }} rotinas
                        </p>
                    </div>
                </article>

                <article class="wego-card-calm flex min-w-0 items-center gap-3.5 p-4">
                    <span
                        class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-accent-deep/15 bg-pastel-sage text-accent-deep"
                        aria-hidden="true"
                    >
                        <CheckCircle2 class="h-6 w-6" :stroke-width="2" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-display text-2xl font-extrabold leading-none text-ink">
                            {{ metrics.total_trips }}
                        </p>
                        <p class="mt-1 text-xs font-semibold text-ink">Viagens</p>
                        <p class="text-[11px] text-ink-soft">
                            {{ metrics.completed_trips }} concluídas
                        </p>
                    </div>
                </article>

                <article class="wego-card-calm flex min-w-0 items-center gap-3.5 p-4">
                    <span
                        class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border"
                        :class="
                            metrics.total_incidents > 0
                                ? 'border-warn/25 bg-pastel-butter text-amber-900'
                                : 'border-accent-deep/15 bg-pastel-sage text-accent-deep'
                        "
                        aria-hidden="true"
                    >
                        <AlertTriangle
                            v-if="metrics.total_incidents > 0"
                            class="h-6 w-6"
                            :stroke-width="2"
                        />
                        <Shield v-else class="h-6 w-6" :stroke-width="2" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-display text-2xl font-extrabold leading-none text-ink">
                            {{ metrics.total_incidents }}
                        </p>
                        <p class="mt-1 text-xs font-semibold text-ink">Ocorrências</p>
                        <p class="text-[11px] text-ink-soft">
                            {{ metrics.pending_requests }} pend.
                        </p>
                    </div>
                </article>
            </div>

            <!-- Segmented Tabs limpas: Resumo | Usuários | Caronas | Precificação -->
            <div
                class="wego-glass-surface rounded-wego-card p-1.5"
                role="tablist"
                aria-label="Seções do painel administrativo"
            >
                <div class="grid grid-cols-2 gap-1 sm:grid-cols-4">
                    <button
                        v-for="(tab, index) in tabs"
                        :id="`tab-${tab.id}`"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === tab.id"
                        :aria-controls="`panel-${tab.id}`"
                        :tabindex="activeTab === tab.id ? 0 : -1"
                        class="inline-flex min-h-[48px] touch-manipulation items-center justify-center gap-1.5 rounded-wego-input px-2.5 py-2 font-body text-xs font-semibold transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:gap-2 sm:px-3.5 sm:text-sm"
                        :class="
                            activeTab === tab.id
                                ? 'bg-primary text-white shadow-wego-card'
                                : 'text-ink-soft hover:bg-pastel-lavender/60 hover:text-primary-deep'
                        "
                        @click="activeTab = tab.id"
                        @keydown="onTabKeydown($event, index)"
                    >
                        <component
                            :is="tab.icon"
                            class="hidden h-4 w-4 shrink-0 sm:inline-block"
                            :stroke-width="2"
                            aria-hidden="true"
                        />
                        <span class="truncate">{{ tab.label }}</span>
                        <span
                            v-if="tab.count !== null"
                            class="rounded-full px-2 py-0.5 text-[11px] font-bold"
                            :class="
                                activeTab === tab.id
                                    ? 'bg-white/20 text-white'
                                    : 'bg-surface text-ink-soft'
                            "
                        >
                            {{ tab.count }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- ABA 1: RESUMO -->
            <div
                v-if="activeTab === 'overview'"
                id="panel-overview"
                role="tabpanel"
                aria-labelledby="tab-overview"
                class="grid grid-cols-1 gap-4 lg:grid-cols-2"
            >
                <!-- Viagens recentes -->
                <section class="wego-card-calm min-w-0 p-4 sm:p-5">
                    <div class="mb-3.5 flex items-center justify-between gap-2">
                        <h2 class="wego-title">Viagens recentes</h2>
                        <span class="rounded-full bg-surface px-2.5 py-1 text-xs font-bold text-ink-soft">
                            {{ recentTrips.length }}
                        </span>
                    </div>

                    <p
                        v-if="recentTrips.length === 0"
                        class="rounded-wego-input bg-surface px-4 py-8 text-center text-sm text-ink-soft"
                    >
                        Nenhuma viagem registrada.
                    </p>

                    <div v-else class="space-y-3">
                        <article
                            v-for="trip in recentTrips"
                            :key="trip.id"
                            class="min-w-0 rounded-wego-input border border-line bg-surface/75 p-3.5"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 text-xs font-bold text-ink">
                                    <Calendar class="h-4 w-4 text-primary" :stroke-width="2" aria-hidden="true" />
                                    <span>{{ formatDateBr(trip.scheduled_date) }}</span>
                                    <span class="rounded-full bg-pastel-sky px-2 py-0.5 font-semibold text-sky-ink">
                                        {{ trip.departure_time }}
                                    </span>
                                </div>
                                <WeGoBadgeStatus
                                    :tone="mapStatusTone(trip.status)"
                                    size="sm"
                                    :label="trip.status_label"
                                />
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-1.5 text-sm font-semibold text-ink">
                                <span>{{ trip.driver?.name ?? '—' }}</span>
                                <ArrowRight class="h-3.5 w-3.5 shrink-0 text-ink-soft" aria-hidden="true" />
                                <span>{{ trip.passenger?.name ?? '—' }}</span>
                            </div>

                            <!-- Conector vertical ● Origem → ■ Destino -->
                            <div class="mt-2.5 flex gap-2.5 text-xs">
                                <div class="flex flex-col items-center pt-1" aria-hidden="true">
                                    <span class="h-2 w-2 rounded-full bg-primary" />
                                    <span class="my-0.5 h-4 w-px bg-line" />
                                    <span class="h-2 w-2 rounded-[2px] bg-sky-ink" />
                                </div>
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <p class="truncate text-ink">{{ trip.origin_label }}</p>
                                    <p class="truncate text-ink-soft">{{ trip.destination_label }}</p>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- Solicitações recentes -->
                <section class="wego-card-calm min-w-0 p-4 sm:p-5">
                    <div class="mb-3.5 flex items-center justify-between gap-2">
                        <h2 class="wego-title">Solicitações recentes</h2>
                        <span class="rounded-full bg-surface px-2.5 py-1 text-xs font-bold text-ink-soft">
                            {{ recentRequests.length }}
                        </span>
                    </div>

                    <p
                        v-if="recentRequests.length === 0"
                        class="rounded-wego-input bg-surface px-4 py-8 text-center text-sm text-ink-soft"
                    >
                        Nenhuma solicitação registrada.
                    </p>

                    <div v-else class="space-y-3">
                        <article
                            v-for="req in recentRequests"
                            :key="req.id"
                            class="min-w-0 rounded-wego-input border border-line bg-surface/75 p-3.5"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <WeGoBadgeStatus
                                    :tone="mapStatusTone(req.status)"
                                    size="sm"
                                    :label="req.status_label"
                                />
                                <span class="text-xs font-semibold text-ink-soft">
                                    {{ formatDateBr(req.created_at) }}
                                    <template v-if="req.estimated_cost_split > 0">
                                        · <strong class="text-ink">{{ formatBrl(req.estimated_cost_split) }}</strong>
                                    </template>
                                </span>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-1.5 text-sm font-semibold text-ink">
                                <span>{{ req.driver?.name ?? '—' }}</span>
                                <ArrowRight class="h-3.5 w-3.5 shrink-0 text-ink-soft" aria-hidden="true" />
                                <span>{{ req.passenger?.name ?? '—' }}</span>
                            </div>

                            <div class="mt-2.5 flex gap-2.5 text-xs">
                                <div class="flex flex-col items-center pt-1" aria-hidden="true">
                                    <span class="h-2 w-2 rounded-full bg-primary" />
                                    <span class="my-0.5 h-4 w-px bg-line" />
                                    <span class="h-2 w-2 rounded-[2px] bg-sky-ink" />
                                </div>
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <p class="truncate text-ink">
                                        {{ req.meeting_point_label || req.origin_label }}
                                    </p>
                                    <p class="truncate text-ink-soft">{{ req.destination_label }}</p>
                                </div>
                            </div>

                            <div v-if="req.selected_days?.length" class="mt-2.5">
                                <DayChips :days="req.selected_days" :options="dayOptions" compact />
                            </div>
                        </article>
                    </div>
                </section>
            </div>

            <!-- ABA 2: USUÁRIOS -->
            <div
                v-else-if="activeTab === 'users'"
                id="panel-users"
                role="tabpanel"
                aria-labelledby="tab-users"
                class="space-y-4"
            >
                <!-- Busca e filtros enxutos -->
                <div class="wego-glass-surface rounded-wego-card p-3.5 sm:p-4">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <form
                            class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center"
                            @submit.prevent="applyFilters()"
                        >
                            <div class="relative min-w-0 flex-1">
                                <label for="admin-user-search" class="sr-only">
                                    Buscar usuário por nome ou e-mail
                                </label>
                                <Search
                                    class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-ink-soft"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                                <input
                                    id="admin-user-search"
                                    v-model="searchInput"
                                    type="search"
                                    inputmode="search"
                                    placeholder="Buscar nome ou e-mail"
                                    class="min-h-[48px] w-full rounded-wego-input border border-line bg-white/95 py-2.5 pl-11 pr-12 font-body text-base text-ink placeholder:text-ink-soft/80 transition focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/25"
                                />
                                <button
                                    v-if="searchInput"
                                    type="button"
                                    class="absolute right-1 top-1/2 inline-flex min-h-[44px] min-w-[44px] -translate-y-1/2 items-center justify-center rounded-xl text-ink-soft transition hover:bg-surface hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                    aria-label="Limpar busca"
                                    @click="clearUserFilters"
                                >
                                    <X class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                                </button>
                            </div>

                            <WeGoButton
                                type="submit"
                                variant="primary"
                                size="md"
                                :loading="isFiltering"
                                class="w-full sm:w-auto"
                            >
                                Buscar
                            </WeGoButton>
                        </form>

                        <div
                            class="flex flex-wrap items-center gap-2"
                            role="group"
                            aria-label="Filtrar usuários por papel"
                        >
                            <button
                                v-for="option in roleFilterOptions"
                                :key="option.value"
                                type="button"
                                :aria-pressed="roleFilter === option.value"
                                class="inline-flex min-h-[44px] touch-manipulation items-center justify-center rounded-xl px-4 py-2 font-body text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                                :class="
                                    roleFilter === option.value
                                        ? 'bg-primary text-white shadow-wego-card'
                                        : 'wego-glass-pill text-ink-soft hover:border-primary/40 hover:text-primary-deep'
                                "
                                @click="selectRoleFilter(option.value)"
                            >
                                {{ option.label }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Estado vazio -->
                <div
                    v-if="users.length === 0"
                    class="wego-card-calm flex flex-col items-center gap-3 px-6 py-10 text-center"
                >
                    <p class="text-sm font-medium text-ink-soft">Nenhum usuário encontrado.</p>
                    <WeGoButton
                        v-if="hasActiveUserFilters"
                        variant="secondary"
                        size="sm"
                        @click="clearUserFilters"
                    >
                        Limpar filtros
                    </WeGoButton>
                </div>

                <template v-else>
                    <!-- MOBILE (< md): Cards limpos sem overflow em 320px -->
                    <div class="space-y-3 md:hidden">
                        <article
                            v-for="user in users"
                            :key="`mobile-user-${user.id}`"
                            class="wego-card-calm min-w-0 space-y-3 p-4"
                        >
                            <div class="flex min-w-0 items-start gap-3">
                                <WeGoAvatar
                                    :name="user.name"
                                    :tone="user.role === 'ADMIN' ? 'primary' : 'sky'"
                                    size="md"
                                />
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <h3 class="break-words font-display text-base font-extrabold text-ink">
                                            {{ user.name }}
                                        </h3>
                                        <span
                                            v-if="currentUser?.id === user.id"
                                            class="rounded-full bg-pastel-lavender px-2 py-0.5 text-[11px] font-bold text-primary-deep"
                                        >
                                            Você
                                        </span>
                                    </div>
                                    <p class="mt-0.5 break-all text-xs text-ink-soft">
                                        {{ user.email }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <WeGoBadgeStatus
                                    :tone="user.role === 'ADMIN' ? 'info' : 'neutro'"
                                    size="sm"
                                    :label="user.role_label"
                                />
                                <WeGoBadgeStatus
                                    :tone="user.is_verified ? 'confirmado' : 'pendente'"
                                    size="sm"
                                    :label="user.is_verified ? 'Verificado' : 'Pendente'"
                                />
                                <span class="inline-flex items-center gap-1 rounded-full bg-pastel-butter px-2.5 py-0.5 text-[11px] font-semibold text-amber-900">
                                    <Star class="h-3 w-3 fill-amber-400 text-amber-500" aria-hidden="true" />
                                    {{ Number(user.rating_avg ?? 0).toFixed(1) }}
                                </span>
                                <span class="rounded-full bg-surface px-2.5 py-0.5 text-[11px] font-semibold text-ink-soft">
                                    {{ user.routines_count }} rot. · {{ user.trips_count }} viag.
                                </span>
                            </div>

                            <WeGoButton
                                :variant="user.role === 'ADMIN' ? 'danger' : 'secondary'"
                                size="sm"
                                block
                                :loading="updatingUserId === user.id"
                                :disabled="updatingUserId === user.id || isLastAdmin(user)"
                                :title="
                                    isLastAdmin(user)
                                        ? 'Não é possível remover o único administrador ativo.'
                                        : user.role === 'ADMIN'
                                          ? 'Alterar para Usuário'
                                          : 'Promover para Admin'
                                "
                                @click="openRoleConfirm(user)"
                            >
                                <ShieldAlert
                                    v-if="user.role === 'ADMIN' && updatingUserId !== user.id"
                                    class="h-4 w-4 shrink-0"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                                <ShieldCheck
                                    v-else-if="updatingUserId !== user.id"
                                    class="h-4 w-4 shrink-0"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                                <span v-if="updatingUserId === user.id">Salvando...</span>
                                <span v-else-if="isLastAdmin(user)">Único Admin</span>
                                <span v-else-if="user.role === 'ADMIN'">Tornar Usuário</span>
                                <span v-else>Promover a Admin</span>
                            </WeGoButton>
                        </article>
                    </div>

                    <!-- DESKTOP (>= md): Tabela semântica acessível -->
                    <div class="hidden md:block">
                        <div
                            class="max-w-full overflow-x-auto rounded-wego-card border border-line bg-white/95 shadow-wego-card focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            role="region"
                            aria-label="Tabela de usuários cadastrados"
                            tabindex="0"
                        >
                            <table class="min-w-full divide-y divide-line text-left">
                                <thead class="bg-surface/90">
                                    <tr class="font-body text-xs font-bold uppercase tracking-wider text-ink-soft">
                                        <th scope="col" class="px-5 py-3.5">Usuário</th>
                                        <th scope="col" class="px-4 py-3.5">Papel</th>
                                        <th scope="col" class="px-4 py-3.5">Status</th>
                                        <th scope="col" class="px-4 py-3.5">Atividade</th>
                                        <th scope="col" class="px-5 py-3.5 text-right">Ação</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line text-sm">
                                    <tr
                                        v-for="user in users"
                                        :key="`desktop-user-${user.id}`"
                                        class="transition-colors hover:bg-canvas/80"
                                    >
                                        <td class="px-5 py-3.5">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <WeGoAvatar
                                                    :name="user.name"
                                                    :tone="user.role === 'ADMIN' ? 'primary' : 'sky'"
                                                    size="sm"
                                                />
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <p class="truncate font-semibold text-ink">
                                                            {{ user.name }}
                                                        </p>
                                                        <span
                                                            v-if="currentUser?.id === user.id"
                                                            class="rounded-full bg-pastel-lavender px-2 py-0.5 text-[11px] font-bold text-primary-deep"
                                                        >
                                                            Você
                                                        </span>
                                                    </div>
                                                    <p class="truncate text-xs text-ink-soft">
                                                        {{ user.email }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3.5">
                                            <WeGoBadgeStatus
                                                :tone="user.role === 'ADMIN' ? 'info' : 'neutro'"
                                                size="sm"
                                                :label="user.role_label"
                                            />
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3.5">
                                            <WeGoBadgeStatus
                                                :tone="user.is_verified ? 'confirmado' : 'pendente'"
                                                size="sm"
                                                :label="user.is_verified ? 'Verificado' : 'Pendente'"
                                            />
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3.5 text-xs text-ink-soft">
                                            <div class="flex items-center gap-2">
                                                <span>
                                                    <strong class="text-ink">{{ user.routines_count }}</strong> rot. ·
                                                    <strong class="text-ink">{{ user.trips_count }}</strong> viag.
                                                </span>
                                                <span class="inline-flex items-center gap-1 rounded-full bg-pastel-butter px-2 py-0.5 font-semibold text-amber-900">
                                                    <Star class="h-3 w-3 fill-amber-400 text-amber-500" aria-hidden="true" />
                                                    {{ Number(user.rating_avg ?? 0).toFixed(1) }}
                                                </span>
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                            <WeGoButton
                                                :variant="user.role === 'ADMIN' ? 'danger' : 'secondary'"
                                                size="sm"
                                                :loading="updatingUserId === user.id"
                                                :disabled="updatingUserId === user.id || isLastAdmin(user)"
                                                :title="
                                                    isLastAdmin(user)
                                                        ? 'Não é possível remover o único administrador ativo.'
                                                        : user.role === 'ADMIN'
                                                          ? 'Alterar para Usuário'
                                                          : 'Promover para Admin'
                                                "
                                                @click="openRoleConfirm(user)"
                                            >
                                                <ShieldAlert
                                                    v-if="user.role === 'ADMIN' && updatingUserId !== user.id"
                                                    class="h-4 w-4 shrink-0"
                                                    :stroke-width="2"
                                                    aria-hidden="true"
                                                />
                                                <ShieldCheck
                                                    v-else-if="updatingUserId !== user.id"
                                                    class="h-4 w-4 shrink-0"
                                                    :stroke-width="2"
                                                    aria-hidden="true"
                                                />
                                                <span v-if="updatingUserId === user.id">Salvando...</span>
                                                <span v-else-if="isLastAdmin(user)">Único Admin</span>
                                                <span v-else-if="user.role === 'ADMIN'">Tornar Usuário</span>
                                                <span v-else>Promover</span>
                                            </WeGoButton>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
            </div>

            <!-- ABA 3: CARONAS -->
            <div
                v-else-if="activeTab === 'routines'"
                id="panel-routines"
                role="tabpanel"
                aria-labelledby="tab-routines"
                class="space-y-4"
            >
                <!-- Filtro enxuto de status -->
                <div class="wego-glass-surface flex flex-wrap items-center justify-between gap-2 rounded-wego-card p-3">
                    <div
                        class="flex flex-wrap items-center gap-2"
                        role="group"
                        aria-label="Filtrar caronas por status"
                    >
                        <button
                            v-for="statusOption in routineStatusOptions"
                            :key="statusOption.value"
                            type="button"
                            :aria-pressed="routineStatusFilter === statusOption.value"
                            class="inline-flex min-h-[44px] touch-manipulation items-center justify-center rounded-xl px-4 py-2 font-body text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            :class="
                                routineStatusFilter === statusOption.value
                                    ? 'bg-primary text-white shadow-wego-card'
                                    : 'wego-glass-pill text-ink-soft hover:border-primary/40 hover:text-primary-deep'
                            "
                            @click="selectRoutineStatus(statusOption.value)"
                        >
                            {{ statusOption.label }}
                        </button>
                    </div>

                    <span class="px-2 text-xs font-semibold text-ink-soft">
                        {{ routines.length }} {{ routines.length === 1 ? 'carona' : 'caronas' }}
                    </span>
                </div>

                <!-- Estado vazio -->
                <p
                    v-if="routines.length === 0"
                    class="wego-card-calm px-6 py-10 text-center text-sm font-medium text-ink-soft"
                >
                    Nenhuma carona encontrada.
                </p>

                <template v-else>
                    <!-- MOBILE (< md): Cards limpos estilo BlaBlaCar (zero overflow em 320px) -->
                    <div class="space-y-3 md:hidden">
                        <article
                            v-for="routine in routines"
                            :key="`mobile-routine-${routine.id}`"
                            class="wego-card-calm min-w-0 space-y-3 p-4"
                            :class="routine.is_active ? '' : 'opacity-80'"
                        >
                            <div class="flex min-w-0 items-start gap-3">
                                <span
                                    class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border"
                                    :class="
                                        routine.role_in_routine === 'driver'
                                            ? 'border-primary/15 bg-pastel-lavender text-primary-deep'
                                            : 'border-sky-ink/15 bg-pastel-sky text-sky-ink'
                                    "
                                    aria-hidden="true"
                                >
                                    <Car
                                        v-if="routine.role_in_routine === 'driver'"
                                        class="h-6 w-6"
                                        :stroke-width="2"
                                    />
                                    <UserRound v-else class="h-6 w-6" :stroke-width="2" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="break-words font-display text-base font-extrabold text-ink">
                                            {{ routine.title }}
                                        </h3>
                                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-surface px-2.5 py-0.5 text-xs font-bold text-ink">
                                            <Clock class="h-3.5 w-3.5 text-primary" :stroke-width="2" aria-hidden="true" />
                                            {{ routine.departure_time }}
                                        </span>
                                    </div>
                                    <p v-if="routine.user" class="mt-0.5 break-all text-xs text-ink-soft">
                                        {{ routine.user.name }}
                                    </p>
                                </div>
                            </div>

                            <!-- Conector vertical ● Origem → ■ Destino -->
                            <div class="flex gap-2.5 rounded-wego-input bg-surface p-3 text-xs">
                                <div class="flex flex-col items-center pt-1" aria-hidden="true">
                                    <span class="h-2.5 w-2.5 rounded-full bg-primary" />
                                    <span class="my-1 h-4 w-px bg-line" />
                                    <span class="h-2.5 w-2.5 rounded-[3px] bg-sky-ink" />
                                </div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <p class="break-words font-medium text-ink">
                                        {{ routine.origin_label }}
                                    </p>
                                    <p class="break-words text-ink-soft">
                                        {{ routine.destination_label }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                                <WeGoBadgeStatus
                                    :tone="routine.role_in_routine === 'driver' ? 'motorista' : 'passageiro'"
                                    size="sm"
                                    :label="routine.role_label"
                                />
                                <WeGoBadgeStatus
                                    :tone="routine.is_active ? 'confirmado' : 'cancelado'"
                                    size="sm"
                                    :label="routine.is_active ? 'Ativa' : 'Pausada'"
                                />
                                <span
                                    v-if="routine.role_in_routine === 'driver'"
                                    class="inline-flex items-center gap-1 rounded-full border border-warn/25 bg-pastel-butter px-2.5 py-0.5 text-[11px] text-amber-900"
                                >
                                    <Route class="h-3 w-3 shrink-0" :stroke-width="2" aria-hidden="true" />
                                    {{ formatDetourShort(routine.detour_radius_km) }}
                                </span>
                                <span class="rounded-full bg-surface px-2.5 py-0.5 text-[11px] text-ink-soft">
                                    {{ routine.seats }}
                                    {{
                                        routine.role_in_routine === 'driver'
                                            ? routine.seats === 1
                                                ? 'vaga'
                                                : 'vagas'
                                            : routine.seats === 1
                                              ? 'lugar'
                                              : 'lugares'
                                    }}
                                </span>
                            </div>

                            <DayChips
                                v-if="routine.days_of_week?.length"
                                :days="routine.days_of_week"
                                :options="dayOptions"
                                compact
                            />

                            <WeGoButton
                                :variant="routine.is_active ? 'secondary' : 'accent'"
                                size="sm"
                                block
                                :loading="togglingRoutineId === routine.id"
                                :disabled="togglingRoutineId === routine.id"
                                @click="toggleRoutine(routine)"
                            >
                                <PauseCircle
                                    v-if="routine.is_active && togglingRoutineId !== routine.id"
                                    class="h-4 w-4 shrink-0"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                                <PlayCircle
                                    v-else-if="togglingRoutineId !== routine.id"
                                    class="h-4 w-4 shrink-0"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                                <span v-if="togglingRoutineId === routine.id">Atualizando...</span>
                                <span v-else>{{ routine.is_active ? 'Pausar' : 'Ativar' }}</span>
                            </WeGoButton>
                        </article>
                    </div>

                    <!-- DESKTOP (>= md): Tabela semântica acessível -->
                    <div class="hidden md:block">
                        <div
                            class="max-w-full overflow-x-auto rounded-wego-card border border-line bg-white/95 shadow-wego-card focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            role="region"
                            aria-label="Tabela de caronas e rotinas cadastradas"
                            tabindex="0"
                        >
                            <table class="min-w-full divide-y divide-line text-left">
                                <thead class="bg-surface/90">
                                    <tr class="font-body text-xs font-bold uppercase tracking-wider text-ink-soft">
                                        <th scope="col" class="px-5 py-3.5">Carona</th>
                                        <th scope="col" class="px-4 py-3.5">Trajeto</th>
                                        <th scope="col" class="px-4 py-3.5">Detalhes</th>
                                        <th scope="col" class="px-4 py-3.5">Status</th>
                                        <th scope="col" class="px-5 py-3.5 text-right">Ação</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line text-sm">
                                    <tr
                                        v-for="routine in routines"
                                        :key="`desktop-routine-${routine.id}`"
                                        class="transition-colors hover:bg-canvas/80"
                                        :class="routine.is_active ? '' : 'opacity-80'"
                                    >
                                        <td class="max-w-[230px] px-5 py-3.5 align-top">
                                            <div class="flex items-start gap-3">
                                                <span
                                                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border"
                                                    :class="
                                                        routine.role_in_routine === 'driver'
                                                            ? 'border-primary/15 bg-pastel-lavender text-primary-deep'
                                                            : 'border-sky-ink/15 bg-pastel-sky text-sky-ink'
                                                    "
                                                    aria-hidden="true"
                                                >
                                                    <Car
                                                        v-if="routine.role_in_routine === 'driver'"
                                                        class="h-5 w-5"
                                                        :stroke-width="2"
                                                    />
                                                    <UserRound v-else class="h-5 w-5" :stroke-width="2" />
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-ink">
                                                        {{ routine.title }}
                                                    </p>
                                                    <p v-if="routine.user" class="mt-0.5 truncate text-xs text-ink-soft">
                                                        {{ routine.user.name }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="max-w-[280px] px-4 py-3.5 align-top text-xs">
                                            <div class="flex gap-2">
                                                <div class="flex flex-col items-center pt-1" aria-hidden="true">
                                                    <span class="h-2 w-2 rounded-full bg-primary" />
                                                    <span class="my-0.5 h-3.5 w-px bg-line" />
                                                    <span class="h-2 w-2 rounded-[2px] bg-sky-ink" />
                                                </div>
                                                <div class="min-w-0 space-y-1.5">
                                                    <p class="truncate font-medium text-ink">
                                                        {{ routine.origin_label }}
                                                    </p>
                                                    <p class="truncate text-ink-soft">
                                                        {{ routine.destination_label }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-4 py-3.5 align-top text-xs">
                                            <div class="space-y-1.5">
                                                <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-surface px-2.5 py-0.5 text-ink">
                                                        <Clock class="h-3.5 w-3.5 text-primary" :stroke-width="2" aria-hidden="true" />
                                                        {{ routine.departure_time }}
                                                    </span>
                                                    <span
                                                        v-if="routine.role_in_routine === 'driver'"
                                                        class="inline-flex items-center gap-1 rounded-full border border-warn/25 bg-pastel-butter px-2.5 py-0.5 text-amber-900"
                                                    >
                                                        <Route class="h-3 w-3 shrink-0" :stroke-width="2" aria-hidden="true" />
                                                        {{ formatDetourShort(routine.detour_radius_km) }}
                                                    </span>
                                                    <span class="rounded-full bg-surface px-2.5 py-0.5 text-ink-soft">
                                                        {{ routine.seats }}
                                                        {{
                                                            routine.role_in_routine === 'driver'
                                                                ? routine.seats === 1
                                                                    ? 'vaga'
                                                                    : 'vagas'
                                                                : routine.seats === 1
                                                                  ? 'lugar'
                                                                  : 'lugares'
                                                        }}
                                                    </span>
                                                </div>
                                                <DayChips
                                                    v-if="routine.days_of_week?.length"
                                                    :days="routine.days_of_week"
                                                    :options="dayOptions"
                                                    compact
                                                />
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3.5 align-top">
                                            <div class="flex flex-col items-start gap-1.5">
                                                <WeGoBadgeStatus
                                                    :tone="
                                                        routine.role_in_routine === 'driver'
                                                            ? 'motorista'
                                                            : 'passageiro'
                                                    "
                                                    size="sm"
                                                    :label="routine.role_label"
                                                />
                                                <WeGoBadgeStatus
                                                    :tone="routine.is_active ? 'confirmado' : 'cancelado'"
                                                    size="sm"
                                                    :label="routine.is_active ? 'Ativa' : 'Pausada'"
                                                />
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-3.5 align-top text-right">
                                            <WeGoButton
                                                :variant="routine.is_active ? 'secondary' : 'accent'"
                                                size="sm"
                                                :loading="togglingRoutineId === routine.id"
                                                :disabled="togglingRoutineId === routine.id"
                                                @click="toggleRoutine(routine)"
                                            >
                                                <PauseCircle
                                                    v-if="routine.is_active && togglingRoutineId !== routine.id"
                                                    class="h-4 w-4 shrink-0"
                                                    :stroke-width="2"
                                                    aria-hidden="true"
                                                />
                                                <PlayCircle
                                                    v-else-if="togglingRoutineId !== routine.id"
                                                    class="h-4 w-4 shrink-0"
                                                    :stroke-width="2"
                                                    aria-hidden="true"
                                                />
                                                <span v-if="togglingRoutineId === routine.id">
                                                    Salvando...
                                                </span>
                                                <span v-else>
                                                    {{ routine.is_active ? 'Pausar' : 'Ativar' }}
                                                </span>
                                            </WeGoButton>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
            </div>

            <!-- ABA 4: PRECIFICAÇÃO -->
            <div
                v-else
                id="panel-pricing"
                role="tabpanel"
                aria-labelledby="tab-pricing"
                class="grid grid-cols-1 gap-4 lg:grid-cols-12"
            >
                <!-- Formulário de Parâmetros -->
                <form
                    class="wego-card-calm space-y-5 p-4 sm:p-6 lg:col-span-7"
                    @submit.prevent="submitPricing"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-primary/15 bg-pastel-lavender text-primary-deep"
                                aria-hidden="true"
                            >
                                <SlidersHorizontal class="h-6 w-6" :stroke-width="2" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="wego-title">Parâmetros de precificação</h2>
                                <p
                                    v-if="pricingSetting?.updated_at"
                                    class="text-xs text-ink-soft"
                                >
                                    Atualizado em {{ formatDateBr(pricingSetting.updated_at) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <!-- Tarifa de ônibus de referência -->
                        <div class="min-w-0">
                            <label
                                for="pricing-bus-fare"
                                class="mb-1.5 block font-body text-xs font-semibold text-ink"
                            >
                                Tarifa de ônibus de referência (R$)
                            </label>
                            <input
                                id="pricing-bus-fare"
                                v-model="pricingForm.bus_fare_brl"
                                type="number"
                                step="0.01"
                                min="0.5"
                                max="100"
                                inputmode="decimal"
                                required
                                class="min-h-[48px] w-full rounded-xl border border-line bg-white/95 px-3.5 py-2.5 font-body text-base text-ink transition focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/25"
                                :class="{
                                    'border-danger focus:border-danger focus:ring-danger/25':
                                        pricingForm.errors.bus_fare_brl,
                                }"
                            />
                            <p
                                v-if="pricingForm.errors.bus_fare_brl"
                                class="mt-1 text-xs font-medium text-danger"
                            >
                                {{ pricingForm.errors.bus_fare_brl }}
                            </p>
                        </div>

                        <!-- Distância de referência -->
                        <div class="min-w-0">
                            <label
                                for="pricing-reference-km"
                                class="mb-1.5 block font-body text-xs font-semibold text-ink"
                            >
                                Distância de referência (km)
                            </label>
                            <input
                                id="pricing-reference-km"
                                v-model="pricingForm.reference_distance_km"
                                type="number"
                                step="0.1"
                                min="0.5"
                                max="200"
                                inputmode="decimal"
                                required
                                class="min-h-[48px] w-full rounded-xl border border-line bg-white/95 px-3.5 py-2.5 font-body text-base text-ink transition focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/25"
                                :class="{
                                    'border-danger focus:border-danger focus:ring-danger/25':
                                        pricingForm.errors.reference_distance_km,
                                }"
                            />
                            <p
                                v-if="pricingForm.errors.reference_distance_km"
                                class="mt-1 text-xs font-medium text-danger"
                            >
                                {{ pricingForm.errors.reference_distance_km }}
                            </p>
                        </div>

                        <!-- Taxa de serviço do app -->
                        <div class="min-w-0">
                            <label
                                for="pricing-service-fee"
                                class="mb-1.5 block font-body text-xs font-semibold text-ink"
                            >
                                Taxa de serviço do app (%)
                            </label>
                            <input
                                id="pricing-service-fee"
                                v-model="pricingForm.service_fee_percent"
                                type="number"
                                step="0.1"
                                min="0"
                                max="50"
                                inputmode="decimal"
                                required
                                class="min-h-[48px] w-full rounded-xl border border-line bg-white/95 px-3.5 py-2.5 font-body text-base text-ink transition focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/25"
                                :class="{
                                    'border-danger focus:border-danger focus:ring-danger/25':
                                        pricingForm.errors.service_fee_percent,
                                }"
                            />
                            <p
                                v-if="pricingForm.errors.service_fee_percent"
                                class="mt-1 text-xs font-medium text-danger"
                            >
                                {{ pricingForm.errors.service_fee_percent }}
                            </p>
                        </div>

                        <!-- Contribuição mínima -->
                        <div class="min-w-0">
                            <label
                                for="pricing-minimum-contribution"
                                class="mb-1.5 block font-body text-xs font-semibold text-ink"
                            >
                                Contribuição mínima (R$)
                            </label>
                            <input
                                id="pricing-minimum-contribution"
                                v-model="pricingForm.minimum_contribution_brl"
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                inputmode="decimal"
                                required
                                class="min-h-[48px] w-full rounded-xl border border-line bg-white/95 px-3.5 py-2.5 font-body text-base text-ink transition focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/25"
                                :class="{
                                    'border-danger focus:border-danger focus:ring-danger/25':
                                        pricingForm.errors.minimum_contribution_brl,
                                }"
                            />
                            <p
                                v-if="pricingForm.errors.minimum_contribution_brl"
                                class="mt-1 text-xs font-medium text-danger"
                            >
                                {{ pricingForm.errors.minimum_contribution_brl }}
                            </p>
                        </div>
                    </div>

                    <!-- Aviso conciso sobre impacto em novas simulações/viagens -->
                    <div
                        class="flex items-start gap-2.5 rounded-xl border border-sky-ink/15 bg-pastel-sky/75 px-3.5 py-3 text-xs text-sky-ink"
                    >
                        <Info class="mt-0.5 h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                        <p class="font-medium leading-relaxed">
                            Alterações valem apenas para novas simulações e viagens. Viagens já
                            agendadas mantêm o valor congelado no momento da aceitação.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <WeGoButton
                            type="submit"
                            variant="primary"
                            size="md"
                            :loading="pricingForm.processing"
                            :disabled="pricingForm.processing"
                            class="w-full sm:w-auto"
                        >
                            Salvar parâmetros
                        </WeGoButton>
                    </div>
                </form>

                <!-- Preview em Tempo Real + Simulação Instantânea -->
                <aside class="wego-card-calm space-y-4 p-4 sm:p-6 lg:col-span-5">
                    <div class="flex items-center gap-3">
                        <span
                            class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-accent-deep/15 bg-pastel-sage text-accent-deep"
                            aria-hidden="true"
                        >
                            <Calculator class="h-6 w-6" :stroke-width="2" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="wego-title">Simulação instantânea</h2>
                            <p class="text-xs text-ink-soft">Cálculo atualizado em tempo real</p>
                        </div>
                    </div>

                    <!-- Tarifa-base por km calculada -->
                    <div class="rounded-xl border border-primary/15 bg-pastel-lavender/75 p-4">
                        <span class="block text-xs font-semibold text-primary-deep">
                            Tarifa-base calculada por km
                        </span>
                        <p class="mt-1 font-display text-2xl font-extrabold text-primary-deep">
                            {{ livePricingPreview.baseRateFormatted }}
                        </p>
                    </div>

                    <!-- Simulações: 2 km (mínimo) e 10 km (padrão) -->
                    <div class="space-y-3">
                        <article
                            v-for="sim in [
                                {
                                    key: 'short',
                                    title: 'Trecho curto (2 km)',
                                    data: livePricingPreview.shortRide,
                                },
                                {
                                    key: 'standard',
                                    title: 'Trecho padrão (10 km)',
                                    data: livePricingPreview.standardRide,
                                },
                            ]"
                            :key="sim.key"
                            class="rounded-xl border border-line bg-surface/80 p-3.5"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="font-display text-sm font-extrabold text-ink">
                                    {{ sim.title }}
                                </h3>
                                <span
                                    v-if="sim.data.minimumApplied"
                                    class="rounded-full border border-warn/25 bg-pastel-butter px-2.5 py-0.5 text-[11px] font-bold text-amber-900"
                                >
                                    Mínimo aplicado
                                </span>
                            </div>

                            <dl class="mt-3 space-y-1.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-ink-soft">Contribuição-base (motorista)</dt>
                                    <dd class="font-semibold text-ink">
                                        {{ formatBrl(sim.data.baseContribution) }}
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-ink-soft">
                                        Taxa do app ({{ livePricingPreview.feePercent }}%)
                                    </dt>
                                    <dd class="font-semibold text-ink">
                                        {{ formatBrl(sim.data.serviceFee) }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-2 border-t border-line pt-2 text-sm"
                                >
                                    <dt class="font-bold text-ink">Total do passageiro</dt>
                                    <dd class="font-display font-extrabold text-primary-deep">
                                        {{ formatBrl(sim.data.totalPassenger) }}
                                    </dd>
                                </div>
                            </dl>
                        </article>
                    </div>
                </aside>
            </div>
        </section>

        <!-- Popup centralizado de confirmação para alteração de papel RBAC -->
        <WeGoConfirmModal
            :show="Boolean(pendingUser)"
            :tone="pendingRoleAction.tone"
            :title="pendingRoleAction.title"
            :description="pendingRoleAction.description"
            :confirm-label="pendingRoleAction.confirmLabel"
            cancel-label="Cancelar"
            :processing="Boolean(pendingUser && updatingUserId === pendingUser.id)"
            @confirm="confirmToggleUserRole"
            @close="closeRoleConfirm"
        >
            <template #icon>
                <ShieldCheck
                    v-if="pendingRoleAction.isPromoting"
                    class="h-7 w-7"
                    :stroke-width="2"
                />
                <ShieldAlert v-else class="h-7 w-7" :stroke-width="2" />
            </template>

            <div
                v-if="pendingUser"
                class="rounded-wego-input border border-line bg-surface/90 p-3.5"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <WeGoAvatar
                        :name="pendingUser.name"
                        :tone="pendingUser.role === 'ADMIN' ? 'primary' : 'sky'"
                        size="sm"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-display text-sm font-extrabold text-ink">
                            {{ pendingUser.name }}
                        </p>
                        <p class="break-all text-xs text-ink-soft">
                            {{ pendingUser.email }}
                        </p>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center justify-center gap-2 border-t border-line pt-3 text-xs font-semibold">
                    <WeGoBadgeStatus
                        :tone="pendingUser.role === 'ADMIN' ? 'info' : 'neutro'"
                        size="sm"
                        :label="pendingUser.role_label"
                    />
                    <ArrowRight class="h-4 w-4 text-ink-soft" aria-hidden="true" />
                    <WeGoBadgeStatus
                        :tone="pendingRoleAction.isPromoting ? 'info' : 'neutro'"
                        size="sm"
                        :label="pendingRoleAction.isPromoting ? 'Administrador' : 'Usuário'"
                    />
                </div>
            </div>
        </WeGoConfirmModal>
    </AuthenticatedLayout>
</template>
