<script>
let confirmModalSequence = 0;
</script>

<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import { AlertTriangle, CheckCircle2, HelpCircle, X } from 'lucide-vue-next';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        required: true,
    },
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'danger', // danger | warn | primary | accent
        validator: (value) => ['danger', 'warn', 'primary', 'accent'].includes(value),
    },
    confirmLabel: {
        type: String,
        default: 'Confirmar',
    },
    cancelLabel: {
        type: String,
        default: 'Cancelar',
    },
    showCancel: {
        type: Boolean,
        default: true,
    },
    processing: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['confirm', 'close']);

const instanceId = ++confirmModalSequence;
const titleId = `wego-confirm-modal-title-${instanceId}`;
const descriptionId = `wego-confirm-modal-desc-${instanceId}`;

const panelRef = ref(null);
let lockedBodyScroll = false;

const toneConfig = computed(() => {
    switch (props.tone) {
        case 'warn':
            return {
                iconTile: 'border-warn/25 bg-pastel-butter text-warn',
                icon: AlertTriangle,
                confirmVariant: 'primary',
            };
        case 'primary':
            return {
                iconTile: 'border-primary/20 bg-pastel-lavender text-primary',
                icon: HelpCircle,
                confirmVariant: 'primary',
            };
        case 'accent':
            return {
                iconTile: 'border-accent-deep/20 bg-pastel-sage text-accent-deep',
                icon: CheckCircle2,
                confirmVariant: 'accent',
            };
        case 'danger':
        default:
            return {
                iconTile: 'border-danger/20 bg-pastel-rose text-danger',
                icon: AlertTriangle,
                confirmVariant: 'danger',
            };
    }
});

const lockScroll = () => {
    if (!lockedBodyScroll) {
        document.body.style.overflow = 'hidden';
        lockedBodyScroll = true;
    }
};

const unlockScroll = () => {
    if (lockedBodyScroll) {
        document.body.style.overflow = '';
        lockedBodyScroll = false;
    }
};

const requestClose = () => {
    if (props.processing) {
        return;
    }
    emit('close');
};

const handleConfirm = () => {
    if (props.processing) {
        return;
    }
    emit('confirm');
};

const handleKeydown = (event) => {
    if (event.key === 'Escape' && props.show) {
        event.preventDefault();
        requestClose();
    }
};

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            lockScroll();
            nextTick(() => panelRef.value?.focus());
        } else {
            unlockScroll();
        }
    },
    { immediate: true },
);

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
    unlockScroll();
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                style="
                    padding-top: max(1rem, env(safe-area-inset-top, 0px));
                    padding-bottom: max(1rem, env(safe-area-inset-bottom, 0px));
                "
            >
                <!-- Soft dimmed Liquid Glass backdrop -->
                <div
                    class="fixed inset-0 bg-ink/35 backdrop-blur-sm transition-opacity"
                    aria-hidden="true"
                    @click="requestClose"
                />

                <!-- Always centered dialog card -->
                <div
                    ref="panelRef"
                    role="alertdialog"
                    aria-modal="true"
                    :aria-labelledby="titleId"
                    :aria-describedby="description ? descriptionId : undefined"
                    tabindex="-1"
                    class="wego-glass-surface relative z-10 max-h-[90dvh] w-full max-w-md overflow-y-auto overscroll-contain rounded-[24px] p-6 text-ink shadow-wego-dock focus:outline-none"
                >
                    <button
                        type="button"
                        :disabled="processing"
                        aria-label="Fechar janela"
                        class="absolute right-3 top-3 inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-2xl border border-line/80 bg-white/85 text-ink-soft shadow-sm transition hover:bg-pastel-lavender hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="requestClose"
                    >
                        <X class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                    </button>

                    <div class="flex flex-col items-center text-center">
                        <div
                            class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border shadow-sm"
                            :class="toneConfig.iconTile"
                            aria-hidden="true"
                        >
                            <slot name="icon">
                                <component
                                    :is="toneConfig.icon"
                                    class="h-7 w-7"
                                    :stroke-width="2"
                                />
                            </slot>
                        </div>

                        <h2
                            :id="titleId"
                            class="mt-4 px-6 font-display text-wego-title font-extrabold text-ink"
                        >
                            {{ title }}
                        </h2>

                        <p
                            v-if="description"
                            :id="descriptionId"
                            class="wego-prose mt-2 font-body text-sm leading-relaxed text-ink-soft"
                        >
                            {{ description }}
                        </p>

                        <div v-if="$slots.default" class="mt-4 w-full text-left">
                            <slot />
                        </div>
                    </div>

                    <div
                        class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row"
                        :class="{ 'sm:justify-center': !showCancel }"
                    >
                        <WeGoButton
                            v-if="showCancel"
                            variant="secondary"
                            block
                            :disabled="processing"
                            @click="requestClose"
                        >
                            {{ cancelLabel }}
                        </WeGoButton>

                        <WeGoButton
                            :variant="toneConfig.confirmVariant"
                            block
                            :loading="processing"
                            :disabled="processing"
                            @click="handleConfirm"
                        >
                            {{ confirmLabel }}
                        </WeGoButton>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
