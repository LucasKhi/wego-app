<script setup>
import { Eye, EyeOff } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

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

const emit = defineEmits(['enter']);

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
    <div class="relative min-w-0">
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
            class="min-h-[48px] w-full rounded-wego-input border py-2.5 pl-4 pr-14 font-body text-base text-ink placeholder:text-ink-soft/75 transition-colors duration-150 focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:bg-surface disabled:opacity-70"
            :class="
                hasError
                    ? 'border-danger bg-pastel-rose/35 focus:border-danger focus-visible:ring-danger/30'
                    : 'border-line bg-white/95 hover:border-primary/45 focus:border-primary focus:bg-white focus-visible:ring-primary/25'
            "
            @keyup.enter="emit('enter', $event)"
        />

        <button
            type="button"
            :disabled="disabled"
            :aria-label="visible ? 'Ocultar senha' : 'Mostrar senha'"
            :aria-pressed="visible"
            :title="visible ? 'Ocultar senha' : 'Mostrar senha'"
            class="absolute inset-y-0 right-1 my-auto flex min-h-[44px] min-w-[44px] touch-manipulation items-center justify-center rounded-xl text-ink-soft transition-colors duration-150 hover:bg-pastel-lavender hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-50"
            @click="toggleVisibility"
        >
            <EyeOff v-if="visible" class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
            <Eye v-else class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
        </button>
    </div>
</template>
