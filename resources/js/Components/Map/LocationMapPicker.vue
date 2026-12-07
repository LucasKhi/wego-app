<script setup>
import L from 'leaflet';
import { Crosshair, Loader2, LocateFixed, Route } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    lat: {
        type: Number,
        default: null,
    },
    lng: {
        type: Number,
        default: null,
    },
    origin: {
        type: Object,
        default: null, // { lat, lng, label }
    },
    destination: {
        type: Object,
        default: null, // { lat, lng, label }
    },
    activeTarget: {
        type: String,
        default: 'origin', // 'origin' | 'destination'
    },
    userLocation: {
        type: Object,
        default: null, // { lat, lng }
    },
    showRoute: {
        type: Boolean,
        default: false,
    },
    showLocateButton: {
        type: Boolean,
        default: false,
    },
    locating: {
        type: Boolean,
        default: false,
    },
    secondaryPoint: {
        type: Object,
        default: null, // { lat, lng, label, color } (legacy mode)
    },
    privacyCircleCenter: {
        type: Object,
        default: null, // { lat, lng, radiusMeters }
    },
    interactive: {
        type: Boolean,
        default: true,
    },
    heightClass: {
        type: String,
        default: 'h-60 sm:h-72',
    },
    markerLabel: {
        type: String,
        default: 'Ponto selecionado',
    },
    markerColor: {
        type: String,
        default: '#5B2D8E',
    },
    ariaLabel: {
        type: String,
        default: 'Mapa do trajeto',
    },
});

const emit = defineEmits(['update:lat', 'update:lng', 'pick', 'locate']);

const mapEl = ref(null);
const routeMeta = ref(null); // { distanceLabel, durationLabel }

let map = null;
let primaryMarker = null;
let secondaryMarker = null;
let originMarker = null;
let destinationMarker = null;
let userLocationLayer = null;
let privacyCircle = null;
let routeHaloLine = null;
let routeMainLine = null;
let routeAbortController = null;
let lastRouteKey = '';

function isValidPoint(point) {
    return (
        point !== null &&
        point !== undefined &&
        typeof point.lat === 'number' &&
        typeof point.lng === 'number' &&
        !Number.isNaN(point.lat) &&
        !Number.isNaN(point.lng)
    );
}

const isRouteMode = computed(
    () => props.showRoute || isValidPoint(props.origin) || isValidPoint(props.destination),
);

function getFallbackCenter() {
    if (isValidPoint(props.origin)) {
        return [props.origin.lat, props.origin.lng];
    }
    if (isValidPoint(props.destination)) {
        return [props.destination.lat, props.destination.lng];
    }
    if (isValidPoint(props.userLocation)) {
        return [props.userLocation.lat, props.userLocation.lng];
    }
    if (typeof props.lat === 'number' && typeof props.lng === 'number') {
        return [props.lat, props.lng];
    }
    return [-20.3155, -40.3128];
}

function buildPinIcon(color, labelText = '', shape = 'circle') {
    const radius = shape === 'square' ? '9px' : '9999px';
    return L.divIcon({
        className: 'wego-leaflet-pin',
        html: `<div style="
            display:flex;align-items:center;justify-content:center;
            width:30px;height:30px;border-radius:${radius};
            background:${color};border:3px solid #ffffff;
            box-shadow:0 4px 12px rgba(36,26,56,0.28);
            color:#ffffff;font-size:11px;font-weight:800;
            font-family:Inter,sans-serif;
        ">${labelText}</div>`,
        iconSize: [30, 30],
        iconAnchor: [15, 15],
    });
}

function buildUserLocationIcon() {
    return L.divIcon({
        className: 'wego-user-location-pin',
        html: `<div style="position:relative;display:flex;align-items:center;justify-content:center;width:28px;height:28px;">
            <span style="position:absolute;inset:0;border-radius:9999px;background:rgba(91,45,142,0.22);"></span>
            <span style="position:relative;width:14px;height:14px;border-radius:9999px;background:#2563EB;border:3px solid #ffffff;box-shadow:0 2px 8px rgba(37,99,235,0.45);"></span>
        </div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 14],
    });
}

function clearRouteLines() {
    if (!map) return;
    if (routeHaloLine) {
        map.removeLayer(routeHaloLine);
        routeHaloLine = null;
    }
    if (routeMainLine) {
        map.removeLayer(routeMainLine);
        routeMainLine = null;
    }
}

function formatRouteDistance(meters) {
    const km = meters / 1000;
    return `${km.toLocaleString('pt-BR', {
        minimumFractionDigits: km < 10 ? 1 : 0,
        maximumFractionDigits: 1,
    })} km`;
}

function formatRouteDuration(seconds) {
    const totalMinutes = Math.max(1, Math.round(seconds / 60));
    if (totalMinutes < 60) {
        return `${totalMinutes} min`;
    }
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;
    return minutes > 0 ? `${hours}h ${minutes}min` : `${hours}h`;
}

function drawFallbackDashedRoute(origin, destination) {
    if (!map) return;
    clearRouteLines();
    routeMeta.value = null;

    routeMainLine = L.polyline(
        [
            [origin.lat, origin.lng],
            [destination.lat, destination.lng],
        ],
        {
            color: '#5B2D8E',
            weight: 3.5,
            opacity: 0.75,
            dashArray: '8 8',
            lineCap: 'round',
        },
    ).addTo(map);

    map.fitBounds(routeMainLine.getBounds(), { padding: [40, 40], maxZoom: 16 });
}

async function fetchAndDrawOsrmRoute(origin, destination) {
    if (!map) return;

    const routeKey = `${origin.lat.toFixed(5)},${origin.lng.toFixed(5)}->${destination.lat.toFixed(5)},${destination.lng.toFixed(5)}`;
    if (routeKey === lastRouteKey && routeMainLine) {
        return;
    }
    lastRouteKey = routeKey;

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

        if (!response.ok) {
            throw new Error(`OSRM HTTP ${response.status}`);
        }

        const data = await response.json();
        const bestRoute = data?.routes?.[0];
        const coords = bestRoute?.geometry?.coordinates;

        if (!Array.isArray(coords) || coords.length < 2) {
            throw new Error('OSRM returned no coordinates');
        }

        const latLngs = coords.map(([lng, lat]) => [lat, lng]);

        clearRouteLines();

        routeHaloLine = L.polyline(latLngs, {
            color: '#5B2D8E',
            weight: 9,
            opacity: 0.18,
            lineCap: 'round',
            lineJoin: 'round',
        }).addTo(map);

        routeMainLine = L.polyline(latLngs, {
            color: '#5B2D8E',
            weight: 4.5,
            opacity: 0.92,
            lineCap: 'round',
            lineJoin: 'round',
        }).addTo(map);

        routeMeta.value = {
            distanceLabel: formatRouteDistance(bestRoute.distance ?? 0),
            durationLabel: formatRouteDuration(bestRoute.duration ?? 0),
        };

        map.fitBounds(routeMainLine.getBounds(), { padding: [38, 38], maxZoom: 16 });
    } catch (error) {
        if (error?.name === 'AbortError') {
            return;
        }
        drawFallbackDashedRoute(origin, destination);
    }
}

function syncUserLocationLayer() {
    if (!map) return;

    if (userLocationLayer) {
        map.removeLayer(userLocationLayer);
        userLocationLayer = null;
    }

    if (isValidPoint(props.userLocation)) {
        userLocationLayer = L.marker([props.userLocation.lat, props.userLocation.lng], {
            interactive: false,
            icon: buildUserLocationIcon(),
            zIndexOffset: -100,
        }).addTo(map);
    }
}

function syncPrivacyCircle() {
    if (!map) return;

    if (privacyCircle) {
        map.removeLayer(privacyCircle);
        privacyCircle = null;
    }

    if (isValidPoint(props.privacyCircleCenter)) {
        privacyCircle = L.circle(
            [props.privacyCircleCenter.lat, props.privacyCircleCenter.lng],
            {
                radius: props.privacyCircleCenter.radiusMeters ?? 400,
                color: '#5B2D8E',
                fillColor: '#5B2D8E',
                fillOpacity: 0.12,
                weight: 1.5,
                dashArray: '4 4',
            },
        ).addTo(map);
    }
}

function syncRouteModeLayers() {
    if (!map) return;

    // Remove legacy markers if switching modes
    if (primaryMarker) {
        map.removeLayer(primaryMarker);
        primaryMarker = null;
    }
    if (secondaryMarker) {
        map.removeLayer(secondaryMarker);
        secondaryMarker = null;
    }

    // Origin marker (● purple #5B2D8E)
    if (isValidPoint(props.origin)) {
        if (!originMarker) {
            originMarker = L.marker([props.origin.lat, props.origin.lng], {
                draggable: props.interactive,
                icon: buildPinIcon('#5B2D8E', 'A', 'circle'),
            }).addTo(map);

            if (props.interactive) {
                originMarker.on('dragend', () => {
                    const pos = originMarker.getLatLng();
                    const nextLat = Number(pos.lat.toFixed(6));
                    const nextLng = Number(pos.lng.toFixed(6));
                    emit('pick', { lat: nextLat, lng: nextLng, target: 'origin' });
                });
            }
        } else {
            originMarker.setLatLng([props.origin.lat, props.origin.lng]);
        }
        originMarker.bindPopup(props.origin.label || 'Origem');
    } else if (originMarker) {
        map.removeLayer(originMarker);
        originMarker = null;
    }

    // Destination marker (■ green #3FAE49)
    if (isValidPoint(props.destination)) {
        if (!destinationMarker) {
            destinationMarker = L.marker([props.destination.lat, props.destination.lng], {
                draggable: props.interactive,
                icon: buildPinIcon('#3FAE49', 'B', 'square'),
            }).addTo(map);

            if (props.interactive) {
                destinationMarker.on('dragend', () => {
                    const pos = destinationMarker.getLatLng();
                    const nextLat = Number(pos.lat.toFixed(6));
                    const nextLng = Number(pos.lng.toFixed(6));
                    emit('pick', { lat: nextLat, lng: nextLng, target: 'destination' });
                });
            }
        } else {
            destinationMarker.setLatLng([props.destination.lat, props.destination.lng]);
        }
        destinationMarker.bindPopup(props.destination.label || 'Destino');
    } else if (destinationMarker) {
        map.removeLayer(destinationMarker);
        destinationMarker = null;
    }

    // Route drawing when both origin and destination exist
    if (props.showRoute && isValidPoint(props.origin) && isValidPoint(props.destination)) {
        fetchAndDrawOsrmRoute(props.origin, props.destination);
    } else {
        if (routeAbortController) {
            routeAbortController.abort();
        }
        lastRouteKey = '';
        routeMeta.value = null;
        clearRouteLines();

        if (isValidPoint(props.origin)) {
            map.panTo([props.origin.lat, props.origin.lng], { animate: true });
        } else if (isValidPoint(props.destination)) {
            map.panTo([props.destination.lat, props.destination.lng], { animate: true });
        }
    }
}

function syncLegacyModeLayers() {
    if (!map) return;

    if (originMarker) {
        map.removeLayer(originMarker);
        originMarker = null;
    }
    if (destinationMarker) {
        map.removeLayer(destinationMarker);
        destinationMarker = null;
    }
    clearRouteLines();
    routeMeta.value = null;

    if (typeof props.lat === 'number' && typeof props.lng === 'number') {
        if (!primaryMarker) {
            primaryMarker = L.marker([props.lat, props.lng], {
                draggable: props.interactive,
                icon: buildPinIcon(props.markerColor, 'A', 'circle'),
            }).addTo(map);

            if (props.interactive) {
                primaryMarker.on('dragend', () => {
                    const pos = primaryMarker.getLatLng();
                    const nextLat = Number(pos.lat.toFixed(6));
                    const nextLng = Number(pos.lng.toFixed(6));
                    emit('update:lat', nextLat);
                    emit('update:lng', nextLng);
                    emit('pick', { lat: nextLat, lng: nextLng });
                });
            }
        } else {
            primaryMarker.setLatLng([props.lat, props.lng]);
            primaryMarker.setIcon(buildPinIcon(props.markerColor, 'A', 'circle'));
        }
        primaryMarker.bindPopup(props.markerLabel);
    }

    if (secondaryMarker) {
        map.removeLayer(secondaryMarker);
        secondaryMarker = null;
    }

    if (isValidPoint(props.secondaryPoint)) {
        secondaryMarker = L.marker([props.secondaryPoint.lat, props.secondaryPoint.lng], {
            icon: buildPinIcon(props.secondaryPoint.color ?? '#3FAE49', 'B', 'square'),
        })
            .addTo(map)
            .bindPopup(props.secondaryPoint.label ?? 'Destino');
    }
}

function syncAllLayers() {
    if (!map) return;
    syncUserLocationLayer();
    syncPrivacyCircle();

    if (isRouteMode.value) {
        syncRouteModeLayers();
    } else {
        syncLegacyModeLayers();
    }
}

function recenterMap() {
    if (!map) return;

    if (isRouteMode.value) {
        if (routeMainLine) {
            map.fitBounds(routeMainLine.getBounds(), { padding: [38, 38], maxZoom: 16 });
            return;
        }
        if (isValidPoint(props.origin) && isValidPoint(props.destination)) {
            const bounds = L.latLngBounds(
                [props.origin.lat, props.origin.lng],
                [props.destination.lat, props.destination.lng],
            );
            map.fitBounds(bounds.pad(0.25));
            return;
        }
        const [cLat, cLng] = getFallbackCenter();
        map.setView([cLat, cLng], Math.max(map.getZoom(), 14), { animate: true });
        return;
    }

    if (isValidPoint(props.secondaryPoint) && typeof props.lat === 'number' && typeof props.lng === 'number') {
        const bounds = L.latLngBounds(
            [props.lat, props.lng],
            [props.secondaryPoint.lat, props.secondaryPoint.lng],
        );
        map.fitBounds(bounds.pad(0.25));
        return;
    }

    const [cLat, cLng] = getFallbackCenter();
    map.setView([cLat, cLng], Math.max(map.getZoom(), 13), { animate: true });
}

onMounted(() => {
    if (!mapEl.value) return;

    const initialCenter = getFallbackCenter();

    map = L.map(mapEl.value, {
        center: initialCenter,
        zoom: 13,
        zoomControl: true,
        attributionControl: true,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    if (props.interactive) {
        map.on('click', (event) => {
            const nextLat = Number(event.latlng.lat.toFixed(6));
            const nextLng = Number(event.latlng.lng.toFixed(6));

            if (isRouteMode.value) {
                emit('pick', { lat: nextLat, lng: nextLng, target: props.activeTarget });
                return;
            }

            if (primaryMarker) {
                primaryMarker.setLatLng([nextLat, nextLng]);
            }
            emit('update:lat', nextLat);
            emit('update:lng', nextLng);
            emit('pick', { lat: nextLat, lng: nextLng });
        });
    }

    syncAllLayers();

    if (!isRouteMode.value && isValidPoint(props.secondaryPoint) && typeof props.lat === 'number' && typeof props.lng === 'number') {
        const bounds = L.latLngBounds(
            [props.lat, props.lng],
            [props.secondaryPoint.lat, props.secondaryPoint.lng],
        );
        map.fitBounds(bounds.pad(0.25));
    }
});

watch(
    () => [
        props.lat,
        props.lng,
        props.origin,
        props.destination,
        props.showRoute,
        props.markerColor,
        props.markerLabel,
        props.secondaryPoint,
        props.privacyCircleCenter,
    ],
    () => {
        if (!map) return;
        syncAllLayers();
        if (!isRouteMode.value && !isValidPoint(props.secondaryPoint) && typeof props.lat === 'number' && typeof props.lng === 'number') {
            map.panTo([props.lat, props.lng], { animate: true });
        }
    },
    { deep: true },
);

watch(
    () => props.userLocation,
    (nextLoc, prevLoc) => {
        if (!map) return;
        syncUserLocationLayer();
        // Center on user device location initially if no origin/destination has been picked yet
        if (
            isValidPoint(nextLoc) &&
            !prevLoc &&
            !isValidPoint(props.origin) &&
            !isValidPoint(props.destination)
        ) {
            map.setView([nextLoc.lat, nextLoc.lng], 14, { animate: true });
        }
    },
    { deep: true },
);

onBeforeUnmount(() => {
    if (routeAbortController) {
        routeAbortController.abort();
        routeAbortController = null;
    }
    if (map) {
        map.remove();
        map = null;
    }
});
</script>

<template>
    <div
        role="region"
        :aria-label="ariaLabel"
        class="relative overflow-hidden rounded-wego-card border border-line bg-surface shadow-wego-card"
    >
        <div ref="mapEl" :class="['z-0 w-full', heightClass]" />

        <!-- Floating Map Controls (44x44 tactile targets) -->
        <div class="absolute right-3 top-3 z-[400] flex flex-col gap-2">
            <button
                v-if="showLocateButton"
                type="button"
                @click="$emit('locate')"
                :disabled="locating"
                aria-label="Usar minha localização"
                title="Usar minha localização"
                class="wego-glass-pill inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-2xl text-primary transition hover:border-primary/40 hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 disabled:opacity-70"
            >
                <Loader2
                    v-if="locating"
                    class="h-5 w-5 animate-spin"
                    :stroke-width="2"
                    aria-hidden="true"
                />
                <LocateFixed v-else class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
            </button>

            <button
                type="button"
                @click="recenterMap"
                aria-label="Centralizar mapa"
                title="Centralizar mapa"
                class="wego-glass-pill inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-2xl text-ink transition hover:border-primary/40 hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <Crosshair class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
            </button>
        </div>

        <!-- OSRM Route Summary Badge (Distance · Duration) -->
        <div
            v-if="routeMeta"
            class="wego-glass-pill pointer-events-none absolute bottom-3 left-3 z-[400] inline-flex min-h-[36px] items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-extrabold text-ink"
        >
            <Route class="h-3.5 w-3.5 shrink-0 text-primary" :stroke-width="2.2" aria-hidden="true" />
            <span>{{ routeMeta.distanceLabel }} · {{ routeMeta.durationLabel }}</span>
        </div>
    </div>
</template>
