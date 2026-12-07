<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PasswordStrengthChecklist from '@/Components/PasswordStrengthChecklist.vue';
import { evaluatePassword } from '@/utils/passwordPolicy';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { CheckCircle2, AlertCircle, UserPlus } from 'lucide-vue-next';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const passwordEvaluation = computed(() => evaluatePassword(form.password));

const confirmationStatus = computed(() => {
    if (!form.password_confirmation) {
        return null;
    }

    return form.password === form.password_confirmation ? 'match' : 'mismatch';
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Criar conta" />

        <div class="mb-6">
            <h1 class="font-display text-2xl font-extrabold tracking-tight text-ink">
                Crie sua conta no WeGo
            </h1>
            <p class="mt-1 text-sm text-ink-soft">
                Com uma única conta você pode oferecer e solicitar caronas na sua rotina diária.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="name" value="Nome completo" class="text-ink" />

                <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    name="name"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Seu nome completo"
                    :aria-invalid="form.errors.name ? 'true' : undefined"
                    class="mt-1.5 block w-full rounded-wego-input border bg-white px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/65 shadow-sm transition focus:outline-none focus:ring-2"
                    :class="
                        form.errors.name
                            ? 'border-danger focus:border-danger focus:ring-danger/20'
                            : 'border-line focus:border-primary focus:ring-primary/20'
                    "
                />

                <InputError class="mt-1.5" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="E-mail" class="text-ink" />

                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    name="email"
                    required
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

                <p class="mt-1 text-xs text-ink-soft">
                    Enviaremos um código de 6 dígitos para confirmar este e-mail.
                </p>

                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Senha" class="text-ink" />

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    class="mt-1.5"
                    autocomplete="new-password"
                    placeholder="Crie uma senha forte"
                    required
                    :has-error="Boolean(form.errors.password)"
                    aria-describedby="register-password-checklist"
                />

                <PasswordStrengthChecklist
                    id="register-password-checklist"
                    :password="form.password"
                />

                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Confirmar senha"
                    class="text-ink"
                />

                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    class="mt-1.5"
                    autocomplete="new-password"
                    placeholder="Repita a senha informada"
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
                <UserPlus class="h-4 w-4" aria-hidden="true" />
                <span>{{ form.processing ? 'Criando conta...' : 'Continuar e verificar e-mail' }}</span>
            </button>

            <p
                v-if="form.password && !passwordEvaluation.isValid"
                class="text-center text-xs text-ink-soft"
            >
                Atenda todos os requisitos de senha acima para proteger sua conta.
            </p>
        </form>

        <div class="mt-6 border-t border-line pt-5 text-center text-sm text-ink-soft">
            Já possui uma conta?
            <Link
                :href="route('login')"
                class="rounded font-semibold text-primary underline-offset-2 transition hover:text-primary-deep hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                Entrar agora
            </Link>
        </div>
    </GuestLayout>
</template>
