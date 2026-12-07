<script setup>
import { AlertCircle, CheckCircle2, Compass, Info, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    tone: {
        type: String,
        default: 'accent', // accent | primary | warn | danger | sky
        validator: (value) => ['accent', 'primary', 'warn', 'danger', 'sky'].includes(value),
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
                wrap: 'bg-pastel-lavender border-primary/20 text-ink',
                iconTile: 'bg-white/85 text-primary border-primary/15',
                title: 'text-primary-deep',
                icon: ShieldCheck,
                role: 'status',
            };
        case 'sky':
            return {
                wrap: 'bg-pastel-sky border-sky-ink/20 text-ink',
                iconTile: 'bg-white/85 text-sky-ink border-sky-ink/15',
                title: 'text-sky-ink',
                icon: Compass,
                role: 'status',
            };
        case 'warn':
            return {
                wrap: 'bg-pastel-butter border-warn/25 text-ink',
                iconTile: 'bg-white/85 text-warn border-warn/15',
                title: 'text-amber-900',
                icon: Info,
                role: 'status',
            };
        case 'danger':
            return {
                wrap: 'bg-pastel-rose border-danger/25 text-ink',
                iconTile: 'bg-white/85 text-danger border-danger/15',
                title: 'text-danger',
                icon: AlertCircle,
                role: 'alert',
            };
        case 'accent':
        default:
            return {
                wrap: 'bg-pastel-sage border-accent-deep/20 text-ink',
                iconTile: 'bg-white/85 text-accent-deep border-accent-deep/15',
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
        class="flex min-w-0 items-start gap-3.5 rounded-wego-card border px-4 py-3.5 shadow-wego-card transition-colors duration-150"
        :class="styles.wrap"
    >
        <div
            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
            :class="styles.iconTile"
            aria-hidden="true"
        >
            <slot name="icon">
                <component :is="styles.icon" class="h-6 w-6" :stroke-width="2" />
            </slot>
        </div>

        <div class="min-w-0 flex-1 py-0.5">
            <p
                v-if="title"
                class="font-display text-sm font-extrabold leading-snug"
                :class="styles.title"
            >
                {{ title }}
            </p>
            <p
                v-if="description"
                class="wego-prose font-body text-wego-support leading-relaxed text-ink"
                :class="{ 'mt-0.5': title }"
            >
                {{ description }}
            </p>
            <slot />
        </div>

        <slot name="trailing" />
    </div>
</template>
