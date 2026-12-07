<script setup>
import { X } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
    title: {
        type: String,
        default: '',
    },
    showCloseButton: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);
const dialog = ref();
const showSlot = ref(props.show);

watch(
    () => props.show,
    () => {
        if (props.show) {
            document.body.style.overflow = 'hidden';
            showSlot.value = true;

            dialog.value?.showModal();
        } else {
            document.body.style.overflow = '';

            setTimeout(() => {
                dialog.value?.close();
                showSlot.value = false;
            }, 200);
        }
    },
);

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

const closeOnEscape = (e) => {
    if (e.key === 'Escape') {
        e.preventDefault();

        if (props.show) {
            close();
        }
    }
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);

    document.body.style.overflow = '';
});

const maxWidthClass = computed(() => {
    return (
        {
            sm: 'sm:max-w-sm',
            md: 'sm:max-w-md',
            lg: 'sm:max-w-lg',
            xl: 'sm:max-w-xl',
            '2xl': 'sm:max-w-2xl',
        }[props.maxWidth] ?? 'sm:max-w-lg'
    );
});
</script>

<template>
    <dialog
        ref="dialog"
        class="z-50 m-0 max-h-none min-h-full min-w-full overflow-hidden bg-transparent p-0 backdrop:bg-transparent"
        @cancel.prevent="close"
    >
        <div
            class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4"
            scroll-region
        >
            <!-- Calm dimmed backdrop -->
            <Transition
                enter-active-class="ease-out duration-250"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="ease-in duration-200"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-show="show"
                    class="fixed inset-0 bg-ink/45 backdrop-blur-[3px] transition-opacity"
                    aria-hidden="true"
                    @click="close"
                />
            </Transition>

            <!-- Bottom Sheet (< sm) -> Centered Liquid Glass Dialog (>= sm) -->
            <Transition
                enter-active-class="ease-out duration-250"
                enter-from-class="opacity-0 translate-y-6 sm:translate-y-2 sm:scale-95"
                enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                leave-active-class="ease-in duration-180"
                leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                leave-to-class="opacity-0 translate-y-6 sm:translate-y-2 sm:scale-95"
            >
                <div
                    v-show="show"
                    class="wego-glass-surface relative z-10 flex max-h-[90dvh] w-full flex-col overflow-hidden rounded-t-[28px] text-ink shadow-wego-dock transition-all sm:rounded-wego-showcase"
                    :class="maxWidthClass"
                    style="padding-bottom: env(safe-area-inset-bottom, 0px);"
                >
                    <!-- Mobile Bottom Sheet Grabber -->
                    <div
                        class="flex shrink-0 justify-center pb-1 pt-3 sm:hidden"
                        aria-hidden="true"
                    >
                        <span class="h-1.5 w-11 rounded-full bg-ink-soft/25" />
                    </div>

                    <!-- Optional Title Header -->
                    <div
                        v-if="title"
                        class="flex shrink-0 items-center justify-between gap-3 border-b border-line/80 px-5 pb-3 pt-2 sm:px-6 sm:pt-5"
                    >
                        <h2 class="wego-title min-w-0 truncate">
                            {{ title }}
                        </h2>

                        <button
                            v-if="closeable && showCloseButton"
                            type="button"
                            class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-2xl border border-line/80 bg-white/80 text-ink-soft transition hover:bg-pastel-lavender hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            aria-label="Fechar janela"
                            @click="close"
                        >
                            <X class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                        </button>
                    </div>

                    <!-- Floating accessible 44x44 close button when caller renders its own heading -->
                    <button
                        v-else-if="closeable && showCloseButton"
                        type="button"
                        class="absolute right-3 top-3 z-20 inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-2xl border border-line/80 bg-white/85 text-ink-soft shadow-sm transition hover:bg-pastel-lavender hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        aria-label="Fechar janela"
                        @click="close"
                    >
                        <X class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                    </button>

                    <!-- Scrollable body -->
                    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                        <slot v-if="showSlot" />
                    </div>
                </div>
            </Transition>
        </div>
    </dialog>
</template>
