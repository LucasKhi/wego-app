<script setup>
import { CheckCircle2, Clock3, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    tone: {
        type: String,
        default: 'confirmado', // confirmado | pendente | cancelado
        validator: (value) => ['confirmado', 'pendente', 'cancelado'].includes(value),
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
                classes: 'bg-warn-tint text-warn',
                icon: Clock3,
                defaultLabel: 'Aguardando aceite',
            };
        case 'cancelado':
            return {
                classes: 'bg-danger-tint text-danger',
                icon: XCircle,
                defaultLabel: 'Cancelado',
            };
        case 'confirmado':
        default:
            return {
                classes: 'bg-accent-tint text-accent-deep',
                icon: CheckCircle2,
                defaultLabel: 'Confirmado',
            };
    }
});
</script>

<template>
    <span
        class="inline-flex h-[23px] items-center gap-[5px] rounded-full px-2.5 py-[5px] font-body text-[11px] font-semibold leading-none"
        :class="config.classes"
    >
        <component :is="config.icon" class="h-3.5 w-3.5 shrink-0" :stroke-width="2.2" />
        <span>{{ label || config.defaultLabel }}</span>
    </span>
</template>
