<script setup>
defineProps({
    label: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    interactive: {
        type: Boolean,
        default: true,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['click']);
</script>

<template>
    <button
        type="button"
        :disabled="disabled || !interactive"
        :aria-pressed="interactive ? active : undefined"
        @click="$emit('click')"
        class="inline-flex touch-manipulation items-center justify-center rounded-full border font-body font-semibold leading-none transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
        :class="[
            compact
                ? 'min-h-[28px] px-2.5 py-1 text-xs'
                : interactive
                  ? 'min-h-[44px] min-w-[44px] px-3.5 py-2 text-sm'
                  : 'min-h-[32px] px-3 py-1.5 text-xs',
            active
                ? 'border-primary bg-primary text-white shadow-wego-card'
                : 'border-line bg-pastel-lavender/60 text-ink hover:border-primary/40 hover:bg-pastel-lavender',
            interactive && !disabled ? 'cursor-pointer active:scale-95' : 'cursor-default',
            disabled ? 'border-line/70 bg-surface text-ink-soft/60 line-through opacity-60' : '',
        ]"
    >
        {{ label }}
    </button>
</template>
