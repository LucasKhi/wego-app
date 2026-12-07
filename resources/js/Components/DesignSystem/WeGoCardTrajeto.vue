<script setup>
import { Briefcase, Car, ChevronRight, Home, Route, UserRound } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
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
        default: 'home', // home | work | driver | passenger
    },
    tone: {
        type: String,
        default: 'lavender', // lavender | sky | sage | butter
        validator: (value) => ['lavender', 'sky', 'sage', 'butter'].includes(value),
    },
    clickable: {
        type: Boolean,
        default: true,
    },
    detourRadiusKm: {
        type: Number,
        default: null,
    },
});

defineEmits(['click']);

const hasDetourBadge = computed(
    () =>
        props.detourRadiusKm !== null &&
        props.detourRadiusKm !== undefined &&
        !Number.isNaN(Number(props.detourRadiusKm)),
);

const numericDetour = computed(() => Number(props.detourRadiusKm ?? 0));

const detourLabel = computed(() => {
    if (numericDetour.value <= 0) {
        return 'Sem desvio extra';
    }

    const formatted = numericDetour.value.toLocaleString('pt-BR', {
        minimumFractionDigits: Number.isInteger(numericDetour.value) ? 0 : 1,
        maximumFractionDigits: 1,
    });

    return `Desvio máx. ${formatted} km`;
});

const iconTileClasses = computed(() => {
    switch (props.tone) {
        case 'sky':
            return 'border-sky-ink/15 bg-pastel-sky text-sky-ink';
        case 'sage':
            return 'border-accent-deep/15 bg-pastel-sage text-accent-deep';
        case 'butter':
            return 'border-warn/20 bg-pastel-butter text-amber-900';
        case 'lavender':
        default:
            return 'border-primary/15 bg-pastel-lavender text-primary';
    }
});
</script>

<template>
    <div
        :role="clickable ? 'button' : undefined"
        :tabindex="clickable ? 0 : undefined"
        @click="clickable && $emit('click')"
        @keydown.enter="clickable && $emit('click')"
        @keydown.space.prevent="clickable && $emit('click')"
        class="wego-card-calm flex min-h-[80px] w-full min-w-0 items-center gap-3.5 p-4 transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
        :class="
            clickable
                ? 'wego-interactive-lift cursor-pointer touch-manipulation hover:border-primary/40 hover:shadow-wego-glass active:scale-[0.99]'
                : ''
        "
    >
        <div
            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
            :class="iconTileClasses"
            aria-hidden="true"
        >
            <slot name="icon">
                <Briefcase v-if="iconType === 'work'" class="h-6 w-6" :stroke-width="2" />
                <Car v-else-if="iconType === 'driver'" class="h-6 w-6" :stroke-width="2" />
                <UserRound v-else-if="iconType === 'passenger'" class="h-6 w-6" :stroke-width="2" />
                <Home v-else class="h-6 w-6" :stroke-width="2" />
            </slot>
        </div>

        <div class="min-w-0 flex-1">
            <p class="truncate font-display text-base font-extrabold text-ink">
                {{ title }}
            </p>
            <p v-if="subtitle" class="mt-0.5 truncate font-body text-wego-support text-ink-soft">
                {{ subtitle }}
            </p>
            <div v-if="hasDetourBadge" class="mt-2">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                    :class="
                        numericDetour > 0
                            ? 'border-warn/25 bg-pastel-butter text-amber-900'
                            : 'border-line bg-surface text-ink-soft'
                    "
                >
                    <Route class="h-3.5 w-3.5 shrink-0" :stroke-width="2" aria-hidden="true" />
                    {{ detourLabel }}
                </span>
            </div>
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
