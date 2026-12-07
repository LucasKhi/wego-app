<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    ArrowRight,
    Calendar,
    Car,
    CheckCircle2,
    Clock,
    Compass,
    MapPin,
    PauseCircle,
    PlayCircle,
    RefreshCw,
    Route,
    Search,
    Shield,
    ShieldAlert,
    ShieldCheck,
    Star,
    UserCheck,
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
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user ?? null);

// Abre automaticamente na aba pertinente caso filtros tenham sido aplicados na URL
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
const togglingRoutineId = ref(null);
const isFiltering = ref(false);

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
        label: 'Visão Geral',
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
]);

const roleFilterOptions = [
    { value: 'ALL', label: 'Todos' },
    { value: 'ADMIN', label: 'Administradores' },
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
    const nextEl = document.getElementById(`tab-${tabs.value[nextIndex].id}`);
    nextEl?.focus();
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

function toggleUserRole(user) {
    const nextRole = user.role === 'ADMIN' ? 'USER' : 'ADMIN';
    updatingUserId.value = user.id;

    router.patch(
        route('admin.users.role', user.id),
        { role: nextRole },
        {
            preserveScroll: true,
            onFinish: () => {
                updatingUserId.value = null;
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

function formatDetourKm(km) {
    const num = Number(km ?? 0);
    if (!Number.isFinite(num) || num <= 0) {
        return 'Sem desvio (0 km)';
    }
    const formatted = Number.isInteger(num) ? String(num) : num.toFixed(1).replace('.', ',');
    return `Desvio máx. ${formatted} km`;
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
    <Head title="Painel Administrativo" />

    <AuthenticatedLayout>
        <section class="space-y-5 sm:space-y-6">
            <!-- Cabeçalho Administrativo Calmo (WeGo Pastel + Liquid Glass Sutil) -->
            <header class="wego-glass-surface rounded-wego-showcase p-4 sm:p-6">
                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div class="flex min-w-0 items-start gap-3.5 sm:gap-4">
                        <span
                            class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary-deep shadow-sm"
                            aria-hidden="true"
                        >
                            <ShieldCheck class="h-6 w-6" :stroke-width="2" />
                        </span>

                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <WeGoBadgeStatus
                                    tone="info"
                                    size="sm"
                                    label="Administrador · RBAC"
                                />
                                <span
                                    v-if="currentUser?.name"
                                    class="truncate font-body text-xs font-medium text-ink-soft"
                                >
                                    Sessão de <strong class="text-ink">{{ currentUser.name }}</strong>
                                </span>
                            </div>

                            <h1 class="wego-display">Painel Administrativo</h1>

                            <p class="wego-support wego-prose">
                                Acompanhe os indicadores da plataforma, gerencie papéis de acesso e
                                modere caronas ativas com leitura clara e tranquila.
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <WeGoButton
                            variant="glass"
                            size="sm"
                            :loading="isFiltering"
                            class="w-full md:w-auto"
                            title="Atualizar dados do painel"
                            @click="applyFilters()"
                        >
                            <RefreshCw
                                v-if="!isFiltering"
                                class="h-4 w-4 text-primary-deep"
                                :stroke-width="2"
                                aria-hidden="true"
                            />
                            <span>Atualizar painel</span>
                        </WeGoButton>
                    </div>
                </div>
            </header>

            <!-- Grade de KPIs Globais (Mobile-First 1 → 2 → 4 colunas, Ícones 48×48 Pastéis) -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
                <!-- KPI 1: Usuários -->
                <article class="wego-card-calm min-w-0 p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-body text-xs font-semibold text-ink-soft">
                                Usuários cadastrados
                            </p>
                            <p class="mt-1 font-display text-3xl font-extrabold leading-none text-ink">
                                {{ metrics.total_users }}
                            </p>
                        </div>
                        <span
                            class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary-deep"
                            aria-hidden="true"
                        >
                            <Users class="h-6 w-6" :stroke-width="2" />
                        </span>
                    </div>
                    <div class="mt-3.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 border-t border-line pt-3 text-xs font-medium text-ink-soft">
                        <span class="inline-flex items-center gap-1 font-semibold text-accent-deep">
                            <UserCheck class="h-3.5 w-3.5 shrink-0" :stroke-width="2" aria-hidden="true" />
                            {{ metrics.verified_users }} verificados
                        </span>
                        <span aria-hidden="true">·</span>
                        <span>{{ metrics.admin_users }} admin · {{ metrics.standard_users }} padrão</span>
                    </div>
                </article>

                <!-- KPI 2: Caronas Ativas -->
                <article class="wego-card-calm min-w-0 p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-body text-xs font-semibold text-ink-soft">
                                Caronas e rotinas ativas
                            </p>
                            <p class="mt-1 font-display text-3xl font-extrabold leading-none text-ink">
                                {{ metrics.active_routines }}
                                <span class="font-body text-sm font-semibold text-ink-soft">
                                    / {{ metrics.total_routines }}
                                </span>
                            </p>
                        </div>
                        <span
                            class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-sky-ink/15 bg-pastel-sky text-sky-ink"
                            aria-hidden="true"
                        >
                            <Car class="h-6 w-6" :stroke-width="2" />
                        </span>
                    </div>
                    <div class="mt-3.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 border-t border-line pt-3 text-xs font-medium text-ink-soft">
                        <span class="font-semibold text-primary-deep">
                            {{ metrics.driver_routines }} motorista
                        </span>
                        <span aria-hidden="true">·</span>
                        <span class="font-semibold text-sky-ink">
                            {{ metrics.passenger_routines }} passageiro
                        </span>
                    </div>
                </article>

                <!-- KPI 3: Viagens -->
                <article class="wego-card-calm min-w-0 p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-body text-xs font-semibold text-ink-soft">
                                Viagens registradas
                            </p>
                            <p class="mt-1 font-display text-3xl font-extrabold leading-none text-ink">
                                {{ metrics.total_trips }}
                            </p>
                        </div>
                        <span
                            class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-accent-deep/15 bg-pastel-sage text-accent-deep"
                            aria-hidden="true"
                        >
                            <CheckCircle2 class="h-6 w-6" :stroke-width="2" />
                        </span>
                    </div>
                    <div class="mt-3.5 flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-line pt-3 text-xs font-medium text-ink-soft">
                        <span class="font-semibold text-accent-deep">
                            {{ metrics.completed_trips }} concluídas
                        </span>
                        <span aria-hidden="true">·</span>
                        <span>{{ metrics.confirmed_trips }} conf.</span>
                        <span aria-hidden="true">·</span>
                        <span>{{ metrics.scheduled_trips }} agend.</span>
                    </div>
                </article>

                <!-- KPI 4: Solicitações & Segurança -->
                <article class="wego-card-calm min-w-0 p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-body text-xs font-semibold text-ink-soft">
                                Solicitações e segurança
                            </p>
                            <p class="mt-1 font-display text-3xl font-extrabold leading-none text-ink">
                                {{ metrics.total_requests }}
                            </p>
                        </div>
                        <span
                            class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border"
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
                    </div>
                    <div class="mt-3.5 flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-line pt-3 text-xs font-medium text-ink-soft">
                        <span>{{ metrics.pending_requests }} pend.</span>
                        <span aria-hidden="true">·</span>
                        <span class="font-semibold text-accent-deep">
                            {{ metrics.accepted_requests }} aceitas
                        </span>
                        <span aria-hidden="true">·</span>
                        <span :class="metrics.total_incidents > 0 ? 'font-semibold text-amber-900' : ''">
                            {{ metrics.total_incidents }} relatos
                        </span>
                    </div>
                </article>
            </div>

            <!-- Barra de Abas (Liquid Glass Sutil + WAI-ARIA + Alvos >= 48px) -->
            <div
                class="wego-glass-surface rounded-wego-card p-1.5"
                role="tablist"
                aria-label="Seções do painel administrativo"
            >
                <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-3">
                    <button
                        v-for="(tab, index) in tabs"
                        :id="`tab-${tab.id}`"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === tab.id"
                        :aria-controls="`panel-${tab.id}`"
                        :tabindex="activeTab === tab.id ? 0 : -1"
                        class="inline-flex min-h-[48px] touch-manipulation items-center justify-center gap-2 rounded-wego-input px-4 py-2.5 font-body text-sm font-semibold transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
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
                            class="h-5 w-5 shrink-0"
                            :stroke-width="2"
                            aria-hidden="true"
                        />
                        <span>{{ tab.label }}</span>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-bold"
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

            <!-- ABA 1: VISÃO GERAL & HISTÓRICO RECENTE -->
            <div
                v-if="activeTab === 'overview'"
                id="panel-overview"
                role="tabpanel"
                aria-labelledby="tab-overview"
                class="space-y-5"
            >
                <!-- Resumo Operacional Calmo -->
                <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <div class="wego-card-calm min-w-0 p-3.5 sm:p-4">
                        <span class="block font-body text-xs font-semibold text-ink-soft">
                            Viagens agendadas
                        </span>
                        <p class="mt-1 font-display text-2xl font-extrabold text-ink">
                            {{ metrics.scheduled_trips }}
                        </p>
                    </div>
                    <div class="wego-card-calm min-w-0 p-3.5 sm:p-4">
                        <span class="block font-body text-xs font-semibold text-ink-soft">
                            Viagens canceladas
                        </span>
                        <p class="mt-1 font-display text-2xl font-extrabold text-danger">
                            {{ metrics.canceled_trips }}
                        </p>
                    </div>
                    <div class="wego-card-calm min-w-0 p-3.5 sm:p-4">
                        <span class="block font-body text-xs font-semibold text-ink-soft">
                            Avaliações enviadas
                        </span>
                        <p class="mt-1 font-display text-2xl font-extrabold text-ink">
                            {{ metrics.total_reviews }}
                        </p>
                    </div>
                    <div class="wego-card-calm min-w-0 p-3.5 sm:p-4">
                        <span class="block font-body text-xs font-semibold text-ink-soft">
                            Relatos de incidente
                        </span>
                        <p
                            class="mt-1 font-display text-2xl font-extrabold"
                            :class="metrics.total_incidents > 0 ? 'text-amber-900' : 'text-accent-deep'"
                        >
                            {{ metrics.total_incidents }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <!-- Histórico Recente de Viagens -->
                    <section class="wego-card-calm min-w-0 p-4 sm:p-5">
                        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-accent-deep/15 bg-pastel-sage text-accent-deep"
                                    aria-hidden="true"
                                >
                                    <Calendar class="h-6 w-6" :stroke-width="2" />
                                </span>
                                <div class="min-w-0">
                                    <h2 class="wego-title">Viagens recentes</h2>
                                    <p class="text-xs text-ink-soft">
                                        Últimas 15 viagens agendadas, confirmadas ou concluídas.
                                    </p>
                                </div>
                            </div>
                            <WeGoBadgeStatus
                                tone="neutro"
                                size="sm"
                                :label="`${recentTrips.length} registros`"
                            />
                        </div>

                        <WeGoInfoBanner
                            v-if="recentTrips.length === 0"
                            tone="sky"
                            title="Nenhuma viagem registrada"
                            description="Assim que caronas forem aceitas e agendadas, o histórico aparecerá aqui."
                        />

                        <div v-else class="space-y-3">
                            <article
                                v-for="trip in recentTrips"
                                :key="trip.id"
                                class="min-w-0 rounded-wego-input border border-line bg-surface/80 p-3.5 transition-colors"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-ink">
                                        <span class="inline-flex items-center gap-1">
                                            <Calendar class="h-4 w-4 text-primary" :stroke-width="2" aria-hidden="true" />
                                            {{ formatDateBr(trip.scheduled_date) }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 rounded-full bg-pastel-sky px-2.5 py-0.5 font-semibold text-sky-ink">
                                            <Clock class="h-3.5 w-3.5" :stroke-width="2" aria-hidden="true" />
                                            {{ trip.departure_time }}
                                        </span>
                                    </div>
                                    <WeGoBadgeStatus
                                        :tone="mapStatusTone(trip.status)"
                                        size="sm"
                                        :label="trip.status_label"
                                    />
                                </div>

                                <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-sm text-ink">
                                    <span class="font-semibold">
                                        {{ trip.driver?.name ?? 'Motorista indisponível' }}
                                    </span>
                                    <ArrowRight class="h-4 w-4 shrink-0 text-ink-soft" aria-hidden="true" />
                                    <span class="font-semibold">
                                        {{ trip.passenger?.name ?? 'Passageiro indisponível' }}
                                    </span>
                                </div>

                                <div class="mt-2 flex items-start gap-2 text-xs text-ink-soft">
                                    <MapPin
                                        class="mt-0.5 h-4 w-4 shrink-0 text-primary"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    <span class="min-w-0 break-words">
                                        {{ trip.origin_label }} → {{ trip.destination_label }}
                                    </span>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
                                    <span
                                        class="rounded-full border px-2.5 py-0.5"
                                        :class="
                                            trip.driver_confirmed
                                                ? 'border-accent-deep/20 bg-pastel-sage text-accent-deep'
                                                : 'border-line bg-white text-ink-soft'
                                        "
                                    >
                                        Motorista: {{ trip.driver_confirmed ? 'confirmado' : 'pendente' }}
                                    </span>
                                    <span
                                        class="rounded-full border px-2.5 py-0.5"
                                        :class="
                                            trip.passenger_confirmed
                                                ? 'border-accent-deep/20 bg-pastel-sage text-accent-deep'
                                                : 'border-line bg-white text-ink-soft'
                                        "
                                    >
                                        Passageiro: {{ trip.passenger_confirmed ? 'confirmado' : 'pendente' }}
                                    </span>
                                </div>
                            </article>
                        </div>
                    </section>

                    <!-- Solicitações Recentes -->
                    <section class="wego-card-calm min-w-0 p-4 sm:p-5">
                        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary-deep"
                                    aria-hidden="true"
                                >
                                    <Compass class="h-6 w-6" :stroke-width="2" />
                                </span>
                                <div class="min-w-0">
                                    <h2 class="wego-title">Solicitações recentes</h2>
                                    <p class="text-xs text-ink-soft">
                                        Últimas 15 combinações enviadas entre participantes.
                                    </p>
                                </div>
                            </div>
                            <WeGoBadgeStatus
                                tone="neutro"
                                size="sm"
                                :label="`${recentRequests.length} registros`"
                            />
                        </div>

                        <WeGoInfoBanner
                            v-if="recentRequests.length === 0"
                            tone="primary"
                            title="Nenhuma solicitação registrada"
                            description="As solicitações de carona enviadas pelos usuários aparecerão aqui."
                        />

                        <div v-else class="space-y-3">
                            <article
                                v-for="req in recentRequests"
                                :key="req.id"
                                class="min-w-0 rounded-wego-input border border-line bg-surface/80 p-3.5 transition-colors"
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

                                <div class="mt-2.5 grid grid-cols-1 gap-1.5 text-sm sm:grid-cols-2">
                                    <p class="min-w-0 truncate text-ink">
                                        <span class="text-ink-soft">Motorista:</span>
                                        <strong class="ml-1">{{ req.driver?.name ?? '—' }}</strong>
                                    </p>
                                    <p class="min-w-0 truncate text-ink">
                                        <span class="text-ink-soft">Passageiro:</span>
                                        <strong class="ml-1">{{ req.passenger?.name ?? '—' }}</strong>
                                    </p>
                                </div>

                                <p
                                    v-if="req.meeting_point_label"
                                    class="mt-2 flex items-start gap-2 text-xs text-ink-soft"
                                >
                                    <MapPin
                                        class="mt-0.5 h-4 w-4 shrink-0 text-sky-ink"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    <span class="min-w-0 break-words">{{ req.meeting_point_label }}</span>
                                </p>

                                <div v-if="req.selected_days?.length" class="mt-3">
                                    <DayChips :days="req.selected_days" :options="dayOptions" compact />
                                </div>
                            </article>
                        </div>
                    </section>
                </div>
            </div>

            <!-- ABA 2: GESTÃO DE USUÁRIOS -->
            <div
                v-else-if="activeTab === 'users'"
                id="panel-users"
                role="tabpanel"
                aria-labelledby="tab-users"
                class="space-y-4"
            >
                <!-- Barra de Busca e Filtros (Liquid Glass Sutil + Inputs 48px 16px) -->
                <div class="wego-glass-surface rounded-wego-card p-4">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                        <form
                            class="flex min-w-0 flex-1 flex-col gap-2.5 sm:flex-row sm:items-end"
                            @submit.prevent="applyFilters()"
                        >
                            <div class="min-w-0 flex-1">
                                <label
                                    for="admin-user-search"
                                    class="mb-1.5 block font-body text-xs font-semibold text-ink"
                                >
                                    Buscar usuário por nome ou e-mail
                                </label>
                                <div class="relative">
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
                                        placeholder="Ex.: Lucas ou lucas@wego.test"
                                        class="min-h-[48px] w-full rounded-wego-input border border-line bg-white/95 py-2.5 pl-11 pr-12 font-body text-base text-ink placeholder:text-ink-soft/80 transition focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/25"
                                    />
                                    <button
                                        v-if="searchInput"
                                        type="button"
                                        class="absolute right-1 top-1/2 inline-flex min-h-[44px] min-w-[44px] -translate-y-1/2 items-center justify-center rounded-xl text-ink-soft transition hover:bg-surface hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                        aria-label="Limpar campo de busca"
                                        @click="clearUserFilters"
                                    >
                                        <X class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>

                            <WeGoButton
                                type="submit"
                                variant="primary"
                                size="md"
                                :loading="isFiltering"
                                class="w-full sm:w-auto"
                            >
                                Filtrar
                            </WeGoButton>
                        </form>

                        <!-- Filtros de Papel RBAC -->
                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar usuários por papel">
                            <button
                                v-for="option in roleFilterOptions"
                                :key="option.value"
                                type="button"
                                :aria-pressed="roleFilter === option.value"
                                class="inline-flex min-h-[44px] touch-manipulation items-center justify-center rounded-full px-4 py-2 font-body text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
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

                <!-- Estado Vazio -->
                <div v-if="users.length === 0" class="space-y-3">
                    <WeGoInfoBanner
                        tone="primary"
                        title="Nenhum usuário encontrado"
                        description="Nenhum cadastro corresponde à busca ou ao filtro de papel selecionado."
                    />
                    <div v-if="hasActiveUserFilters" class="flex justify-center">
                        <WeGoButton variant="secondary" size="sm" @click="clearUserFilters">
                            Limpar filtros
                        </WeGoButton>
                    </div>
                </div>

                <template v-else>
                    <!-- MOBILE (< md): Cards estruturados sem overflow horizontal (320px+) -->
                    <div class="space-y-3 md:hidden">
                        <article
                            v-for="user in users"
                            :key="`mobile-user-${user.id}`"
                            class="wego-card-calm min-w-0 space-y-3.5 p-4"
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
                                    <p
                                        v-if="user.organization_name"
                                        class="mt-0.5 break-words text-xs text-ink-soft"
                                    >
                                        {{ user.organization_name }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <WeGoBadgeStatus
                                    :tone="user.role === 'ADMIN' ? 'info' : 'neutro'"
                                    size="sm"
                                    :label="user.role_label"
                                />
                                <WeGoBadgeStatus
                                    :tone="user.is_verified ? 'confirmado' : 'pendente'"
                                    size="sm"
                                    :label="user.is_verified ? 'E-mail verificado' : 'Verificação pendente'"
                                />
                            </div>

                            <dl class="grid grid-cols-3 gap-2 rounded-wego-input bg-surface p-2.5 text-center">
                                <div>
                                    <dt class="text-[11px] font-medium text-ink-soft">Rotinas</dt>
                                    <dd class="mt-0.5 font-display text-sm font-extrabold text-ink">
                                        {{ user.routines_count }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-medium text-ink-soft">Viagens</dt>
                                    <dd class="mt-0.5 font-display text-sm font-extrabold text-ink">
                                        {{ user.trips_count }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-medium text-ink-soft">Nota</dt>
                                    <dd class="mt-0.5 inline-flex items-center justify-center gap-1 font-display text-sm font-extrabold text-ink">
                                        <Star
                                            class="h-3.5 w-3.5 fill-amber-400 text-amber-500"
                                            aria-hidden="true"
                                        />
                                        {{ Number(user.rating_avg ?? 0).toFixed(1) }}
                                    </dd>
                                </div>
                            </dl>

                            <div class="flex flex-col gap-2 border-t border-line pt-3">
                                <span class="text-xs text-ink-soft">
                                    Cadastro em {{ formatDateBr(user.created_at) }}
                                </span>

                                <WeGoButton
                                    :variant="user.role === 'ADMIN' ? 'danger' : 'secondary'"
                                    size="sm"
                                    block
                                    :loading="updatingUserId === user.id"
                                    :disabled="updatingUserId === user.id || isLastAdmin(user)"
                                    :title="
                                        isLastAdmin(user)
                                            ? 'Não é possível remover o único administrador ativo da plataforma.'
                                            : user.role === 'ADMIN'
                                              ? 'Alterar papel para Usuário padrão'
                                              : 'Promover para Administrador'
                                    "
                                    @click="toggleUserRole(user)"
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
                                    <span v-else-if="isLastAdmin(user)">Único Admin ativo</span>
                                    <span v-else-if="user.role === 'ADMIN'">Tornar Usuário</span>
                                    <span v-else>Promover a Admin</span>
                                </WeGoButton>
                            </div>
                        </article>
                    </div>

                    <!-- DESKTOP (>= md): Tabela semântica acessível com scroll seguro -->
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
                                        <th scope="col" class="px-4 py-3.5">Papel RBAC</th>
                                        <th scope="col" class="px-4 py-3.5">Verificação</th>
                                        <th scope="col" class="px-4 py-3.5">Atividade</th>
                                        <th scope="col" class="px-5 py-3.5 text-right">Permissão</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line text-sm">
                                    <tr
                                        v-for="user in users"
                                        :key="`desktop-user-${user.id}`"
                                        class="transition-colors hover:bg-canvas/80"
                                    >
                                        <td class="px-5 py-4">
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
                                                    <p
                                                        v-if="user.organization_name"
                                                        class="truncate text-xs text-ink-soft"
                                                    >
                                                        {{ user.organization_name }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4">
                                            <WeGoBadgeStatus
                                                :tone="user.role === 'ADMIN' ? 'info' : 'neutro'"
                                                size="sm"
                                                :label="user.role_label"
                                            />
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4">
                                            <WeGoBadgeStatus
                                                :tone="user.is_verified ? 'confirmado' : 'pendente'"
                                                size="sm"
                                                :label="user.is_verified ? 'Verificado' : 'Pendente'"
                                            />
                                            <span class="mt-1 block text-xs text-ink-soft">
                                                {{ formatDateBr(user.created_at) }}
                                            </span>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4 text-xs text-ink-soft">
                                            <div class="space-y-1">
                                                <p>
                                                    <strong class="text-ink">{{ user.routines_count }}</strong>
                                                    {{ user.routines_count === 1 ? 'rotina' : 'rotinas' }} ·
                                                    <strong class="text-ink">{{ user.trips_count }}</strong>
                                                    {{ user.trips_count === 1 ? 'viagem' : 'viagens' }}
                                                </p>
                                                <p class="inline-flex items-center gap-1 rounded-full bg-pastel-butter px-2 py-0.5 font-semibold text-amber-900">
                                                    <Star
                                                        class="h-3 w-3 fill-amber-400 text-amber-500"
                                                        aria-hidden="true"
                                                    />
                                                    <span>{{ Number(user.rating_avg ?? 0).toFixed(2) }}</span>
                                                </p>
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-right">
                                            <WeGoButton
                                                :variant="user.role === 'ADMIN' ? 'danger' : 'secondary'"
                                                size="sm"
                                                :loading="updatingUserId === user.id"
                                                :disabled="updatingUserId === user.id || isLastAdmin(user)"
                                                :title="
                                                    isLastAdmin(user)
                                                        ? 'Não é possível remover o único administrador ativo da plataforma.'
                                                        : user.role === 'ADMIN'
                                                          ? 'Alterar papel para Usuário padrão'
                                                          : 'Promover para Administrador'
                                                "
                                                @click="toggleUserRole(user)"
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
                                                <span v-else-if="user.role === 'ADMIN'">
                                                    Tornar Usuário
                                                </span>
                                                <span v-else>Promover a Admin</span>
                                            </WeGoButton>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
            </div>

            <!-- ABA 3: GESTÃO DE CARONAS E ROTINAS -->
            <div
                v-else
                id="panel-routines"
                role="tabpanel"
                aria-labelledby="tab-routines"
                class="space-y-4"
            >
                <!-- Barra de Filtros de Status (Liquid Glass Sutil) -->
                <div class="wego-glass-surface rounded-wego-card p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-sky-ink/15 bg-pastel-sky text-sky-ink"
                                aria-hidden="true"
                            >
                                <Car class="h-6 w-6" :stroke-width="2" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="wego-title">Gestão de caronas e rotinas</h2>
                                <p class="text-xs text-ink-soft">
                                    Ative ou pause ofertas de motorista e solicitações de passageiro.
                                </p>
                            </div>
                        </div>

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
                                class="inline-flex min-h-[44px] touch-manipulation items-center justify-center rounded-full px-4 py-2 font-body text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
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
                    </div>
                </div>

                <!-- Estado Vazio -->
                <WeGoInfoBanner
                    v-if="routines.length === 0"
                    tone="sky"
                    title="Nenhuma carona encontrada"
                    description="Não há caronas ou rotinas cadastradas para o filtro selecionado."
                />

                <template v-else>
                    <!-- MOBILE (< md): Cards estruturados com ícones grandes 48×48 (zero overflow em 320px) -->
                    <div class="space-y-3 md:hidden">
                        <article
                            v-for="routine in routines"
                            :key="`mobile-routine-${routine.id}`"
                            class="wego-card-calm min-w-0 space-y-3.5 p-4"
                            :class="routine.is_active ? '' : 'opacity-85'"
                        >
                            <div class="flex min-w-0 items-start gap-3">
                                <span
                                    class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border"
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

                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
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
                                    </div>
                                    <h3 class="break-words font-display text-base font-extrabold text-ink">
                                        {{ routine.title }}
                                    </h3>
                                    <p v-if="routine.user" class="break-all text-xs text-ink-soft">
                                        Por <strong class="text-ink">{{ routine.user.name }}</strong> ·
                                        {{ routine.user.email }}
                                    </p>
                                </div>
                            </div>

                            <!-- Origem e Destino -->
                            <div class="space-y-2 rounded-wego-input bg-surface p-3 text-xs">
                                <div class="flex items-start gap-2">
                                    <span
                                        class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-primary"
                                        aria-hidden="true"
                                    />
                                    <span class="min-w-0 break-words text-ink">
                                        {{ routine.origin_label }}
                                    </span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <MapPin
                                        class="mt-0.5 h-4 w-4 shrink-0 text-sky-ink"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    <span class="min-w-0 break-words text-ink">
                                        {{ routine.destination_label }}
                                    </span>
                                </div>
                            </div>

                            <!-- Metadados: Horário, Vagas e Raio de Desvio -->
                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                <span class="inline-flex items-center gap-1 rounded-full bg-surface px-3 py-1 text-ink">
                                    <Clock class="h-3.5 w-3.5 text-primary" :stroke-width="2" aria-hidden="true" />
                                    {{ routine.departure_time }}
                                </span>

                                <span class="rounded-full bg-surface px-3 py-1 text-ink">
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

                                <span
                                    v-if="routine.role_in_routine === 'driver'"
                                    class="inline-flex items-center gap-1 rounded-full border border-warn/25 bg-pastel-butter px-3 py-1 text-amber-900"
                                >
                                    <Route class="h-3.5 w-3.5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                    {{ formatDetourKm(routine.detour_radius_km) }}
                                </span>
                            </div>

                            <DayChips
                                v-if="routine.days_of_week?.length"
                                :days="routine.days_of_week"
                                :options="dayOptions"
                                compact
                            />

                            <div class="flex flex-col gap-2 border-t border-line pt-3">
                                <span class="text-xs text-ink-soft">
                                    Criada em {{ formatDateBr(routine.created_at) }}
                                </span>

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
                                    <span v-else>
                                        {{ routine.is_active ? 'Pausar carona' : 'Ativar carona' }}
                                    </span>
                                </WeGoButton>
                            </div>
                        </article>
                    </div>

                    <!-- DESKTOP (>= md): Tabela semântica acessível com scroll seguro -->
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
                                        <th scope="col" class="px-5 py-3.5">Rotina e responsável</th>
                                        <th scope="col" class="px-4 py-3.5">Tipo e status</th>
                                        <th scope="col" class="px-4 py-3.5">Trajeto</th>
                                        <th scope="col" class="px-4 py-3.5">Horário, vagas e desvio</th>
                                        <th scope="col" class="px-5 py-3.5 text-right">Moderação</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line text-sm">
                                    <tr
                                        v-for="routine in routines"
                                        :key="`desktop-routine-${routine.id}`"
                                        class="transition-colors hover:bg-canvas/80"
                                        :class="routine.is_active ? '' : 'opacity-80'"
                                    >
                                        <td class="max-w-[260px] px-5 py-4 align-top">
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
                                                    <p v-if="routine.user" class="mt-0.5 text-xs text-ink-soft">
                                                        <strong class="text-ink">{{ routine.user.name }}</strong>
                                                        · {{ routine.user.email }}
                                                    </p>
                                                    <p class="mt-0.5 text-xs text-ink-soft">
                                                        Criada em {{ formatDateBr(routine.created_at) }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4 align-top">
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

                                        <td class="max-w-[280px] px-4 py-4 align-top text-xs">
                                            <div class="space-y-1.5">
                                                <p class="flex items-start gap-1.5 text-ink">
                                                    <span
                                                        class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-primary"
                                                        aria-hidden="true"
                                                    />
                                                    <span>{{ routine.origin_label }}</span>
                                                </p>
                                                <p class="flex items-start gap-1.5 text-ink-soft">
                                                    <MapPin
                                                        class="mt-0.5 h-3.5 w-3.5 shrink-0 text-sky-ink"
                                                        :stroke-width="2"
                                                        aria-hidden="true"
                                                    />
                                                    <span>{{ routine.destination_label }}</span>
                                                </p>
                                            </div>
                                        </td>

                                        <td class="px-4 py-4 align-top text-xs">
                                            <div class="space-y-2">
                                                <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-surface px-2.5 py-0.5 text-ink">
                                                        <Clock class="h-3.5 w-3.5 text-primary" :stroke-width="2" aria-hidden="true" />
                                                        {{ routine.departure_time }}
                                                    </span>
                                                    <span class="rounded-full bg-surface px-2.5 py-0.5 text-ink">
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

                                                <span
                                                    v-if="routine.role_in_routine === 'driver'"
                                                    class="inline-flex items-center gap-1 rounded-full border border-warn/25 bg-pastel-butter px-2.5 py-0.5 font-semibold text-amber-900"
                                                >
                                                    <Route class="h-3.5 w-3.5 shrink-0" :stroke-width="2" aria-hidden="true" />
                                                    {{ formatDetourKm(routine.detour_radius_km) }}
                                                </span>

                                                <DayChips
                                                    v-if="routine.days_of_week?.length"
                                                    :days="routine.days_of_week"
                                                    :options="dayOptions"
                                                    compact
                                                />
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 align-top text-right">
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
                                                    Atualizando...
                                                </span>
                                                <span v-else>
                                                    {{ routine.is_active ? 'Pausar carona' : 'Ativar carona' }}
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
        </section>
    </AuthenticatedLayout>
</template>
