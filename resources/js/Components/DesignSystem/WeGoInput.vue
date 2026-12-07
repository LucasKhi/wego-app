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
    inputmode: {
        type: String,
        default: undefined,
    },
    autocomplete: {
        type: String,
        default: undefined,
    },
    required: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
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
        ? 'border-danger bg-pastel-rose/35 focus:border-danger focus-visible:ring-danger/30'
        : 'border-line bg-white/95 hover:border-primary/45 focus:border-primary focus:bg-white focus-visible:ring-primary/25',
);
</script>

<template>
    <div class="flex min-w-0 flex-col gap-1.5">
        <label v-if="label" :for="id" class="font-body text-wego-label font-semibold text-ink">
            {{ label }}
            <span v-if="required" class="ml-0.5 text-danger" aria-hidden="true">*</span>
        </label>

        <div class="relative min-w-0">
            <textarea
                v-if="multiline"
                :id="id"
                :rows="rows"
                :value="modelValue"
                :placeholder="placeholder"
                :inputmode="inputmode"
                :autocomplete="autocomplete"
                :required="required"
                :disabled="disabled"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="describedById"
                v-bind="$attrs"
                @input="$emit('update:modelValue', $event.target.value)"
                class="min-h-[96px] w-full rounded-wego-input border px-4 py-3 font-body text-base text-ink placeholder:text-ink-soft/75 transition-colors duration-150 focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:bg-surface disabled:opacity-70"
                :class="fieldStateClasses"
            />

            <input
                v-else
                :id="id"
                :type="type"
                :value="modelValue"
                :placeholder="placeholder"
                :inputmode="inputmode"
                :autocomplete="autocomplete"
                :required="required"
                :disabled="disabled"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="describedById"
                v-bind="$attrs"
                @input="$emit('update:modelValue', $event.target.value)"
                class="min-h-[48px] w-full rounded-wego-input border px-4 py-2.5 font-body text-base text-ink placeholder:text-ink-soft/75 transition-colors duration-150 focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:bg-surface disabled:opacity-70"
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
