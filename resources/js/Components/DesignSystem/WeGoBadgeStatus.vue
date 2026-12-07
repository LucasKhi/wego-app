<script setup>
import { CheckCircle2, Clock3, ShieldCheck, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    tone: {
        type: String,
        default: 'confirmado', // confirmado | pendente | cancelado | info
        validator: (value) => ['confirmado', 'pendente', 'cancelado', 'info'].includes(value),
    },
    label: {
        type: String,
        default: '',
    },
});

const config = computed(() => {
    switch (props.tone) {
        case 'pendente':
            return {
                classes: 'border-warn/30 bg-warn-tint text-amber-900',
                icon: Clock3,
                defaultLabel: 'Aguardando aceite',
            };
        case 'cancelado':
            return {
                classes: 'border-danger/30 bg-danger-tint text-danger',
                icon: XCircle,
                defaultLabel: 'Cancelado',
            };
        case 'info':
            return {
                classes: 'border-primary/25 bg-primary-tint text-primary-deep',
                icon: ShieldCheck,
                defaultLabel: 'Informativo',
            };
        case 'confirmado':
        default:
            return {
                classes: 'border-accent/30 bg-accent-tint text-accent-deep',
                icon: CheckCircle2,
                defaultLabel: 'Confirmado',
            };
    }
});
</script>

<template>
    <span
        class="inline-flex h-[25px] items-center gap-1.5 rounded-full border px-2.5 py-1 font-body text-[11px] font-semibold leading-none transition-colors"
        :class="config.classes"
    >
        <component :is="config.icon" class="h-3.5 w-3.5 shrink-0" :stroke-width="2.2" aria-hidden="true" />
        <span>{{ label || config.defaultLabel }}</span>
    </span>
</template>
