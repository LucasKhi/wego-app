<script setup>
import { onMounted, ref } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';

const model = defineModel({
    type: String,
    default: '',
});

const props = defineProps({
    id: {
        type: String,
        default: undefined,
    },
    name: {
        type: String,
        default: undefined,
    },
    autocomplete: {
        type: String,
        default: 'current-password',
    },
    placeholder: {
        type: String,
        default: '',
    },
    required: {
        type: Boolean,
        default: false,
    },
    autofocus: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    hasError: {
        type: Boolean,
        default: false,
    },
    ariaDescribedby: {
        type: String,
        default: undefined,
    },
});

const visible = ref(false);
const input = ref(null);

const toggleVisibility = () => {
    if (props.disabled) {
        return;
    }

    visible.value = !visible.value;
    input.value?.focus();
};

onMounted(() => {
    if (props.autofocus) {
        input.value?.focus();
    }
});

defineExpose({
    focus: () => input.value?.focus(),
});
</script>

<template>
    <div class="relative">
        <input
            ref="input"
            v-model="model"
            :id="id"
            :name="name || id"
            :type="visible ? 'text' : 'password'"
            :autocomplete="autocomplete"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            :aria-invalid="hasError ? 'true' : undefined"
            :aria-describedby="ariaDescribedby"
            class="block w-full rounded-wego-input border bg-white py-2.5 pl-3.5 pr-11 text-sm text-ink placeholder:text-ink-soft/65 shadow-sm transition focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-surface disabled:text-ink-soft"
            :class="
                hasError
                    ? 'border-danger text-ink focus:border-danger focus:ring-danger/20'
                    : 'border-line focus:border-primary focus:ring-primary/20'
            "
        />

        <button
            type="button"
            :disabled="disabled"
            :aria-label="visible ? 'Ocultar senha' : 'Mostrar senha'"
            :aria-pressed="visible"
            :title="visible ? 'Ocultar senha' : 'Mostrar senha'"
            class="absolute inset-y-0 right-1.5 my-auto flex h-8 w-8 items-center justify-center rounded-lg text-ink-soft transition hover:bg-primary-tint hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-50"
            @click="toggleVisibility"
        >
            <EyeOff v-if="visible" class="h-4 w-4" aria-hidden="true" />
            <Eye v-else class="h-4 w-4" aria-hidden="true" />
        </button>
    </div>
</template>
