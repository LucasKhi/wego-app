<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: {
        type: String,
        default: '',
    },
    initials: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'primary', // primary | accent | warn
        validator: (value) => ['primary', 'accent', 'warn'].includes(value),
    },
    size: {
        type: String,
        default: 'md', // sm (32px) | md (44px spec) | lg (56px)
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
});

const computedInitials = computed(() => {
    if (props.initials) return props.initials.slice(0, 2).toUpperCase();
    const parts = props.name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'WG';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
});

const toneClasses = {
    primary: 'bg-primary-tint text-primary',
    accent: 'bg-accent-tint text-accent-deep',
    warn: 'bg-warn-tint text-warn',
};

const sizeClasses = {
    sm: 'h-8 w-8 text-xs',
    md: 'h-11 w-11 text-sm',
    lg: 'h-14 w-14 text-base',
};
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center rounded-full font-display font-extrabold select-none"
        :class="[toneClasses[tone], sizeClasses[size]]"
        :aria-label="name || computedInitials"
    >
        {{ computedInitials }}
    </span>
</template>
