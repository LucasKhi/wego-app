<script setup>
import DayChips from '@/Components/DayChips.vue';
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
                class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:border-teal-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
            >
                <ArrowLeft class="h-4 w-4" />
            </Link>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">
                    Criar Rotina Recorrente
                </h1>
                <p class="text-xs text-slate-600">
                    Defina papel, trajeto, dias da semana, janela de horário e desvio aceito.
                </p>
            </div>
        </div>

        <!-- Global Validation Summary -->
        <div
            v-if="allErrorMessages.length > 0"
            role="alert"
            class="mb-4 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-900 shadow-sm"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
            <div class="space-y-1">
                <p class="font-bold text-rose-900">
                    Revise os campos destacados antes de salvar:
                </p>
                <ul class="list-disc space-y-0.5 pl-4 text-rose-800">
                    <li v-for="(message, index) in allErrorMessages" :key="index">
                        {{ message }}
                    </li>
                </ul>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-4" novalidate>
            <!-- Step 1: Role Selector & Title -->
            <section class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-bold uppercase tracking-wide text-slate-600">
                        1. Como você vai nesse trajeto?
                    </label>
                    <span
                        class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600"
                    >
                        <Info class="h-3 w-3 text-teal-700" />
                        Você pode criar rotinas nos dois papéis
                    </span>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <button
                        v-for="item in routineTypes"
                        :key="item.value"
                        type="button"
                        @click="selectRole(item.value)"
                        :aria-pressed="form.role_in_routine === item.value"
                        class="flex flex-col items-start gap-1.5 rounded-2xl border p-3.5 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                        :class="
                            form.role_in_routine === item.value
                                ? 'border-teal-600 bg-teal-50/90 ring-2 ring-teal-200'
                                : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50'
                        "
                    >
                        <div class="flex w-full items-center justify-between">
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-xl"
                                :class="
                                    form.role_in_routine === item.value
                                        ? 'bg-teal-700 text-white'
                                        : 'bg-slate-100 text-slate-500'
                                "
                            >
                                <Car v-if="item.value === 'driver'" class="h-5 w-5" />
                                <Users v-else class="h-5 w-5" />
                            </span>
                            <span
                                v-if="form.role_in_routine === item.value"
                                class="rounded-full bg-teal-700 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white"
                            >
                                Selecionado
                            </span>
                        </div>
                        <span class="text-sm font-bold text-slate-900">{{ item.label }}</span>
                        <span class="text-xs leading-relaxed text-slate-600">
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
                    class="mt-2 flex items-center gap-1 text-xs font-medium text-rose-700"
                >
                    <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                    {{ form.errors.role_in_routine }}
                </p>

                <div class="mt-4">
                    <label for="title" class="block text-xs font-semibold text-slate-800">
                        Nome da rotina <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        placeholder="Ex.: Jardim Camburi → UFES Manhã"
                        :aria-invalid="Boolean(form.errors.title)"
                        class="mt-1.5 w-full rounded-2xl text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-teal-600 focus:ring-teal-600"
                        :class="
                            form.errors.title
                                ? 'border-rose-400 bg-rose-50/40'
                                : 'border-slate-300 bg-white'
                        "
                        required
                    />
                    <p
                        v-if="form.errors.title"
                        role="alert"
                        class="mt-1.5 flex items-center gap-1 text-xs font-medium text-rose-700"
                    >
                        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                        {{ form.errors.title }}
                    </p>
                </div>
            </section>

            <!-- Step 2: Map & Points -->
            <section class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wide text-slate-600">
                        2. Pontos no mapa (OpenStreetMap)
                    </span>
                    <div class="inline-flex rounded-xl bg-slate-100 p-0.5 text-xs font-semibold">
                        <button
                            type="button"
                            @click="activeMapTarget = 'origin'"
                            class="rounded-lg px-3 py-1.5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                            :class="
                                activeMapTarget === 'origin'
                                    ? 'bg-teal-700 text-white shadow-sm'
                                    : 'text-slate-700 hover:text-slate-900'
                            "
                        >
                            Origem
                        </button>
                        <button
                            type="button"
                            @click="activeMapTarget = 'destination'"
                            class="rounded-lg px-3 py-1.5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-600"
                            :class="
                                activeMapTarget === 'destination'
                                    ? 'bg-sky-700 text-white shadow-sm'
                                    : 'text-slate-700 hover:text-slate-900'
                            "
                        >
                            Destino
                        </button>
                    </div>
                </div>

                <!-- Quick presets for Grande Vitória -->
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <button
                        v-for="preset in presets"
                        :key="preset.label"
                        type="button"
                        @click="applyPreset(preset)"
                        class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-700 transition hover:border-teal-400 hover:bg-teal-50 hover:text-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                    >
                        <MapPin class="h-3 w-3 text-teal-700" />
                        {{ preset.label.split(',')[0] }}
                    </button>
                </div>

                <div class="mt-3">
                    <LocationMapPicker
                        :lat="currentLat"
                        :lng="currentLng"
                        :marker-color="activeMapTarget === 'origin' ? '#0F766E' : '#0369A1'"
                        :marker-label="activeMapTarget === 'origin' ? 'Sua origem' : 'Seu destino'"
                        :privacy-circle-center="
                            activeMapTarget === 'origin'
                                ? { lat: form.origin_lat, lng: form.origin_lng, radiusMeters: 350 }
                                : null
                        "
                        @pick="onMapPick"
                    />
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-2">
                    <div>
                        <label for="origin_label" class="block text-xs font-semibold text-slate-800">
                            Referência de origem <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="origin_label"
                            v-model="form.origin_label"
                            type="text"
                            :aria-invalid="Boolean(form.errors.origin_label)"
                            class="mt-1.5 w-full rounded-2xl text-sm text-slate-900 transition focus:border-teal-600 focus:ring-teal-600"
                            :class="
                                form.errors.origin_label
                                    ? 'border-rose-400 bg-rose-50/40'
                                    : 'border-slate-300 bg-white'
                            "
                            required
                        />
                        <p class="mt-1 text-[11px] text-slate-500">
                            Coordenadas: {{ Number(form.origin_lat).toFixed(4) }},
                            {{ Number(form.origin_lng).toFixed(4) }}
                        </p>
                        <p
                            v-if="form.errors.origin_label"
                            role="alert"
                            class="mt-1 flex items-center gap-1 text-xs font-medium text-rose-700"
                        >
                            <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                            {{ form.errors.origin_label }}
                        </p>
                        <p
                            v-if="originCoordError"
                            role="alert"
                            class="mt-1 flex items-center gap-1 text-xs font-medium text-rose-700"
                        >
                            <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                            {{ originCoordError }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="destination_label"
                            class="block text-xs font-semibold text-slate-800"
                        >
                            Destino <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="destination_label"
                            v-model="form.destination_label"
                            type="text"
                            :aria-invalid="Boolean(form.errors.destination_label)"
                            class="mt-1.5 w-full rounded-2xl text-sm text-slate-900 transition focus:border-teal-600 focus:ring-teal-600"
                            :class="
                                form.errors.destination_label
                                    ? 'border-rose-400 bg-rose-50/40'
                                    : 'border-slate-300 bg-white'
                            "
                            required
                        />
                        <p class="mt-1 text-[11px] text-slate-500">
                            Coordenadas: {{ Number(form.destination_lat).toFixed(4) }},
                            {{ Number(form.destination_lng).toFixed(4) }}
                        </p>
                        <p
                            v-if="form.errors.destination_label"
                            role="alert"
                            class="mt-1 flex items-center gap-1 text-xs font-medium text-rose-700"
                        >
                            <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                            {{ form.errors.destination_label }}
                        </p>
                        <p
                            v-if="destinationCoordError"
                            role="alert"
                            class="mt-1 flex items-center gap-1 text-xs font-medium text-rose-700"
                        >
                            <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                            {{ destinationCoordError }}
                        </p>
                    </div>
                </div>

                <!-- LGPD Privacy Notice -->
                <div
                    class="mt-4 flex items-start gap-2.5 rounded-2xl border border-teal-200/80 bg-teal-50/80 p-3.5 text-xs leading-relaxed text-teal-950"
                >
                    <Shield class="mt-0.5 h-4 w-4 shrink-0 text-teal-700" />
                    <span>
                        <strong>Privacidade LGPD:</strong> sua origem exata é mascarada
                        automaticamente no servidor (~350m). Apenas a região aproximada aparece até
                        a confirmação da carona.
                    </span>
                </div>
            </section>

            <!-- Step 3: Schedule, Capacity & Driver Detour Radius -->
            <section class="space-y-4 rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm sm:p-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-slate-600">
                        3. Dias da semana e horários
                    </label>
                    <div class="mt-2.5">
                        <DayChips
                            v-model="form.days_of_week"
                            :options="dayOptions"
                            selectable
                        />
                    </div>
                    <p
                        v-if="daysError"
                        role="alert"
                        class="mt-1.5 flex items-center gap-1 text-xs font-medium text-rose-700"
                    >
                        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                        {{ daysError }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div>
                        <label
                            for="departure_time"
                            class="block text-xs font-semibold text-slate-800"
                        >
                            Horário de saída <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="departure_time"
                            v-model="form.departure_time"
                            type="time"
                            :aria-invalid="Boolean(form.errors.departure_time)"
                            class="mt-1.5 w-full rounded-2xl text-sm text-slate-900 transition focus:border-teal-600 focus:ring-teal-600"
                            :class="
                                form.errors.departure_time
                                    ? 'border-rose-400 bg-rose-50/40'
                                    : 'border-slate-300 bg-white'
                            "
                            required
                        />
                        <p
                            v-if="form.errors.departure_time"
                            role="alert"
                            class="mt-1 flex items-center gap-1 text-xs font-medium text-rose-700"
                        >
                            <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                            {{ form.errors.departure_time }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="time_tolerance_minutes"
                            class="block text-xs font-semibold text-slate-800"
                        >
                            Tolerância de horário (± {{ form.time_tolerance_minutes }} min)
                        </label>
                        <input
                            id="time_tolerance_minutes"
                            v-model.number="form.time_tolerance_minutes"
                            type="range"
                            min="0"
                            max="60"
                            step="5"
                            class="mt-3.5 w-full cursor-pointer accent-teal-700"
                        />
                        <div class="mt-1 flex justify-between text-[11px] text-slate-500">
                            <span>Pontual (0 min)</span>
                            <span>± 60 min</span>
                        </div>
                        <p
                            v-if="form.errors.time_tolerance_minutes"
                            role="alert"
                            class="mt-1 flex items-center gap-1 text-xs font-medium text-rose-700"
                        >
                            <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                            {{ form.errors.time_tolerance_minutes }}
                        </p>
                    </div>
                </div>

                <!-- Driver Detour Radius Configuration -->
                <div
                    v-if="form.role_in_routine === 'driver'"
                    class="rounded-2xl border p-4 transition"
                    :class="
                        form.errors.detour_radius_km
                            ? 'border-rose-300 bg-rose-50/50'
                            : 'border-teal-200/90 bg-teal-50/50'
                    "
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label
                            for="detour_radius_km"
                            class="inline-flex items-center gap-1.5 text-sm font-bold text-slate-900"
                        >
                            <Route class="h-4 w-4 text-teal-700" />
                            Raio máximo de desvio (km)
                        </label>
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold"
                            :class="
                                Number(form.detour_radius_km) > 0
                                    ? 'bg-teal-700 text-white'
                                    : 'bg-slate-200 text-slate-800'
                            "
                        >
                            {{
                                Number(form.detour_radius_km) > 0
                                    ? `Até ${formatKm(form.detour_radius_km)} km`
                                    : 'Sem desvio extra (0 km)'
                            }}
                        </span>
                    </div>

                    <p class="mt-1.5 text-xs leading-relaxed text-slate-700">
                        Informe até quantos quilômetros você aceita desviar do seu trajeto original
                        para buscar ou deixar passageiros. Essa informação fica visível para os
                        passageiros interessados na sua carona.
                    </p>

                    <div class="mt-3 grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-4">
                            <div class="relative">
                                <input
                                    id="detour_radius_km"
                                    v-model.number="form.detour_radius_km"
                                    type="number"
                                    :min="detourMin"
                                    :max="detourMax"
                                    step="0.5"
                                    :aria-invalid="Boolean(form.errors.detour_radius_km)"
                                    class="w-full rounded-2xl pr-11 text-sm font-bold text-slate-900 transition focus:border-teal-600 focus:ring-teal-600"
                                    :class="
                                        form.errors.detour_radius_km
                                            ? 'border-rose-400 bg-white'
                                            : 'border-slate-300 bg-white'
                                    "
                                    required
                                />
                                <span
                                    class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-xs font-semibold text-slate-500"
                                >
                                    km
                                </span>
                            </div>
                        </div>

                        <div class="sm:col-span-8">
                            <input
                                v-model.number="form.detour_radius_km"
                                type="range"
                                :min="detourMin"
                                :max="detourMax"
                                step="0.5"
                                aria-label="Ajustar raio máximo de desvio em quilômetros"
                                class="w-full cursor-pointer accent-teal-700"
                            />
                            <div class="mt-1 flex justify-between text-[11px] font-medium text-slate-600">
                                <span>{{ detourMin }} km (trajeto fixo)</span>
                                <span>{{ detourMax }} km (máximo)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Shortcut Chips -->
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <button
                            v-for="shortcut in detourShortcuts"
                            :key="shortcut.value"
                            type="button"
                            @click="setDetourShortcut(shortcut.value)"
                            class="rounded-full border px-3 py-1 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-1"
                            :class="
                                Number(form.detour_radius_km) === shortcut.value
                                    ? 'border-teal-700 bg-teal-700 text-white shadow-sm'
                                    : 'border-slate-300 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50 hover:text-teal-900'
                            "
                        >
                            {{ shortcut.label }}
                        </button>
                    </div>

                    <p
                        v-if="form.errors.detour_radius_km"
                        role="alert"
                        class="mt-2 flex items-center gap-1 text-xs font-semibold text-rose-700"
                    >
                        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                        {{ form.errors.detour_radius_km }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                    <div>
                        <label for="seats" class="block text-xs font-semibold text-slate-800">
                            {{
                                form.role_in_routine === 'driver'
                                    ? 'Vagas disponíveis'
                                    : 'Lugares necessários'
                            }}
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="seats"
                            v-model.number="form.seats"
                            type="number"
                            min="1"
                            max="6"
                            :aria-invalid="Boolean(form.errors.seats)"
                            class="mt-1.5 w-full rounded-2xl text-sm text-slate-900 transition focus:border-teal-600 focus:ring-teal-600"
                            :class="
                                form.errors.seats
                                    ? 'border-rose-400 bg-rose-50/40'
                                    : 'border-slate-300 bg-white'
                            "
                            required
                        />
                        <p
                            v-if="form.errors.seats"
                            role="alert"
                            class="mt-1 flex items-center gap-1 text-xs font-medium text-rose-700"
                        >
                            <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                            {{ form.errors.seats }}
                        </p>
                    </div>

                    <div v-if="form.role_in_routine === 'driver' && vehicles.length > 0">
                        <label for="vehicle_id" class="block text-xs font-semibold text-slate-800">
                            Veículo
                        </label>
                        <select
                            id="vehicle_id"
                            v-model="form.vehicle_id"
                            :aria-invalid="Boolean(form.errors.vehicle_id)"
                            class="mt-1.5 w-full rounded-2xl text-sm text-slate-900 transition focus:border-teal-600 focus:ring-teal-600"
                            :class="
                                form.errors.vehicle_id
                                    ? 'border-rose-400 bg-rose-50/40'
                                    : 'border-slate-300 bg-white'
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
                            class="mt-1 flex items-center gap-1 text-xs font-medium text-rose-700"
                        >
                            <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                            {{ form.errors.vehicle_id }}
                        </p>
                    </div>
                </div>
            </section>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full rounded-2xl bg-teal-700 py-3.5 text-sm font-bold text-white shadow-md transition hover:bg-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
            >
                {{
                    form.processing
                        ? 'Salvando rotina...'
                        : 'Salvar rotina e buscar compatíveis'
                }}
            </button>
        </form>
    </AuthenticatedLayout>
</template>
