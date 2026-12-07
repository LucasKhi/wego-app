<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PasswordStrengthChecklist from '@/Components/PasswordStrengthChecklist.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { AlertCircle, CheckCircle2, KeyRound } from 'lucide-vue-next';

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

        <div class="mb-6">
            <h1 class="font-display text-2xl font-extrabold tracking-tight text-ink">
                Criar nova senha
            </h1>
            <p class="mt-1 text-sm text-ink-soft">
                Defina uma nova senha forte para retomar o acesso à sua conta.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="E-mail" class="text-ink" />

                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    name="email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="voce@exemplo.com.br"
                    :aria-invalid="form.errors.email ? 'true' : undefined"
                    class="mt-1.5 block w-full rounded-wego-input border bg-white px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/65 shadow-sm transition focus:outline-none focus:ring-2"
                    :class="
                        form.errors.email
                            ? 'border-danger focus:border-danger focus:ring-danger/20'
                            : 'border-line focus:border-primary focus:ring-primary/20'
                    "
                />

                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Nova senha" class="text-ink" />

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    class="mt-1.5"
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
                <InputLabel
                    for="password_confirmation"
                    value="Confirmar nova senha"
                    class="text-ink"
                />

                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    class="mt-1.5"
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
                    class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-accent-deep"
                >
                    <CheckCircle2 class="h-3.5 w-3.5 text-accent" aria-hidden="true" />
                    <span>As senhas conferem.</span>
                </p>

                <p
                    v-else-if="confirmationStatus === 'mismatch'"
                    class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-danger"
                >
                    <AlertCircle class="h-3.5 w-3.5 text-danger" aria-hidden="true" />
                    <span>A confirmação de senha ainda não confere.</span>
                </p>

                <InputError
                    class="mt-1.5"
                    :message="form.errors.password_confirmation"
                />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="mt-2 flex w-full items-center justify-center gap-2 rounded-wego-btn bg-primary px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <KeyRound class="h-4 w-4" aria-hidden="true" />
                <span>{{ form.processing ? 'Redefinindo...' : 'Salvar nova senha' }}</span>
            </button>
        </form>
    </GuestLayout>
</template>
