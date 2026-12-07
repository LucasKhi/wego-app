<script setup>
import DayChips from '@/Components/DayChips.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import LocationMapPicker from '@/Components/Map/LocationMapPicker.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Car,
    Info,
    MapPin,
    Route,
    Shield,
    Users,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    vehicles: {
        type: Array,
        default: () => [],
    },
    dayOptions: {
        type: Array,
        required: true,
    },
    routineTypes: {
        type: Array,
        required: true,
    },
    defaultCenter: {
        type: Object,
        required: true,
    },
    detourConfig: {
        type: Object,
        default: () => ({
            min: 0,
            max: 50,
            default: 3,
        }),
    },
});

const presets = [
    { label: 'Jardim Camburi, Vitória', lat: -20.2569, lng: -40.2683 },
    { label: 'Praia da Costa, Vila Velha', lat: -20.3389, lng: -40.2856 },
    { label: 'Laranjeiras, Serra', lat: -20.1972, lng: -40.2547 },
    { label: 'UFES — Campus Goiabeiras, Vitória', lat: -20.2764, lng: -40.3042 },
    { label: 'Enseada do Suá, Vitória', lat: -20.3156, lng: -40.2908 },
    { label: 'Centro de Vitória', lat: -20.3204, lng: -40.3375 },
];

const detourShortcuts = [
    { value: 0, label: '0 km (sem desvio)' },
    { value: 2, label: '2 km' },
    { value: 5, label: '5 km' },
    { value: 10, label: '10 km' },
    { value: 15, label: '15 km' },
];

const detourMin = computed(() => Number(props.detourConfig?.min ?? 0));
const detourMax = computed(() => Number(props.detourConfig?.max ?? 50));
const detourDefault = computed(() => Number(props.detourConfig?.default ?? 3));

const activeMapTarget = ref('origin');

const form = useForm({
    title: '',
    role_in_routine: 'passenger',
    vehicle_id: null,
    origin_label: 'Jardim Camburi, Vitória',
    origin_lat: -20.2569,
    origin_lng: -40.2683,
    destination_label: 'UFES — Campus Goiabeiras, Vitória',
    destination_lat: -20.2764,
    destination_lng: -40.3042,
    days_of_week: ['mon', 'tue', 'wed', 'thu', 'fri'],
    departure_time: '07:15',
    time_tolerance_minutes: 15,
    detour_radius_km: 0,
    seats: 1,
    is_active: true,
});

const currentLat = computed(() =>
    activeMapTarget.value === 'origin' ? form.origin_lat : form.destination_lat,
);
const currentLng = computed(() =>
    activeMapTarget.value === 'origin' ? form.origin_lng : form.destination_lng,
);

const allErrorMessages = computed(() => Object.values(form.errors).filter(Boolean));

const daysError = computed(() => {
    if (form.errors.days_of_week) return form.errors.days_of_week;
    const nestedKey = Object.keys(form.errors).find((key) => key.startsWith('days_of_week.'));
    return nestedKey ? form.errors[nestedKey] : null;
});

const originCoordError = computed(() => form.errors.origin_lat || form.errors.origin_lng || null);
const destinationCoordError = computed(
    () => form.errors.destination_lat || form.errors.destination_lng || null,
);

function formatKm(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num)) return '0';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 1,
    });
}

function selectRole(roleValue) {
    form.role_in_routine = roleValue;
    if (roleValue === 'driver') {
        const defaultSeats = props.vehicles[0]?.default_seats ?? 3;
        form.seats = Math.min(6, Math.max(1, defaultSeats));
        form.vehicle_id = form.vehicle_id ?? props.vehicles[0]?.id ?? null;
        form.detour_radius_km = detourDefault.value;
    } else {
        form.seats = 1;
        form.vehicle_id = null;
        form.detour_radius_km = 0;
    }
    form.clearErrors('detour_radius_km', 'vehicle_id', 'seats');
}

function setDetourShortcut(km) {
    form.detour_radius_km = km;
    form.clearErrors('detour_radius_km');
}

function applyPreset(preset) {
    if (activeMapTarget.value === 'origin') {
        form.origin_label = preset.label;
        form.origin_lat = preset.lat;
        form.origin_lng = preset.lng;
    } else {
        form.destination_label = preset.label;
        form.destination_lat = preset.lat;
        form.destination_lng = preset.lng;
    }
}

function onMapPick({ lat, lng }) {
    if (activeMapTarget.value === 'origin') {
        form.origin_lat = lat;
        form.origin_lng = lng;
    } else {
        form.destination_lat = lat;
        form.destination_lng = lng;
    }
}

function submit() {
    form.post(route('routines.store'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Nova Rotina" />

    <AuthenticatedLayout>
        <div class="mb-5 flex items-center gap-3">
            <Link
                :href="route('routines.index')"
                aria-label="Voltar para Minhas Rotinas"
                class="wego-glass-pill inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-2xl text-ink transition hover:border-primary/40 hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
            >
                <ArrowLeft class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
            </Link>
            <div class="min-w-0">
                <h1 class="wego-display">Criar Rotina Recorrente</h1>
                <p class="wego-support mt-0.5">
                    Defina papel, trajeto, dias da semana, horário e raio de desvio.
                </p>
            </div>
        </div>

        <!-- Global Validation Summary -->
        <WeGoInfoBanner
            v-if="allErrorMessages.length > 0"
            tone="danger"
            title="Revise os campos destacados antes de salvar"
            class="mb-5"
        >
            <ul class="mt-1.5 list-disc space-y-1 pl-4 text-xs font-medium text-ink">
                <li v-for="(message, index) in allErrorMessages" :key="index">
                    {{ message }}
                </li>
            </ul>
        </WeGoInfoBanner>

        <form @submit.prevent="submit" class="space-y-5" novalidate>
            <!-- Step 1: Role Selector & Title -->
            <section class="wego-card-calm p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wide text-primary-deep">
                        1. Como você vai nesse trajeto?
                    </h2>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface px-3 py-1 text-xs font-semibold text-ink-soft"
                    >
                        <Info class="h-3.5 w-3.5 text-primary" :stroke-width="2" aria-hidden="true" />
                        Você pode criar rotinas nos dois papéis
                    </span>
                </div>

                <div class="mt-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button
                        v-for="item in routineTypes"
                        :key="item.value"
                        type="button"
                        @click="selectRole(item.value)"
                        :aria-pressed="form.role_in_routine === item.value"
                        class="flex min-h-[124px] min-w-0 touch-manipulation flex-col items-start gap-2.5 rounded-wego-card border p-4 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas active:scale-[0.99]"
                        :class="
                            form.role_in_routine === item.value
                                ? item.value === 'driver'
                                    ? 'border-primary bg-pastel-lavender ring-2 ring-primary/20'
                                    : 'border-sky-ink bg-pastel-sky ring-2 ring-sky-ink/20'
                                : 'border-line bg-white hover:border-primary/35 hover:bg-surface'
                        "
                    >
                        <div class="flex w-full items-center justify-between gap-2">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
                                :class="
                                    form.role_in_routine === item.value
                                        ? item.value === 'driver'
                                            ? 'border-primary bg-primary text-white'
                                            : 'border-sky-ink bg-sky-ink text-white'
                                        : 'border-line bg-surface text-ink-soft'
                                "
                                aria-hidden="true"
                            >
                                <Car
                                    v-if="item.value === 'driver'"
                                    class="h-6 w-6"
                                    :stroke-width="2"
                                />
                                <Users v-else class="h-6 w-6" :stroke-width="2" />
                            </span>
                            <span
                                v-if="form.role_in_routine === item.value"
                                class="rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-white"
                                :class="item.value === 'driver' ? 'bg-primary' : 'bg-sky-ink'"
                            >
                                Selecionado
                            </span>
                        </div>
                        <span class="font-display text-base font-extrabold text-ink">
                            {{ item.label }}
                        </span>
                        <span class="wego-support text-xs leading-relaxed">
                            {{
                                item.value === 'driver'
                                    ? 'Compartilhe vagas do seu carro e defina o raio máximo de desvio.'
                                    : 'Encontre motoristas compatíveis próximos da sua origem e destino.'
                            }}
                        </span>
                    </button>
                </div>

                <p
                    v-if="form.errors.role_in_routine"
                    role="alert"
                    class="mt-2.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                >
                    <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                    {{ form.errors.role_in_routine }}
                </p>

                <div class="mt-5">
                    <label for="title" class="wego-label block">
                        Nome da rotina <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        autocomplete="off"
                        placeholder="Ex.: Jardim Camburi → UFES Manhã"
                        :aria-invalid="Boolean(form.errors.title)"
                        class="mt-1.5 min-h-[48px] w-full rounded-wego-input border px-4 text-base text-ink placeholder:text-ink-soft/75 transition focus:bg-wego-bg focus:outline-none focus:ring-2"
                        :class="
                            form.errors.title
                                ? 'border-danger bg-pastel-rose/40 focus:border-danger focus:ring-danger/20'
                                : 'border-line bg-surface focus:border-primary focus:ring-primary/20'
                        "
                        required
                    />
                    <p
                        v-if="form.errors.title"
                        role="alert"
                        class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                        {{ form.errors.title }}
                    </p>
                </div>
            </section>

            <!-- Step 2: Map & Points -->
            <section class="wego-card-calm p-4 sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wide text-primary-deep">
                        2. Pontos no mapa (OpenStreetMap)
                    </h2>

                    <!-- Subtle Liquid-Glass Segmented Toggle -->
                    <div
                        role="group"
                        aria-label="Escolher ponto ativo no mapa"
                        class="wego-glass-pill grid w-full grid-cols-2 gap-1 rounded-2xl p-1 sm:w-auto sm:inline-grid"
                    >
                        <button
                            type="button"
                            @click="activeMapTarget = 'origin'"
                            :aria-pressed="activeMapTarget === 'origin'"
                            class="min-h-[44px] touch-manipulation rounded-xl px-4 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                activeMapTarget === 'origin'
                                    ? 'bg-primary text-white shadow-wego-card'
                                    : 'text-ink-soft hover:bg-pastel-lavender/60 hover:text-ink'
                            "
                        >
                            Origem
                        </button>
                        <button
                            type="button"
                            @click="activeMapTarget = 'destination'"
                            :aria-pressed="activeMapTarget === 'destination'"
                            class="min-h-[44px] touch-manipulation rounded-xl px-4 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-ink/50"
                            :class="
                                activeMapTarget === 'destination'
                                    ? 'bg-sky-ink text-white shadow-wego-card'
                                    : 'text-ink-soft hover:bg-pastel-sky/70 hover:text-ink'
                            "
                        >
                            Destino
                        </button>
                    </div>
                </div>

                <!-- Quick presets for Grande Vitória (>= 44px touch targets) -->
                <div class="mt-3.5">
                    <p class="mb-2 text-xs font-semibold text-ink-soft">
                        Atalhos rápidos para
                        <strong class="text-ink">
                            {{ activeMapTarget === 'origin' ? 'origem' : 'destino' }}
                        </strong>
                        :
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="preset in presets"
                            :key="preset.label"
                            type="button"
                            @click="applyPreset(preset)"
                            class="inline-flex min-h-[44px] touch-manipulation items-center gap-1.5 rounded-full border border-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink transition hover:border-primary/40 hover:bg-pastel-lavender hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            <MapPin class="h-4 w-4 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
                            <span>{{ preset.label.split(',')[0] }}</span>
                        </button>
                    </div>
                </div>

                <div class="mt-4">
                    <LocationMapPicker
                        :lat="currentLat"
                        :lng="currentLng"
                        :marker-color="activeMapTarget === 'origin' ? '#5B2D8E' : '#1E5B94'"
                        :marker-label="activeMapTarget === 'origin' ? 'Sua origem' : 'Seu destino'"
                        :privacy-circle-center="
                            activeMapTarget === 'origin'
                                ? { lat: form.origin_lat, lng: form.origin_lng, radiusMeters: 350 }
                                : null
                        "
                        @pick="onMapPick"
                    />
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="min-w-0">
                        <label for="origin_label" class="wego-label block">
                            Referência de origem <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="origin_label"
                            v-model="form.origin_label"
                            type="text"
                            :aria-invalid="Boolean(form.errors.origin_label)"
                            class="mt-1.5 min-h-[48px] w-full rounded-wego-input border px-4 text-base text-ink transition focus:bg-wego-bg focus:outline-none focus:ring-2"
                            :class="
                                form.errors.origin_label
                                    ? 'border-danger bg-pastel-rose/40 focus:border-danger focus:ring-danger/20'
                                    : 'border-line bg-surface focus:border-primary focus:ring-primary/20'
                            "
                            required
                        />
                        <p class="mt-1.5 text-xs text-ink-soft">
                            Coordenadas: {{ Number(form.origin_lat).toFixed(4) }},
                            {{ Number(form.origin_lng).toFixed(4) }}
                        </p>
                        <p
                            v-if="form.errors.origin_label"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.origin_label }}
                        </p>
                        <p
                            v-if="originCoordError"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ originCoordError }}
                        </p>
                    </div>

                    <div class="min-w-0">
                        <label for="destination_label" class="wego-label block">
                            Destino <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="destination_label"
                            v-model="form.destination_label"
                            type="text"
                            :aria-invalid="Boolean(form.errors.destination_label)"
                            class="mt-1.5 min-h-[48px] w-full rounded-wego-input border px-4 text-base text-ink transition focus:bg-wego-bg focus:outline-none focus:ring-2"
                            :class="
                                form.errors.destination_label
                                    ? 'border-danger bg-pastel-rose/40 focus:border-danger focus:ring-danger/20'
                                    : 'border-line bg-surface focus:border-primary focus:ring-primary/20'
                            "
                            required
                        />
                        <p class="mt-1.5 text-xs text-ink-soft">
                            Coordenadas: {{ Number(form.destination_lat).toFixed(4) }},
                            {{ Number(form.destination_lng).toFixed(4) }}
                        </p>
                        <p
                            v-if="form.errors.destination_label"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.destination_label }}
                        </p>
                        <p
                            v-if="destinationCoordError"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ destinationCoordError }}
                        </p>
                    </div>
                </div>

                <!-- LGPD Privacy Notice -->
                <WeGoInfoBanner
                    tone="primary"
                    title="Privacidade LGPD ativa por padrão"
                    description="Sua origem exata é mascarada automaticamente no servidor (~350m). Apenas a região aproximada aparece até a confirmação da carona."
                    class="mt-4"
                >
                    <template #icon>
                        <Shield class="h-6 w-6" :stroke-width="2" />
                    </template>
                </WeGoInfoBanner>
            </section>

            <!-- Step 3: Schedule, Capacity & Driver Detour Radius -->
            <section class="wego-card-calm space-y-5 p-4 sm:p-6">
                <div>
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wide text-primary-deep">
                        3. Dias da semana, horários e vagas
                    </h2>
                    <p class="wego-support mt-0.5 text-xs">
                        Toque nos dias em que você realiza este trajeto.
                    </p>
                    <div class="mt-3">
                        <DayChips
                            v-model="form.days_of_week"
                            :options="dayOptions"
                            selectable
                        />
                    </div>
                    <p
                        v-if="daysError"
                        role="alert"
                        class="mt-2 flex items-center gap-1.5 text-xs font-semibold text-danger"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                        {{ daysError }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label for="departure_time" class="wego-label block">
                            Horário de saída <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="departure_time"
                            v-model="form.departure_time"
                            type="time"
                            :aria-invalid="Boolean(form.errors.departure_time)"
                            class="mt-1.5 min-h-[48px] w-full rounded-wego-input border px-4 text-base text-ink transition focus:bg-wego-bg focus:outline-none focus:ring-2"
                            :class="
                                form.errors.departure_time
                                    ? 'border-danger bg-pastel-rose/40 focus:border-danger focus:ring-danger/20'
                                    : 'border-line bg-surface focus:border-primary focus:ring-primary/20'
                            "
                            required
                        />
                        <p
                            v-if="form.errors.departure_time"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.departure_time }}
                        </p>
                    </div>

                    <div class="min-w-0">
                        <label for="time_tolerance_minutes" class="wego-label block">
                            Tolerância de horário (± {{ form.time_tolerance_minutes }} min)
                        </label>
                        <div class="mt-1.5 flex min-h-[48px] flex-col justify-center rounded-wego-input border border-line bg-surface px-4 py-2">
                            <input
                                id="time_tolerance_minutes"
                                v-model.number="form.time_tolerance_minutes"
                                type="range"
                                min="0"
                                max="60"
                                step="5"
                                class="h-6 w-full cursor-pointer accent-primary"
                            />
                            <div class="mt-1 flex justify-between text-xs font-medium text-ink-soft">
                                <span>Pontual (0 min)</span>
                                <span>± 60 min</span>
                            </div>
                        </div>
                        <p
                            v-if="form.errors.time_tolerance_minutes"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.time_tolerance_minutes }}
                        </p>
                    </div>
                </div>

                <!-- Driver Detour Radius Configuration (Pastel Butter + Large 48x48 Icon) -->
                <div
                    v-if="form.role_in_routine === 'driver'"
                    class="rounded-wego-card border p-4 transition sm:p-5"
                    :class="
                        form.errors.detour_radius_km
                            ? 'border-danger/40 bg-pastel-rose/60'
                            : 'border-warn/25 bg-pastel-butter/75'
                    "
                >
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex min-w-0 items-start gap-3">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-warn/20 bg-white/90 text-warn shadow-sm"
                                aria-hidden="true"
                            >
                                <Route class="h-6 w-6" :stroke-width="2" />
                            </span>
                            <div class="min-w-0">
                                <label
                                    for="detour_radius_km"
                                    class="block font-display text-base font-extrabold text-ink"
                                >
                                    Raio máximo de desvio (km)
                                </label>
                                <p class="wego-prose mt-1 text-xs leading-relaxed text-ink">
                                    Informe até quantos quilômetros você aceita desviar do seu
                                    trajeto original para buscar ou deixar passageiros.
                                </p>
                            </div>
                        </div>

                        <span
                            class="inline-flex min-h-[32px] shrink-0 items-center self-start rounded-full px-3 py-1 text-xs font-bold shadow-sm"
                            :class="
                                Number(form.detour_radius_km) > 0
                                    ? 'bg-primary text-white'
                                    : 'border border-line bg-white/90 text-ink'
                            "
                        >
                            {{
                                Number(form.detour_radius_km) > 0
                                    ? `Até ${formatKm(form.detour_radius_km)} km`
                                    : 'Sem desvio extra (0 km)'
                            }}
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-1 items-center gap-3.5 sm:grid-cols-12">
                        <div class="sm:col-span-4">
                            <div class="relative">
                                <input
                                    id="detour_radius_km"
                                    v-model.number="form.detour_radius_km"
                                    type="number"
                                    inputmode="decimal"
                                    :min="detourMin"
                                    :max="detourMax"
                                    step="0.5"
                                    :aria-invalid="Boolean(form.errors.detour_radius_km)"
                                    class="min-h-[48px] w-full rounded-wego-input border bg-white pl-4 pr-12 text-base font-bold text-ink transition focus:outline-none focus:ring-2"
                                    :class="
                                        form.errors.detour_radius_km
                                            ? 'border-danger focus:border-danger focus:ring-danger/20'
                                            : 'border-line focus:border-primary focus:ring-primary/20'
                                    "
                                    required
                                />
                                <span
                                    class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-bold text-ink-soft"
                                >
                                    km
                                </span>
                            </div>
                        </div>

                        <div class="sm:col-span-8">
                            <div class="rounded-wego-input border border-warn/20 bg-white/80 px-4 py-2.5">
                                <input
                                    v-model.number="form.detour_radius_km"
                                    type="range"
                                    :min="detourMin"
                                    :max="detourMax"
                                    step="0.5"
                                    aria-label="Ajustar raio máximo de desvio em quilômetros"
                                    class="h-6 w-full cursor-pointer accent-primary"
                                />
                                <div class="mt-1 flex justify-between text-xs font-semibold text-ink-soft">
                                    <span>{{ detourMin }} km (trajeto fixo)</span>
                                    <span>{{ detourMax }} km (máximo)</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tactile Shortcut Chips (>= 44px height) -->
                    <div class="mt-3.5 flex flex-wrap gap-2">
                        <button
                            v-for="shortcut in detourShortcuts"
                            :key="shortcut.value"
                            type="button"
                            @click="setDetourShortcut(shortcut.value)"
                            :aria-pressed="Number(form.detour_radius_km) === shortcut.value"
                            class="min-h-[44px] touch-manipulation rounded-full border px-4 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                Number(form.detour_radius_km) === shortcut.value
                                    ? 'border-primary bg-primary text-white shadow-wego-card'
                                    : 'border-line bg-white/95 text-ink hover:border-primary/40 hover:bg-pastel-lavender hover:text-primary-deep'
                            "
                        >
                            {{ shortcut.label }}
                        </button>
                    </div>

                    <p
                        v-if="form.errors.detour_radius_km"
                        role="alert"
                        class="mt-2.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                        {{ form.errors.detour_radius_km }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="min-w-0">
                        <label for="seats" class="wego-label block">
                            {{
                                form.role_in_routine === 'driver'
                                    ? 'Vagas disponíveis'
                                    : 'Lugares necessários'
                            }}
                            <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="seats"
                            v-model.number="form.seats"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="6"
                            :aria-invalid="Boolean(form.errors.seats)"
                            class="mt-1.5 min-h-[48px] w-full rounded-wego-input border px-4 text-base text-ink transition focus:bg-wego-bg focus:outline-none focus:ring-2"
                            :class="
                                form.errors.seats
                                    ? 'border-danger bg-pastel-rose/40 focus:border-danger focus:ring-danger/20'
                                    : 'border-line bg-surface focus:border-primary focus:ring-primary/20'
                            "
                            required
                        />
                        <p
                            v-if="form.errors.seats"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.seats }}
                        </p>
                    </div>

                    <div v-if="form.role_in_routine === 'driver' && vehicles.length > 0" class="min-w-0">
                        <label for="vehicle_id" class="wego-label block">
                            Veículo
                        </label>
                        <select
                            id="vehicle_id"
                            v-model="form.vehicle_id"
                            :aria-invalid="Boolean(form.errors.vehicle_id)"
                            class="mt-1.5 min-h-[48px] w-full rounded-wego-input border px-4 text-base text-ink transition focus:bg-wego-bg focus:outline-none focus:ring-2"
                            :class="
                                form.errors.vehicle_id
                                    ? 'border-danger bg-pastel-rose/40 focus:border-danger focus:ring-danger/20'
                                    : 'border-line bg-surface focus:border-primary focus:ring-primary/20'
                            "
                        >
                            <option :value="null">Selecionar depois</option>
                            <option v-for="v in vehicles" :key="v.id" :value="v.id">
                                {{ v.model }} · {{ v.color }} ({{ v.plate }})
                            </option>
                        </select>
                        <p
                            v-if="form.errors.vehicle_id"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.vehicle_id }}
                        </p>
                    </div>
                </div>
            </section>

            <WeGoButton type="submit" size="lg" block :loading="form.processing">
                {{
                    form.processing
                        ? 'Salvando rotina...'
                        : 'Salvar rotina e buscar compatíveis'
                }}
            </WeGoButton>
        </form>
    </AuthenticatedLayout>
</template>
