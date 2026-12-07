<script setup>
import { AlertCircle, CheckCircle2, Info, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    tone: {
        type: String,
        default: 'accent', // accent | primary | warn | danger
        validator: (value) => ['accent', 'primary', 'warn', 'danger'].includes(value),
    },
    title: {
        type: String,
        default: '',
    },
    description: {
        type: String,
        default: '',
    },
});

const styles = computed(() => {
    switch (props.tone) {
        case 'primary':
            return {
                wrap: 'bg-primary-tint border-primary/25 text-ink',
                iconWrap: 'text-primary',
                title: 'text-primary-deep',
                icon: ShieldCheck,
                role: 'status',
            };
        case 'warn':
            return {
                wrap: 'bg-warn-tint border-warn/30 text-ink',
                iconWrap: 'text-warn',
                title: 'text-amber-900',
                icon: Info,
                role: 'status',
            };
        case 'danger':
            return {
                wrap: 'bg-danger-tint border-danger/30 text-ink',
                iconWrap: 'text-danger',
                title: 'text-danger',
                icon: AlertCircle,
                role: 'alert',
            };
        case 'accent':
        default:
            return {
                wrap: 'bg-accent-tint border-accent/30 text-ink',
                iconWrap: 'text-accent-deep',
                title: 'text-accent-deep',
                icon: CheckCircle2,
                role: 'status',
            };
    }
});
</script>

<template>
    <div
        :role="styles.role"
        class="flex items-start gap-3 rounded-wego-card border px-4 py-3 shadow-wego-card transition-colors duration-150"
        :class="styles.wrap"
    >
        <slot name="icon">
            <component
                :is="styles.icon"
                class="mt-0.5 h-4 w-4 shrink-0"
                :class="styles.iconWrap"
                :stroke-width="2.2"
                aria-hidden="true"
            />
        </slot>

        <div class="min-w-0 flex-1">
            <p v-if="title" class="font-body text-xs font-bold leading-snug" :class="styles.title">
                {{ title }}
            </p>
            <p
                v-if="description"
                class="font-body text-xs leading-relaxed text-ink/90"
                :class="{ 'mt-0.5': title }"
            >
                {{ description }}
            </p>
            <slot />
        </div>

        <slot name="trailing" />
    </div>
</template>
