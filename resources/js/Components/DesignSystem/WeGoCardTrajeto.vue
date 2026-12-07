<script setup>
import { Briefcase, ChevronRight, Home } from 'lucide-vue-next';

defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    iconType: {
        type: String,
        default: 'home', // home | work
    },
    clickable: {
        type: Boolean,
        default: true,
    },
});

defineEmits(['click']);
</script>

<template>
    <div
        :role="clickable ? 'button' : undefined"
        :tabindex="clickable ? 0 : undefined"
        @click="clickable && $emit('click')"
        @keydown.enter="clickable && $emit('click')"
        class="flex min-h-[70px] w-full items-center gap-3 rounded-wego-card border border-line bg-wego-bg p-3.5 transition"
        :class="clickable ? 'cursor-pointer hover:border-primary/40 hover:shadow-wego-card active:scale-[0.995]' : ''"
    >
        <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-tint text-primary"
        >
            <slot name="icon">
                <Briefcase v-if="iconType === 'work'" class="h-5 w-5" :stroke-width="2" />
                <Home v-else class="h-5 w-5" :stroke-width="2" />
            </slot>
        </div>

        <div class="min-w-0 flex-1">
            <p class="truncate font-body text-sm font-semibold text-ink">
                {{ title }}
            </p>
            <p v-if="subtitle" class="mt-0.5 truncate wego-support">
                {{ subtitle }}
            </p>
        </div>

        <slot name="trailing">
            <ChevronRight v-if="clickable" class="h-4 w-4 shrink-0 text-ink-soft" />
        </slot>
    </div>
</template>
