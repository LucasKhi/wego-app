<script setup>
import { evaluatePassword } from '@/utils/passwordPolicy';
import { CheckCircle2, Circle, Shield, ShieldAlert, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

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

const badgeMeta = computed(() => {
    switch (evaluation.value.strength) {
        case 'weak':
            return {
                classes: 'border-danger/25 bg-pastel-rose text-danger',
                icon: ShieldAlert,
            };
        case 'fair':
            return {
                classes: 'border-warn/25 bg-pastel-butter text-amber-900',
                icon: Shield,
            };
        case 'good':
            return {
                classes: 'border-primary/20 bg-pastel-lavender text-primary-deep',
                icon: Shield,
            };
        case 'strong':
            return {
                classes: 'border-accent-deep/25 bg-pastel-sage text-accent-deep',
                icon: ShieldCheck,
            };
        default:
            return {
                classes: 'border-line bg-surface text-ink-soft',
                icon: Shield,
            };
    }
});

const barSegmentColor = (index) => {
    if (index > evaluation.value.passedCount) {
        return 'bg-line/90';
    }

    switch (evaluation.value.strength) {
        case 'weak':
            return 'bg-danger/75';
        case 'fair':
            return 'bg-warn/80';
        case 'good':
            return 'bg-primary';
        case 'strong':
            return 'bg-accent';
        default:
            return 'bg-line/90';
    }
};
</script>

<template>
    <div
        :id="id"
        class="mt-3 rounded-wego-card border border-line bg-canvas/85 p-4"
        aria-live="polite"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="font-body text-wego-label font-semibold text-ink">
                Requisitos da senha
                <span class="font-normal text-ink-soft">
                    ({{ evaluation.passedCount }}/{{ evaluation.totalCount }})
                </span>
            </span>

            <span
                v-if="evaluation.strengthLabel"
                class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 font-body text-xs font-semibold transition-colors"
                :class="badgeMeta.classes"
            >
                <component
                    :is="badgeMeta.icon"
                    class="h-3.5 w-3.5 shrink-0"
                    :stroke-width="2"
                    aria-hidden="true"
                />
                <span>{{ evaluation.strengthLabel }}</span>
            </span>
        </div>

        <div
            class="mt-3 grid grid-cols-5 gap-1.5"
            role="progressbar"
            :aria-valuenow="evaluation.passedCount"
            aria-valuemin="0"
            :aria-valuemax="evaluation.totalCount"
            aria-label="Força da senha"
        >
            <div
                v-for="segment in evaluation.totalCount"
                :key="segment"
                class="h-2 rounded-full transition-colors duration-200"
                :class="barSegmentColor(segment)"
            />
        </div>

        <ul class="mt-3 space-y-2">
            <li
                v-for="item in evaluation.checks"
                :key="item.key"
                class="flex items-start gap-2.5 font-body text-wego-support leading-snug transition-colors"
                :class="item.passed ? 'font-semibold text-accent-deep' : 'text-ink-soft'"
            >
                <CheckCircle2
                    v-if="item.passed"
                    class="mt-0.5 h-4 w-4 shrink-0 text-accent-deep"
                    :stroke-width="2.2"
                    aria-hidden="true"
                />
                <Circle
                    v-else
                    class="mt-0.5 h-4 w-4 shrink-0 text-ink-soft/45"
                    :stroke-width="2"
                    aria-hidden="true"
                />
                <span>{{ item.label }}</span>
            </li>
        </ul>
    </div>
</template>
