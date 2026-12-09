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
    sm: { box: 'h-9 w-9 rounded-xl', svg: 'h-5 w-5', text: 'text-lg' },
    md: { box: 'h-10 w-10 rounded-xl', svg: 'h-6 w-6', text: 'text-xl' },
    lg: { box: 'h-12 w-12 rounded-2xl', svg: 'h-7 w-7', text: 'text-3xl' },
};
</script>

<template>
    <span class="inline-flex items-center gap-2.5 select-none">
        <span
            v-if="showMark"
            class="inline-flex shrink-0 items-center justify-center border border-primary/10 bg-pastel-lavender shadow-wego-card"
            :class="sizeClasses[size].box"
            aria-hidden="true"
        >
            <svg viewBox="0 0 24 24" :class="sizeClasses[size].svg" fill="none">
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
            <span class="text-primary">We</span><span class="text-accent-deep">Go</span>
        </span>
    </span>
</template>
