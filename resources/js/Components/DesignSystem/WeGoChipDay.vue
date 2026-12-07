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
});

defineEmits(['click']);
</script>

<template>
    <button
        type="button"
        :disabled="disabled || !interactive"
        @click="$emit('click')"
        class="inline-flex h-[29px] items-center justify-center rounded-full px-3 py-[7px] font-body text-xs font-semibold leading-none transition"
        :class="[
            active
                ? 'bg-primary text-white shadow-wego-card'
                : 'bg-surface text-ink-soft',
            interactive && !disabled
                ? 'cursor-pointer hover:ring-2 hover:ring-primary/20 active:scale-95'
                : 'cursor-default',
            disabled ? 'opacity-45 line-through' : '',
        ]"
    >
        {{ label }}
    </button>
</template>
