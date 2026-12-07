<script setup>
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import { ChevronRight, Star } from 'lucide-vue-next';

defineProps({
    name: {
        type: String,
        required: true,
    },
    initials: {
        type: String,
        default: '',
    },
    rating: {
        type: [Number, String],
        default: null,
    },
    meta: {
        type: String,
        default: '',
    },
    routeSummary: {
        type: String,
        default: '',
    },
    avatarTone: {
        type: String,
        default: 'primary',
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
        @keydown.space.prevent="clickable && $emit('click')"
        class="wego-card-calm flex min-h-[88px] w-full min-w-0 items-center gap-3.5 p-4 transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
        :class="
            clickable
                ? 'wego-interactive-lift cursor-pointer touch-manipulation hover:border-primary/40 hover:shadow-wego-glass active:scale-[0.99]'
                : ''
        "
    >
        <WeGoAvatar :name="name" :initials="initials" :tone="avatarTone" size="md" />

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <p class="truncate font-display text-base font-extrabold text-ink">
                    {{ name }}
                </p>
                <span
                    v-if="rating !== null && rating !== ''"
                    class="inline-flex shrink-0 items-center gap-1 rounded-full border border-warn/20 bg-pastel-butter px-2 py-0.5 font-body text-xs font-bold text-amber-900"
                >
                    <Star class="h-3.5 w-3.5 fill-wego-star text-wego-star" aria-hidden="true" />
                    {{ typeof rating === 'number' ? rating.toFixed(1).replace('.', ',') : rating }}
                </span>
            </div>

            <p v-if="meta" class="mt-0.5 truncate font-body text-wego-support text-ink-soft">
                {{ meta }}
            </p>

            <p
                v-if="routeSummary"
                class="mt-1 truncate font-body text-xs font-semibold text-primary-deep"
            >
                {{ routeSummary }}
            </p>
        </div>

        <slot name="trailing">
            <span
                v-if="clickable"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface text-ink-soft"
                aria-hidden="true"
            >
                <ChevronRight class="h-5 w-5" :stroke-width="2" />
            </span>
        </slot>
    </div>
</template>
