<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    Clock,
    Code2,
    LogOut,
    MailCheck,
    RefreshCw,
    ShieldCheck,
} from 'lucide-vue-next';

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

        <div class="mb-5 text-center">
            <div
                class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-tint text-primary"
            >
                <MailCheck class="h-6 w-6" aria-hidden="true" />
            </div>

            <h1 class="font-display text-2xl font-extrabold tracking-tight text-ink">
                Confirme seu e-mail
            </h1>
            <p class="mt-1.5 text-sm leading-relaxed text-ink-soft">
                Digite o código de 6 dígitos que enviamos para
                <span class="font-semibold text-ink">{{ email || 'seu e-mail cadastrado' }}</span>.
            </p>
        </div>

        <div
            v-if="successBanner"
            role="status"
            class="mb-4 flex items-start gap-2.5 rounded-wego-input border border-accent/30 bg-accent-tint px-3.5 py-3 text-sm font-medium text-accent-deep"
        >
            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
            <span>{{ successBanner }}</span>
        </div>

        <div
            v-if="errorBanner"
            role="alert"
            class="mb-4 flex items-start gap-2.5 rounded-wego-input border border-danger/30 bg-danger-tint px-3.5 py-3 text-sm font-medium text-danger"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-danger" aria-hidden="true" />
            <span>{{ errorBanner }}</span>
        </div>

        <div
            v-if="devVerificationCode"
            class="mb-4 rounded-wego-input border border-dashed border-primary/40 bg-primary-tint/70 px-3.5 py-3"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-xs font-semibold text-primary-deep">
                    <Code2 class="h-4 w-4 shrink-0 text-primary" aria-hidden="true" />
                    <span>Modo desenvolvimento (e-mail simulado)</span>
                </div>

                <button
                    type="button"
                    class="rounded-md bg-white px-2.5 py-1 text-xs font-semibold text-primary shadow-sm ring-1 ring-primary/20 transition hover:bg-primary hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    @click="fillDevCode"
                >
                    Preencher
                </button>
            </div>

            <p class="mt-1.5 text-xs text-ink-soft">
                Código atual:
                <span class="ml-1 font-mono text-sm font-bold tracking-widest text-primary-deep">
                    {{ devVerificationCode }}
                </span>
            </p>
        </div>

        <form class="space-y-5" @submit.prevent="submitCode">
            <div>
                <label
                    for="verification-code-0"
                    class="mb-2 block text-center text-xs font-semibold uppercase tracking-wide text-ink-soft"
                >
                    Código de verificação (6 dígitos)
                </label>

                <div
                    class="grid grid-cols-6 gap-2 sm:gap-2.5"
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
                        class="h-12 w-full rounded-wego-input border bg-white text-center font-mono text-lg font-extrabold text-ink shadow-sm transition focus:outline-none focus:ring-2 sm:h-14 sm:text-xl"
                        :class="
                            verifyForm.errors.code
                                ? 'border-danger focus:border-danger focus:ring-danger/20'
                                : digits[index]
                                  ? 'border-primary bg-primary-tint/30 focus:border-primary focus:ring-primary/25'
                                  : 'border-line focus:border-primary focus:ring-primary/25'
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
                    class="mt-3 flex items-center justify-center gap-1.5 text-xs font-medium"
                    :class="expirationInfo.expired ? 'text-danger' : 'text-ink-soft'"
                >
                    <Clock class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                    <span>{{ expirationInfo.label }}</span>
                </div>
            </div>

            <button
                type="submit"
                :disabled="verifyForm.processing || !isCodeComplete"
                class="flex w-full items-center justify-center gap-2 rounded-wego-btn bg-primary px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-55"
            >
                <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                <span>{{ verifyForm.processing ? 'Verificando...' : 'Confirmar código' }}</span>
            </button>
        </form>

        <div class="mt-6 space-y-3 border-t border-line pt-5">
            <div class="text-center">
                <p class="text-xs text-ink-soft">
                    Não recebeu o código? Verifique sua caixa de spam ou solicite o reenvio.
                </p>

                <button
                    type="button"
                    :disabled="remainingCooldown > 0 || resendForm.processing"
                    class="mt-2.5 inline-flex items-center justify-center gap-1.5 rounded-wego-btn border border-line bg-white px-4 py-2 text-xs font-semibold text-primary transition hover:border-primary/40 hover:bg-primary-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                    @click="resendCode"
                >
                    <RefreshCw
                        class="h-3.5 w-3.5"
                        :class="{ 'animate-spin': resendForm.processing }"
                        aria-hidden="true"
                    />
                    <span v-if="resendForm.processing">Reenviando código...</span>
                    <span v-else-if="remainingCooldown > 0">
                        Reenviar código em {{ remainingCooldown }}s
                    </span>
                    <span v-else>Reenviar código de verificação</span>
                </button>
            </div>

            <div class="flex justify-center pt-1">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="inline-flex items-center gap-1.5 rounded px-2 py-1 text-xs font-medium text-ink-soft transition hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                >
                    <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Sair e usar outro e-mail</span>
                </Link>
            </div>
        </div>
    </GuestLayout>
</template>
