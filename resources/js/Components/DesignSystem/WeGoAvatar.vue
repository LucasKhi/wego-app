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
        default: 'primary', // primary | accent | warn | sky
        validator: (value) => ['primary', 'accent', 'warn', 'sky'].includes(value),
    },
    size: {
        type: String,
        default: 'md', // sm (40px) | md (48px tactile) | lg (56px)
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
    shape: {
        type: String,
        default: 'rounded', // rounded (rounded-xl) | circle (rounded-full)
        validator: (value) => ['rounded', 'circle'].includes(value),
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
    primary: 'border-primary/15 bg-pastel-lavender text-primary-deep',
    accent: 'border-accent-deep/15 bg-pastel-sage text-accent-deep',
    warn: 'border-warn/20 bg-pastel-butter text-amber-900',
    sky: 'border-sky-ink/15 bg-pastel-sky text-sky-ink',
};

const sizeClasses = {
    sm: 'h-10 w-10 text-xs',
    md: 'h-12 w-12 text-sm',
    lg: 'h-14 w-14 text-base',
};
const shapeClasses = {
    rounded: 'rounded-xl',
    circle: 'rounded-full',
};
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center border font-display font-extrabold select-none shadow-sm"
        :class="[toneClasses[tone], sizeClasses[size], shapeClasses[shape]]"
        :aria-label="name || computedInitials"
    >
        {{ computedInitials }}
    </span>
</template>
