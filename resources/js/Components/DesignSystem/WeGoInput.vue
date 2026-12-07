<script setup>
defineOptions({
    inheritAttrs: false,
});

defineProps({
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
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label v-if="label" :for="id" class="wego-label">
            {{ label }}
        </label>

        <div class="relative">
            <textarea
                v-if="multiline"
                :id="id"
                :rows="rows"
                :value="modelValue"
                :placeholder="placeholder"
                v-bind="$attrs"
                @input="$emit('update:modelValue', $event.target.value)"
                class="w-full rounded-wego-input border bg-surface px-3.5 py-[13px] font-body text-wego-body text-ink placeholder:text-ink-soft/70 transition focus:bg-wego-bg focus:outline-none focus:ring-2 focus:ring-primary/20"
                :class="error ? 'border-danger focus:border-danger' : 'border-line focus:border-primary'"
            />

            <input
                v-else
                :id="id"
                :type="type"
                :value="modelValue"
                :placeholder="placeholder"
                v-bind="$attrs"
                @input="$emit('update:modelValue', $event.target.value)"
                class="h-[43px] w-full rounded-wego-input border bg-surface px-3.5 py-[13px] font-body text-wego-body text-ink placeholder:text-ink-soft/70 transition focus:bg-wego-bg focus:outline-none focus:ring-2 focus:ring-primary/20"
                :class="error ? 'border-danger focus:border-danger' : 'border-line focus:border-primary'"
            />
        </div>

        <p v-if="error" class="font-body text-wego-support font-medium text-danger">
            {{ error }}
        </p>
        <p v-else-if="hint" class="wego-support">
            {{ hint }}
        </p>
    </div>
</template>
