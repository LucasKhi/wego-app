<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInput from '@/Components/DesignSystem/WeGoInput.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PasswordStrengthChecklist from '@/Components/PasswordStrengthChecklist.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, KeyRound } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const confirmationStatus = computed(() => {
    if (!form.password_confirmation) {
        return null;
    }

    return form.password === form.password_confirmation ? 'match' : 'mismatch';
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Redefinir senha" />

        <header class="mb-6 flex items-start gap-3.5">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                aria-hidden="true"
            >
                <KeyRound class="h-6 w-6" :stroke-width="2" />
            </div>

            <div class="min-w-0">
                <h1 class="wego-display">Criar nova senha</h1>
                <p class="wego-support mt-1">
                    Defina uma nova senha forte para retomar o acesso à sua conta.
                </p>
            </div>
        </header>

        <form class="space-y-4" @submit.prevent="submit">
            <WeGoInput
                id="email"
                v-model="form.email"
                name="email"
                type="email"
                inputmode="email"
                label="E-mail"
                placeholder="voce@exemplo.com.br"
                autocomplete="username"
                required
                autofocus
                :error="form.errors.email"
            />

            <div>
                <label
                    for="password"
                    class="mb-1.5 block font-body text-wego-label font-semibold text-ink"
                >
                    Nova senha
                    <span class="ml-0.5 text-danger" aria-hidden="true">*</span>
                </label>

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    autocomplete="new-password"
                    placeholder="Crie uma nova senha forte"
                    required
                    :has-error="Boolean(form.errors.password)"
                    aria-describedby="reset-password-checklist"
                />

                <PasswordStrengthChecklist
                    id="reset-password-checklist"
                    :password="form.password"
                />

                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div>
                <label
                    for="password_confirmation"
                    class="mb-1.5 block font-body text-wego-label font-semibold text-ink"
                >
                    Confirmar nova senha
                    <span class="ml-0.5 text-danger" aria-hidden="true">*</span>
                </label>

                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    autocomplete="new-password"
                    placeholder="Repita a nova senha"
                    required
                    :has-error="
                        Boolean(form.errors.password_confirmation) ||
                        confirmationStatus === 'mismatch'
                    "
                />

                <p
                    v-if="confirmationStatus === 'match'"
                    role="status"
                    class="mt-2 inline-flex items-center gap-1.5 font-body text-wego-support font-semibold text-accent-deep"
                >
                    <CheckCircle2 class="h-4 w-4 shrink-0 text-accent-deep" aria-hidden="true" />
                    <span>As senhas conferem.</span>
                </p>

                <p
                    v-else-if="confirmationStatus === 'mismatch'"
                    role="alert"
                    class="mt-2 inline-flex items-center gap-1.5 font-body text-wego-support font-semibold text-danger"
                >
                    <AlertCircle class="h-4 w-4 shrink-0 text-danger" aria-hidden="true" />
                    <span>A confirmação de senha ainda não confere.</span>
                </p>

                <InputError
                    class="mt-1.5"
                    :message="form.errors.password_confirmation"
                />
            </div>

            <div class="pt-1">
                <WeGoButton
                    type="submit"
                    size="lg"
                    block
                    :loading="form.processing"
                    :disabled="form.processing"
                >
                    <KeyRound
                        v-if="!form.processing"
                        class="h-5 w-5"
                        :stroke-width="2"
                        aria-hidden="true"
                    />
                    <span>{{ form.processing ? 'Redefinindo...' : 'Salvar nova senha' }}</span>
                </WeGoButton>
            </div>
        </form>
    </GuestLayout>
</template>
