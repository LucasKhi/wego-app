<script setup>
import DayChips from '@/Components/DayChips.vue';
import LocationMapPicker from '@/Components/Map/LocationMapPicker.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Car, MapPin, Shield, Users } from 'lucide-vue-next';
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
});

const presets = [
    { label: 'Jardim Camburi, Vitória', lat: -20.2569, lng: -40.2683 },
    { label: 'Praia da Costa, Vila Velha', lat: -20.3389, lng: -40.2856 },
    { label: 'Laranjeiras, Serra', lat: -20.1972, lng: -40.2547 },
    { label: 'UFES — Campus Goiabeiras, Vitória', lat: -20.2764, lng: -40.3042 },
    { label: 'Enseada do Suá, Vitória', lat: -20.3156, lng: -40.2908 },
    { label: 'Centro de Vitória', lat: -20.3204, lng: -40.3375 },
];

const activeMapTarget = ref('origin');

const form = useForm({
    title: '',
    role_in_routine: 'passenger',
    vehicle_id: props.vehicles[0]?.id ?? null,
    origin_label: 'Jardim Camburi, Vitória',
    origin_lat: -20.2569,
    origin_lng: -40.2683,
    destination_label: 'UFES — Campus Goiabeiras, Vitória',
    destination_lat: -20.2764,
    destination_lng: -40.3042,
    days_of_week: ['mon', 'tue', 'wed', 'thu', 'fri'],
    departure_time: '07:15',
    time_tolerance_minutes: 15,
    seats: 1,
    is_active: true,
});

const currentLat = computed(() =>
    activeMapTarget.value === 'origin' ? form.origin_lat : form.destination_lat,
);
const currentLng = computed(() =>
    activeMapTarget.value === 'origin' ? form.origin_lng : form.destination_lng,
);

function selectRole(roleValue) {
    form.role_in_routine = roleValue;
    if (roleValue === 'driver') {
        const defaultSeats = props.vehicles[0]?.default_seats ?? 3;
        form.seats = Math.min(6, Math.max(1, defaultSeats));
    } else {
        form.seats = 1;
        form.vehicle_id = null;
    }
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
    form.post(route('routines.store'));
}
</script>

<template>
    <Head title="Nova Rotina" />

    <AuthenticatedLayout>
        <div class="mb-4 flex items-center gap-3">
            <Link
                :href="route('routines.index')"
                class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm hover:bg-slate-50"
            >
                <ArrowLeft class="h-4 w-4" />
            </Link>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Criar Rotina Recorrente</h1>
                <p class="text-xs text-slate-500">Defina trajeto, dias da semana e janela de horário.</p>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Step 1: Role Selector -->
            <div class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm">
                <label class="block text-xs font-bold uppercase tracking-wide text-slate-500">
                    Como você vai nesse trajeto?
                </label>
                <div class="mt-2.5 grid grid-cols-2 gap-2.5">
                    <button
                        v-for="item in routineTypes"
                        :key="item.value"
                        type="button"
                        @click="selectRole(item.value)"
                        class="flex flex-col items-start gap-1.5 rounded-2xl border p-3.5 text-left transition"
                        :class="
                            form.role_in_routine === item.value
                                ? 'border-teal-600 bg-teal-50/80 ring-2 ring-teal-200'
                                : 'border-slate-200 bg-white hover:bg-slate-50'
                        "
                    >
                        <Car
                            v-if="item.value === 'driver'"
                            class="h-5 w-5"
                            :class="form.role_in_routine === item.value ? 'text-teal-700' : 'text-slate-400'"
                        />
                        <Users
                            v-else
                            class="h-5 w-5"
                            :class="form.role_in_routine === item.value ? 'text-teal-700' : 'text-slate-400'"
                        />
                        <span class="text-sm font-bold text-slate-900">{{ item.label }}</span>
                    </button>
                </div>

                <div class="mt-4">
                    <label for="title" class="block text-xs font-semibold text-slate-700">
                        Nome da rotina
                    </label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        placeholder="Ex.: Jardim Camburi → UFES Manhã"
                        class="mt-1 w-full rounded-2xl border-slate-200 text-sm focus:border-teal-600 focus:ring-teal-600"
                        required
                    />
                    <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
                </div>
            </div>

            <!-- Step 2: Map & Points -->
            <div class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wide text-slate-500">
                        Pontos no mapa (OpenStreetMap)
                    </span>
                    <div class="inline-flex rounded-xl bg-slate-100 p-0.5 text-xs font-semibold">
                        <button
                            type="button"
                            @click="activeMapTarget = 'origin'"
                            class="rounded-lg px-2.5 py-1 transition"
                            :class="
                                activeMapTarget === 'origin'
                                    ? 'bg-teal-700 text-white shadow-sm'
                                    : 'text-slate-600'
                            "
                        >
                            Origem
                        </button>
                        <button
                            type="button"
                            @click="activeMapTarget = 'destination'"
                            class="rounded-lg px-2.5 py-1 transition"
                            :class="
                                activeMapTarget === 'destination'
                                    ? 'bg-sky-600 text-white shadow-sm'
                                    : 'text-slate-600'
                            "
                        >
                            Destino
                        </button>
                    </div>
                </div>

                <!-- Quick presets for Grande Vitória -->
                <div class="mt-2.5 flex flex-wrap gap-1.5">
                    <button
                        v-for="preset in presets"
                        :key="preset.label"
                        type="button"
                        @click="applyPreset(preset)"
                        class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-700 transition hover:border-teal-300 hover:bg-teal-50"
                    >
                        <MapPin class="h-3 w-3 text-teal-700" />
                        {{ preset.label.split(',')[0] }}
                    </button>
                </div>

                <div class="mt-3">
                    <LocationMapPicker
                        :lat="currentLat"
                        :lng="currentLng"
                        :marker-color="activeMapTarget === 'origin' ? '#0F766E' : '#0284C7'"
                        :marker-label="activeMapTarget === 'origin' ? 'Sua origem' : 'Seu destino'"
                        :privacy-circle-center="
                            activeMapTarget === 'origin'
                                ? { lat: form.origin_lat, lng: form.origin_lng, radiusMeters: 350 }
                                : null
                        "
                        @pick="onMapPick"
                    />
                </div>

                <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="origin_label" class="block text-xs font-semibold text-slate-700">
                            Referência de origem
                        </label>
                        <input
                            id="origin_label"
                            v-model="form.origin_label"
                            type="text"
                            class="mt-1 w-full rounded-2xl border-slate-200 text-sm focus:border-teal-600 focus:ring-teal-600"
                            required
                        />
                        <p class="mt-1 text-[11px] text-slate-400">
                            Coords: {{ form.origin_lat.toFixed(4) }}, {{ form.origin_lng.toFixed(4) }}
                        </p>
                    </div>

                    <div>
                        <label for="destination_label" class="block text-xs font-semibold text-slate-700">
                            Destino
                        </label>
                        <input
                            id="destination_label"
                            v-model="form.destination_label"
                            type="text"
                            class="mt-1 w-full rounded-2xl border-slate-200 text-sm focus:border-teal-600 focus:ring-teal-600"
                            required
                        />
                        <p class="mt-1 text-[11px] text-slate-400">
                            Coords: {{ form.destination_lat.toFixed(4) }}, {{ form.destination_lng.toFixed(4) }}
                        </p>
                    </div>
                </div>

                <!-- LGPD Privacy Notice -->
                <div class="mt-3 flex items-start gap-2 rounded-2xl bg-teal-50/70 p-3 text-xs text-teal-900">
                    <Shield class="mt-0.5 h-4 w-4 shrink-0 text-teal-700" />
                    <span>
                        <strong>Privacidade LGPD:</strong> sua origem exata é mascarada automaticamente no
                        servidor (~350m). Apenas a região aproximada aparece até você aceitar a carona.
                    </span>
                </div>
            </div>

            <!-- Step 3: Schedule & Capacity -->
            <div class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-sm space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-slate-500">
                        Dias da semana
                    </label>
                    <div class="mt-2">
                        <DayChips
                            v-model="form.days_of_week"
                            :options="dayOptions"
                            selectable
                        />
                    </div>
                    <p v-if="form.errors.days_of_week" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.days_of_week }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="departure_time" class="block text-xs font-semibold text-slate-700">
                            Horário de saída
                        </label>
                        <input
                            id="departure_time"
                            v-model="form.departure_time"
                            type="time"
                            class="mt-1 w-full rounded-2xl border-slate-200 text-sm focus:border-teal-600 focus:ring-teal-600"
                            required
                        />
                    </div>

                    <div>
                        <label for="time_tolerance_minutes" class="block text-xs font-semibold text-slate-700">
                            Tolerância (± {{ form.time_tolerance_minutes }} min)
                        </label>
                        <input
                            id="time_tolerance_minutes"
                            v-model.number="form.time_tolerance_minutes"
                            type="range"
                            min="5"
                            max="60"
                            step="5"
                            class="mt-3 w-full accent-teal-700"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="seats" class="block text-xs font-semibold text-slate-700">
                            {{ form.role_in_routine === 'driver' ? 'Vagas disponíveis' : 'Lugares necessários' }}
                        </label>
                        <input
                            id="seats"
                            v-model.number="form.seats"
                            type="number"
                            min="1"
                            max="6"
                            class="mt-1 w-full rounded-2xl border-slate-200 text-sm focus:border-teal-600 focus:ring-teal-600"
                            required
                        />
                    </div>

                    <div v-if="form.role_in_routine === 'driver' && vehicles.length > 0">
                        <label for="vehicle_id" class="block text-xs font-semibold text-slate-700">
                            Veículo
                        </label>
                        <select
                            id="vehicle_id"
                            v-model="form.vehicle_id"
                            class="mt-1 w-full rounded-2xl border-slate-200 text-sm focus:border-teal-600 focus:ring-teal-600"
                        >
                            <option :value="null">Selecionar depois</option>
                            <option v-for="v in vehicles" :key="v.id" :value="v.id">
                                {{ v.model }} · {{ v.color }} ({{ v.plate }})
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full rounded-2xl bg-teal-700 py-3.5 text-sm font-bold text-white shadow-md transition hover:bg-teal-800 disabled:opacity-60"
            >
                {{ form.processing ? 'Salvando rotina...' : 'Salvar rotina e buscar compatíveis' }}
            </button>
        </form>
    </AuthenticatedLayout>
</template>
