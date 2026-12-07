<script setup>
import { Briefcase, ChevronRight, Home, Route } from 'lucide-vue-next';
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
        default: 'home', // home | work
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
</script>

<template>
    <div
        :role="clickable ? 'button' : undefined"
        :tabindex="clickable ? 0 : undefined"
        @click="clickable && $emit('click')"
        @keydown.enter="clickable && $emit('click')"
        @keydown.space.prevent="clickable && $emit('click')"
        class="flex min-h-[70px] w-full items-center gap-3 rounded-wego-card border border-line bg-wego-bg p-3.5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
        :class="
            clickable
                ? 'cursor-pointer hover:border-primary/40 hover:shadow-wego-card active:scale-[0.995]'
                : ''
        "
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
            <div v-if="hasDetourBadge" class="mt-1.5">
                <span
                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                    :class="
                        numericDetour > 0
                            ? 'bg-accent-tint text-accent-deep'
                            : 'border border-line bg-surface text-ink-soft'
                    "
                >
                    <Route class="h-3 w-3 shrink-0" :stroke-width="2" />
                    {{ detourLabel }}
                </span>
            </div>
        </div>

        <slot name="trailing">
            <ChevronRight v-if="clickable" class="h-4 w-4 shrink-0 text-ink-soft" />
        </slot>
    </div>
</template>
