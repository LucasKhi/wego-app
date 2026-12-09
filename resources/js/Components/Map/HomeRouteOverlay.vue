<script setup>
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import { generateIdempotencyKey } from '@/utils/idempotency';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import L from 'leaflet';
import {
    AlertCircle,
    ArrowLeft,
    Bookmark,
    Car,
    CheckCircle2,
    ChevronRight,
    Clock,
    Loader2,
    MapPin,
    Minus,
    Pencil,
    Plus,
    Route,
    Search,
    ShieldCheck,
    Star,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        required: true,
    },
    initialOrigin: {
        type: Object,
        default: null, // { label, lat, lng }
    },
    initialDestination: {
        type: Object,
        default: null, // { label, lat, lng }
    },
    hasActiveRoutines: {
        type: Boolean,
        default: false,
    },
    activeRoutineId: {
        type: Number,
        default: null,
    },
    passengerRoutineId: {
        type: Number,
        default: null,
    },
    initialMode: {
        type: String,
        default: 'map', // 'map' | 'save' | 'matches'
    },
});

const emit = defineEmits(['close']);

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const hasVehicle = computed(() => Boolean(authUser.value?.has_vehicle));
const userVehicle = computed(() => authUser.value?.vehicle ?? null);
const canUseWomenOnly = computed(() => Boolean(authUser.value?.can_use_women_only));
const womenOnlyFilter = ref(false);

const weekDays = [
    { value: 'mon', short: 'Seg' },
    { value: 'tue', short: 'Ter' },
    { value: 'wed', short: 'Qua' },
    { value: 'thu', short: 'Qui' },
    { value: 'fri', short: 'Sex' },
    { value: 'sat', short: 'Sáb' },
    { value: 'sun', short: 'Dom' },
];

const mode = ref('map'); // 'map' | 'save' | 'matches'
const editingRoute = ref(false);

// Draggable bottom sheet state (mode === 'save')
const sheetSnap = ref('half'); // 'half' | 'full'
const isDraggingSheet = ref(false);
const dragOffsetY = ref(0);
let dragStartY = 0;
let dragStartTime = 0;
let dragMoved = false;

const currentOrigin = ref(null); // { label, lat, lng }
const currentDestination = ref(null); // { label, lat, lng }

// Inline top-bar edit autocomplete state
const editOriginQuery = ref('');
const editDestQuery = ref('');
const editActiveField = ref(null); // 'origin' | 'destination' | null
const editSearching = ref(false);
const editResults = ref([]);
const editSearchDone = ref(false);

// Route metrics & preview matches
const routeDistanceKm = ref(null);
const routeDurationMin = ref(null);
const previewLoading = ref(false);
const previewCount = ref(0);
const previewMatches = ref([]);
const requestingMatchId = ref(null);
const immediateError = ref('');

// Leaflet map instance
const overlayMapEl = ref(null);
let map = null;
let originMarker = null;
let destinationMarker = null;
let routeHaloLine = null;
let routeMainLine = null;
let lockedBodyScroll = false;

let routeAbortController = null;
let previewAbortController = null;
let editSearchAbortController = null;
let editDebounceTimer = null;
let editBlurTimer = null;

// Save routine Inertia form
const form = useForm({
    title: '',
    role_in_routine: 'passenger',
    vehicle_id: null,
    origin_label: '',
    origin_lat: null,
    origin_lng: null,
    destination_label: '',
    destination_lat: null,
    destination_lng: null,
    days_of_week: ['mon', 'tue', 'wed', 'thu', 'fri'],
    departure_time: '08:00',
    time_tolerance_minutes: 20,
    detour_radius_km: 0,
    seats: 1,
    is_active: true,
    women_only: false,
});

const driverMissingVehicle = computed(
    () => form.role_in_routine === 'driver' && !hasVehicle.value,
);

const shortOriginLabel = computed(() => {
    const raw = String(currentOrigin.value?.label ?? '').trim();
    if (!raw) return 'Ponto de encontro';
    const shortPart = raw.split(',')[0].trim();
    return `${shortPart} · ponto de encontro`;
});

const shortDestinationLabel = computed(() => {
    const raw = String(currentDestination.value?.label ?? '').trim();
    if (!raw) return 'Destino';
    return raw.split(',')[0].trim();
});

const routeDistanceLabel = computed(() => {
    if (routeDistanceKm.value === null) return '— km';
    const km = routeDistanceKm.value;
    return `${km.toLocaleString('pt-BR', {
        minimumFractionDigits: km < 10 ? 1 : 0,
        maximumFractionDigits: 1,
    })} km`;
});

const routeDurationLabel = computed(() => {
    if (routeDurationMin.value === null) return '— min';
    const total = Math.max(1, Math.round(routeDurationMin.value));
    if (total < 60) return `${total} min`;
    const hours = Math.floor(total / 60);
    const mins = total % 60;
    return mins > 0 ? `${hours}h ${mins}min` : `${hours}h`;
});

const previewBadgeLabel = computed(() => {
    if (previewLoading.value) return 'Buscando...';
    if (previewCount.value === 1) return '1 carona compatível';
    if (previewCount.value > 1) return `${previewCount.value} caronas compatíveis`;
    return 'Ver disponibilidade';
});

const formErrorList = computed(() => [
    ...new Set(Object.values(form.errors).filter(Boolean)),
]);

function formatKm(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num)) return '0';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 1,
    });
}

function formatTimeDisplay(timeStr) {
    return String(timeStr ?? '')
        .slice(0, 5)
        .replace(':', 'h');
}

function formatBrl(value) {
    return Number(value ?? 0).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

function formatPercent(value) {
    const num = Number(value ?? 12);
    if (Number.isNaN(num)) return '12';
    return num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 2,
    });
}

function formatDaysShort(days) {
    if (!Array.isArray(days) || days.length === 0) return '';
    const map = Object.fromEntries(weekDays.map((d) => [d.value, d.short]));
    return days.map((d) => map[d] || d).join(' · ');
}

function haversineKm(lat1, lng1, lat2, lng2) {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function isValidCoordPoint(point) {
    return (
        point &&
        typeof point.lat === 'number' &&
        typeof point.lng === 'number' &&
        Number.isFinite(point.lat) &&
        Number.isFinite(point.lng)
    );
}

function buildOriginIcon(badgeText = 'Saída') {
    return L.divIcon({
        className: 'wego-overlay-origin-pin',
        html: `<div style="position:relative;display:flex;align-items:center;gap:8px;white-space:nowrap;">
            <div style="display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:9999px;background:#ffffff;border:4px solid #5B2D8E;box-shadow:0 4px 12px rgba(36,26,56,0.28);flex-shrink:0;">
                <span style="width:8px;height:8px;border-radius:9999px;background:#5B2D8E;"></span>
            </div>
            <span style="background:#241A38;color:#ffffff;font-family:Inter,sans-serif;font-size:12px;font-weight:700;padding:4px 10px;border-radius:8px;box-shadow:0 4px 12px rgba(36,26,56,0.25);">${badgeText}</span>
        </div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 14],
    });
}

function buildDestinationIcon() {
    return L.divIcon({
        className: 'wego-overlay-dest-pin',
        html: `<div style="display:flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:7px;background:#241A38;border:2.5px solid #ffffff;box-shadow:0 4px 12px rgba(36,26,56,0.3);">
            <span style="width:7px;height:7px;border-radius:2px;background:#ffffff;"></span>
        </div>`,
        iconSize: [24, 24],
        iconAnchor: [12, 12],
    });
}

function clearMapLayers() {
    if (!map) return;
    for (const layer of [originMarker, destinationMarker, routeHaloLine, routeMainLine]) {
        if (layer) map.removeLayer(layer);
    }
    originMarker = null;
    destinationMarker = null;
    routeHaloLine = null;
    routeMainLine = null;
}

function fitRouteToCurrentMode() {
    if (!map) return;
    if (!isValidCoordPoint(currentOrigin.value) || !isValidCoordPoint(currentDestination.value)) {
        return;
    }

    const bounds = routeMainLine
        ? routeMainLine.getBounds()
        : L.latLngBounds(
              [currentOrigin.value.lat, currentOrigin.value.lng],
              [currentDestination.value.lat, currentDestination.value.lng],
          );

    const vh = typeof window !== 'undefined' ? window.innerHeight : 800;

    if (mode.value === 'save' || mode.value === 'matches') {
        const ratio = mode.value === 'save' && sheetSnap.value === 'full' ? 0.72 : 0.58;
        const bottomPad = Math.max(260, Math.round(vh * ratio));
        map.fitBounds(bounds, {
            paddingTopLeft: [32, 108],
            paddingBottomRight: [32, bottomPad],
            maxZoom: 15,
            animate: true,
        });
        return;
    }

    map.fitBounds(bounds, {
        paddingTopLeft: [36, 112],
        paddingBottomRight: [36, 172],
        maxZoom: 15,
        animate: true,
    });
}

function drawFallbackRoute(origin, destination) {
    if (!map) return;
    const straightKm = haversineKm(origin.lat, origin.lng, destination.lat, destination.lng);
    const roadKm = Math.max(0.5, Number((straightKm * 1.25).toFixed(1)));
    const estimatedMin = Math.max(3, Math.round((roadKm / 26) * 60));

    routeDistanceKm.value = roadKm;
    routeDurationMin.value = estimatedMin;

    clearMapLayers();

    routeMainLine = L.polyline(
        [
            [origin.lat, origin.lng],
            [destination.lat, destination.lng],
        ],
        {
            color: '#5B2D8E',
            weight: 4,
            opacity: 0.85,
            dashArray: '8 8',
            lineCap: 'round',
        },
    ).addTo(map);

    originMarker = L.marker([origin.lat, origin.lng], {
        interactive: false,
        icon: buildOriginIcon(routeDurationLabel.value || 'Saída'),
    }).addTo(map);

    destinationMarker = L.marker([destination.lat, destination.lng], {
        interactive: false,
        icon: buildDestinationIcon(),
    }).addTo(map);

    fitRouteToCurrentMode();
}

async function loadOsrmRoute() {
    if (!map || !isValidCoordPoint(currentOrigin.value) || !isValidCoordPoint(currentDestination.value)) {
        return;
    }

    const origin = currentOrigin.value;
    const destination = currentDestination.value;

    if (routeAbortController) {
        routeAbortController.abort();
    }
    routeAbortController = new AbortController();

    const url = `https://router.project-osrm.org/route/v1/driving/${origin.lng},${origin.lat};${destination.lng},${destination.lat}?overview=full&geometries=geojson`;

    try {
        const response = await fetch(url, {
            signal: routeAbortController.signal,
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error(`OSRM HTTP ${response.status}`);
        const data = await response.json();
        const bestRoute = data?.routes?.[0];
        const coords = bestRoute?.geometry?.coordinates;
        if (!Array.isArray(coords) || coords.length < 2) {
            throw new Error('OSRM returned empty geometry');
        }

        const latLngs = coords.map(([lng, lat]) => [lat, lng]);
        routeDistanceKm.value = Math.max(0.2, Number(((bestRoute.distance ?? 0) / 1000).toFixed(1)));
        routeDurationMin.value = Math.max(1, Math.round((bestRoute.duration ?? 0) / 60));

        clearMapLayers();

        routeHaloLine = L.polyline(latLngs, {
            color: '#5B2D8E',
            weight: 10,
            opacity: 0.16,
            lineCap: 'round',
            lineJoin: 'round',
        }).addTo(map);

        routeMainLine = L.polyline(latLngs, {
            color: '#5B2D8E',
            weight: 5,
            opacity: 0.95,
            lineCap: 'round',
            lineJoin: 'round',
        }).addTo(map);

        originMarker = L.marker([origin.lat, origin.lng], {
            interactive: false,
            icon: buildOriginIcon('Saída'),
        }).addTo(map);

        destinationMarker = L.marker([destination.lat, destination.lng], {
            interactive: false,
            icon: buildDestinationIcon(),
        }).addTo(map);

        fitRouteToCurrentMode();
    } catch (error) {
        if (error?.name === 'AbortError') return;
        drawFallbackRoute(origin, destination);
    }
}

async function loadMatchesPreview() {
    if (!isValidCoordPoint(currentOrigin.value) || !isValidCoordPoint(currentDestination.value)) {
        previewCount.value = 0;
        previewMatches.value = [];
        return;
    }

    if (previewAbortController) {
        previewAbortController.abort();
    }
    previewAbortController = new AbortController();
    previewLoading.value = true;

    const params = {
        origin_lat: currentOrigin.value.lat,
        origin_lng: currentOrigin.value.lng,
        destination_lat: currentDestination.value.lat,
        destination_lng: currentDestination.value.lng,
    };

    if (womenOnlyFilter.value && canUseWomenOnly.value) {
        params.women_only = 1;
    }

    const url =
        typeof route === 'function' && route().has('matches.preview')
            ? route('matches.preview', params)
            : `/buscar-caronas/previa?${new URLSearchParams(params).toString()}`;

    try {
        const response = await fetch(url, {
            signal: previewAbortController.signal,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            previewCount.value = 0;
            previewMatches.value = [];
            return;
        }

        const payload = await response.json();
        previewCount.value = Number(payload?.count ?? 0);
        previewMatches.value = Array.isArray(payload?.matches) ? payload.matches : [];
    } catch (error) {
        if (error?.name === 'AbortError') return;
        previewCount.value = 0;
        previewMatches.value = [];
    } finally {
        previewLoading.value = false;
    }
}

// Inline edit Nominatim + Photon autocomplete
function formatNominatimPlace(item, idx) {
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
    const subtitleParts = [
        road && road !== primaryName ? road : null,
        neighbourhood && neighbourhood !== primaryName ? neighbourhood : null,
        city && city !== primaryName ? city : null,
    ].filter(Boolean);

    const fullLabel = (
        [primaryName, neighbourhood !== primaryName ? neighbourhood : null, city]
            .filter(Boolean)
            .join(', ') ||
        item.display_name ||
        primaryName
    ).slice(0, 180);

    return {
        id: `ov-nom-${item.place_id ?? idx}`,
        title: primaryName,
        subtitle: subtitleParts.slice(0, 2).join(', '),
        fullLabel,
        lat: Number(Number(item.lat).toFixed(6)),
        lng: Number(Number(item.lon).toFixed(6)),
    };
}

function formatPhotonPlace(feature, idx) {
    const p = feature.properties ?? {};
    const [lng, lat] = feature.geometry?.coordinates ?? [0, 0];
    const street = [p.street, p.housenumber].filter(Boolean).join(', ');
    const title = p.name || street || p.district || p.city || 'Local selecionado';
    const subtitleParts = [
        street && street !== title ? street : null,
        p.district && p.district !== title ? p.district : null,
        p.city && p.city !== title ? p.city : null,
    ].filter(Boolean);

    const fullLabel = (
        [title, p.district !== title ? p.district : null, p.city].filter(Boolean).join(', ') ||
        title
    ).slice(0, 180);

    return {
        id: `ov-ph-${p.osm_id ?? idx}`,
        title,
        subtitle: subtitleParts.slice(0, 2).join(', '),
        fullLabel,
        lat: Number(Number(lat).toFixed(6)),
        lng: Number(Number(lng).toFixed(6)),
    };
}

async function searchPlaces(query, signal) {
    const biasLat = currentOrigin.value?.lat ?? -20.3155;
    const biasLng = currentOrigin.value?.lng ?? -40.3128;
    const delta = 0.45;
    const viewbox = `${biasLng - delta},${biasLat + delta},${biasLng + delta},${biasLat - delta}`;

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
                return data.map(formatNominatimPlace);
            }
        }
    } catch (error) {
        if (error?.name === 'AbortError') throw error;
    }

    const photonUrl =
        `https://photon.komoot.io/api/?q=${encodeURIComponent(query)}&limit=5` +
        `&lat=${biasLat}&lon=${biasLng}`;
    const fallbackRes = await fetch(photonUrl, {
        signal,
        headers: { Accept: 'application/json' },
    });
    if (!fallbackRes.ok) return [];
    const fallbackData = await fallbackRes.json();
    const features = Array.isArray(fallbackData?.features) ? fallbackData.features : [];
    return features.map(formatPhotonPlace);
}

function toggleEditRoute() {
    editingRoute.value = !editingRoute.value;
    if (editingRoute.value) {
        editOriginQuery.value = currentOrigin.value?.label ?? '';
        editDestQuery.value = currentDestination.value?.label ?? '';
        closeEditDropdown();
    } else {
        closeEditDropdown();
    }
}

function onEditInput(field) {
    editActiveField.value = field;
    const query = (field === 'origin' ? editOriginQuery.value : editDestQuery.value).trim();

    if (editDebounceTimer) {
        clearTimeout(editDebounceTimer);
        editDebounceTimer = null;
    }
    if (editSearchAbortController) {
        editSearchAbortController.abort();
        editSearchAbortController = null;
    }

    if (query.length < 3) {
        editResults.value = [];
        editSearching.value = false;
        editSearchDone.value = false;
        return;
    }

    editSearching.value = true;
    editSearchDone.value = false;

    editDebounceTimer = setTimeout(async () => {
        editSearchAbortController = new AbortController();
        try {
            editResults.value = await searchPlaces(query, editSearchAbortController.signal);
            editSearchDone.value = true;
        } catch (error) {
            if (error?.name !== 'AbortError') {
                editResults.value = [];
                editSearchDone.value = true;
            }
        } finally {
            editSearching.value = false;
        }
    }, 380);
}

function selectEditSuggestion(field, item) {
    if (field === 'origin') {
        currentOrigin.value = { label: item.fullLabel, lat: item.lat, lng: item.lng };
        editOriginQuery.value = item.fullLabel;
    } else {
        currentDestination.value = { label: item.fullLabel, lat: item.lat, lng: item.lng };
        editDestQuery.value = item.fullLabel;
    }

    syncFormRouteFields();
    closeEditDropdown();
    loadOsrmRoute();
    loadMatchesPreview();
}

function closeEditDropdown() {
    if (editBlurTimer) {
        clearTimeout(editBlurTimer);
        editBlurTimer = null;
    }
    editActiveField.value = null;
    editSearching.value = false;
    editResults.value = [];
    editSearchDone.value = false;
}

function onEditFocus(field) {
    if (editBlurTimer) {
        clearTimeout(editBlurTimer);
        editBlurTimer = null;
    }
    editActiveField.value = field;
}

function onEditBlur() {
    if (editBlurTimer) clearTimeout(editBlurTimer);
    editBlurTimer = setTimeout(() => {
        editBlurTimer = null;
        closeEditDropdown();
    }, 150);
}

// Form helpers
function syncFormRouteFields() {
    if (isValidCoordPoint(currentOrigin.value)) {
        form.origin_label = currentOrigin.value.label;
        form.origin_lat = currentOrigin.value.lat;
        form.origin_lng = currentOrigin.value.lng;
    }
    if (isValidCoordPoint(currentDestination.value)) {
        form.destination_label = currentDestination.value.label;
        form.destination_lat = currentDestination.value.lat;
        form.destination_lng = currentDestination.value.lng;
    }

    if (!form.title.trim() && currentOrigin.value?.label && currentDestination.value?.label) {
        const oShort = currentOrigin.value.label.split(',')[0].trim();
        const dShort = currentDestination.value.label.split(',')[0].trim();
        form.title = `${oShort} → ${dShort}`.slice(0, 120);
    }
}

function toggleWomenOnlyFilter() {
    if (!canUseWomenOnly.value) return;
    womenOnlyFilter.value = !womenOnlyFilter.value;
    loadMatchesPreview();
}

function selectRole(roleValue) {
    form.role_in_routine = roleValue;
    if (roleValue === 'driver') {
        form.seats = Math.max(1, form.seats === 1 ? 3 : form.seats);
        form.time_tolerance_minutes = 0;
        form.women_only = false;
        form.vehicle_id = userVehicle.value?.id ?? null;
        if (Number(form.detour_radius_km) <= 0) {
            form.detour_radius_km = 3;
        }
    } else {
        form.seats = 1;
        form.vehicle_id = null;
        form.time_tolerance_minutes = Number(form.time_tolerance_minutes) > 0 ? form.time_tolerance_minutes : 20;
        form.detour_radius_km = 0;
    }
    form.clearErrors('role_in_routine', 'time_tolerance_minutes', 'detour_radius_km', 'seats', 'vehicle_id', 'women_only');
}

function toggleDay(dayValue) {
    const next = [...form.days_of_week];
    const idx = next.indexOf(dayValue);
    if (idx >= 0) {
        next.splice(idx, 1);
    } else {
        next.push(dayValue);
    }
    form.days_of_week = next;
    form.clearErrors('days_of_week');
}

function adjustSeats(delta) {
    form.seats = Math.min(6, Math.max(1, Number(form.seats || 1) + delta));
}

function stopSheetDragListeners() {
    if (typeof window === 'undefined') return;
    window.removeEventListener('pointermove', onSheetDragMove);
    window.removeEventListener('pointerup', onSheetDragEnd);
    window.removeEventListener('pointercancel', onSheetDragEnd);
}

function onSheetDragStart(event) {
    if (event.pointerType === 'mouse' && event.button !== 0) return;
    isDraggingSheet.value = true;
    dragStartY = event.clientY;
    dragStartTime = Date.now();
    dragMoved = false;
    dragOffsetY.value = 0;

    if (typeof window !== 'undefined') {
        window.addEventListener('pointermove', onSheetDragMove, { passive: true });
        window.addEventListener('pointerup', onSheetDragEnd);
        window.addEventListener('pointercancel', onSheetDragEnd);
    }
}

function onSheetDragMove(event) {
    if (!isDraggingSheet.value) return;
    const deltaY = event.clientY - dragStartY;
    if (Math.abs(deltaY) > 6) {
        dragMoved = true;
    }

    if (sheetSnap.value === 'full') {
        dragOffsetY.value = deltaY < 0 ? Math.max(-24, Math.round(deltaY * 0.2)) : Math.round(deltaY);
    } else {
        dragOffsetY.value = Math.max(-140, Math.round(deltaY));
    }
}

function onSheetDragEnd(event) {
    if (!isDraggingSheet.value) return;
    const deltaY = event.clientY - dragStartY;
    const elapsed = Math.max(1, Date.now() - dragStartTime);
    const velocity = deltaY / elapsed; // px per ms
    const fastDown = velocity > 0.55 && deltaY > 35;

    stopSheetDragListeners();
    isDraggingSheet.value = false;
    dragOffsetY.value = 0;

    if (sheetSnap.value === 'half') {
        if (deltaY < -45) {
            sheetSnap.value = 'full';
            nextTick(() => fitRouteToCurrentMode());
        } else if (deltaY > 75 || fastDown) {
            mode.value = 'map';
            nextTick(() => fitRouteToCurrentMode());
        }
        return;
    }

    // Currently 'full'
    if (deltaY > 160 || fastDown) {
        sheetSnap.value = 'half';
        mode.value = 'map';
        nextTick(() => fitRouteToCurrentMode());
    } else if (deltaY > 55) {
        sheetSnap.value = 'half';
        nextTick(() => fitRouteToCurrentMode());
    }
}

function onSheetHandleClick() {
    if (dragMoved) {
        dragMoved = false;
        return;
    }
    sheetSnap.value = sheetSnap.value === 'full' ? 'half' : 'full';
    nextTick(() => fitRouteToCurrentMode());
}

function openSaveMode(preferredRole = null) {
    editingRoute.value = false;
    closeEditDropdown();
    if (preferredRole === 'driver' || preferredRole === 'passenger') {
        selectRole(preferredRole);
    }
    syncFormRouteFields();
    sheetSnap.value = 'half';
    dragOffsetY.value = 0;
    mode.value = 'save';
    nextTick(() => {
        fitRouteToCurrentMode();
    });
}

function openMatchesDrawer() {
    editingRoute.value = false;
    closeEditDropdown();
    immediateError.value = '';
    mode.value = 'matches';
    nextTick(() => {
        fitRouteToCurrentMode();
    });
}

function requestImmediateRide(match) {
    if (requestingMatchId.value !== null) return;
    if (!isValidCoordPoint(currentOrigin.value) || !isValidCoordPoint(currentDestination.value)) {
        immediateError.value = 'Defina a origem e o destino antes de solicitar a carona.';
        return;
    }

    immediateError.value = '';
    requestingMatchId.value = match.id;

    const url =
        typeof route === 'function' && route().has('ride-requests.immediate')
            ? route('ride-requests.immediate')
            : '/solicitacoes-carona/imediata';

    router.post(
        url,
        {
            driver_routine_id: match.id,
            origin_label: currentOrigin.value.label || 'Ponto de encontro',
            origin_lat: currentOrigin.value.lat,
            origin_lng: currentOrigin.value.lng,
            destination_label: currentDestination.value.label || 'Destino',
            destination_lat: currentDestination.value.lat,
            destination_lng: currentDestination.value.lng,
            selected_days: Array.isArray(match.days_of_week) && match.days_of_week.length > 0 ? match.days_of_week : null,
            departure_time: String(match.departure_time ?? '').slice(0, 5) || null,
            time_tolerance_minutes: 20,
            women_only: Boolean(womenOnlyFilter.value && canUseWomenOnly.value),
        },
        {
            headers: {
                'Idempotency-Key': generateIdempotencyKey(`immediate_${match.id}`),
            },
            preserveScroll: true,
            onError: (errors) => {
                const firstErr = Object.values(errors ?? {}).find(Boolean);
                immediateError.value =
                    typeof firstErr === 'string'
                        ? firstErr
                        : 'Não foi possível solicitar esta carona no momento.';
            },
            onSuccess: () => {
                emit('close');
            },
            onFinish: () => {
                requestingMatchId.value = null;
            },
        },
    );
}

function handleBackButton() {
    if (editingRoute.value) {
        editingRoute.value = false;
        closeEditDropdown();
        return;
    }
    if (mode.value === 'save' || mode.value === 'matches') {
        mode.value = 'map';
        nextTick(() => {
            fitRouteToCurrentMode();
        });
        return;
    }
    emit('close');
}

function submitRoutine() {
    if (driverMissingVehicle.value) return;
    syncFormRouteFields();
    form.post(route('routines.store'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
        },
    });
}

// Body scroll lock & Escape key
function lockScroll() {
    if (!lockedBodyScroll && typeof document !== 'undefined') {
        document.body.style.overflow = 'hidden';
        lockedBodyScroll = true;
    }
}

function unlockScroll() {
    if (lockedBodyScroll && typeof document !== 'undefined') {
        document.body.style.overflow = '';
        lockedBodyScroll = false;
    }
}

function handleKeydown(event) {
    if (event.key === 'Escape' && props.show) {
        event.preventDefault();
        handleBackButton();
    }
}

function destroyMapAndRequests() {
    stopSheetDragListeners();
    isDraggingSheet.value = false;
    dragOffsetY.value = 0;
    if (routeAbortController) {
        routeAbortController.abort();
        routeAbortController = null;
    }
    if (previewAbortController) {
        previewAbortController.abort();
        previewAbortController = null;
    }
    if (editSearchAbortController) {
        editSearchAbortController.abort();
        editSearchAbortController = null;
    }
    if (editDebounceTimer) {
        clearTimeout(editDebounceTimer);
        editDebounceTimer = null;
    }
    if (editBlurTimer) {
        clearTimeout(editBlurTimer);
        editBlurTimer = null;
    }
    if (map) {
        map.remove();
        map = null;
    }
    originMarker = null;
    destinationMarker = null;
    routeHaloLine = null;
    routeMainLine = null;
}

function mountOverlayMap() {
    if (!overlayMapEl.value) return;
    if (map) {
        map.remove();
        map = null;
    }

    const startLat = currentOrigin.value?.lat ?? -20.3155;
    const startLng = currentOrigin.value?.lng ?? -40.3128;

    map = L.map(overlayMapEl.value, {
        center: [startLat, startLng],
        zoom: 13,
        zoomControl: false,
        attributionControl: false,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
    }).addTo(map);

    loadOsrmRoute();
    loadMatchesPreview();
}

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            lockScroll();
            mode.value = props.initialMode || 'map';
            editingRoute.value = false;
            closeEditDropdown();
            form.clearErrors();
            form.title = '';

            currentOrigin.value = props.initialOrigin ? { ...props.initialOrigin } : null;
            currentDestination.value = props.initialDestination
                ? { ...props.initialDestination }
                : null;
            syncFormRouteFields();

            nextTick(() => {
                mountOverlayMap();
            });
        } else {
            unlockScroll();
            destroyMapAndRequests();
        }
    },
    { immediate: true },
);

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleKeydown);
    unlockScroll();
    destroyMapAndRequests();
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                role="dialog"
                aria-modal="true"
                aria-label="Mapa da rota e configuração de rotina"
                class="fixed inset-0 isolate z-[1200] h-[100dvh] w-full bg-canvas text-ink"
            >
                <!-- Full-Screen Live Leaflet Map -->
                <div ref="overlayMapEl" class="wego-overlay-map absolute inset-0 z-0 h-full w-full" />

                <!-- Floating Top Bar (Back Button centered vertically with Route Card) -->
                <div
                    class="fixed inset-x-4 top-[max(0.875rem,env(safe-area-inset-top))] z-[520] mx-auto flex max-w-lg gap-2.5"
                    :class="editingRoute ? 'items-start' : 'items-center'"
                >
                    <button
                        type="button"
                        @click="handleBackButton"
                        aria-label="Voltar"
                        class="inline-flex h-12 w-12 shrink-0 touch-manipulation items-center justify-center rounded-xl border border-line/70 bg-white/95 text-ink shadow-wego-dock backdrop-blur-md transition hover:bg-pastel-lavender hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :class="{ 'mt-1': editingRoute }"
                    >
                        <ArrowLeft class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                    </button>

                    <div
                        class="wego-glass-surface min-w-0 flex-1 rounded-xl border border-white/90 bg-white/95 shadow-wego-dock"
                    >
                        <!-- Compact Route Header -->
                        <div class="flex items-center gap-2 px-3.5 py-2">
                            <div class="min-w-0 flex-1 space-y-1 text-sm">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span
                                        class="h-2.5 w-2.5 shrink-0 rounded-full bg-primary"
                                        aria-hidden="true"
                                    />
                                    <span class="min-w-0 truncate font-bold text-ink">
                                        {{ shortOriginLabel }}
                                    </span>
                                </div>
                                <div class="flex min-w-0 items-center gap-2">
                                    <span
                                        class="h-2.5 w-2.5 shrink-0 rounded-[3px] bg-accent"
                                        aria-hidden="true"
                                    />
                                    <span class="min-w-0 truncate font-bold text-ink">
                                        {{ shortDestinationLabel }}
                                    </span>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="toggleEditRoute"
                                :aria-expanded="editingRoute"
                                aria-label="Editar origem ou destino"
                                class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-primary transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            >
                                <X v-if="editingRoute" class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                                <Pencil v-else class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                            </button>
                        </div>

                        <!-- Expandable Inline Route Editor with Autocomplete -->
                        <div
                            v-if="editingRoute"
                            class="space-y-2.5 border-t border-line px-3.5 py-3"
                        >
                            <div class="relative">
                                <label for="overlay-edit-origin" class="sr-only">Editar origem</label>
                                <input
                                    id="overlay-edit-origin"
                                    v-model="editOriginQuery"
                                    type="text"
                                    autocomplete="off"
                                    placeholder="Alterar origem"
                                    class="min-h-[44px] w-full rounded-xl border border-line bg-surface px-3.5 text-base text-ink placeholder:text-ink-soft focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                    @input="onEditInput('origin')"
                                    @focus="onEditFocus('origin')"
                                    @blur="onEditBlur"
                                />
                            </div>

                            <div class="relative">
                                <label for="overlay-edit-dest" class="sr-only">Editar destino</label>
                                <input
                                    id="overlay-edit-dest"
                                    v-model="editDestQuery"
                                    type="text"
                                    autocomplete="off"
                                    placeholder="Alterar destino"
                                    class="min-h-[44px] w-full rounded-xl border border-line bg-surface px-3.5 text-base text-ink placeholder:text-ink-soft focus:border-accent-deep focus:bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep/20"
                                    @input="onEditInput('destination')"
                                    @focus="onEditFocus('destination')"
                                    @blur="onEditBlur"
                                />
                            </div>

                            <!-- Autocomplete Suggestions List -->
                            <div
                                v-if="editActiveField && (editSearching || editResults.length > 0 || editSearchDone)"
                                role="listbox"
                                class="max-h-48 overflow-y-auto rounded-xl border border-line bg-white p-1 shadow-wego-card"
                            >
                                <div
                                    v-if="editSearching"
                                    class="flex min-h-[44px] items-center gap-2 px-3 py-2 text-xs font-medium text-ink-soft"
                                >
                                    <Loader2 class="h-4 w-4 animate-spin text-primary" aria-hidden="true" />
                                    <span>Buscando...</span>
                                </div>
                                <template v-else-if="editResults.length > 0">
                                    <button
                                        v-for="item in editResults"
                                        :key="item.id"
                                        type="button"
                                        role="option"
                                        class="flex min-h-[48px] w-full touch-manipulation items-start gap-2 rounded-lg px-2.5 py-2 text-left transition hover:bg-pastel-lavender/80 focus:bg-pastel-lavender focus:outline-none"
                                        @mousedown.prevent
                                        @click="selectEditSuggestion(editActiveField, item)"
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
                                    v-else-if="editSearchDone"
                                    class="flex min-h-[44px] items-center px-3 py-2 text-xs text-ink-soft"
                                >
                                    Nenhum local encontrado.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STATE 1: Floating Bottom Action Card (Print 1) -->
                <div
                    v-if="mode === 'map'"
                    class="fixed inset-x-4 bottom-[max(1rem,env(safe-area-inset-bottom))] z-[520] mx-auto max-w-lg rounded-xl border border-line bg-white/95 p-4 shadow-wego-dock backdrop-blur-md"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-display text-base font-extrabold text-ink">
                            {{ routeDistanceLabel }} · {{ routeDurationLabel }}
                        </span>

                        <span
                            class="inline-flex items-center gap-1.5 rounded-lg bg-pastel-sage px-2.5 py-1 text-xs font-bold text-accent-deep"
                        >
                            <Loader2
                                v-if="previewLoading"
                                class="h-3.5 w-3.5 animate-spin"
                                aria-hidden="true"
                            />
                            <CheckCircle2
                                v-else
                                class="h-3.5 w-3.5 shrink-0"
                                :stroke-width="2.2"
                                aria-hidden="true"
                            />
                            <span>{{ previewBadgeLabel }}</span>
                        </span>
                    </div>

                    <div v-if="canUseWomenOnly" class="mt-3">
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="womenOnlyFilter"
                            @click="toggleWomenOnlyFilter"
                            class="inline-flex min-h-[44px] w-full touch-manipulation items-center justify-between gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                womenOnlyFilter
                                    ? 'border-primary bg-primary-tint text-primary'
                                    : 'border-line bg-surface text-ink-soft hover:border-primary/40 hover:text-ink'
                            "
                        >
                            <span class="inline-flex items-center gap-2">
                                <ShieldCheck class="h-4 w-4 shrink-0" :stroke-width="2.1" aria-hidden="true" />
                                <span>Apenas mulheres</span>
                            </span>
                            <span
                                class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                                :class="womenOnlyFilter ? 'bg-primary' : 'bg-line'"
                                aria-hidden="true"
                            >
                                <span
                                    class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"
                                    :class="womenOnlyFilter ? 'translate-x-4' : 'translate-x-0.5'"
                                />
                            </span>
                        </button>
                    </div>

                    <div class="mt-3.5 grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            @click="openMatchesDrawer"
                            class="inline-flex min-h-[48px] touch-manipulation items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-bold text-white shadow-sm transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 active:scale-[0.985]"
                        >
                            <Search class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                            <span>Ver caronas</span>
                        </button>

                        <button
                            type="button"
                            @click="openSaveMode"
                            class="inline-flex min-h-[48px] touch-manipulation items-center justify-center gap-2 rounded-xl bg-primary-tint px-4 text-sm font-bold text-primary transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 active:scale-[0.985]"
                        >
                            <Bookmark class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                            <span>Salvar rotina</span>
                        </button>
                    </div>
                </div>

                <!-- STATE 1B: Compatible Rides Preview Drawer ("Ver caronas") -->
                <div
                    v-else-if="mode === 'matches'"
                    class="fixed inset-x-0 bottom-0 z-[520] mx-auto max-h-[68dvh] max-w-lg overflow-y-auto overscroll-contain rounded-t-xl border-x border-t border-line bg-white px-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] pt-3 shadow-wego-dock"
                >
                    <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-line" aria-hidden="true" />

                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="font-display text-base font-extrabold text-ink">
                            {{
                                previewMatches.length > 0
                                    ? `${previewMatches.length} ${previewMatches.length === 1 ? 'carona compatível' : 'caronas compatíveis'}`
                                    : 'Caronas compatíveis'
                            }}
                        </h2>
                        <span class="text-xs font-bold text-ink-soft">
                            {{ routeDistanceLabel }} · {{ routeDurationLabel }}
                        </span>
                    </div>

                    <div v-if="canUseWomenOnly" class="mb-3">
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="womenOnlyFilter"
                            @click="toggleWomenOnlyFilter"
                            class="inline-flex min-h-[44px] w-full touch-manipulation items-center justify-between gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                womenOnlyFilter
                                    ? 'border-primary bg-primary-tint text-primary'
                                    : 'border-line bg-surface text-ink-soft hover:border-primary/40 hover:text-ink'
                            "
                        >
                            <span class="inline-flex items-center gap-2">
                                <ShieldCheck class="h-4 w-4 shrink-0" :stroke-width="2.1" aria-hidden="true" />
                                <span>Apenas mulheres</span>
                            </span>
                            <span
                                class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                                :class="womenOnlyFilter ? 'bg-primary' : 'bg-line'"
                                aria-hidden="true"
                            >
                                <span
                                    class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"
                                    :class="womenOnlyFilter ? 'translate-x-4' : 'translate-x-0.5'"
                                />
                            </span>
                        </button>
                    </div>

                    <div v-if="previewLoading" class="flex items-center justify-center gap-2 py-8 text-sm text-ink-soft">
                        <Loader2 class="h-5 w-5 animate-spin text-primary" aria-hidden="true" />
                        <span>Buscando caronas próximas...</span>
                    </div>

                    <div v-else-if="previewMatches.length === 0" class="space-y-3 py-4 text-center">
                        <p class="text-sm font-semibold text-ink">
                            Nenhuma carona ativa neste trajeto ainda.
                        </p>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <WeGoButton size="md" block @click="openSaveMode">
                                <Bookmark class="h-4 w-4" aria-hidden="true" />
                                Salvar rotina
                            </WeGoButton>
                            <Link
                                v-if="hasActiveRoutines"
                                :href="route('matches.index', activeRoutineId ? { routine_id: activeRoutineId } : {})"
                                class="inline-flex min-h-[48px] items-center justify-center rounded-xl border border-line bg-surface px-4 text-sm font-bold text-ink transition hover:bg-pastel-lavender"
                            >
                                Ver todas
                            </Link>
                        </div>
                    </div>

                    <div v-else class="space-y-3">
                        <WeGoInfoBanner
                            v-if="immediateError"
                            tone="danger"
                            :description="immediateError"
                        />

                        <article
                            v-for="match in previewMatches"
                            :key="match.id"
                            class="space-y-2.5 rounded-xl border border-line bg-surface p-3.5"
                        >
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <WeGoAvatar
                                        :name="match.user?.name || 'WeGo'"
                                        size="sm"
                                        tone="primary"
                                    />
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1">
                                            <p class="truncate text-sm font-bold text-ink">
                                                {{ match.user?.name }}
                                            </p>
                                            <ShieldCheck
                                                v-if="match.user?.is_verified"
                                                class="h-3.5 w-3.5 shrink-0 text-accent-deep"
                                                aria-hidden="true"
                                            />
                                        </div>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-ink-soft">
                                            <span class="font-display font-extrabold text-primary">
                                                {{ formatTimeDisplay(match.departure_time) }}
                                            </span>
                                            <span class="inline-flex items-center gap-0.5 font-semibold text-ink">
                                                <Star class="h-3 w-3 fill-wego-star text-wego-star" aria-hidden="true" />
                                                {{ Number(match.user?.rating_avg || 0).toFixed(1) }}
                                            </span>
                                            <span v-if="match.vehicle" class="truncate">
                                                {{ match.vehicle.model }} · {{ match.vehicle.color }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <span
                                    v-if="match.cost_split?.total_passenger_brl !== undefined"
                                    class="shrink-0 rounded-lg bg-pastel-sage px-2.5 py-1 font-display text-xs font-extrabold text-accent-deep"
                                >
                                    {{ formatBrl(match.cost_split.total_passenger_brl) }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-soft">
                                <span v-if="match.days_of_week?.length" class="font-semibold text-ink">
                                    {{ formatDaysShort(match.days_of_week) }}
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <Route class="h-3.5 w-3.5 text-warn" aria-hidden="true" />
                                    Desvio: {{ formatKm(match.pickup_detour_km ?? match.origin_distance_km) }} km · máx
                                    {{ formatKm(match.detour_radius_km) }} km
                                </span>
                                <span>
                                    {{ match.available_seats }}
                                    {{ match.available_seats === 1 ? 'vaga' : 'vagas' }}
                                </span>
                            </div>

                            <p
                                v-if="match.cost_split?.base_contribution_brl !== undefined"
                                class="text-[11px] font-medium text-ink-soft"
                            >
                                {{ formatKm(match.cost_split.shared_distance_km) }} km · base
                                {{ formatBrl(match.cost_split.base_contribution_brl) }} + taxa
                                {{ formatPercent(match.cost_split.service_fee_percent) }}%
                                ({{ formatBrl(match.cost_split.service_fee_brl) }})
                            </p>

                            <div class="flex items-center gap-2 pt-0.5">
                                <button
                                    type="button"
                                    :disabled="requestingMatchId !== null"
                                    @click="requestImmediateRide(match)"
                                    class="inline-flex min-h-[44px] flex-1 touch-manipulation items-center justify-center gap-2 rounded-xl bg-primary px-3.5 text-xs font-bold text-white shadow-sm transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 disabled:opacity-60"
                                >
                                    <Loader2
                                        v-if="requestingMatchId === match.id"
                                        class="h-4 w-4 animate-spin"
                                        aria-hidden="true"
                                    />
                                    <span>
                                        {{
                                            requestingMatchId === match.id
                                                ? 'Solicitando...'
                                                : 'Solicitar carona'
                                        }}
                                    </span>
                                </button>

                                <Link
                                    v-if="passengerRoutineId"
                                    :href="
                                        route('matches.show', {
                                            routine: match.id,
                                            source_routine_id: passengerRoutineId,
                                        })
                                    "
                                    class="inline-flex min-h-[44px] shrink-0 touch-manipulation items-center gap-1 rounded-xl border border-line bg-white px-3 text-xs font-bold text-ink transition hover:bg-pastel-lavender hover:text-primary"
                                >
                                    <span>Detalhes</span>
                                    <ChevronRight class="h-4 w-4" aria-hidden="true" />
                                </Link>
                            </div>
                        </article>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <Link
                                :href="route('matches.index', activeRoutineId ? { routine_id: activeRoutineId } : {})"
                                class="inline-flex min-h-[48px] items-center justify-center rounded-xl border border-line bg-white px-4 text-sm font-bold text-ink transition hover:bg-surface"
                            >
                                Busca completa
                            </Link>
                            <WeGoButton size="md" block @click="openSaveMode()">
                                <Bookmark class="h-4 w-4" aria-hidden="true" />
                                Salvar rotina
                            </WeGoButton>
                        </div>
                    </div>
                </div>

                <!-- STATE 2: Draggable Configure & Save Routine Bottom Sheet (Print 2) -->
                <div
                    v-else-if="mode === 'save'"
                    class="fixed inset-x-0 bottom-0 z-[520] mx-auto flex max-w-lg flex-col overflow-hidden rounded-t-xl border-x border-t border-line bg-white shadow-wego-dock"
                    :class="[
                        sheetSnap === 'full' ? 'max-h-[88dvh]' : 'max-h-[66dvh]',
                        isDraggingSheet ? 'transition-none' : 'transition-all duration-200 ease-out',
                    ]"
                    :style="dragOffsetY !== 0 ? { transform: `translateY(${dragOffsetY}px)` } : undefined"
                >
                    <!-- Tactile Draggable & Accessible Handle Bar -->
                    <button
                        type="button"
                        :aria-label="sheetSnap === 'full' ? 'Reduzir painel' : 'Expandir painel'"
                        :aria-expanded="sheetSnap === 'full'"
                        class="flex w-full shrink-0 touch-none cursor-grab select-none items-center justify-center py-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50 active:cursor-grabbing"
                        @pointerdown="onSheetDragStart"
                        @click="onSheetHandleClick"
                    >
                        <span class="h-1.5 w-11 rounded-full bg-line" aria-hidden="true" />
                    </button>

                    <form
                        @submit.prevent="submitRoutine"
                        novalidate
                        class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] pt-0.5"
                    >

                    <WeGoInfoBanner
                        v-if="formErrorList.length > 0"
                        tone="danger"
                        title="Revise os campos abaixo"
                    >
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs font-medium text-ink">
                            <li v-for="(err, idx) in formErrorList" :key="idx">{{ err }}</li>
                        </ul>
                    </WeGoInfoBanner>

                    <!-- 1. Nome da rotina -->
                    <div>
                        <label for="overlay-routine-title" class="block text-xs font-semibold text-ink-soft">
                            Nome da rotina
                        </label>
                        <input
                            id="overlay-routine-title"
                            v-model="form.title"
                            type="text"
                            autocomplete="off"
                            placeholder="Ex.: Ida ao trabalho"
                            :aria-invalid="Boolean(form.errors.title)"
                            class="mt-1.5 min-h-[48px] w-full rounded-xl border px-4 text-base text-ink placeholder:text-ink-soft/70 transition focus:bg-white focus:outline-none focus:ring-2"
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
                            class="mt-1 flex items-center gap-1 text-xs font-semibold text-danger"
                        >
                            <AlertCircle class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <!-- 2. Role Selector -->
                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            @click="selectRole('driver')"
                            :aria-pressed="form.role_in_routine === 'driver'"
                            class="flex min-h-[72px] touch-manipulation flex-col items-center justify-center gap-1.5 rounded-xl border px-3 py-2.5 text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                form.role_in_routine === 'driver'
                                    ? 'border-primary bg-primary-tint/70 font-bold text-primary'
                                    : 'border-line bg-white font-medium text-ink-soft hover:bg-surface'
                            "
                        >
                            <Car class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                            <span>Ofereço carona</span>
                        </button>

                        <button
                            type="button"
                            @click="selectRole('passenger')"
                            :aria-pressed="form.role_in_routine === 'passenger'"
                            class="flex min-h-[72px] touch-manipulation flex-col items-center justify-center gap-1.5 rounded-xl border px-3 py-2.5 text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                form.role_in_routine === 'passenger'
                                    ? 'border-primary bg-primary-tint/70 font-bold text-primary'
                                    : 'border-line bg-white font-medium text-ink-soft hover:bg-surface'
                            "
                        >
                            <Users class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                            <span>Procuro carona</span>
                        </button>
                    </div>

                    <!-- Driver Vehicle Requirement Notice / Registered Vehicle Chip -->
                    <div
                        v-if="driverMissingVehicle"
                        role="alert"
                        class="space-y-2.5 rounded-xl bg-pastel-butter/80 p-3.5 text-sm text-warn"
                    >
                        <p class="font-semibold text-ink">
                            Cadastre os dados do seu carro antes de oferecer carona.
                        </p>
                        <Link
                            :href="route('profile.settings', { section: 'account' })"
                            class="inline-flex min-h-[44px] w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            <Car class="h-4 w-4 shrink-0" :stroke-width="2.1" aria-hidden="true" />
                            <span>Cadastrar meu carro</span>
                        </Link>
                    </div>

                    <div
                        v-else-if="form.role_in_routine === 'driver' && userVehicle"
                        class="flex items-center gap-2.5 rounded-xl border border-line bg-surface px-3.5 py-2.5 text-xs font-semibold text-ink"
                    >
                        <Car class="h-4 w-4 shrink-0 text-primary" :stroke-width="2.1" aria-hidden="true" />
                        <span class="min-w-0 truncate">
                            {{ userVehicle.model }} · {{ userVehicle.color }} · {{ userVehicle.plate }}
                        </span>
                    </div>

                    <!-- Women-Only Preference Switch (Passenger only, non-male users) -->
                    <div v-if="form.role_in_routine === 'passenger' && canUseWomenOnly">
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.women_only"
                            @click="form.women_only = !form.women_only"
                            class="flex min-h-[48px] w-full touch-manipulation items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="
                                form.women_only
                                    ? 'border-primary bg-primary-tint/70'
                                    : 'border-line bg-surface hover:border-primary/40'
                            "
                        >
                            <span class="min-w-0">
                                <span class="block text-sm font-bold text-ink">Apenas mulheres</span>
                                <span class="block text-xs text-ink-soft">
                                    Buscar apenas caronas com motoristas mulheres
                                </span>
                            </span>
                            <span
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors"
                                :class="form.women_only ? 'bg-primary' : 'bg-line'"
                                aria-hidden="true"
                            >
                                <span
                                    class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform"
                                    :class="form.women_only ? 'translate-x-5' : 'translate-x-0.5'"
                                />
                            </span>
                        </button>
                    </div>

                    <!-- 3. Horário e detalhes -->
                    <div class="space-y-3.5">
                        <h3 class="font-display text-sm font-extrabold text-ink">
                            Horário e detalhes
                        </h3>

                        <!-- 7 Circular Day Buttons -->
                        <div class="grid grid-cols-7 gap-1.5" role="group" aria-label="Dias da semana">
                            <button
                                v-for="day in weekDays"
                                :key="day.value"
                                type="button"
                                :aria-pressed="form.days_of_week.includes(day.value)"
                                @click="toggleDay(day.value)"
                                class="mx-auto flex aspect-square w-full max-w-[44px] touch-manipulation items-center justify-center rounded-full text-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                :class="
                                    form.days_of_week.includes(day.value)
                                        ? 'bg-primary font-bold text-white shadow-sm'
                                        : 'border border-line bg-surface font-medium text-ink-soft hover:border-primary/40'
                                "
                            >
                                {{ day.short }}
                            </button>
                        </div>

                        <!-- Time Field (single crisp Clock icon, full-area picker click) -->
                        <div class="relative">
                            <label for="overlay-departure-time" class="sr-only">Horário de saída</label>
                            <div
                                class="relative flex min-h-[48px] items-center justify-between rounded-xl border border-line bg-surface px-4 transition focus-within:border-primary focus-within:bg-white focus-within:ring-2 focus-within:ring-primary/20"
                            >
                                <input
                                    id="overlay-departure-time"
                                    v-model="form.departure_time"
                                    type="time"
                                    required
                                    class="relative min-h-[44px] flex-1 border-0 bg-transparent p-0 font-display text-base font-extrabold text-ink focus:ring-0 [&::-webkit-calendar-picker-indicator]:absolute [&::-webkit-calendar-picker-indicator]:inset-0 [&::-webkit-calendar-picker-indicator]:h-full [&::-webkit-calendar-picker-indicator]:w-full [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:opacity-0"
                                />
                                <Clock
                                    class="pointer-events-none h-5 w-5 shrink-0 text-ink-soft"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                            </div>
                        </div>

                        <!-- Tolerance Slider (exclusive to passenger) -->
                        <div v-if="form.role_in_routine === 'passenger'">
                            <div class="flex items-center justify-between text-xs">
                                <label for="overlay-tolerance" class="font-semibold text-ink-soft">
                                    Tolerância de espera
                                </label>
                                <span class="font-extrabold text-warn">
                                    +{{ form.time_tolerance_minutes }} min
                                </span>
                            </div>
                            <input
                                id="overlay-tolerance"
                                v-model.number="form.time_tolerance_minutes"
                                type="range"
                                min="0"
                                max="60"
                                step="5"
                                class="mt-2 h-6 w-full cursor-pointer accent-primary"
                            />
                        </div>

                        <!-- Driver Detour Radius Slider (only for driver) -->
                        <div v-if="form.role_in_routine === 'driver'">
                            <div class="flex items-center justify-between text-xs">
                                <label for="overlay-detour" class="font-semibold text-ink-soft">
                                    Raio de desvio
                                </label>
                                <span class="font-extrabold text-primary">
                                    {{ formatKm(form.detour_radius_km) }} km
                                </span>
                            </div>
                            <input
                                id="overlay-detour"
                                v-model.number="form.detour_radius_km"
                                type="range"
                                min="0"
                                max="3"
                                step="0.2"
                                class="mt-2 h-6 w-full cursor-pointer accent-primary"
                            />
                        </div>

                        <!-- Seats Stepper -->
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-semibold text-ink-soft">
                                {{
                                    form.role_in_routine === 'driver'
                                        ? 'Vagas disponíveis'
                                        : 'Lugares no carro'
                                }}
                            </span>

                            <div class="inline-flex items-center rounded-xl border border-line bg-surface">
                                <button
                                    type="button"
                                    @click="adjustSeats(-1)"
                                    :disabled="form.seats <= 1"
                                    aria-label="Diminuir vagas"
                                    class="inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-l-xl text-ink transition hover:bg-pastel-lavender hover:text-primary disabled:opacity-40"
                                >
                                    <Minus class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                                </button>
                                <span class="min-w-[36px] text-center font-display text-base font-extrabold text-ink">
                                    {{ form.seats }}
                                </span>
                                <button
                                    type="button"
                                    @click="adjustSeats(1)"
                                    :disabled="form.seats >= 6"
                                    aria-label="Aumentar vagas"
                                    class="inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-r-xl text-ink transition hover:bg-pastel-lavender hover:text-primary disabled:opacity-40"
                                >
                                    <Plus class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Primary Submit Button -->
                    <button
                        type="submit"
                        :disabled="form.processing || driverMissingVehicle"
                        class="inline-flex min-h-[50px] w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-primary px-4 text-base font-bold text-white shadow-sm transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 active:scale-[0.985] disabled:opacity-60"
                    >
                        <Loader2
                            v-if="form.processing"
                            class="h-4 w-4 animate-spin"
                            aria-hidden="true"
                        />
                        <span>{{ form.processing ? 'Salvando...' : 'Salvar rotina' }}</span>
                    </button>
                    </form>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.wego-overlay-map :deep(.leaflet-tile-pane) {
    filter: saturate(0.75) brightness(1.04) contrast(0.95);
}
</style>
