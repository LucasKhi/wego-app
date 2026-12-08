<script setup>
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoConfirmModal from '@/Components/DesignSystem/WeGoConfirmModal.vue';
import HomeRouteOverlay from '@/Components/Map/HomeRouteOverlay.vue';
import Modal from '@/Components/Modal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import L from 'leaflet';
import {
    Calendar,
    Car,
    History,
    Loader2,
    LogOut,
    MapPin,
    Menu,
    PauseCircle,
    Pencil,
    PlayCircle,
    Route,
    Search,
    Shield,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    routines: {
        type: Array,
        required: true,
    },
    dayOptions: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const firstName = computed(() => {
    const full = String(user.value?.name ?? '').trim();
    return full ? full.split(/\s+/)[0] : 'você';
});

const weekDays = [
    { value: 'mon', short: 'Seg' },
    { value: 'tue', short: 'Ter' },
    { value: 'wed', short: 'Qua' },
    { value: 'thu', short: 'Qui' },
    { value: 'fri', short: 'Sex' },
    { value: 'sat', short: 'Sáb' },
    { value: 'sun', short: 'Dom' },
];

const firstActiveRoutine = computed(
    () => props.routines.find((routine) => routine.is_active) ?? props.routines[0] ?? null,
);

const firstActivePassengerRoutine = computed(
    () =>
        props.routines.find(
            (routine) => routine.is_active && routine.role_in_routine === 'passenger',
        ) ?? null,
);

// Hero Leaflet map state
const heroMapEl = ref(null);
let heroMap = null;
let heroUserMarker = null;

const userCoords = ref(null); // { lat, lng }

// Search card state
const originLabel = ref(firstActiveRoutine.value?.origin_label ?? '');
const originLat = ref(
    typeof firstActiveRoutine.value?.origin_lat === 'number'
        ? firstActiveRoutine.value.origin_lat
        : null,
);
const originLng = ref(
    typeof firstActiveRoutine.value?.origin_lng === 'number'
        ? firstActiveRoutine.value.origin_lng
        : null,
);
const editingOrigin = ref(false);
const originInputEl = ref(null);

const searchDestQuery = ref('');
const destInputEl = ref(null);
const selectedDest = ref(null); // { label, lat, lng }
const destDropdownOpen = ref(false);
const searchingDest = ref(false);
const resolvingSearch = ref(false);
const destResults = ref([]);
const destSearchCompleted = ref(false);
const searchFeedback = ref('');
const menuOpen = ref(false);

// Full-screen Route Overlay state
const routeOverlayOpen = ref(false);
const overlayOrigin = ref(null); // { label, lat, lng }
const overlayDestination = ref(null); // { label, lat, lng }

let destDebounceTimer = null;
let destBlurTimer = null;
let destAbortController = null;
let resolveAbortController = null;
let reverseAbortController = null;

// Routines carousel & modals state
const showAllRoutines = ref(false);
const carouselEl = ref(null);
const activeSlide = ref(0);
const managingRoutine = ref(null);
const routineToRemove = ref(null);
const removingRoutine = ref(false);

const shortOriginDisplay = computed(() => {
    const raw = String(originLabel.value ?? '').trim();
    if (!raw) return 'Ponto de encontro';
    const shortPart = raw.split(',')[0].trim();
    return `${shortPart} · ponto de encontro`;
});

const removeModalDescription = computed(() => {
    if (!routineToRemove.value) return '';
    return `Remover "${routineToRemove.value.title}"? Essa ação não pode ser desfeita.`;
});

function formatTimeDisplay(timeStr) {
    return String(timeStr ?? '')
        .slice(0, 5)
        .replace(':', 'h');
}

function formatDetourKm(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num) || num <= 0) return null;
    const formatted = num.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(num) ? 0 : 1,
        maximumFractionDigits: 1,
    });
    return `Desvio máx. ${formatted} km`;
}

function startEditingOrigin() {
    editingOrigin.value = true;
    nextTick(() => originInputEl.value?.focus());
}

function onOriginManualInput() {
    originLat.value = null;
    originLng.value = null;
}

function getHeroFallbackCoords() {
    if (userCoords.value) {
        return [userCoords.value.lat, userCoords.value.lng];
    }
    if (
        typeof firstActiveRoutine.value?.origin_lat === 'number' &&
        typeof firstActiveRoutine.value?.origin_lng === 'number'
    ) {
        return [firstActiveRoutine.value.origin_lat, firstActiveRoutine.value.origin_lng];
    }
    return [-20.3155, -40.3128];
}

function buildUserDotIcon() {
    return L.divIcon({
        className: 'wego-home-user-dot',
        html: `<div style="position:relative;display:flex;align-items:center;justify-content:center;width:40px;height:40px;">
            <span style="position:absolute;inset:0;border-radius:9999px;background:rgba(91,45,142,0.22);"></span>
            <span style="position:relative;width:16px;height:16px;border-radius:9999px;background:#5B2D8E;border:3px solid #ffffff;box-shadow:0 3px 10px rgba(91,45,142,0.42);"></span>
        </div>`,
        iconSize: [40, 40],
        iconAnchor: [20, 20],
    });
}

function setHeroMapCenter(lat, lng, zoom = 14, animate = true) {
    if (!heroMap) return;

    if (!heroUserMarker) {
        heroUserMarker = L.marker([lat, lng], {
            interactive: false,
            icon: buildUserDotIcon(),
        }).addTo(heroMap);
    } else {
        heroUserMarker.setLatLng([lat, lng]);
    }

    // Offset center downward (+y in screen pixels) so user marker sits cleanly in the upper visible third (~30-34% from top), well above the floating search card
    const mapHeight = heroMap.getSize().y || 420;
    const verticalOffsetPx = Math.round(mapHeight * 0.22);
    const markerPoint = heroMap.project([lat, lng], zoom);
    const offsetCenter = heroMap.unproject(markerPoint.add([0, verticalOffsetPx]), zoom);

    heroMap.setView(offsetCenter, zoom, { animate });
}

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
        id: `home-nom-${item.place_id ?? idx}`,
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
        id: `home-ph-${p.osm_id ?? idx}`,
        title,
        subtitle: subtitleParts.slice(0, 2).join(', '),
        fullLabel,
        lat: Number(Number(lat).toFixed(6)),
        lng: Number(Number(lng).toFixed(6)),
    };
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
        return formatNominatimPlace(data, 0).fullLabel;
    } catch {
        return null;
    }
}

async function queryDestinations(query, signal) {
    const [biasLat, biasLng] = getHeroFallbackCoords();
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

function handleDestInput() {
    selectedDest.value = null;
    searchFeedback.value = '';
    const query = searchDestQuery.value.trim();

    if (destDebounceTimer) {
        clearTimeout(destDebounceTimer);
        destDebounceTimer = null;
    }
    if (destAbortController) {
        destAbortController.abort();
        destAbortController = null;
    }

    if (query.length < 3) {
        closeDestDropdown();
        return;
    }

    destDropdownOpen.value = true;
    searchingDest.value = true;
    destSearchCompleted.value = false;

    destDebounceTimer = setTimeout(async () => {
        destAbortController = new AbortController();
        try {
            destResults.value = await queryDestinations(query, destAbortController.signal);
            destSearchCompleted.value = true;
        } catch (error) {
            if (error?.name !== 'AbortError') {
                destResults.value = [];
                destSearchCompleted.value = true;
            }
        } finally {
            searchingDest.value = false;
        }
    }, 380);
}

function selectDestination(item) {
    searchDestQuery.value = item.title;
    selectedDest.value = {
        label: item.fullLabel,
        lat: item.lat,
        lng: item.lng,
    };
    closeDestDropdown();
}

function clearDestination() {
    searchDestQuery.value = '';
    selectedDest.value = null;
    searchFeedback.value = '';
    closeDestDropdown();
}

function closeDestDropdown() {
    if (destBlurTimer) {
        clearTimeout(destBlurTimer);
        destBlurTimer = null;
    }
    destDropdownOpen.value = false;
    searchingDest.value = false;
    destResults.value = [];
    destSearchCompleted.value = false;
}

function onDestFocus() {
    if (destBlurTimer) {
        clearTimeout(destBlurTimer);
        destBlurTimer = null;
    }
}

function onDestBlur() {
    if (destBlurTimer) {
        clearTimeout(destBlurTimer);
    }
    destBlurTimer = setTimeout(() => {
        destBlurTimer = null;
        closeDestDropdown();
    }, 150);
}

async function handleSearch() {
    closeDestDropdown();
    searchFeedback.value = '';
    if (resolvingSearch.value) return;

    const typedQuery = searchDestQuery.value.trim();
    const activeCarouselRoutine =
        props.routines[activeSlide.value] ?? firstActiveRoutine.value ?? null;

    // Resolve current origin (GPS, active origin, or fallback)
    const [fallbackLat, fallbackLng] = getHeroFallbackCoords();
    const resolvedOrigin = {
        label: originLabel.value.trim() || activeCarouselRoutine?.origin_label || 'Ponto de encontro',
        lat: typeof originLat.value === 'number' ? originLat.value : fallbackLat,
        lng: typeof originLng.value === 'number' ? originLng.value : fallbackLng,
    };

    // Case 1: User picked a destination from autocomplete
    if (selectedDest.value) {
        overlayOrigin.value = resolvedOrigin;
        overlayDestination.value = { ...selectedDest.value };
        routeOverlayOpen.value = true;
        return;
    }

    // Case 2: User typed a destination without picking from dropdown -> quick Nominatim/Photon lookup
    if (typedQuery.length >= 2) {
        if (resolveAbortController) {
            resolveAbortController.abort();
        }
        resolveAbortController = new AbortController();
        resolvingSearch.value = true;

        try {
            const results = await queryDestinations(typedQuery, resolveAbortController.signal);
            if (results.length > 0) {
                const first = results[0];
                selectedDest.value = {
                    label: first.fullLabel,
                    lat: first.lat,
                    lng: first.lng,
                };
                searchDestQuery.value = first.title;
                overlayOrigin.value = resolvedOrigin;
                overlayDestination.value = { ...selectedDest.value };
                routeOverlayOpen.value = true;
                return;
            }
        } catch (error) {
            if (error?.name === 'AbortError') return;
        } finally {
            resolvingSearch.value = false;
        }

        searchFeedback.value = 'Local não encontrado. Tente outro endereço ou bairro.';
        destInputEl.value?.focus();
        return;
    }

    // Case 3: No destination typed -> open overlay with active carousel routine if available
    if (
        activeCarouselRoutine &&
        typeof activeCarouselRoutine.origin_lat === 'number' &&
        typeof activeCarouselRoutine.origin_lng === 'number' &&
        typeof activeCarouselRoutine.destination_lat === 'number' &&
        typeof activeCarouselRoutine.destination_lng === 'number'
    ) {
        overlayOrigin.value = {
            label: activeCarouselRoutine.origin_label,
            lat: activeCarouselRoutine.origin_lat,
            lng: activeCarouselRoutine.origin_lng,
        };
        overlayDestination.value = {
            label: activeCarouselRoutine.destination_label,
            lat: activeCarouselRoutine.destination_lat,
            lng: activeCarouselRoutine.destination_lng,
        };
        routeOverlayOpen.value = true;
        return;
    }

    // No routines and no destination typed -> focus destination input
    focusHomeSearch();
}

function focusHomeSearch() {
    if (typeof window !== 'undefined') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    nextTick(() => {
        destInputEl.value?.focus();
    });
}

function closeMenu() {
    menuOpen.value = false;
}

function handleMenuKeydown(event) {
    if (event.key === 'Escape' && menuOpen.value) {
        closeMenu();
    }
}

function closeRouteOverlay() {
    routeOverlayOpen.value = false;
}

// Carousel pagination sync
function onCarouselScroll() {
    const el = carouselEl.value;
    if (!el || props.routines.length <= 1) return;
    const firstCard = el.querySelector('[data-routine-card]');
    if (!firstCard) return;
    const cardStep = firstCard.offsetWidth + 14;
    if (cardStep <= 0) return;
    const idx = Math.round(el.scrollLeft / cardStep);
    activeSlide.value = Math.min(props.routines.length - 1, Math.max(0, idx));
}

function scrollToSlide(index) {
    const el = carouselEl.value;
    if (!el) return;
    const cards = el.querySelectorAll('[data-routine-card]');
    const target = cards[index];
    if (!target) return;
    el.scrollTo({
        left: target.offsetLeft - el.offsetLeft,
        behavior: 'smooth',
    });
    activeSlide.value = index;
}

// Manage / Toggle / Remove routine
function openManageModal(routine) {
    managingRoutine.value = routine;
}

function closeManageModal() {
    managingRoutine.value = null;
}

function toggleRoutine(routineId) {
    router.patch(
        route('routines.toggle', routineId),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                managingRoutine.value = null;
            },
        },
    );
}

function startRemoveFromManage() {
    if (!managingRoutine.value) return;
    const target = managingRoutine.value;
    managingRoutine.value = null;
    routineToRemove.value = target;
}

function closeRemoveModal() {
    if (removingRoutine.value) return;
    routineToRemove.value = null;
}

function confirmRemoveRoutine() {
    if (!routineToRemove.value || removingRoutine.value) return;
    removingRoutine.value = true;
    router.delete(route('routines.destroy', routineToRemove.value.id), {
        preserveScroll: true,
        onFinish: () => {
            removingRoutine.value = false;
        },
        onSuccess: () => {
            routineToRemove.value = null;
        },
    });
}

onMounted(() => {
    if (typeof document !== 'undefined') {
        document.addEventListener('keydown', handleMenuKeydown);
    }

    if (heroMapEl.value) {
        const [initLat, initLng] = getHeroFallbackCoords();
        heroMap = L.map(heroMapEl.value, {
            center: [initLat, initLng],
            zoom: 14,
            zoomControl: false,
            attributionControl: false,
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
        }).addTo(heroMap);

        setHeroMapCenter(initLat, initLng, 14, false);
    }

    if (typeof navigator !== 'undefined' && navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            async (position) => {
                const lat = Number(position.coords.latitude.toFixed(6));
                const lng = Number(position.coords.longitude.toFixed(6));
                userCoords.value = { lat, lng };
                setHeroMapCenter(lat, lng, 14, true);

                if (!originLabel.value) {
                    originLat.value = lat;
                    originLng.value = lng;
                    const address = await reverseGeocode(lat, lng);
                    if (address && !originLabel.value) {
                        originLabel.value = address;
                    }
                }
            },
            () => {
                // Silent fallback to first routine or Grande Vitória
            },
            {
                enableHighAccuracy: true,
                timeout: 8000,
                maximumAge: 60000,
            },
        );
    }
});

onBeforeUnmount(() => {
    if (typeof document !== 'undefined') {
        document.removeEventListener('keydown', handleMenuKeydown);
    }
    if (destDebounceTimer) clearTimeout(destDebounceTimer);
    if (destBlurTimer) clearTimeout(destBlurTimer);
    if (destAbortController) destAbortController.abort();
    if (resolveAbortController) resolveAbortController.abort();
    if (reverseAbortController) reverseAbortController.abort();
    if (heroMap) {
        heroMap.remove();
        heroMap = null;
    }
});
</script>

<template>
    <Head title="Início" />

    <AuthenticatedLayout :hide-mobile-header="true">
        <div class="mx-auto w-full max-w-lg md:max-w-none">
            <!-- 1. Top Purple Hero (Straight bottom edge on mobile, rounded-xl on desktop) -->
            <section
                class="rounded-none bg-primary px-4 pb-28 pt-[max(1.25rem,env(safe-area-inset-top))] text-white md:rounded-xl md:px-6 md:pt-6"
            >
                <div class="flex items-center justify-between gap-3">
                    <Link
                        :href="route('profile.edit')"
                        aria-label="Abrir perfil"
                        class="inline-flex min-h-[44px] min-w-0 items-center gap-3 rounded-xl py-0.5 pr-2 transition hover:opacity-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary active:scale-[0.99]"
                    >
                        <WeGoAvatar
                            :name="user?.name || 'WeGo'"
                            size="sm"
                            tone="primary"
                            class="rounded-xl bg-white/95 text-primary ring-2 ring-white/90"
                        />
                        <h1 class="truncate font-display text-xl font-extrabold tracking-tight text-white">
                            {{ firstName }}
                        </h1>
                    </Link>

                    <button
                        type="button"
                        :aria-label="menuOpen ? 'Fechar menu' : 'Abrir menu'"
                        :aria-expanded="menuOpen"
                        aria-controls="home-liquid-glass-menu"
                        @click="menuOpen = !menuOpen"
                        class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl border border-white/25 bg-white/15 text-white backdrop-blur-md transition hover:bg-white/25 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary active:scale-[0.985]"
                    >
                        <X v-if="menuOpen" class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                        <Menu v-else class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                    </button>
                </div>
            </section>

            <!-- 2. Larger Overlapping Live Map + Upper User Marker + Bottom Search Card -->
            <section class="-mt-24 px-4 md:px-6">
                <div class="relative isolate z-0 h-[420px] sm:h-[460px]">
                    <!-- Clipped Live OpenStreetMap Background (rounded-xl) -->
                    <div
                        class="absolute inset-0 overflow-hidden rounded-xl border border-line/80 bg-surface shadow-wego-dock"
                    >
                        <div ref="heroMapEl" class="wego-home-map z-0 h-full w-full" />
                    </div>

                    <!-- Floating Search Card Anchored at the Bottom of the Map (rounded-xl) -->
                    <div
                        v-show="!routeOverlayOpen"
                        class="pointer-events-none absolute inset-x-3.5 bottom-3.5 z-[410]"
                    >
                        <form
                            @submit.prevent="handleSearch"
                            class="wego-glass-surface pointer-events-auto mx-auto w-full max-w-md rounded-xl border border-white/90 bg-white/95 p-3.5 shadow-wego-dock"
                        >
                            <!-- Row 1: Origin -->
                            <div class="flex min-h-[44px] items-center gap-2.5 pb-1.5">
                                <span
                                    class="h-2.5 w-2.5 shrink-0 rounded-full bg-primary"
                                    aria-hidden="true"
                                />
                                <input
                                    v-if="editingOrigin"
                                    ref="originInputEl"
                                    v-model="originLabel"
                                    type="text"
                                    placeholder="Ponto de encontro"
                                    aria-label="Ponto de encontro"
                                    class="min-h-[44px] min-w-0 flex-1 border-0 bg-transparent p-0 text-base font-medium text-ink placeholder:text-ink-soft focus:ring-0"
                                    @input="onOriginManualInput"
                                    @blur="editingOrigin = false"
                                    @keydown.enter.prevent="editingOrigin = false"
                                />
                                <button
                                    v-else
                                    type="button"
                                    @click="startEditingOrigin"
                                    class="min-h-[44px] min-w-0 flex-1 truncate text-left text-sm font-medium text-ink-soft transition hover:text-ink focus:outline-none focus-visible:text-primary"
                                >
                                    {{ shortOriginDisplay }}
                                </button>
                            </div>

                            <div class="border-b border-line" />

                            <!-- Row 2: Destination ("Para onde vamos?") + Autocomplete -->
                            <div class="relative flex min-h-[48px] items-center gap-2.5 py-1.5">
                                <span
                                    class="h-2.5 w-2.5 shrink-0 rounded-[3px] bg-accent"
                                    aria-hidden="true"
                                />
                                <label for="home-destination-search" class="sr-only">
                                    Para onde vamos?
                                </label>
                                <input
                                    id="home-destination-search"
                                    ref="destInputEl"
                                    v-model="searchDestQuery"
                                    type="text"
                                    autocomplete="off"
                                    placeholder="Para onde vamos?"
                                    :aria-expanded="destDropdownOpen"
                                    aria-autocomplete="list"
                                    class="min-h-[44px] min-w-0 flex-1 border-0 bg-transparent p-0 text-base font-bold text-ink placeholder:font-bold placeholder:text-ink focus:ring-0"
                                    @input="handleDestInput"
                                    @focus="onDestFocus"
                                    @blur="onDestBlur"
                                    @keydown.escape="closeDestDropdown"
                                />
                                <button
                                    v-if="searchDestQuery"
                                    type="button"
                                    aria-label="Limpar destino"
                                    class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink-soft transition hover:bg-pastel-lavender hover:text-primary"
                                    @mousedown.prevent
                                    @click="clearDestination"
                                >
                                    <X class="h-4 w-4" :stroke-width="2.2" aria-hidden="true" />
                                </button>
                                <Search
                                    v-else
                                    class="h-5 w-5 shrink-0 text-primary"
                                    :stroke-width="2.2"
                                    aria-hidden="true"
                                />

                                <!-- Destination Suggestions Dropdown (z-[460], never clipped) -->
                                <div
                                    v-if="destDropdownOpen"
                                    role="listbox"
                                    aria-label="Sugestões de destino"
                                    class="wego-glass-surface absolute left-0 right-0 top-[calc(100%+6px)] z-[460] max-h-56 overflow-y-auto rounded-xl bg-white/95 p-1.5 shadow-wego-dock"
                                >
                                    <div
                                        v-if="searchingDest"
                                        class="flex min-h-[48px] items-center gap-2 px-3 py-2 text-sm text-ink-soft"
                                    >
                                        <Loader2
                                            class="h-4 w-4 animate-spin text-primary"
                                            aria-hidden="true"
                                        />
                                        <span>Buscando...</span>
                                    </div>

                                    <template v-else-if="destResults.length > 0">
                                        <button
                                            v-for="item in destResults"
                                            :key="item.id"
                                            type="button"
                                            role="option"
                                            class="flex min-h-[48px] w-full touch-manipulation items-start gap-2.5 rounded-lg px-3 py-2 text-left transition hover:bg-pastel-lavender/80 focus:bg-pastel-lavender focus:outline-none"
                                            @mousedown.prevent
                                            @click="selectDestination(item)"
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
                                        v-else-if="destSearchCompleted"
                                        class="flex min-h-[48px] items-center px-3 py-2 text-sm text-ink-soft"
                                    >
                                        Nenhum local encontrado.
                                    </p>
                                </div>
                            </div>

                            <p
                                v-if="searchFeedback"
                                role="status"
                                class="mt-1.5 rounded-lg border border-warn/25 bg-pastel-butter px-2.5 py-1.5 text-xs font-medium text-ink"
                            >
                                {{ searchFeedback }}
                            </p>

                            <!-- Row 3: Primary Search CTA (rounded-xl) -->
                            <button
                                type="submit"
                                :disabled="resolvingSearch"
                                class="mt-2 inline-flex min-h-[48px] w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-primary px-4 text-base font-bold text-white shadow-sm transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 active:scale-[0.985] disabled:opacity-75"
                            >
                                <Loader2
                                    v-if="resolvingSearch"
                                    class="h-4 w-4 animate-spin"
                                    aria-hidden="true"
                                />
                                <span>{{ resolvingSearch ? 'Buscando rota...' : 'Pesquisar' }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <!-- 3. Section: Minhas rotinas + Horizontal Carousel / Grid -->
            <section class="mt-5 px-4 md:px-6">
                <div class="mb-2.5 flex items-center justify-between gap-3">
                    <h2 class="font-display text-lg font-extrabold tracking-tight text-ink">
                        Minhas rotinas
                    </h2>

                    <button
                        v-if="routines.length > 0"
                        type="button"
                        @click="showAllRoutines = !showAllRoutines"
                        class="inline-flex min-h-[44px] touch-manipulation items-center rounded-xl px-2 text-sm font-bold text-primary transition hover:bg-pastel-lavender/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    >
                        {{ showAllRoutines ? 'Ver carrossel' : 'Ver todas' }}
                    </button>
                </div>

                <!-- Empty State -->
                <div
                    v-if="routines.length === 0"
                    class="rounded-xl border border-dashed border-primary/30 bg-white/95 px-6 py-9 text-center shadow-wego-card"
                >
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                        aria-hidden="true"
                    >
                        <Car class="h-6 w-6" :stroke-width="2" />
                    </div>
                    <h3 class="wego-title mt-3.5">Nenhuma rotina cadastrada</h3>
                    <div class="mt-4 flex justify-center">
                        <WeGoButton size="md" class="w-full sm:w-auto" @click="focusHomeSearch">
                            <Search class="h-4 w-4" :stroke-width="2.4" aria-hidden="true" />
                            Buscar trajeto no mapa
                        </WeGoButton>
                    </div>
                </div>

                <!-- Carousel (Default) or Expanded Grid -->
                <template v-else>
                    <div
                        ref="carouselEl"
                        @scroll="onCarouselScroll"
                        :class="
                            showAllRoutines
                                ? 'grid grid-cols-1 gap-4 md:grid-cols-2'
                                : 'no-scrollbar flex snap-x snap-mandatory gap-3.5 overflow-x-auto pb-2'
                        "
                    >
                        <article
                            v-for="routine in routines"
                            :key="routine.id"
                            data-routine-card
                            class="space-y-3 rounded-xl border border-line bg-white p-4 shadow-wego-card transition"
                            :class="[
                                showAllRoutines ? 'min-w-0' : 'w-[86%] shrink-0 snap-start sm:w-[340px]',
                                routine.is_active ? '' : 'opacity-75',
                            ]"
                        >
                            <!-- 1. Title + Inline Time (08h00) & Tolerance (+20) -->
                            <div class="flex items-baseline justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2">
                                    <h3 class="min-w-0 truncate font-display text-base font-extrabold text-ink">
                                        {{ routine.title }}
                                    </h3>
                                    <span
                                        v-if="!routine.is_active"
                                        class="shrink-0 rounded-lg border border-line bg-surface px-2 py-0.5 text-[11px] font-semibold text-ink-soft"
                                    >
                                        Pausada
                                    </span>
                                </div>
                                <div class="flex shrink-0 items-baseline">
                                    <span class="font-display text-base font-extrabold text-primary">
                                        {{ formatTimeDisplay(routine.departure_time) }}
                                    </span>
                                    <span
                                        v-if="
                                            routine.role_in_routine === 'passenger' &&
                                            Number(routine.time_tolerance_minutes ?? 0) > 0
                                        "
                                        class="ml-1 text-xs font-extrabold text-warn"
                                    >
                                        +{{ routine.time_tolerance_minutes }}
                                    </span>
                                </div>
                            </div>

                            <!-- 2. Purple 7-Day Bar (rounded-xl container + white circles for active days) -->
                            <div
                                class="grid grid-cols-7 gap-1 rounded-xl bg-primary p-1.5"
                                aria-label="Dias da semana da rotina"
                            >
                                <span
                                    v-for="day in weekDays"
                                    :key="day.value"
                                    class="mx-auto flex aspect-square w-full max-w-[36px] items-center justify-center rounded-full text-[11px] leading-none transition"
                                    :class="
                                        (routine.days_of_week || []).includes(day.value)
                                            ? 'bg-white font-bold text-primary shadow-sm'
                                            : 'font-medium text-white/75'
                                    "
                                >
                                    {{ day.short }}
                                </span>
                            </div>

                            <!-- 3. Soft Pastel Origin & Destination Box (rounded-xl) -->
                            <div class="space-y-1.5 rounded-xl bg-surface px-3.5 py-2.5 text-sm">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span
                                        class="h-2 w-2 shrink-0 rounded-full bg-primary"
                                        aria-hidden="true"
                                    />
                                    <span class="min-w-0 truncate font-medium text-ink">
                                        {{ routine.origin_label }}
                                    </span>
                                </div>
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span
                                        class="h-2 w-2 shrink-0 rounded-[2px] bg-accent"
                                        aria-hidden="true"
                                    />
                                    <span class="min-w-0 truncate font-medium text-ink">
                                        {{ routine.destination_label }}
                                    </span>
                                </div>
                                <p
                                    v-if="
                                        routine.role_in_routine === 'driver' &&
                                        formatDetourKm(routine.detour_radius_km)
                                    "
                                    class="flex items-center gap-1.5 pt-0.5 text-[11px] font-medium text-ink-soft"
                                >
                                    <Route class="h-3 w-3 shrink-0 text-warn" aria-hidden="true" />
                                    <span>{{ formatDetourKm(routine.detour_radius_km) }}</span>
                                </p>
                            </div>

                            <!-- 4. Bottom Actions: Manage (Pencil 48x48 rounded-xl) + Ver caronas (rounded-xl) -->
                            <div class="flex items-center gap-2.5 pt-0.5">
                                <button
                                    type="button"
                                    @click="openManageModal(routine)"
                                    aria-label="Gerenciar rotina"
                                    title="Gerenciar rotina"
                                    class="inline-flex h-12 w-12 shrink-0 touch-manipulation items-center justify-center rounded-xl border border-line bg-white text-ink transition hover:border-primary/40 hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                >
                                    <Pencil class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                                </button>

                                <Link
                                    v-if="routine.is_active"
                                    :href="route('matches.index', { routine_id: routine.id })"
                                    class="inline-flex min-h-[48px] min-w-0 flex-1 touch-manipulation items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-bold text-white shadow-sm transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 active:scale-[0.985]"
                                >
                                    <Search class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                                    <span class="truncate">Ver caronas</span>
                                </Link>
                                <button
                                    v-else
                                    type="button"
                                    @click="toggleRoutine(routine.id)"
                                    class="inline-flex min-h-[48px] min-w-0 flex-1 touch-manipulation items-center justify-center gap-2 rounded-xl border border-primary/25 bg-pastel-lavender px-4 text-sm font-bold text-primary-deep transition hover:bg-primary hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                >
                                    <PlayCircle class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                                    <span class="truncate">Reativar rotina</span>
                                </button>
                            </div>
                        </article>
                    </div>

                    <!-- Carousel Pagination Dots -->
                    <div
                        v-if="!showAllRoutines && routines.length > 1"
                        class="mt-1 flex items-center justify-center gap-1"
                        role="tablist"
                        aria-label="Paginação de rotinas"
                    >
                        <button
                            v-for="(routine, index) in routines"
                            :key="routine.id"
                            type="button"
                            role="tab"
                            :aria-selected="activeSlide === index"
                            :aria-label="`Ir para rotina ${index + 1}`"
                            @click="scrollToSlide(index)"
                            class="inline-flex min-h-[44px] touch-manipulation items-center px-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            <span
                                class="block h-2 rounded-full transition-all"
                                :class="
                                    activeSlide === index
                                        ? 'w-6 bg-primary'
                                        : 'w-2 bg-primary/20 hover:bg-primary/40'
                                "
                            />
                        </button>
                    </div>
                </template>
            </section>
        </div>

        <!-- Manage Routine Modal (Pencil action: Pause/Resume + Remove) -->
        <Modal
            :show="Boolean(managingRoutine)"
            max-width="sm"
            :title="managingRoutine?.title || 'Gerenciar rotina'"
            @close="closeManageModal"
        >
            <div v-if="managingRoutine" class="space-y-4 p-5 sm:p-6">
                <div class="space-y-1.5 rounded-xl border border-line bg-surface p-3.5 text-sm">
                    <div class="flex items-center justify-between gap-2 text-xs font-bold text-ink-soft">
                        <span>
                            {{
                                managingRoutine.role_in_routine === 'driver'
                                    ? 'Motorista'
                                    : 'Passageiro'
                            }}
                        </span>
                        <span class="text-primary">
                            {{ formatTimeDisplay(managingRoutine.departure_time) }}
                            <span
                                v-if="
                                    managingRoutine.role_in_routine === 'passenger' &&
                                    Number(managingRoutine.time_tolerance_minutes ?? 0) > 0
                                "
                                class="ml-0.5 text-warn"
                            >
                                +{{ managingRoutine.time_tolerance_minutes }}
                            </span>
                        </span>
                    </div>
                    <p class="truncate font-semibold text-ink">{{ managingRoutine.origin_label }}</p>
                    <p class="truncate text-ink-soft">{{ managingRoutine.destination_label }}</p>
                    <p
                        v-if="
                            managingRoutine.role_in_routine === 'driver' &&
                            formatDetourKm(managingRoutine.detour_radius_km)
                        "
                        class="inline-flex items-center gap-1 pt-1 text-xs font-semibold text-warn"
                    >
                        <Route class="h-3.5 w-3.5" aria-hidden="true" />
                        {{ formatDetourKm(managingRoutine.detour_radius_km) }}
                    </p>
                </div>

                <div class="space-y-2.5">
                    <WeGoButton
                        variant="secondary"
                        size="md"
                        block
                        @click="toggleRoutine(managingRoutine.id)"
                    >
                        <PauseCircle
                            v-if="managingRoutine.is_active"
                            class="h-5 w-5"
                            :stroke-width="2"
                            aria-hidden="true"
                        />
                        <PlayCircle
                            v-else
                            class="h-5 w-5 text-accent-deep"
                            :stroke-width="2"
                            aria-hidden="true"
                        />
                        {{ managingRoutine.is_active ? 'Pausar rotina' : 'Reativar rotina' }}
                    </WeGoButton>

                    <WeGoButton
                        variant="danger"
                        size="md"
                        block
                        @click="startRemoveFromManage"
                    >
                        <Trash2 class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                        Remover rotina
                    </WeGoButton>
                </div>
            </div>
        </Modal>

        <!-- Centered Confirmation Popup for Routine Removal -->
        <WeGoConfirmModal
            :show="Boolean(routineToRemove)"
            tone="danger"
            title="Remover rotina?"
            :description="removeModalDescription"
            confirm-label="Sim, remover"
            cancel-label="Cancelar"
            :processing="removingRoutine"
            @confirm="confirmRemoveRoutine"
            @close="closeRemoveModal"
        >
            <template #icon>
                <Trash2 class="h-7 w-7" :stroke-width="2" />
            </template>
        </WeGoConfirmModal>

        <!-- Full-Screen Route & Save Routine Overlay -->
        <HomeRouteOverlay
            :show="routeOverlayOpen"
            :initial-origin="overlayOrigin"
            :initial-destination="overlayDestination"
            :has-active-routines="Boolean(firstActiveRoutine)"
            :active-routine-id="firstActiveRoutine?.id ?? null"
            :passenger-routine-id="firstActivePassengerRoutine?.id ?? null"
            @close="closeRouteOverlay"
        />

        <!-- Liquid Glass Floating Menu -->
        <Teleport to="body">
            <div
                v-if="menuOpen"
                class="fixed inset-0 z-[900]"
            >
                <div
                    class="fixed inset-0 bg-ink/20 backdrop-blur-[2px]"
                    aria-hidden="true"
                    @click="closeMenu"
                />

                <div class="pointer-events-none fixed inset-x-0 top-0 mx-auto flex max-w-6xl justify-end px-4 pt-[max(4.5rem,calc(env(safe-area-inset-top)+3.75rem))] md:px-6 md:pt-20">
                    <nav
                        id="home-liquid-glass-menu"
                        aria-label="Menu rápido"
                        class="wego-glass-surface pointer-events-auto w-64 rounded-xl border border-white/80 p-2 shadow-wego-dock"
                    >
                        <Link
                            v-if="user?.is_admin"
                            :href="route('admin.dashboard')"
                            @click="closeMenu"
                            class="flex min-h-[48px] w-full touch-manipulation items-center gap-3 rounded-xl px-2.5 py-2 text-sm font-semibold text-ink transition hover:bg-pastel-lavender/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-pastel-lavender text-primary"
                                aria-hidden="true"
                            >
                                <Shield class="h-4 w-4" :stroke-width="2.1" />
                            </span>
                            <span>Admin</span>
                        </Link>

                        <Link
                            :href="route('rides.index')"
                            @click="closeMenu"
                            class="flex min-h-[48px] w-full touch-manipulation items-center gap-3 rounded-xl px-2.5 py-2 text-sm font-semibold text-ink transition hover:bg-pastel-sage/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-pastel-sage text-accent-deep"
                                aria-hidden="true"
                            >
                                <Calendar class="h-4 w-4" :stroke-width="2.1" />
                            </span>
                            <span>Minhas caronas</span>
                        </Link>

                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            class="flex min-h-[48px] w-full cursor-not-allowed items-center justify-between gap-2 rounded-xl px-2.5 py-2 text-left text-sm font-semibold text-ink-soft opacity-80"
                        >
                            <span class="flex items-center gap-3">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface text-ink-soft"
                                    aria-hidden="true"
                                >
                                    <History class="h-4 w-4" :stroke-width="2.1" />
                                </span>
                                <span>Histórico</span>
                            </span>
                            <span
                                class="shrink-0 rounded-md bg-pastel-butter px-2 py-0.5 text-[11px] font-semibold text-warn"
                            >
                                Em breve
                            </span>
                        </button>

                        <div class="my-1.5 border-t border-line" />

                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            @click="closeMenu"
                            class="flex min-h-[48px] w-full touch-manipulation items-center gap-3 rounded-xl px-2.5 py-2 text-left text-sm font-semibold text-danger transition hover:bg-pastel-rose/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/40"
                        >
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-pastel-rose text-danger"
                                aria-hidden="true"
                            >
                                <LogOut class="h-4 w-4" :stroke-width="2.1" />
                            </span>
                            <span>Sair</span>
                        </Link>
                    </nav>
                </div>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>

<style scoped>
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}

.wego-home-map :deep(.leaflet-tile-pane) {
    filter: saturate(0.75) brightness(1.04) contrast(0.95);
}
</style>
