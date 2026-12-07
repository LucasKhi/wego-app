<script setup>
defineProps({
    size: {
        type: String,
        default: 'md', // sm | md | lg
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
    showMark: {
        type: Boolean,
        default: true,
    },
});

const sizeClasses = {
    sm: { box: 'h-8 w-8 rounded-xl', text: 'text-lg' },
    md: { box: 'h-9 w-9 rounded-xl', text: 'text-xl' },
    lg: { box: 'h-11 w-11 rounded-2xl', text: 'text-3xl' },
};
</script>

<template>
    <span class="inline-flex items-center gap-2.5 select-none">
        <span
            v-if="showMark"
            class="inline-flex items-center justify-center bg-primary-tint shadow-wego-card"
            :class="sizeClasses[size].box"
            aria-hidden="true"
        >
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none">
                <path
                    d="M4 15.5C4 11.9 6.9 9 10.5 9H14"
                    stroke="#5B2D8E"
                    stroke-width="2.5"
                    stroke-linecap="round"
                />
                <circle cx="6.5" cy="16" r="2.2" fill="#5B2D8E" />
                <circle cx="17.5" cy="8.5" r="2.8" fill="#3FAE49" />
            </svg>
        </span>
        <span class="font-display font-extrabold tracking-tight" :class="sizeClasses[size].text">
            <span class="text-primary">We</span><span class="text-accent">Go</span>
        </span>
    </span>
</template>
