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
        class="flex min-h-[81px] w-full items-center gap-3 rounded-wego-card border border-line bg-wego-bg p-3.5 transition"
        :class="clickable ? 'cursor-pointer hover:border-primary/40 hover:shadow-wego-card active:scale-[0.995]' : ''"
    >
        <WeGoAvatar :name="name" :initials="initials" :tone="avatarTone" size="md" />

        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
                <p class="truncate font-body text-sm font-semibold text-ink">
                    {{ name }}
                </p>
                <span
                    v-if="rating !== null && rating !== ''"
                    class="inline-flex shrink-0 items-center gap-0.5 font-body text-xs font-semibold text-ink-soft"
                >
                    <Star class="h-3.5 w-3.5 fill-wego-star text-wego-star" />
                    {{ typeof rating === 'number' ? rating.toFixed(1).replace('.', ',') : rating }}
                </span>
            </div>

            <p v-if="meta" class="mt-0.5 truncate wego-support">
                {{ meta }}
            </p>

            <p
                v-if="routeSummary"
                class="mt-0.5 truncate font-body text-xs font-medium text-primary"
            >
                {{ routeSummary }}
            </p>
        </div>

        <slot name="trailing">
            <ChevronRight v-if="clickable" class="h-4 w-4 shrink-0 text-ink-soft" />
        </slot>
    </div>
</template>
