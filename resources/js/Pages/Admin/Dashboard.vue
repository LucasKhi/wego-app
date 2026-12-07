<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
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
    UserCog,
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

// Abre automaticamente na aba pertinente caso filtros tenham sido aplicados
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
        label: 'Caronas e Rotinas',
        count: props.routines.length,
        icon: Car,
    },
]);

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
        <section class="space-y-6">
            <!-- Cabeçalho Administrativo -->
            <header
                class="relative overflow-hidden rounded-wego-showcase border border-line bg-gradient-to-br from-primary-deep via-primary to-[#6E3AA8] p-5 text-white shadow-wego-hero md:p-6"
            >
                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div class="space-y-1.5">
                        <div class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold tracking-wide text-white backdrop-blur-sm">
                            <ShieldCheck class="h-3.5 w-3.5 text-accent-tint" />
                            <span>Administrador · Controle RBAC</span>
                        </div>
                        <h1 class="font-display text-2xl font-extrabold tracking-tight md:text-[26px]">
                            Painel Administrativo
                        </h1>
                        <p class="max-w-xl font-body text-xs leading-relaxed text-white/85 md:text-sm">
                            Acompanhe indicadores globais do WeGo, gerencie permissões de acesso e
                            modere caronas e trajetos ativos em tempo real.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="rounded-wego-card border border-white/15 bg-white/10 px-3.5 py-2 text-xs backdrop-blur-sm">
                            <span class="block text-[10px] uppercase tracking-wider text-white/70">
                                Sessão ativa
                            </span>
                            <span class="font-semibold text-white">
                                {{ currentUser?.name ?? 'Administrador' }}
                            </span>
                        </div>

                        <button
                            type="button"
                            @click="applyFilters()"
                            :disabled="isFiltering"
                            class="inline-flex items-center gap-1.5 rounded-wego-btn border border-white/25 bg-white/15 px-3.5 py-2.5 text-xs font-semibold text-white transition hover:bg-white/25 disabled:opacity-60"
                            title="Atualizar dados do painel"
                        >
                            <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': isFiltering }" />
                            <span>Atualizar</span>
                        </button>
                    </div>
                </div>
            </header>

            <!-- Grade de KPIs Globais -->
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                <!-- KPI 1: Usuários -->
                <article class="rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-body text-xs font-semibold text-ink-soft">Usuários cadastrados</p>
                            <p class="mt-1 font-display text-2xl font-extrabold text-ink">
                                {{ metrics.total_users }}
                            </p>
                        </div>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-wego-input bg-primary-tint text-primary">
                            <Users class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-line pt-2.5 text-[11px] font-medium text-ink-soft">
                        <span class="inline-flex items-center gap-1 text-accent-deep">
                            <UserCheck class="h-3.5 w-3.5" />
                            {{ metrics.verified_users }} verificados
                        </span>
                        <span>{{ metrics.admin_users }} admin · {{ metrics.standard_users }} padrão</span>
                    </div>
                </article>

                <!-- KPI 2: Caronas Ativas -->
                <article class="rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-body text-xs font-semibold text-ink-soft">Caronas e rotinas ativas</p>
                            <p class="mt-1 font-display text-2xl font-extrabold text-ink">
                                {{ metrics.active_routines }}
                                <span class="font-body text-xs font-medium text-ink-soft">
                                    / {{ metrics.total_routines }}
                                </span>
                            </p>
                        </div>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-wego-input bg-teal-50 text-teal-700">
                            <Car class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-line pt-2.5 text-[11px] font-medium text-ink-soft">
                        <span>{{ metrics.driver_routines }} motorista</span>
                        <span>·</span>
                        <span>{{ metrics.passenger_routines }} passageiro</span>
                    </div>
                </article>

                <!-- KPI 3: Viagens -->
                <article class="rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-body text-xs font-semibold text-ink-soft">Viagens registradas</p>
                            <p class="mt-1 font-display text-2xl font-extrabold text-ink">
                                {{ metrics.total_trips }}
                            </p>
                        </div>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-wego-input bg-accent-tint text-accent-deep">
                            <CheckCircle2 class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-2.5 gap-y-1 border-t border-line pt-2.5 text-[11px] font-medium text-ink-soft">
                        <span class="text-accent-deep">{{ metrics.completed_trips }} concluídas</span>
                        <span>·</span>
                        <span>{{ metrics.confirmed_trips }} conf.</span>
                        <span>·</span>
                        <span>{{ metrics.scheduled_trips }} agend.</span>
                    </div>
                </article>

                <!-- KPI 4: Solicitações & Segurança -->
                <article class="rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-body text-xs font-semibold text-ink-soft">Solicitações e segurança</p>
                            <p class="mt-1 font-display text-2xl font-extrabold text-ink">
                                {{ metrics.total_requests }}
                            </p>
                        </div>
                        <span
                            class="inline-flex h-10 w-10 items-center justify-center rounded-wego-input"
                            :class="
                                metrics.total_incidents > 0
                                    ? 'bg-warn-tint text-warn'
                                    : 'bg-accent-tint text-accent-deep'
                            "
                        >
                            <AlertTriangle v-if="metrics.total_incidents > 0" class="h-5 w-5" />
                            <Shield v-else class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-2.5 gap-y-1 border-t border-line pt-2.5 text-[11px] font-medium text-ink-soft">
                        <span>{{ metrics.pending_requests }} pend.</span>
                        <span>·</span>
                        <span class="text-accent-deep">{{ metrics.accepted_requests }} aceitas</span>
                        <span>·</span>
                        <span :class="metrics.total_incidents > 0 ? 'font-semibold text-warn' : ''">
                            {{ metrics.total_incidents }} relatos
                        </span>
                    </div>
                </article>
            </div>

            <!-- Navegação por Abas -->
            <nav
                class="grid grid-cols-1 gap-1.5 rounded-wego-card border border-line bg-wego-bg p-1.5 shadow-wego-card sm:grid-cols-3"
                aria-label="Seções do painel administrativo"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    @click="activeTab = tab.id"
                    class="inline-flex items-center justify-center gap-2 rounded-wego-input px-4 py-2.5 font-body text-xs font-semibold transition"
                    :class="
                        activeTab === tab.id
                            ? 'bg-primary text-white shadow-wego-card'
                            : 'text-ink-soft hover:bg-surface hover:text-ink'
                    "
                >
                    <component :is="tab.icon" class="h-4 w-4 shrink-0" />
                    <span>{{ tab.label }}</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                        :class="
                            activeTab === tab.id
                                ? 'bg-white/20 text-white'
                                : 'bg-surface text-ink-soft'
                        "
                    >
                        {{ tab.count }}
                    </span>
                </button>
            </nav>

            <!-- ABA 1: VISÃO GERAL & HISTÓRICO RECENTE -->
            <div v-if="activeTab === 'overview'" class="space-y-5">
                <!-- Resumo Operacional Compacto -->
                <div class="grid grid-cols-2 gap-3 rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card md:grid-cols-4">
                    <div class="rounded-wego-input bg-surface px-3 py-2.5">
                        <span class="text-[11px] font-semibold text-ink-soft">Viagens agendadas</span>
                        <p class="mt-0.5 font-display text-lg font-extrabold text-ink">
                            {{ metrics.scheduled_trips }}
                        </p>
                    </div>
                    <div class="rounded-wego-input bg-surface px-3 py-2.5">
                        <span class="text-[11px] font-semibold text-ink-soft">Viagens canceladas</span>
                        <p class="mt-0.5 font-display text-lg font-extrabold text-danger">
                            {{ metrics.canceled_trips }}
                        </p>
                    </div>
                    <div class="rounded-wego-input bg-surface px-3 py-2.5">
                        <span class="text-[11px] font-semibold text-ink-soft">Avaliações enviadas</span>
                        <p class="mt-0.5 font-display text-lg font-extrabold text-ink">
                            {{ metrics.total_reviews }}
                        </p>
                    </div>
                    <div class="rounded-wego-input bg-surface px-3 py-2.5">
                        <span class="text-[11px] font-semibold text-ink-soft">Relatos de incidente</span>
                        <p class="mt-0.5 font-display text-lg font-extrabold text-warn">
                            {{ metrics.total_incidents }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <!-- Histórico Recente de Viagens -->
                    <section class="rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card md:p-5">
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <div>
                                <h2 class="font-display text-base font-extrabold text-ink">
                                    Viagens Recentes
                                </h2>
                                <p class="text-xs text-ink-soft">
                                    Últimas 15 viagens agendadas, confirmadas ou finalizadas.
                                </p>
                            </div>
                            <span class="rounded-full bg-primary-tint px-2.5 py-1 text-[11px] font-bold text-primary">
                                {{ recentTrips.length }} registros
                            </span>
                        </div>

                        <div
                            v-if="recentTrips.length === 0"
                            class="rounded-wego-input border border-dashed border-line bg-surface p-6 text-center text-xs text-ink-soft"
                        >
                            Nenhuma viagem registrada na plataforma até o momento.
                        </div>

                        <div v-else class="space-y-3">
                            <article
                                v-for="trip in recentTrips"
                                :key="trip.id"
                                class="rounded-wego-input border border-line bg-surface/60 p-3.5 transition hover:border-primary/30"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 text-xs font-bold text-ink">
                                        <Calendar class="h-3.5 w-3.5 text-primary" />
                                        <span>{{ formatDateBr(trip.scheduled_date) }}</span>
                                        <span class="inline-flex items-center gap-1 font-semibold text-teal-700">
                                            <Clock class="h-3.5 w-3.5" />
                                            {{ trip.departure_time }}
                                        </span>
                                    </div>
                                    <WeGoBadgeStatus
                                        :tone="mapStatusTone(trip.status)"
                                        :label="trip.status_label"
                                    />
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-ink">
                                    <span class="font-semibold">
                                        {{ trip.driver?.name ?? 'Motorista indisponível' }}
                                    </span>
                                    <ArrowRight class="h-3.5 w-3.5 text-ink-soft" />
                                    <span class="font-semibold">
                                        {{ trip.passenger?.name ?? 'Passageiro indisponível' }}
                                    </span>
                                </div>

                                <div class="mt-2 flex items-start gap-1.5 text-[11px] text-ink-soft">
                                    <MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0 text-teal-700" />
                                    <span class="line-clamp-2">
                                        {{ trip.origin_label }} → {{ trip.destination_label }}
                                    </span>
                                </div>

                                <div class="mt-2.5 flex flex-wrap items-center gap-2 text-[10px] font-semibold">
                                    <span
                                        class="rounded-full px-2 py-0.5"
                                        :class="
                                            trip.driver_confirmed
                                                ? 'bg-accent-tint text-accent-deep'
                                                : 'bg-white text-ink-soft'
                                        "
                                    >
                                        Motorista: {{ trip.driver_confirmed ? 'confirmado' : 'pendente' }}
                                    </span>
                                    <span
                                        class="rounded-full px-2 py-0.5"
                                        :class="
                                            trip.passenger_confirmed
                                                ? 'bg-accent-tint text-accent-deep'
                                                : 'bg-white text-ink-soft'
                                        "
                                    >
                                        Passageiro: {{ trip.passenger_confirmed ? 'confirmado' : 'pendente' }}
                                    </span>
                                </div>
                            </article>
                        </div>
                    </section>

                    <!-- Solicitações Recentes -->
                    <section class="rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card md:p-5">
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <div>
                                <h2 class="font-display text-base font-extrabold text-ink">
                                    Solicitações Recentes
                                </h2>
                                <p class="text-xs text-ink-soft">
                                    Últimas 15 combinações solicitadas entre motoristas e passageiros.
                                </p>
                            </div>
                            <span class="rounded-full bg-teal-50 px-2.5 py-1 text-[11px] font-bold text-teal-800">
                                {{ recentRequests.length }} registros
                            </span>
                        </div>

                        <div
                            v-if="recentRequests.length === 0"
                            class="rounded-wego-input border border-dashed border-line bg-surface p-6 text-center text-xs text-ink-soft"
                        >
                            Nenhuma solicitação de carona registrada até o momento.
                        </div>

                        <div v-else class="space-y-3">
                            <article
                                v-for="req in recentRequests"
                                :key="req.id"
                                class="rounded-wego-input border border-line bg-surface/60 p-3.5 transition hover:border-primary/30"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <WeGoBadgeStatus
                                        :tone="mapStatusTone(req.status)"
                                        :label="req.status_label"
                                    />
                                    <span class="text-[11px] font-semibold text-ink-soft">
                                        {{ formatDateBr(req.created_at) }}
                                        <template v-if="req.estimated_cost_split > 0">
                                            · {{ formatBrl(req.estimated_cost_split) }}
                                        </template>
                                    </span>
                                </div>

                                <div class="mt-2 grid grid-cols-1 gap-1 text-xs sm:grid-cols-2">
                                    <p class="truncate text-ink">
                                        <span class="text-ink-soft">Motorista:</span>
                                        <strong class="ml-1">{{ req.driver?.name ?? '—' }}</strong>
                                    </p>
                                    <p class="truncate text-ink">
                                        <span class="text-ink-soft">Passageiro:</span>
                                        <strong class="ml-1">{{ req.passenger?.name ?? '—' }}</strong>
                                    </p>
                                </div>

                                <p
                                    v-if="req.meeting_point_label"
                                    class="mt-1.5 flex items-start gap-1.5 text-[11px] text-ink-soft"
                                >
                                    <Compass class="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary" />
                                    <span class="line-clamp-1">{{ req.meeting_point_label }}</span>
                                </p>

                                <div v-if="req.selected_days?.length" class="mt-2.5">
                                    <DayChips :days="req.selected_days" :options="dayOptions" compact />
                                </div>
                            </article>
                        </div>
                    </section>
                </div>
            </div>

            <!-- ABA 2: GESTÃO DE USUÁRIOS -->
            <div v-else-if="activeTab === 'users'" class="space-y-4">
                <!-- Barra de Busca e Filtros -->
                <div class="rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card">
                    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                        <form
                            @submit.prevent="applyFilters()"
                            class="flex flex-1 items-center gap-2"
                        >
                            <div class="relative flex-1">
                                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-soft" />
                                <input
                                    v-model="searchInput"
                                    type="search"
                                    placeholder="Buscar por nome ou e-mail..."
                                    aria-label="Buscar usuários por nome ou e-mail"
                                    class="w-full rounded-wego-input border-line bg-surface py-2.5 pl-9 pr-9 font-body text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:bg-white focus:ring-primary/20"
                                />
                                <button
                                    v-if="searchInput"
                                    type="button"
                                    @click="clearUserFilters"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-full p-1 text-ink-soft hover:bg-line/50 hover:text-ink"
                                    title="Limpar busca"
                                >
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </div>
                            <button
                                type="submit"
                                :disabled="isFiltering"
                                class="inline-flex items-center gap-1.5 rounded-wego-input bg-primary px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-primary-deep disabled:opacity-60"
                            >
                                Filtrar
                            </button>
                        </form>

                        <!-- Filtro de Papel -->
                        <div class="flex items-center gap-1.5">
                            <button
                                v-for="option in [
                                    { value: 'ALL', label: 'Todos' },
                                    { value: 'ADMIN', label: 'Administradores' },
                                    { value: 'USER', label: 'Usuários' },
                                ]"
                                :key="option.value"
                                type="button"
                                @click="selectRoleFilter(option.value)"
                                class="rounded-full px-3 py-1.5 text-xs font-semibold transition"
                                :class="
                                    roleFilter === option.value
                                        ? 'bg-primary text-white shadow-wego-card'
                                        : 'border border-line bg-surface text-ink-soft hover:text-ink'
                                "
                            >
                                {{ option.label }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Lista / Tabela Responsiva de Usuários -->
                <div class="overflow-hidden rounded-wego-card border border-line bg-wego-bg shadow-wego-card">
                    <div
                        v-if="users.length === 0"
                        class="p-10 text-center text-sm text-ink-soft"
                    >
                        Nenhum usuário encontrado para os filtros selecionados.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line text-left">
                            <thead class="bg-surface/80">
                                <tr class="text-[11px] font-bold uppercase tracking-wider text-ink-soft">
                                    <th scope="col" class="px-4 py-3">Usuário</th>
                                    <th scope="col" class="px-4 py-3">Papel</th>
                                    <th scope="col" class="px-4 py-3">Verificação</th>
                                    <th scope="col" class="px-4 py-3">Atividade</th>
                                    <th scope="col" class="px-4 py-3 text-right">Ações RBAC</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-wego-bg text-sm">
                                <tr
                                    v-for="user in users"
                                    :key="user.id"
                                    class="transition hover:bg-surface/40"
                                >
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <WeGoAvatar
                                                :name="user.name"
                                                :tone="user.role === 'ADMIN' ? 'primary' : 'accent'"
                                                size="sm"
                                            />
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <p class="truncate font-semibold text-ink">
                                                        {{ user.name }}
                                                    </p>
                                                    <span
                                                        v-if="currentUser?.id === user.id"
                                                        class="rounded-full bg-primary-tint px-2 py-0.5 text-[10px] font-bold text-primary"
                                                    >
                                                        Você
                                                    </span>
                                                </div>
                                                <p class="truncate text-xs text-ink-soft">
                                                    {{ user.email }}
                                                </p>
                                                <p
                                                    v-if="user.organization_name"
                                                    class="truncate text-[11px] text-ink-soft/80"
                                                >
                                                    {{ user.organization_name }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold"
                                            :class="
                                                user.role === 'ADMIN'
                                                    ? 'bg-primary-tint text-primary'
                                                    : 'bg-surface text-ink'
                                            "
                                        >
                                            <ShieldCheck
                                                v-if="user.role === 'ADMIN'"
                                                class="h-3.5 w-3.5"
                                            />
                                            <UserCog v-else class="h-3.5 w-3.5 text-ink-soft" />
                                            {{ user.role_label }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <WeGoBadgeStatus
                                            :tone="user.is_verified ? 'confirmado' : 'pendente'"
                                            :label="user.is_verified ? 'Verificado' : 'Pendente'"
                                        />
                                        <span class="mt-1 block text-[10px] text-ink-soft">
                                            Cadastro: {{ formatDateBr(user.created_at) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs text-ink-soft">
                                        <div class="space-y-0.5">
                                            <p>
                                                <strong class="text-ink">{{ user.routines_count }}</strong>
                                                {{ user.routines_count === 1 ? 'rotina' : 'rotinas' }} ·
                                                <strong class="text-ink">{{ user.trips_count }}</strong>
                                                {{ user.trips_count === 1 ? 'viagem' : 'viagens' }}
                                            </p>
                                            <p class="inline-flex items-center gap-1 text-[11px]">
                                                <Star class="h-3 w-3 fill-amber-400 text-amber-400" />
                                                <span>{{ Number(user.rating_avg ?? 0).toFixed(2) }}</span>
                                            </p>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                        <button
                                            type="button"
                                            @click="toggleUserRole(user)"
                                            :disabled="updatingUserId === user.id || isLastAdmin(user)"
                                            class="inline-flex items-center gap-1.5 rounded-wego-input px-3 py-2 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-50"
                                            :class="
                                                user.role === 'ADMIN'
                                                    ? 'border border-line bg-white text-ink hover:border-danger/30 hover:bg-danger-tint hover:text-danger'
                                                    : 'bg-teal-700 text-white hover:bg-teal-800'
                                            "
                                            :title="
                                                isLastAdmin(user)
                                                    ? 'Não é possível remover o único administrador ativo da plataforma.'
                                                    : user.role === 'ADMIN'
                                                      ? 'Alterar papel para Usuário padrão'
                                                      : 'Promover para Administrador'
                                            "
                                        >
                                            <ShieldAlert
                                                v-if="user.role === 'ADMIN'"
                                                class="h-3.5 w-3.5"
                                            />
                                            <ShieldCheck v-else class="h-3.5 w-3.5" />
                                            <span v-if="updatingUserId === user.id">Salvando...</span>
                                            <span v-else-if="isLastAdmin(user)">Único Admin</span>
                                            <span v-else-if="user.role === 'ADMIN'">
                                                Tornar Usuário
                                            </span>
                                            <span v-else>Promover a Admin</span>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ABA 3: GESTÃO DE CARONAS / ROTINAS -->
            <div v-else class="space-y-4">
                <!-- Filtros de Status da Rotina -->
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-wego-card border border-line bg-wego-bg p-4 shadow-wego-card">
                    <div>
                        <h2 class="font-display text-base font-extrabold text-ink">
                            Gestão de Caronas e Rotinas
                        </h2>
                        <p class="text-xs text-ink-soft">
                            Ative ou pause ofertas e solicitações recorrentes de carona na plataforma.
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button
                            v-for="statusOption in [
                                { value: 'ALL', label: 'Todas' },
                                { value: 'ACTIVE', label: 'Ativas' },
                                { value: 'INACTIVE', label: 'Pausadas' },
                            ]"
                            :key="statusOption.value"
                            type="button"
                            @click="selectRoutineStatus(statusOption.value)"
                            class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="
                                routineStatusFilter === statusOption.value
                                    ? 'bg-primary text-white shadow-wego-card'
                                    : 'border border-line bg-surface text-ink-soft hover:text-ink'
                            "
                        >
                            {{ statusOption.label }}
                        </button>
                    </div>
                </div>

                <!-- Lista de Rotinas -->
                <div
                    v-if="routines.length === 0"
                    class="rounded-wego-card border border-dashed border-line bg-wego-bg p-10 text-center text-sm text-ink-soft"
                >
                    Nenhuma carona ou rotina encontrada para o filtro selecionado.
                </div>

                <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <article
                        v-for="routine in routines"
                        :key="routine.id"
                        class="flex flex-col justify-between rounded-wego-card border bg-wego-bg p-4 shadow-wego-card transition"
                        :class="routine.is_active ? 'border-line' : 'border-line/70 opacity-80'"
                    >
                        <div class="space-y-3">
                            <!-- Badges de Tipo e Status -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold"
                                    :class="
                                        routine.role_in_routine === 'driver'
                                            ? 'bg-teal-50 text-teal-800'
                                            : 'bg-primary-tint text-primary'
                                    "
                                >
                                    <Car v-if="routine.role_in_routine === 'driver'" class="h-3.5 w-3.5" />
                                    <Users v-else class="h-3.5 w-3.5" />
                                    {{ routine.role_label }}
                                </span>

                                <div class="flex items-center gap-2">
                                    <WeGoBadgeStatus
                                        :tone="routine.is_active ? 'confirmado' : 'cancelado'"
                                        :label="routine.is_active ? 'Ativa' : 'Pausada'"
                                    />
                                </div>
                            </div>

                            <!-- Título e Responsável -->
                            <div>
                                <h3 class="font-display text-base font-extrabold text-ink">
                                    {{ routine.title }}
                                </h3>
                                <p v-if="routine.user" class="mt-0.5 text-xs text-ink-soft">
                                    Por <strong class="text-ink">{{ routine.user.name }}</strong>
                                    ({{ routine.user.email }})
                                </p>
                            </div>

                            <!-- Origem e Destino -->
                            <div class="space-y-1.5 rounded-wego-input bg-surface p-3 text-xs">
                                <div class="flex items-start gap-2">
                                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-teal-600" />
                                    <span class="text-ink">{{ routine.origin_label }}</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary" />
                                    <span class="text-ink">{{ routine.destination_label }}</span>
                                </div>
                            </div>

                            <!-- Metadados: Horário, Vagas e Raio de Desvio -->
                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-ink-soft">
                                <span class="inline-flex items-center gap-1 rounded-full bg-surface px-2.5 py-1 text-ink">
                                    <Clock class="h-3.5 w-3.5 text-teal-700" />
                                    {{ routine.departure_time }}
                                </span>

                                <span class="rounded-full bg-surface px-2.5 py-1 text-ink">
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
                                    class="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2.5 py-1 text-teal-800"
                                >
                                    <Route class="h-3.5 w-3.5" />
                                    {{ formatDetourKm(routine.detour_radius_km) }}
                                </span>
                            </div>

                            <DayChips
                                v-if="routine.days_of_week?.length"
                                :days="routine.days_of_week"
                                :options="dayOptions"
                                compact
                            />
                        </div>

                        <!-- Rodapé de Moderação -->
                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-line pt-3">
                            <span class="text-[11px] text-ink-soft">
                                Criada em {{ formatDateBr(routine.created_at) }}
                            </span>

                            <button
                                type="button"
                                @click="toggleRoutine(routine)"
                                :disabled="togglingRoutineId === routine.id"
                                class="inline-flex items-center gap-1.5 rounded-wego-input px-3.5 py-2 text-xs font-semibold transition disabled:opacity-55"
                                :class="
                                    routine.is_active
                                        ? 'border border-line bg-white text-ink hover:border-warn/40 hover:bg-warn-tint hover:text-warn'
                                        : 'bg-accent text-white hover:bg-accent-deep'
                                "
                            >
                                <PauseCircle v-if="routine.is_active" class="h-4 w-4" />
                                <PlayCircle v-else class="h-4 w-4" />
                                <span v-if="togglingRoutineId === routine.id">Atualizando...</span>
                                <span v-else>{{ routine.is_active ? 'Pausar carona' : 'Ativar carona' }}</span>
                            </button>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
