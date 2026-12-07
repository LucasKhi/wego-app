<script setup>
const props = defineProps({
    days: {
        type: Array,
        default: () => [],
    },
    modelValue: {
        type: Array,
        default: null,
    },
    options: {
        type: Array,
        default: () => [
            { value: 'mon', short: 'Seg' },
            { value: 'tue', short: 'Ter' },
            { value: 'wed', short: 'Qua' },
            { value: 'thu', short: 'Qui' },
            { value: 'fri', short: 'Sex' },
            { value: 'sat', short: 'Sáb' },
            { value: 'sun', short: 'Dom' },
        ],
    },
    selectable: {
        type: Boolean,
        default: false,
    },
    allowedDays: {
        type: Array,
        default: null,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const isSelected = (dayValue) => {
    const activeList = props.selectable ? (props.modelValue ?? []) : props.days;
    return activeList.includes(dayValue);
};

const isAllowed = (dayValue) => {
    if (!props.allowedDays) return true;
    return props.allowedDays.includes(dayValue);
};

const toggleDay = (dayValue) => {
    if (!props.selectable || !isAllowed(dayValue)) return;

    const current = [...(props.modelValue ?? [])];
    const index = current.indexOf(dayValue);
    if (index >= 0) {
        current.splice(index, 1);
    } else {
        current.push(dayValue);
    }
    emit('update:modelValue', current);
};
</script>

<template>
    <div class="flex flex-wrap gap-2" :role="selectable ? 'group' : undefined">
        <button
            v-for="opt in options"
            :key="opt.value"
            type="button"
            :disabled="!selectable || !isAllowed(opt.value)"
            :aria-pressed="selectable ? isSelected(opt.value) : undefined"
            @click="toggleDay(opt.value)"
            class="inline-flex touch-manipulation items-center justify-center rounded-full border font-body font-semibold leading-none transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
            :class="[
                selectable
                    ? 'min-h-[44px] min-w-[44px] px-3.5 py-2 text-sm'
                    : compact
                      ? 'min-h-[26px] px-2.5 py-1 text-xs'
                      : 'min-h-[32px] px-3 py-1.5 text-xs',
                isSelected(opt.value)
                    ? 'border-primary bg-primary text-white shadow-wego-card'
                    : isAllowed(opt.value)
                      ? 'border-line bg-pastel-lavender/65 text-ink hover:border-primary/40 hover:bg-pastel-lavender'
                      : 'border-line/70 bg-surface text-ink-soft/60 line-through opacity-65',
                selectable && isAllowed(opt.value)
                    ? 'cursor-pointer active:scale-95'
                    : 'cursor-default',
            ]"
        >
            {{ opt.short }}
        </button>
    </div>
</template>
