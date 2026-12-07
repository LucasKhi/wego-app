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
                wrap: 'bg-primary-tint border-primary/15 text-ink',
                iconWrap: 'text-primary',
                title: 'text-primary',
                icon: ShieldCheck,
            };
        case 'warn':
            return {
                wrap: 'bg-warn-tint border-warn/20 text-ink',
                iconWrap: 'text-warn',
                title: 'text-warn',
                icon: Info,
            };
        case 'danger':
            return {
                wrap: 'bg-danger-tint border-danger/20 text-ink',
                iconWrap: 'text-danger',
                title: 'text-danger',
                icon: AlertCircle,
            };
        case 'accent':
        default:
            return {
                wrap: 'bg-accent-tint border-accent/20 text-ink',
                iconWrap: 'text-accent-deep',
                title: 'text-accent-deep',
                icon: CheckCircle2,
            };
    }
});
</script>

<template>
    <div
        class="flex items-start gap-2.5 rounded-wego-card border px-3.5 py-3"
        :class="styles.wrap"
    >
        <slot name="icon">
            <component
                :is="styles.icon"
                class="mt-0.5 h-4 w-4 shrink-0"
                :class="styles.iconWrap"
                :stroke-width="2.2"
            />
        </slot>

        <div class="min-w-0 flex-1">
            <p v-if="title" class="font-body text-xs font-semibold" :class="styles.title">
                {{ title }}
            </p>
            <p v-if="description" class="mt-0.5 font-body text-xs leading-relaxed text-ink-soft">
                {{ description }}
            </p>
            <slot />
        </div>

        <slot name="trailing" />
    </div>
</template>
