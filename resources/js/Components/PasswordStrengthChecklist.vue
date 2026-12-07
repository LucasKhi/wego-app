<script setup>
import { computed } from 'vue';
import { CheckCircle2, Circle } from 'lucide-vue-next';
import { evaluatePassword } from '@/utils/passwordPolicy';

const props = defineProps({
    password: {
        type: String,
        default: '',
    },
    id: {
        type: String,
        default: undefined,
    },
});

const evaluation = computed(() => evaluatePassword(props.password));

const badgeClasses = computed(() => {
    switch (evaluation.value.strength) {
        case 'weak':
            return 'bg-danger-tint text-danger';
        case 'fair':
            return 'bg-warn-tint text-warn';
        case 'good':
            return 'bg-primary-tint text-primary';
        case 'strong':
            return 'bg-accent-tint text-accent-deep';
        default:
            return 'bg-surface text-ink-soft';
    }
});

const barSegmentColor = (index) => {
    if (index > evaluation.value.passedCount) {
        return 'bg-line';
    }

    switch (evaluation.value.strength) {
        case 'weak':
            return 'bg-danger';
        case 'fair':
            return 'bg-warn';
        case 'good':
            return 'bg-primary';
        case 'strong':
            return 'bg-accent';
        default:
            return 'bg-line';
    }
};
</script>

<template>
    <div
        :id="id"
        class="mt-2.5 rounded-wego-input border border-line bg-surface/80 p-3.5"
        aria-live="polite"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold text-ink">
                Requisitos da senha
                <span class="font-normal text-ink-soft">
                    ({{ evaluation.passedCount }}/{{ evaluation.totalCount }})
                </span>
            </span>

            <span
                v-if="evaluation.strengthLabel"
                class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold transition-colors"
                :class="badgeClasses"
            >
                {{ evaluation.strengthLabel }}
            </span>
        </div>

        <div
            class="mt-2 grid grid-cols-5 gap-1.5"
            role="progressbar"
            :aria-valuenow="evaluation.passedCount"
            aria-valuemin="0"
            :aria-valuemax="evaluation.totalCount"
            aria-label="Força da senha"
        >
            <div
                v-for="segment in evaluation.totalCount"
                :key="segment"
                class="h-1.5 rounded-full transition-colors duration-200"
                :class="barSegmentColor(segment)"
            />
        </div>

        <ul class="mt-2.5 space-y-1.5">
            <li
                v-for="item in evaluation.checks"
                :key="item.key"
                class="flex items-center gap-2 text-xs transition-colors"
                :class="item.passed ? 'font-medium text-accent-deep' : 'text-ink-soft'"
            >
                <CheckCircle2
                    v-if="item.passed"
                    class="h-3.5 w-3.5 shrink-0 text-accent"
                    aria-hidden="true"
                />
                <Circle
                    v-else
                    class="h-3.5 w-3.5 shrink-0 text-ink-soft/50"
                    aria-hidden="true"
                />
                <span>{{ item.label }}</span>
            </li>
        </ul>
    </div>
</template>
