<script setup>
import L from 'leaflet';
import { Crosshair, MapPin } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    lat: {
        type: Number,
        required: true,
    },
    lng: {
        type: Number,
        required: true,
    },
    secondaryPoint: {
        type: Object,
        default: null, // { lat, lng, label, color }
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
        default: 'h-64 sm:h-80',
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
        default: 'Mapa interativo de seleção de trajeto',
    },
});

const emit = defineEmits(['update:lat', 'update:lng', 'pick']);

const mapEl = ref(null);
let map = null;
let primaryMarker = null;
let secondaryMarker = null;
let privacyCircle = null;

function buildPinIcon(color, labelText = '') {
    return L.divIcon({
        className: 'wego-leaflet-pin',
        html: `<div style="
            display:flex;align-items:center;justify-content:center;
            width:32px;height:32px;border-radius:9999px;
            background:${color};border:3px solid #ffffff;
            box-shadow:0 4px 12px rgba(36,26,56,0.28);
            color:#ffffff;font-size:12px;font-weight:800;
            font-family:Inter,sans-serif;
        ">${labelText}</div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 16],
    });
}

function syncLayers() {
    if (!map) return;

    if (primaryMarker) {
        primaryMarker.setLatLng([props.lat, props.lng]);
        primaryMarker.setIcon(buildPinIcon(props.markerColor, 'P'));
        primaryMarker.bindPopup(props.markerLabel);
    }

    if (privacyCircle) {
        map.removeLayer(privacyCircle);
        privacyCircle = null;
    }

    if (props.privacyCircleCenter) {
        privacyCircle = L.circle(
            [props.privacyCircleCenter.lat, props.privacyCircleCenter.lng],
            {
                radius: props.privacyCircleCenter.radiusMeters ?? 400,
                color: '#5B2D8E',
                fillColor: '#5B2D8E',
                fillOpacity: 0.14,
                weight: 1.5,
                dashArray: '4 4',
            },
        ).addTo(map);
    }

    if (secondaryMarker) {
        map.removeLayer(secondaryMarker);
        secondaryMarker = null;
    }

    if (props.secondaryPoint) {
        secondaryMarker = L.marker(
            [props.secondaryPoint.lat, props.secondaryPoint.lng],
            {
                icon: buildPinIcon(props.secondaryPoint.color ?? '#1E5B94', 'D'),
            },
        )
            .addTo(map)
            .bindPopup(props.secondaryPoint.label ?? 'Destino');
    }
}

function recenterMap() {
    if (!map) return;

    if (props.secondaryPoint) {
        const bounds = L.latLngBounds(
            [props.lat, props.lng],
            [props.secondaryPoint.lat, props.secondaryPoint.lng],
        );
        map.fitBounds(bounds.pad(0.25));
        return;
    }

    map.setView([props.lat, props.lng], Math.max(map.getZoom(), 13), { animate: true });
}

onMounted(() => {
    if (!mapEl.value) return;

    map = L.map(mapEl.value, {
        center: [props.lat, props.lng],
        zoom: 13,
        zoomControl: true,
        attributionControl: true,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    primaryMarker = L.marker([props.lat, props.lng], {
        draggable: props.interactive,
        icon: buildPinIcon(props.markerColor, 'P'),
    })
        .addTo(map)
        .bindPopup(props.markerLabel);

    if (props.interactive) {
        primaryMarker.on('dragend', () => {
            const pos = primaryMarker.getLatLng();
            const nextLat = Number(pos.lat.toFixed(6));
            const nextLng = Number(pos.lng.toFixed(6));
            emit('update:lat', nextLat);
            emit('update:lng', nextLng);
            emit('pick', { lat: nextLat, lng: nextLng });
        });

        map.on('click', (event) => {
            const nextLat = Number(event.latlng.lat.toFixed(6));
            const nextLng = Number(event.latlng.lng.toFixed(6));
            primaryMarker.setLatLng([nextLat, nextLng]);
            emit('update:lat', nextLat);
            emit('update:lng', nextLng);
            emit('pick', { lat: nextLat, lng: nextLng });
        });
    }

    syncLayers();

    if (props.secondaryPoint) {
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
        props.markerColor,
        props.markerLabel,
        props.secondaryPoint,
        props.privacyCircleCenter,
    ],
    () => {
        if (!map) return;
        syncLayers();
        if (!props.secondaryPoint) {
            map.panTo([props.lat, props.lng], { animate: true });
        }
    },
    { deep: true },
);

onBeforeUnmount(() => {
    if (map) {
        map.remove();
        map = null;
    }
});
</script>

<template>
    <div class="space-y-2">
        <div
            role="region"
            :aria-label="ariaLabel"
            class="relative overflow-hidden rounded-wego-card border border-line bg-surface shadow-wego-card"
        >
            <div ref="mapEl" :class="['z-0 w-full', heightClass]" />

            <!-- Floating subtle liquid-glass recenter control (>= 44x44 touch target) -->
            <button
                type="button"
                @click="recenterMap"
                aria-label="Centralizar mapa no ponto selecionado"
                title="Centralizar mapa"
                class="wego-glass-pill absolute right-3 top-3 z-[400] inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-2xl text-ink transition hover:border-primary/40 hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <Crosshair class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
            </button>

            <!-- Touch instruction badge -->
            <div
                v-if="interactive"
                class="wego-glass-surface pointer-events-none absolute bottom-3 left-3 right-14 z-[400] inline-flex max-w-fit items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold text-ink sm:right-auto"
            >
                <MapPin class="h-3.5 w-3.5 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
                <span class="truncate">Toque no mapa ou arraste o pino</span>
            </div>
        </div>

        <p v-if="interactive" class="wego-support text-xs">
            Dica de acessibilidade: você pode ajustar o ponto tocando no mapa, usando os atalhos de
            região ou digitando a referência nos campos abaixo.
        </p>
    </div>
</template>
