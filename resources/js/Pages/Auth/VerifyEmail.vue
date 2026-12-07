<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import InputError from '@/Components/InputError.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Clock,
    Code2,
    LogOut,
    MailCheck,
    RefreshCw,
    ShieldCheck,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    email: {
        type: String,
        default: '',
    },
    expiresAt: {
        type: String,
        default: null,
    },
    cooldownSeconds: {
        type: Number,
        default: 0,
    },
    status: {
        type: String,
        default: '',
    },
    devVerificationCode: {
        type: String,
        default: null,
    },
});

const page = usePage();

const CODE_LENGTH = 6;
const digits = ref(Array(CODE_LENGTH).fill(''));
const digitInputs = ref([]);

const verifyForm = useForm({
    code: '',
});

const resendForm = useForm({});

const remainingCooldown = ref(Math.max(0, Number(props.cooldownSeconds) || 0));
const nowTimestamp = ref(Date.now());
let timerInterval = null;

watch(
    () => props.cooldownSeconds,
    (value) => {
        remainingCooldown.value = Math.max(0, Number(value) || 0);
    },
);

onMounted(() => {
    timerInterval = window.setInterval(() => {
        nowTimestamp.value = Date.now();
        if (remainingCooldown.value > 0) {
            remainingCooldown.value -= 1;
        }
    }, 1000);

    digitInputs.value[0]?.focus();
});

onUnmounted(() => {
    if (timerInterval !== null) {
        window.clearInterval(timerInterval);
    }
});

const syncCode = () => {
    verifyForm.code = digits.value.join('');
};

const isCodeComplete = computed(() => verifyForm.code.length === CODE_LENGTH);

const expirationInfo = computed(() => {
    if (!props.expiresAt) {
        return { hasExpiration: false, expired: false, label: '' };
    }

    const expiresMs = Date.parse(props.expiresAt);
    if (Number.isNaN(expiresMs)) {
        return { hasExpiration: false, expired: false, label: '' };
    }

    const diffSeconds = Math.floor((expiresMs - nowTimestamp.value) / 1000);
    if (diffSeconds <= 0) {
        return {
            hasExpiration: true,
            expired: true,
            label: 'Código expirado. Solicite um novo código abaixo.',
        };
    }

    const minutes = Math.floor(diffSeconds / 60);
    const seconds = diffSeconds % 60;
    const formatted = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

    return {
        hasExpiration: true,
        expired: false,
        label: `Código válido por ${formatted}`,
    };
});

const successBanner = computed(() => {
    if (page.props.flash?.success) {
        return page.props.flash.success;
    }

    if (props.status === 'verification-code-sent' || props.status === 'verification-link-sent') {
        return 'Enviamos um novo código de verificação de 6 dígitos para o seu e-mail.';
    }

    return '';
});

const errorBanner = computed(() => page.props.flash?.error || '');

const applyPastedCode = (rawValue, startIndex = 0) => {
    const cleaned = String(rawValue || '').replace(/\D+/g, '');
    if (!cleaned) {
        return;
    }

    const targetStart = cleaned.length >= CODE_LENGTH ? 0 : startIndex;
    const chars = cleaned.slice(0, CODE_LENGTH - targetStart).split('');

    chars.forEach((char, offset) => {
        digits.value[targetStart + offset] = char;
    });

    syncCode();

    const nextIndex = Math.min(targetStart + chars.length, CODE_LENGTH - 1);
    digitInputs.value[nextIndex]?.focus();
};

const handleInput = (index, event) => {
    const raw = event.target.value;
    const onlyDigits = raw.replace(/\D+/g, '');

    if (onlyDigits.length > 1) {
        applyPastedCode(onlyDigits, index);
        return;
    }

    digits.value[index] = onlyDigits;
    syncCode();

    if (onlyDigits && index < CODE_LENGTH - 1) {
        digitInputs.value[index + 1]?.focus();
    }
};

const handleKeydown = (index, event) => {
    if (event.key === 'Backspace') {
        if (digits.value[index]) {
            digits.value[index] = '';
            syncCode();
        } else if (index > 0) {
            digits.value[index - 1] = '';
            syncCode();
            digitInputs.value[index - 1]?.focus();
        }
        event.preventDefault();
        return;
    }

    if (event.key === 'ArrowLeft' && index > 0) {
        digitInputs.value[index - 1]?.focus();
        event.preventDefault();
        return;
    }

    if (event.key === 'ArrowRight' && index < CODE_LENGTH - 1) {
        digitInputs.value[index + 1]?.focus();
        event.preventDefault();
    }
};

const handlePaste = (index, event) => {
    const pastedText = event.clipboardData?.getData('text') || '';
    if (!pastedText) {
        return;
    }

    event.preventDefault();
    applyPastedCode(pastedText, index);
};

const fillDevCode = () => {
    if (!props.devVerificationCode) {
        return;
    }

    applyPastedCode(props.devVerificationCode, 0);
};

const submitCode = () => {
    syncCode();
    verifyForm.post(route('verification.code.verify'), {
        preserveScroll: true,
    });
};

const resendCode = () => {
    if (remainingCooldown.value > 0 || resendForm.processing) {
        return;
    }

    resendForm.post(route('verification.send'), {
        preserveScroll: true,
        onSuccess: () => {
            digits.value = Array(CODE_LENGTH).fill('');
            verifyForm.reset();
            verifyForm.clearErrors();
            digitInputs.value[0]?.focus();
        },
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Verificar e-mail" />

        <header class="mb-6 flex flex-col items-center text-center">
            <div
                class="mb-3.5 flex h-12 w-12 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                aria-hidden="true"
            >
                <MailCheck class="h-6 w-6" :stroke-width="2" />
            </div>

            <h1 class="wego-display">Confirme seu e-mail</h1>
            <p class="wego-support mt-1.5">
                Digite o código de 6 dígitos que enviamos para
                <span
                    class="mt-1 inline-block break-all rounded-lg bg-pastel-sky/80 px-2.5 py-0.5 font-semibold text-sky-ink"
                >
                    {{ email || 'seu e-mail cadastrado' }}
                </span>
            </p>
        </header>

        <div v-if="successBanner || errorBanner" class="mb-5 space-y-3">
            <WeGoInfoBanner
                v-if="successBanner"
                tone="accent"
                :description="successBanner"
            />
            <WeGoInfoBanner
                v-if="errorBanner"
                tone="danger"
                :description="errorBanner"
            />
        </div>

        <div
            v-if="devVerificationCode"
            class="mb-5 rounded-wego-card border border-dashed border-warn/40 bg-pastel-butter/85 p-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-xs font-semibold text-amber-900">
                    <Code2 class="h-4 w-4 shrink-0 text-warn" :stroke-width="2" aria-hidden="true" />
                    <span>Modo desenvolvimento (e-mail simulado)</span>
                </div>

                <button
                    type="button"
                    class="inline-flex min-h-[36px] touch-manipulation items-center rounded-xl border border-warn/30 bg-white px-3 text-xs font-semibold text-amber-900 shadow-sm transition hover:bg-amber-900 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-warn/50"
                    @click="fillDevCode"
                >
                    Preencher código
                </button>
            </div>

            <p class="mt-2 font-body text-xs text-ink">
                Código atual:
                <span class="ml-1 font-mono text-base font-extrabold tracking-widest text-primary-deep">
                    {{ devVerificationCode }}
                </span>
            </p>
        </div>

        <form class="space-y-5" @submit.prevent="submitCode">
            <div>
                <label
                    for="verification-code-0"
                    class="mb-2.5 block text-center font-body text-wego-label font-semibold text-ink"
                >
                    Código de verificação (6 dígitos)
                </label>

                <div
                    class="grid grid-cols-6 gap-1.5 sm:gap-2.5"
                    role="group"
                    aria-label="Código de verificação de 6 dígitos"
                >
                    <input
                        v-for="(_, index) in digits"
                        :id="`verification-code-${index}`"
                        :key="index"
                        :ref="(el) => (digitInputs[index] = el)"
                        :value="digits[index]"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="6"
                        :autocomplete="index === 0 ? 'one-time-code' : 'off'"
                        :aria-label="`Dígito ${index + 1} de ${CODE_LENGTH}`"
                        :aria-invalid="verifyForm.errors.code ? 'true' : undefined"
                        class="min-h-[52px] w-full min-w-0 rounded-wego-input border bg-white/95 text-center font-mono text-lg font-extrabold text-ink shadow-sm transition-colors duration-150 focus:outline-none focus-visible:ring-2 sm:min-h-[56px] sm:text-xl"
                        :class="
                            verifyForm.errors.code
                                ? 'border-danger bg-pastel-rose/35 focus:border-danger focus-visible:ring-danger/30'
                                : digits[index]
                                  ? 'border-primary bg-pastel-lavender/45 focus:border-primary focus-visible:ring-primary/25'
                                  : 'border-line hover:border-primary/45 focus:border-primary focus-visible:ring-primary/25'
                        "
                        @input="(event) => handleInput(index, event)"
                        @keydown="(event) => handleKeydown(index, event)"
                        @paste="(event) => handlePaste(index, event)"
                    />
                </div>

                <InputError
                    class="mt-2 text-center"
                    :message="verifyForm.errors.code"
                />

                <div
                    v-if="expirationInfo.hasExpiration"
                    class="mt-3.5 flex justify-center"
                >
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 font-body text-xs font-semibold"
                        :class="
                            expirationInfo.expired
                                ? 'border-danger/25 bg-pastel-rose text-danger'
                                : 'border-line bg-surface text-ink-soft'
                        "
                    >
                        <Clock class="h-3.5 w-3.5 shrink-0" :stroke-width="2" aria-hidden="true" />
                        <span>{{ expirationInfo.label }}</span>
                    </span>
                </div>
            </div>

            <WeGoButton
                type="submit"
                size="lg"
                block
                :loading="verifyForm.processing"
                :disabled="verifyForm.processing || !isCodeComplete"
            >
                <ShieldCheck
                    v-if="!verifyForm.processing"
                    class="h-5 w-5"
                    :stroke-width="2"
                    aria-hidden="true"
                />
                <span>{{ verifyForm.processing ? 'Verificando...' : 'Confirmar código' }}</span>
            </WeGoButton>
        </form>

        <div class="mt-6 space-y-3 border-t border-line pt-5">
            <p class="text-center font-body text-wego-support text-ink-soft">
                Não recebeu o código? Verifique a caixa de spam ou solicite o reenvio.
            </p>

            <WeGoButton
                type="button"
                variant="secondary"
                size="md"
                block
                :loading="resendForm.processing"
                :disabled="remainingCooldown > 0 || resendForm.processing"
                @click="resendCode"
            >
                <RefreshCw
                    v-if="!resendForm.processing"
                    class="h-4 w-4"
                    :stroke-width="2"
                    aria-hidden="true"
                />
                <span v-if="resendForm.processing">Reenviando código...</span>
                <span v-else-if="remainingCooldown > 0">
                    Reenviar código em {{ remainingCooldown }}s
                </span>
                <span v-else>Reenviar código de verificação</span>
            </WeGoButton>

            <div class="flex justify-center pt-1">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="inline-flex min-h-[44px] touch-manipulation items-center gap-2 rounded-xl px-3 font-body text-sm font-medium text-ink-soft transition hover:bg-pastel-rose/60 hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                >
                    <LogOut class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                    <span>Sair e usar outro e-mail</span>
                </Link>
            </div>
        </div>
    </GuestLayout>
</template>
