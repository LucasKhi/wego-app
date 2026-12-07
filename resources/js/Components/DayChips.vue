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
    <div class="flex flex-wrap gap-1.5">
        <button
            v-for="opt in options"
            :key="opt.value"
            type="button"
            :disabled="!selectable || !isAllowed(opt.value)"
            @click="toggleDay(opt.value)"
            class="rounded-full font-semibold transition-all"
            :class="[
                compact ? 'px-2 py-0.5 text-[11px]' : 'px-3 py-1.5 text-xs',
                isSelected(opt.value)
                    ? 'bg-teal-700 text-white shadow-sm'
                    : isAllowed(opt.value)
                      ? 'bg-slate-100 text-slate-600'
                      : 'bg-slate-50 text-slate-300 line-through',
                selectable && isAllowed(opt.value)
                    ? 'cursor-pointer hover:ring-2 hover:ring-teal-200 active:scale-95'
                    : 'cursor-default',
            ]"
        >
            {{ opt.short }}
        </button>
    </div>
</template>
