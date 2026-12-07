<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'primary', // primary | secondary | dashed | danger | ghost
        validator: (value) => ['primary', 'secondary', 'dashed', 'danger', 'ghost'].includes(value),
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

const variantClasses = computed(() => {
    switch (props.variant) {
        case 'secondary':
            return 'h-[46px] border-[1.5px] border-primary bg-wego-bg text-primary hover:bg-primary-tint active:scale-[0.99]';
        case 'dashed':
            return 'h-[46px] border-[1.5px] border-dashed border-line bg-wego-bg text-primary hover:border-primary hover:bg-primary-tint/60';
        case 'danger':
            return 'h-[46px] border border-danger/20 bg-danger-tint text-danger hover:bg-danger/15';
        case 'ghost':
            return 'h-10 bg-transparent text-primary hover:bg-primary-tint';
        case 'primary':
        default:
            return 'h-12 bg-primary text-white shadow-wego-card hover:bg-primary-deep active:scale-[0.99]';
    }
});
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        class="inline-flex items-center justify-center gap-2 rounded-wego-btn px-6 font-body text-wego-button transition focus:outline-none focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed disabled:opacity-55"
        :class="[variantClasses, block ? 'w-full' : '']"
    >
        <span
            v-if="loading"
            class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent"
            aria-hidden="true"
        />
        <slot />
    </button>
</template>
