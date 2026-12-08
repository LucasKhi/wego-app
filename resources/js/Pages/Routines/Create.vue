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
    Loader2,
    LocateFixed,
    MapPin,
    Route,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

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

const detourShortcuts = [
    { value: 0, label: '0 km' },
    { value: 2, label: '2 km' },
    { value: 5, label: '5 km' },
    { value: 10, label: '10 km' },
    { value: 15, label: '15 km' },
];

const detourMin = computed(() => Number(props.detourConfig?.min ?? 0));
const detourMax = computed(() => Number(props.detourConfig?.max ?? 50));
const detourDefault = computed(() => Number(props.detourConfig?.default ?? 3));

const activeMapTarget = ref('origin');
const userLocation = ref(null); // { lat, lng }
const locatingUser = ref(false);
const locationNotice = ref('');

// Autocomplete dropdown state
const openDropdown = ref(null); // 'origin' | 'destination' | null
const searchingField = ref(null); // 'origin' | 'destination' | null
const searchResults = ref([]);
const searchCompleted = ref(false);

let searchDebounceTimer = null;
let blurTimer = null;
let searchAbortController = null;
let reverseAbortController = null;

function readInitialQueryParams() {
    if (typeof window === 'undefined') return {};
    const searchParams = new URLSearchParams(window.location.search);

    const parseCoord = (key, min, max) => {
        const raw = searchParams.get(key);
        if (raw === null || raw.trim() === '') return null;
        const parsed = Number(raw);
        if (!Number.isFinite(parsed) || parsed < min || parsed > max) return null;
        return Number(parsed.toFixed(6));
    };

    const originLat = parseCoord('origin_lat', -90, 90);
    const originLng = parseCoord('origin_lng', -180, 180);
    const destLat = parseCoord('destination_lat', -90, 90);
    const destLng = parseCoord('destination_lng', -180, 180);

    return {
        origin_label: (searchParams.get('origin_label') || '').trim().slice(0, 180),
        origin_lat: originLat !== null && originLng !== null ? originLat : null,
        origin_lng: originLat !== null && originLng !== null ? originLng : null,
        destination_label: (searchParams.get('destination_label') || '').trim().slice(0, 180),
        destination_lat: destLat !== null && destLng !== null ? destLat : null,
        destination_lng: destLat !== null && destLng !== null ? destLng : null,
    };
}

const initialQuery = readInitialQueryParams();

const form = useForm({
    title: '',
    role_in_routine: 'passenger',
    vehicle_id: null,
    origin_label: initialQuery.origin_label || '',
    origin_lat: initialQuery.origin_lat ?? null,
    origin_lng: initialQuery.origin_lng ?? null,
    destination_label: initialQuery.destination_label || '',
    destination_lat: initialQuery.destination_lat ?? null,
    destination_lng: initialQuery.destination_lng ?? null,
    days_of_week: ['mon', 'tue', 'wed', 'thu', 'fri'],
    departure_time: '07:15',
    time_tolerance_minutes: 15,
    detour_radius_km: 0,
    seats: 1,
    is_active: true,
});

const mapFallbackCenter = computed(() => ({
    lat: userLocation.value?.lat ?? Number(props.defaultCenter?.lat ?? -20.3155),
    lng: userLocation.value?.lng ?? Number(props.defaultCenter?.lng ?? -40.3128),
}));

const originPoint = computed(() =>
    typeof form.origin_lat === 'number' && typeof form.origin_lng === 'number'
        ? {
              lat: form.origin_lat,
              lng: form.origin_lng,
              label: form.origin_label || 'Origem',
          }
        : null,
);

const destinationPoint = computed(() =>
    typeof form.destination_lat === 'number' && typeof form.destination_lng === 'number'
        ? {
              lat: form.destination_lat,
              lng: form.destination_lng,
              label: form.destination_label || 'Destino',
          }
        : null,
);

const allErrorMessages = computed(() => [
    ...new Set(Object.values(form.errors).filter(Boolean)),
]);

const daysError = computed(() => {
    if (form.errors.days_of_week) return form.errors.days_of_week;
    const nestedKey = Object.keys(form.errors).find((key) => key.startsWith('days_of_week.'));
    return nestedKey ? form.errors[nestedKey] : null;
});

const originError = computed(
    () => form.errors.origin_label || form.errors.origin_lat || form.errors.origin_lng || null,
);
const destinationError = computed(
    () =>
        form.errors.destination_label ||
        form.errors.destination_lat ||
        form.errors.destination_lng ||
        null,
);

function roleShortTitle(item) {
    if (item.value === 'driver') return 'Ofereço carona';
    if (item.value === 'passenger') return 'Procuro carona';
    return item.label;
}

function formatKm(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num)) return '0';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 1,
    });
}

function truncateLabel(value, maxLen = 180) {
    const clean = String(value ?? '').trim();
    return clean.length > maxLen ? clean.slice(0, maxLen) : clean;
}

function formatNominatimResult(item, idx) {
    const addr = item.address ?? {};
    const road = [addr.road, addr.house_number].filter(Boolean).join(', ');
    const primaryName =
        item.name ||
        addr.amenity ||
        addr.university ||
        addr.building ||
        road ||
        addr.suburb ||
        addr.neighbourhood ||
        (item.display_name ? item.display_name.split(',')[0].trim() : 'Local selecionado');

    const neighbourhood = addr.suburb || addr.neighbourhood || addr.quarter || addr.city_district;
    const city = addr.city || addr.town || addr.village || addr.municipality;
    const state = addr.state;

    const subtitleParts = [
        road && road !== primaryName ? road : null,
        neighbourhood && neighbourhood !== primaryName ? neighbourhood : null,
        city && city !== primaryName ? city : null,
        state && !city ? state : null,
    ].filter(Boolean);

    const subtitle = subtitleParts.slice(0, 3).join(', ');
    const fullLabel = truncateLabel(
        [primaryName, neighbourhood !== primaryName ? neighbourhood : null, city]
            .filter(Boolean)
            .join(', ') || item.display_name || primaryName,
    );

    return {
        id: `nom-${item.place_id ?? idx}`,
        title: primaryName,
        subtitle,
        fullLabel,
        lat: Number(Number(item.lat).toFixed(6)),
        lng: Number(Number(item.lon).toFixed(6)),
    };
}

function formatPhotonResult(feature, idx) {
    const p = feature.properties ?? {};
    const [lng, lat] = feature.geometry?.coordinates ?? [0, 0];
    const street = [p.street, p.housenumber].filter(Boolean).join(', ');
    const title = p.name || street || p.district || p.city || 'Local selecionado';
    const subtitleParts = [
        street && street !== title ? street : null,
        p.district && p.district !== title ? p.district : null,
        p.city && p.city !== title ? p.city : null,
        p.state && !p.city ? p.state : null,
    ].filter(Boolean);

    const fullLabel = truncateLabel(
        [title, p.district !== title ? p.district : null, p.city].filter(Boolean).join(', ') ||
            title,
    );

    return {
        id: `ph-${p.osm_id ?? idx}`,
        title,
        subtitle: subtitleParts.slice(0, 3).join(', '),
        fullLabel,
        lat: Number(Number(lat).toFixed(6)),
        lng: Number(Number(lng).toFixed(6)),
    };
}

async function queryPlaces(query, signal) {
    const bias = mapFallbackCenter.value;
    const delta = 0.45;
    const viewbox = `${bias.lng - delta},${bias.lat + delta},${bias.lng + delta},${bias.lat - delta}`;

    // Primary: OpenStreetMap Nominatim
    try {
        const nomUrl =
            `https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&limit=5` +
            `&countrycodes=br&accept-language=pt-BR&viewbox=${encodeURIComponent(viewbox)}` +
            `&q=${encodeURIComponent(query)}`;

        const response = await fetch(nomUrl, {
            signal,
            headers: { Accept: 'application/json' },
        });

        if (response.ok) {
            const data = await response.json();
            if (Array.isArray(data) && data.length > 0) {
                return data.map(formatNominatimResult);
            }
        }
    } catch (error) {
        if (error?.name === 'AbortError') throw error;
    }

    // Fallback: Photon / OSM
    const photonUrl =
        `https://photon.komoot.io/api/?q=${encodeURIComponent(query)}&limit=5` +
        `&lat=${bias.lat}&lon=${bias.lng}`;

    const fallbackRes = await fetch(photonUrl, {
        signal,
        headers: { Accept: 'application/json' },
    });

    if (!fallbackRes.ok) {
        return [];
    }

    const fallbackData = await fallbackRes.json();
    const features = Array.isArray(fallbackData?.features) ? fallbackData.features : [];
    return features.map(formatPhotonResult);
}

async function reverseGeocode(lat, lng) {
    if (reverseAbortController) {
        reverseAbortController.abort();
    }
    reverseAbortController = new AbortController();

    try {
        const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&accept-language=pt-BR`;
        const response = await fetch(url, {
            signal: reverseAbortController.signal,
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) return null;
        const data = await response.json();
        if (!data || data.error) return null;
        return formatNominatimResult(data, 0).fullLabel;
    } catch {
        return null;
    }
}

function handleAddressInput(target) {
    activeMapTarget.value = target;
    locationNotice.value = '';

    // Invalidate previous coordinates immediately when user edits text manually
    if (target === 'origin') {
        form.origin_lat = null;
        form.origin_lng = null;
        form.clearErrors('origin_label', 'origin_lat', 'origin_lng');
    } else {
        form.destination_lat = null;
        form.destination_lng = null;
        form.clearErrors('destination_label', 'destination_lat', 'destination_lng');
    }

    const query = (target === 'origin' ? form.origin_label : form.destination_label).trim();

    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = null;
    }
    if (searchAbortController) {
        searchAbortController.abort();
        searchAbortController = null;
    }

    if (query.length < 3) {
        openDropdown.value = null;
        searchingField.value = null;
        searchResults.value = [];
        searchCompleted.value = false;
        return;
    }

    openDropdown.value = target;
    searchingField.value = target;
    searchCompleted.value = false;

    searchDebounceTimer = setTimeout(async () => {
        searchAbortController = new AbortController();
        try {
            const results = await queryPlaces(query, searchAbortController.signal);
            searchResults.value = results;
            searchCompleted.value = true;
        } catch (error) {
            if (error?.name !== 'AbortError') {
                searchResults.value = [];
                searchCompleted.value = true;
            }
        } finally {
            if (searchingField.value === target) {
                searchingField.value = null;
            }
        }
    }, 380);
}

function selectSuggestion(target, suggestion) {
    if (target === 'origin') {
        form.origin_label = suggestion.fullLabel;
        form.origin_lat = suggestion.lat;
        form.origin_lng = suggestion.lng;
        form.clearErrors('origin_label', 'origin_lat', 'origin_lng');
        if (!destinationPoint.value) {
            activeMapTarget.value = 'destination';
        }
    } else {
        form.destination_label = suggestion.fullLabel;
        form.destination_lat = suggestion.lat;
        form.destination_lng = suggestion.lng;
        form.clearErrors('destination_label', 'destination_lat', 'destination_lng');
    }

    closeDropdown();
}

function clearField(target) {
    activeMapTarget.value = target;
    if (target === 'origin') {
        form.origin_label = '';
        form.origin_lat = null;
        form.origin_lng = null;
        locationNotice.value = '';
    } else {
        form.destination_label = '';
        form.destination_lat = null;
        form.destination_lng = null;
    }
    closeDropdown();
}

function closeDropdown() {
    if (blurTimer) {
        clearTimeout(blurTimer);
        blurTimer = null;
    }
    openDropdown.value = null;
    searchingField.value = null;
    searchResults.value = [];
    searchCompleted.value = false;
}

function onInputFocus(target) {
    if (blurTimer) {
        clearTimeout(blurTimer);
        blurTimer = null;
    }
    activeMapTarget.value = target;
}

function onInputBlur(target) {
    if (blurTimer) {
        clearTimeout(blurTimer);
    }
    blurTimer = setTimeout(() => {
        blurTimer = null;
        if (openDropdown.value === target) {
            closeDropdown();
        }
    }, 150);
}

async function onMapPick({ lat, lng, target }) {
    const resolvedTarget = target || activeMapTarget.value;
    activeMapTarget.value = resolvedTarget;
    closeDropdown();
    locationNotice.value = '';

    if (resolvedTarget === 'origin') {
        form.origin_lat = lat;
        form.origin_lng = lng;
        form.clearErrors('origin_label', 'origin_lat', 'origin_lng');
    } else {
        form.destination_lat = lat;
        form.destination_lng = lng;
        form.clearErrors('destination_label', 'destination_lat', 'destination_lng');
    }

    const address = await reverseGeocode(lat, lng);
    if (address) {
        if (resolvedTarget === 'origin') {
            form.origin_label = address;
        } else {
            form.destination_label = address;
        }
    } else if (resolvedTarget === 'origin' && !form.origin_label) {
        form.origin_label = 'Ponto escolhido no mapa';
    } else if (resolvedTarget === 'destination' && !form.destination_label) {
        form.destination_label = 'Destino escolhido no mapa';
    }
}

async function applyDeviceOrigin(lat, lng) {
    activeMapTarget.value = 'origin';
    form.origin_lat = lat;
    form.origin_lng = lng;
    form.clearErrors('origin_label', 'origin_lat', 'origin_lng');
    closeDropdown();

    const address = await reverseGeocode(lat, lng);
    form.origin_label = address || 'Minha localização atual';
}

function useCurrentLocation() {
    locationNotice.value = '';

    if (typeof navigator === 'undefined' || !navigator.geolocation) {
        locationNotice.value = 'Localização indisponível neste aparelho.';
        return;
    }

    locatingUser.value = true;
    navigator.geolocation.getCurrentPosition(
        async (position) => {
            const lat = Number(position.coords.latitude.toFixed(6));
            const lng = Number(position.coords.longitude.toFixed(6));
            userLocation.value = { lat, lng };
            await applyDeviceOrigin(lat, lng);
            locatingUser.value = false;
        },
        () => {
            locatingUser.value = false;
            locationNotice.value = 'Não foi possível obter sua localização. Busque ou toque no mapa.';
        },
        {
            enableHighAccuracy: true,
            timeout: 8000,
            maximumAge: 30000,
        },
    );
}

function selectRole(roleValue) {
    form.role_in_routine = roleValue;
    if (roleValue === 'driver') {
        const defaultSeats = props.vehicles[0]?.default_seats ?? 3;
        form.seats = Math.min(6, Math.max(1, defaultSeats));
        form.vehicle_id = form.vehicle_id ?? props.vehicles[0]?.id ?? null;
        form.time_tolerance_minutes = 0;
        form.detour_radius_km = detourDefault.value;
    } else {
        form.seats = 1;
        form.vehicle_id = null;
        form.time_tolerance_minutes = Number(form.time_tolerance_minutes) > 0 ? form.time_tolerance_minutes : 15;
        form.detour_radius_km = 0;
    }
    form.clearErrors('detour_radius_km', 'time_tolerance_minutes', 'vehicle_id', 'seats');
}

function setDetourShortcut(km) {
    form.detour_radius_km = km;
    form.clearErrors('detour_radius_km');
}

function submit() {
    closeDropdown();

    let missingCoordinates = false;
    form.clearErrors('origin_lat', 'origin_lng', 'destination_lat', 'destination_lng');

    if (!originPoint.value) {
        form.setError('origin_lat', 'Selecione a origem na lista ou toque no mapa.');
        missingCoordinates = true;
    }

    if (!destinationPoint.value) {
        form.setError('destination_lat', 'Selecione o destino na lista ou toque no mapa.');
        missingCoordinates = true;
    }

    if (missingCoordinates) {
        return;
    }

    form.post(route('routines.store'), {
        preserveScroll: true,
    });
}

onMounted(() => {
    if (typeof navigator === 'undefined' || !navigator.geolocation) return;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            userLocation.value = {
                lat: Number(position.coords.latitude.toFixed(6)),
                lng: Number(position.coords.longitude.toFixed(6)),
            };
        },
        () => {
            // Silently fall back to defaultCenter if permission denied or unavailable
        },
        {
            enableHighAccuracy: true,
            timeout: 8000,
            maximumAge: 60000,
        },
    );
});

onBeforeUnmount(() => {
    if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
    if (blurTimer) clearTimeout(blurTimer);
    if (searchAbortController) searchAbortController.abort();
    if (reverseAbortController) reverseAbortController.abort();
});
</script>

<template>
    <Head title="Nova rotina" />

    <AuthenticatedLayout>
        <header class="mb-5 flex items-center gap-3">
            <Link
                :href="route('routines.index')"
                aria-label="Voltar para Minhas rotinas"
                class="wego-glass-pill inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:border-primary/40 hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
            >
                <ArrowLeft class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
            </Link>
            <h1 class="wego-display">Nova rotina</h1>
        </header>

        <WeGoInfoBanner
            v-if="allErrorMessages.length > 0"
            tone="danger"
            title="Revise os campos destacados"
            class="mb-5"
        >
            <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs font-medium text-ink">
                <li v-for="(message, index) in allErrorMessages" :key="index">
                    {{ message }}
                </li>
            </ul>
        </WeGoInfoBanner>

        <form @submit.prevent="submit" class="space-y-4" novalidate>
            <!-- Card 1: Role + Title -->
            <section class="wego-card-calm space-y-4 p-4 sm:p-5">
                <h2 class="wego-title">Como você vai?</h2>

                <div class="grid grid-cols-2 gap-3">
                    <button
                        v-for="item in routineTypes"
                        :key="item.value"
                        type="button"
                        @click="selectRole(item.value)"
                        :aria-pressed="form.role_in_routine === item.value"
                        class="flex min-h-[108px] min-w-0 touch-manipulation flex-col items-center justify-center gap-2.5 rounded-wego-card border p-4 text-center transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas active:scale-[0.985]"
                        :class="
                            form.role_in_routine === item.value
                                ? item.value === 'driver'
                                    ? 'border-primary bg-pastel-lavender ring-2 ring-primary/20'
                                    : 'border-sky-ink bg-pastel-sky ring-2 ring-sky-ink/20'
                                : 'border-line bg-white hover:border-primary/35 hover:bg-surface'
                        "
                    >
                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border shadow-sm"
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
                        <span class="font-display text-sm font-extrabold text-ink sm:text-base">
                            {{ roleShortTitle(item) }}
                        </span>
                    </button>
                </div>

                <p
                    v-if="form.errors.role_in_routine"
                    role="alert"
                    class="flex items-center gap-1.5 text-xs font-semibold text-danger"
                >
                    <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                    {{ form.errors.role_in_routine }}
                </p>

                <div>
                    <label for="title" class="wego-label block">Nome da rotina</label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        autocomplete="off"
                        placeholder="Ex.: Casa → Trabalho"
                        :aria-invalid="Boolean(form.errors.title)"
                        class="mt-1.5 min-h-[48px] w-full rounded-wego-input border px-4 text-base text-ink placeholder:text-ink-soft/70 transition focus:bg-wego-bg focus:outline-none focus:ring-2"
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

            <!-- Card 2: Uber/99Pop Free-Text Search + Live Route Map -->
            <section class="wego-card-calm space-y-4 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <h2 class="wego-title">Trajeto</h2>

                    <div
                        role="group"
                        aria-label="Ponto ativo no mapa"
                        class="wego-glass-pill inline-grid grid-cols-2 gap-1 rounded-xl p-1"
                    >
                        <button
                            type="button"
                            @click="activeMapTarget = 'origin'"
                            :aria-pressed="activeMapTarget === 'origin'"
                            class="min-h-[44px] touch-manipulation rounded-lg px-4 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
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
                            class="min-h-[44px] touch-manipulation rounded-lg px-4 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-deep/50"
                            :class="
                                activeMapTarget === 'destination'
                                    ? 'bg-accent-deep text-white shadow-wego-card'
                                    : 'text-ink-soft hover:bg-pastel-sage/70 hover:text-ink'
                            "
                        >
                            Destino
                        </button>
                    </div>
                </div>

                <!-- Connected Origin -> Destination Free-Search Inputs -->
                <div class="flex gap-3">
                    <div class="flex flex-col items-center py-4" aria-hidden="true">
                        <span class="h-3 w-3 rounded-full bg-primary ring-4 ring-pastel-lavender" />
                        <span class="my-1.5 w-0.5 flex-1 rounded-full bg-line" />
                        <span class="h-3 w-3 rounded-[3px] bg-accent ring-4 ring-pastel-sage" />
                    </div>

                    <div class="min-w-0 flex-1 space-y-3">
                        <!-- Origin Autocomplete Input -->
                        <div class="relative">
                            <label for="origin_label" class="sr-only">De onde você sai?</label>
                            <div class="flex items-center gap-2">
                                <div class="relative min-w-0 flex-1">
                                    <input
                                        id="origin_label"
                                        v-model="form.origin_label"
                                        type="text"
                                        autocomplete="off"
                                        placeholder="De onde você sai?"
                                        :aria-invalid="Boolean(originError)"
                                        :aria-expanded="openDropdown === 'origin'"
                                        aria-autocomplete="list"
                                        class="min-h-[48px] w-full rounded-wego-input border pl-4 pr-12 text-base text-ink placeholder:text-ink-soft/70 transition focus:bg-wego-bg focus:outline-none focus:ring-2"
                                        :class="
                                            originError
                                                ? 'border-danger bg-pastel-rose/40 focus:border-danger focus:ring-danger/20'
                                                : 'border-line bg-surface focus:border-primary focus:ring-primary/20'
                                        "
                                        @input="handleAddressInput('origin')"
                                        @focus="onInputFocus('origin')"
                                        @blur="onInputBlur('origin')"
                                        @keydown.escape="closeDropdown"
                                        required
                                    />
                                    <button
                                        v-if="form.origin_label"
                                        type="button"
                                        aria-label="Limpar origem"
                                        class="absolute right-0.5 top-1/2 inline-flex h-11 w-11 -translate-y-1/2 touch-manipulation items-center justify-center rounded-xl text-ink-soft transition hover:bg-pastel-lavender hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                        @mousedown.prevent
                                        @click="clearField('origin')"
                                    >
                                        <X class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    @click="useCurrentLocation"
                                    :disabled="locatingUser"
                                    aria-label="Usar minha localização"
                                    title="Usar minha localização"
                                    class="inline-flex h-12 w-12 shrink-0 touch-manipulation items-center justify-center rounded-wego-input border border-primary/25 bg-pastel-lavender text-primary transition hover:border-primary hover:bg-primary hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 disabled:opacity-65"
                                >
                                    <Loader2
                                        v-if="locatingUser"
                                        class="h-5 w-5 animate-spin"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    <LocateFixed
                                        v-else
                                        class="h-5 w-5"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                </button>
                            </div>

                            <!-- Origin Suggestions Dropdown -->
                            <div
                                v-if="openDropdown === 'origin'"
                                role="listbox"
                                aria-label="Sugestões de origem"
                                class="wego-glass-surface absolute left-0 right-0 top-[calc(100%+6px)] z-30 max-h-64 overflow-y-auto rounded-wego-card p-1.5 shadow-wego-dock"
                            >
                                <div
                                    v-if="searchingField === 'origin'"
                                    class="flex min-h-[48px] items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-ink-soft"
                                >
                                    <Loader2 class="h-4 w-4 animate-spin text-primary" aria-hidden="true" />
                                    <span>Buscando...</span>
                                </div>

                                <template v-else-if="searchResults.length > 0">
                                    <button
                                        v-for="item in searchResults"
                                        :key="item.id"
                                        type="button"
                                        role="option"
                                        class="flex min-h-[48px] w-full touch-manipulation items-start gap-2.5 rounded-xl px-3 py-2.5 text-left transition hover:bg-pastel-lavender/80 focus:bg-pastel-lavender focus:outline-none"
                                        @mousedown.prevent
                                        @click="selectSuggestion('origin', item)"
                                    >
                                        <MapPin
                                            class="mt-0.5 h-4 w-4 shrink-0 text-primary"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-semibold text-ink">
                                                {{ item.title }}
                                            </span>
                                            <span
                                                v-if="item.subtitle"
                                                class="block truncate text-xs text-ink-soft"
                                            >
                                                {{ item.subtitle }}
                                            </span>
                                        </span>
                                    </button>
                                </template>

                                <p
                                    v-else-if="searchCompleted"
                                    class="flex min-h-[48px] items-center px-3.5 py-2 text-sm text-ink-soft"
                                >
                                    Nenhum local encontrado.
                                </p>
                            </div>

                            <p
                                v-if="locationNotice"
                                role="status"
                                class="mt-1.5 text-xs font-medium text-ink-soft"
                            >
                                {{ locationNotice }}
                            </p>
                            <p
                                v-if="originError"
                                role="alert"
                                class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                            >
                                <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                                {{ originError }}
                            </p>
                        </div>

                        <!-- Destination Autocomplete Input -->
                        <div class="relative">
                            <label for="destination_label" class="sr-only">Para onde você vai?</label>
                            <div class="relative">
                                <input
                                    id="destination_label"
                                    v-model="form.destination_label"
                                    type="text"
                                    autocomplete="off"
                                    placeholder="Para onde você vai?"
                                    :aria-invalid="Boolean(destinationError)"
                                    :aria-expanded="openDropdown === 'destination'"
                                    aria-autocomplete="list"
                                    class="min-h-[48px] w-full rounded-wego-input border pl-4 pr-12 text-base text-ink placeholder:text-ink-soft/70 transition focus:bg-wego-bg focus:outline-none focus:ring-2"
                                    :class="
                                        destinationError
                                            ? 'border-danger bg-pastel-rose/40 focus:border-danger focus:ring-danger/20'
                                            : 'border-line bg-surface focus:border-accent-deep focus:ring-accent-deep/20'
                                    "
                                    @input="handleAddressInput('destination')"
                                    @focus="onInputFocus('destination')"
                                    @blur="onInputBlur('destination')"
                                    @keydown.escape="closeDropdown"
                                    required
                                />
                                <button
                                    v-if="form.destination_label"
                                    type="button"
                                    aria-label="Limpar destino"
                                    class="absolute right-0.5 top-1/2 inline-flex h-11 w-11 -translate-y-1/2 touch-manipulation items-center justify-center rounded-xl text-ink-soft transition hover:bg-pastel-sage hover:text-accent-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-deep/50"
                                    @mousedown.prevent
                                    @click="clearField('destination')"
                                >
                                    <X class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                                </button>
                            </div>

                            <!-- Destination Suggestions Dropdown -->
                            <div
                                v-if="openDropdown === 'destination'"
                                role="listbox"
                                aria-label="Sugestões de destino"
                                class="wego-glass-surface absolute left-0 right-0 top-[calc(100%+6px)] z-30 max-h-64 overflow-y-auto rounded-wego-card p-1.5 shadow-wego-dock"
                            >
                                <div
                                    v-if="searchingField === 'destination'"
                                    class="flex min-h-[48px] items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-ink-soft"
                                >
                                    <Loader2
                                        class="h-4 w-4 animate-spin text-accent-deep"
                                        aria-hidden="true"
                                    />
                                    <span>Buscando...</span>
                                </div>

                                <template v-else-if="searchResults.length > 0">
                                    <button
                                        v-for="item in searchResults"
                                        :key="item.id"
                                        type="button"
                                        role="option"
                                        class="flex min-h-[48px] w-full touch-manipulation items-start gap-2.5 rounded-xl px-3 py-2.5 text-left transition hover:bg-pastel-sage/80 focus:bg-pastel-sage focus:outline-none"
                                        @mousedown.prevent
                                        @click="selectSuggestion('destination', item)"
                                    >
                                        <MapPin
                                            class="mt-0.5 h-4 w-4 shrink-0 text-accent-deep"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-semibold text-ink">
                                                {{ item.title }}
                                            </span>
                                            <span
                                                v-if="item.subtitle"
                                                class="block truncate text-xs text-ink-soft"
                                            >
                                                {{ item.subtitle }}
                                            </span>
                                        </span>
                                    </button>
                                </template>

                                <p
                                    v-else-if="searchCompleted"
                                    class="flex min-h-[48px] items-center px-3.5 py-2 text-sm text-ink-soft"
                                >
                                    Nenhum local encontrado.
                                </p>
                            </div>

                            <p
                                v-if="destinationError"
                                role="alert"
                                class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                            >
                                <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                                {{ destinationError }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Live Route Map with Device Location & OSRM Polyline -->
                <LocationMapPicker
                    :lat="mapFallbackCenter.lat"
                    :lng="mapFallbackCenter.lng"
                    :origin="originPoint"
                    :destination="destinationPoint"
                    :active-target="activeMapTarget"
                    :user-location="userLocation"
                    :privacy-circle-center="
                        originPoint
                            ? { lat: originPoint.lat, lng: originPoint.lng, radiusMeters: 350 }
                            : null
                    "
                    show-route
                    show-locate-button
                    :locating="locatingUser"
                    @pick="onMapPick"
                    @locate="useCurrentLocation"
                />
            </section>

            <!-- Card 3: Schedule, Capacity & Detour -->
            <section class="wego-card-calm space-y-4 p-4 sm:p-5">
                <h2 class="wego-title">Horário e detalhes</h2>

                <div>
                    <DayChips
                        v-model="form.days_of_week"
                        :options="dayOptions"
                        selectable
                    />
                    <p
                        v-if="daysError"
                        role="alert"
                        class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-danger"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                        {{ daysError }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label for="departure_time" class="wego-label block">Saída</label>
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
                            class="mt-1 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.departure_time }}
                        </p>
                    </div>

                    <div v-if="form.role_in_routine === 'passenger'" class="min-w-0">
                        <label for="time_tolerance_minutes" class="wego-label block">
                            Tolerância de espera (+{{ form.time_tolerance_minutes }} min)
                        </label>
                        <div class="mt-1.5 flex min-h-[48px] items-center rounded-wego-input border border-line bg-surface px-4">
                            <input
                                id="time_tolerance_minutes"
                                v-model.number="form.time_tolerance_minutes"
                                type="range"
                                min="0"
                                max="60"
                                step="5"
                                class="h-6 w-full cursor-pointer accent-primary"
                            />
                        </div>
                        <p
                            v-if="form.errors.time_tolerance_minutes"
                            role="alert"
                            class="mt-1 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.time_tolerance_minutes }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label for="seats" class="wego-label block">
                            {{ form.role_in_routine === 'driver' ? 'Vagas' : 'Lugares' }}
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
                            class="mt-1 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.seats }}
                        </p>
                    </div>

                    <div v-if="form.role_in_routine === 'driver' && vehicles.length > 0" class="min-w-0">
                        <label for="vehicle_id" class="wego-label block">Veículo</label>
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
                            <option :value="null">Escolher depois</option>
                            <option v-for="v in vehicles" :key="v.id" :value="v.id">
                                {{ v.model }} · {{ v.color }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.vehicle_id"
                            role="alert"
                            class="mt-1 flex items-center gap-1.5 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ form.errors.vehicle_id }}
                        </p>
                    </div>
                </div>

                <!-- Clean Driver Detour Radius Block -->
                <div
                    v-if="form.role_in_routine === 'driver'"
                    class="space-y-3 rounded-wego-card border p-4"
                    :class="
                        form.errors.detour_radius_km
                            ? 'border-danger/40 bg-pastel-rose/60'
                            : 'border-warn/25 bg-pastel-butter/70'
                    "
                >
                    <div class="flex items-center justify-between gap-2">
                        <label
                            for="detour_radius_km"
                            class="inline-flex items-center gap-2 font-display text-sm font-extrabold text-ink"
                        >
                            <Route class="h-4 w-4 text-warn" :stroke-width="2.2" aria-hidden="true" />
                            Raio de desvio (km)
                        </label>
                        <span
                            class="rounded-full px-3 py-1 text-xs font-bold"
                            :class="
                                Number(form.detour_radius_km) > 0
                                    ? 'bg-primary text-white'
                                    : 'border border-line bg-white text-ink'
                            "
                        >
                            {{
                                Number(form.detour_radius_km) > 0
                                    ? `≤ ${formatKm(form.detour_radius_km)} km`
                                    : '0 km'
                            }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
                        <div class="relative sm:col-span-4">
                            <input
                                id="detour_radius_km"
                                v-model.number="form.detour_radius_km"
                                type="number"
                                inputmode="decimal"
                                :min="detourMin"
                                :max="detourMax"
                                step="0.5"
                                :aria-invalid="Boolean(form.errors.detour_radius_km)"
                                class="min-h-[48px] w-full rounded-wego-input border bg-white pl-4 pr-11 text-base font-bold text-ink transition focus:outline-none focus:ring-2"
                                :class="
                                    form.errors.detour_radius_km
                                        ? 'border-danger focus:border-danger focus:ring-danger/20'
                                        : 'border-line focus:border-primary focus:ring-primary/20'
                                "
                                required
                            />
                            <span
                                class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-sm font-bold text-ink-soft"
                            >
                                km
                            </span>
                        </div>

                        <div class="flex min-h-[48px] items-center rounded-wego-input border border-warn/20 bg-white/85 px-4 sm:col-span-8">
                            <input
                                v-model.number="form.detour_radius_km"
                                type="range"
                                :min="detourMin"
                                :max="detourMax"
                                step="0.5"
                                aria-label="Raio de desvio em quilômetros"
                                class="h-6 w-full cursor-pointer accent-primary"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="shortcut in detourShortcuts"
                            :key="shortcut.value"
                            type="button"
                            @click="setDetourShortcut(shortcut.value)"
                            :aria-pressed="Number(form.detour_radius_km) === shortcut.value"
                            class="min-h-[44px] touch-manipulation rounded-full border px-3.5 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                Number(form.detour_radius_km) === shortcut.value
                                    ? 'border-primary bg-primary text-white shadow-wego-card'
                                    : 'border-line bg-white text-ink hover:border-primary/40 hover:bg-pastel-lavender'
                            "
                        >
                            {{ shortcut.label }}
                        </button>
                    </div>

                    <p
                        v-if="form.errors.detour_radius_km"
                        role="alert"
                        class="flex items-center gap-1.5 text-xs font-semibold text-danger"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                        {{ form.errors.detour_radius_km }}
                    </p>
                </div>
            </section>

            <WeGoButton type="submit" size="lg" block :loading="form.processing">
                {{ form.processing ? 'Salvando...' : 'Salvar rotina' }}
            </WeGoButton>
        </form>
    </AuthenticatedLayout>
</template>
