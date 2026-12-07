<script setup>
import { Car, CheckCircle2, Clock3, ShieldCheck, UserRound, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    tone: {
        type: String,
        default: 'confirmado', // confirmado | pendente | cancelado | info | motorista | passageiro | neutro
        validator: (value) =>
            [
                'confirmado',
                'pendente',
                'cancelado',
                'info',
                'motorista',
                'passageiro',
                'neutro',
            ].includes(value),
    },
    label: {
        type: String,
        default: '',
    },
    size: {
        type: String,
        default: 'md', // sm | md
        validator: (value) => ['sm', 'md'].includes(value),
    },
});

const config = computed(() => {
    switch (props.tone) {
        case 'pendente':
            return {
                classes: 'border-warn/25 bg-pastel-butter text-amber-900',
                icon: Clock3,
                defaultLabel: 'Aguardando aceite',
            };
        case 'cancelado':
            return {
                classes: 'border-danger/25 bg-pastel-rose text-danger',
                icon: XCircle,
                defaultLabel: 'Cancelado',
            };
        case 'info':
            return {
                classes: 'border-primary/20 bg-pastel-lavender text-primary-deep',
                icon: ShieldCheck,
                defaultLabel: 'Informativo',
            };
        case 'motorista':
            return {
                classes: 'border-primary/20 bg-pastel-lavender text-primary-deep',
                icon: Car,
                defaultLabel: 'Motorista',
            };
        case 'passageiro':
            return {
                classes: 'border-sky-ink/20 bg-pastel-sky text-sky-ink',
                icon: UserRound,
                defaultLabel: 'Passageiro',
            };
        case 'neutro':
            return {
                classes: 'border-line bg-surface text-ink-soft',
                icon: Clock3,
                defaultLabel: 'Inativo',
            };
        case 'confirmado':
        default:
            return {
                classes: 'border-accent-deep/25 bg-pastel-sage text-accent-deep',
                icon: CheckCircle2,
                defaultLabel: 'Confirmado',
            };
    }
});

const sizeClasses = computed(() =>
    props.size === 'sm'
        ? 'min-h-[24px] gap-1 px-2.5 py-0.5 text-[11px]'
        : 'min-h-[28px] gap-1.5 px-3 py-1 text-xs',
);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center rounded-full border font-body font-semibold leading-none transition-colors"
        :class="[config.classes, sizeClasses]"
    >
        <component
            :is="config.icon"
            :class="size === 'sm' ? 'h-3.5 w-3.5' : 'h-4 w-4'"
            class="shrink-0"
            :stroke-width="2"
            aria-hidden="true"
        />
        <span>{{ label || config.defaultLabel }}</span>
    </span>
</template>
