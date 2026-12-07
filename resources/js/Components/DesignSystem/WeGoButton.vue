<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'primary', // primary | secondary | dashed | danger | ghost | accent | glass
        validator: (value) =>
            ['primary', 'secondary', 'dashed', 'danger', 'ghost', 'accent', 'glass'].includes(
                value,
            ),
    },
    size: {
        type: String,
        default: 'md', // sm (44px) | md (48px) | lg (52px)
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
    type: {
        type: String,
        default: 'button',
    },
    block: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'sm':
            return 'min-h-[44px] px-4 text-sm';
        case 'lg':
            return 'min-h-[52px] px-7 text-base';
        case 'md':
        default:
            return 'min-h-[48px] px-6 text-wego-button';
    }
});

const variantClasses = computed(() => {
    switch (props.variant) {
        case 'secondary':
            return 'border-[1.5px] border-primary/80 bg-white/95 text-primary-deep hover:bg-pastel-lavender hover:border-primary active:scale-[0.985] focus-visible:ring-primary/50';
        case 'dashed':
            return 'border-[1.5px] border-dashed border-primary/45 bg-white/90 text-primary-deep hover:border-primary hover:bg-pastel-lavender/70 active:scale-[0.985] focus-visible:ring-primary/50';
        case 'danger':
            return 'border border-danger/30 bg-pastel-rose text-danger hover:bg-danger hover:text-white hover:border-danger active:scale-[0.985] focus-visible:ring-danger/50';
        case 'ghost':
            return 'bg-transparent text-primary-deep hover:bg-pastel-lavender/80 active:scale-[0.985] focus-visible:ring-primary/50';
        case 'accent':
            return 'bg-accent-deep text-white shadow-wego-card hover:bg-accent active:scale-[0.985] focus-visible:ring-accent-deep/50';
        case 'glass':
            return 'wego-glass-pill text-ink hover:border-primary/40 hover:text-primary-deep active:scale-[0.985] focus-visible:ring-primary/50';
        case 'primary':
        default:
            return 'bg-primary text-white shadow-wego-card hover:bg-primary-deep hover:shadow-md active:scale-[0.985] focus-visible:ring-primary/50';
    }
});
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        :aria-busy="loading || undefined"
        class="inline-flex touch-manipulation items-center justify-center gap-2 rounded-wego-btn font-body font-semibold transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-55"
        :class="[sizeClasses, variantClasses, block ? 'w-full' : '']"
    >
        <span
            v-if="loading"
            class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent"
            aria-hidden="true"
        />
        <slot />
    </button>
</template>
