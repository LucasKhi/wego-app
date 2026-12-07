<script setup>
import L from 'leaflet';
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
        default: 'h-56',
    },
    markerLabel: {
        type: String,
        default: 'Ponto selecionado',
    },
    markerColor: {
        type: String,
        default: '#0F766E',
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
            width:28px;height:28px;border-radius:9999px;
            background:${color};border:3px solid #ffffff;
            box-shadow:0 4px 10px rgba(15,23,42,0.28);
            color:#ffffff;font-size:11px;font-weight:700;
        ">${labelText}</div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 14],
    });
}

function syncLayers() {
    if (!map) return;

    if (primaryMarker) {
        primaryMarker.setLatLng([props.lat, props.lng]);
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
                color: '#0F766E',
                fillColor: '#14B8A6',
                fillOpacity: 0.16,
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
                icon: buildPinIcon(props.secondaryPoint.color ?? '#0284C7', 'D'),
            },
        )
            .addTo(map)
            .bindPopup(props.secondaryPoint.label ?? 'Destino');
    }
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
    () => [props.lat, props.lng, props.secondaryPoint, props.privacyCircleCenter],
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
    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 shadow-inner">
        <div ref="mapEl" :class="['w-full z-0', heightClass]" />
        <div
            v-if="interactive"
            class="pointer-events-none absolute bottom-2 left-2 z-[400] rounded-full bg-slate-900/80 px-2.5 py-1 text-[11px] font-medium text-white backdrop-blur"
        >
            Toque no mapa ou arraste o pino
        </div>
    </div>
</template>
