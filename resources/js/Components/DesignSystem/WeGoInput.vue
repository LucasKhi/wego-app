<script setup>
import { computed } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    id: {
        type: String,
        default: undefined,
    },
    label: {
        type: String,
        default: '',
    },
    type: {
        type: String,
        default: 'text',
    },
    placeholder: {
        type: String,
        default: '',
    },
    error: {
        type: String,
        default: '',
    },
    hint: {
        type: String,
        default: '',
    },
    multiline: {
        type: Boolean,
        default: false,
    },
    rows: {
        type: Number,
        default: 3,
    },
});

defineEmits(['update:modelValue']);

const describedById = computed(() => {
    if (!props.id) {
        return undefined;
    }
    if (props.error) {
        return `${props.id}-error`;
    }
    if (props.hint) {
        return `${props.id}-hint`;
    }
    return undefined;
});

const fieldStateClasses = computed(() =>
    props.error
        ? 'border-danger bg-danger-tint/20 focus:border-danger focus-visible:ring-danger/30'
        : 'border-line hover:border-primary/40 focus:border-primary focus-visible:ring-primary/25',
);
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label v-if="label" :for="id" class="font-body text-xs font-semibold text-ink">
            {{ label }}
        </label>

        <div class="relative">
            <textarea
                v-if="multiline"
                :id="id"
                :rows="rows"
                :value="modelValue"
                :placeholder="placeholder"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="describedById"
                v-bind="$attrs"
                @input="$emit('update:modelValue', $event.target.value)"
                class="w-full rounded-wego-input border bg-surface px-3.5 py-[12px] font-body text-wego-body text-ink placeholder:text-ink-soft/80 transition-colors duration-150 focus:bg-wego-bg focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:bg-surface/60 disabled:opacity-65"
                :class="fieldStateClasses"
            />

            <input
                v-else
                :id="id"
                :type="type"
                :value="modelValue"
                :placeholder="placeholder"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="describedById"
                v-bind="$attrs"
                @input="$emit('update:modelValue', $event.target.value)"
                class="h-[44px] w-full rounded-wego-input border bg-surface px-3.5 py-2.5 font-body text-wego-body text-ink placeholder:text-ink-soft/80 transition-colors duration-150 focus:bg-wego-bg focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:bg-surface/60 disabled:opacity-65"
                :class="fieldStateClasses"
            />
        </div>

        <p
            v-if="error"
            :id="id ? `${id}-error` : undefined"
            role="alert"
            class="font-body text-wego-support font-semibold text-danger"
        >
            {{ error }}
        </p>
        <p
            v-else-if="hint"
            :id="id ? `${id}-hint` : undefined"
            class="font-body text-wego-support text-ink-soft"
        >
            {{ hint }}
        </p>
    </div>
</template>
