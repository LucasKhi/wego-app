<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInput from '@/Components/DesignSystem/WeGoInput.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PasswordStrengthChecklist from '@/Components/PasswordStrengthChecklist.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, UserPlus } from 'lucide-vue-next';
import { computed } from 'vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const showChecklist = computed(
    () => form.password.length > 0 || Boolean(form.errors.password),
);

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

        <header class="mb-6 flex items-center gap-3.5">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-accent-deep/15 bg-pastel-sage text-accent-deep shadow-sm"
                aria-hidden="true"
            >
                <UserPlus class="h-6 w-6" :stroke-width="2" />
            </div>

            <h1 class="wego-display">Criar conta</h1>
        </header>

        <form class="space-y-4" @submit.prevent="submit">
            <WeGoInput
                id="name"
                v-model="form.name"
                name="name"
                type="text"
                label="Nome"
                placeholder="Seu nome completo"
                autocomplete="name"
                required
                autofocus
                :error="form.errors.name"
            />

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
                :error="form.errors.email"
            />

            <div>
                <label
                    for="password"
                    class="mb-1.5 block font-body text-wego-label font-semibold text-ink"
                >
                    Senha
                    <span class="ml-0.5 text-danger" aria-hidden="true">*</span>
                </label>

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    autocomplete="new-password"
                    placeholder="Crie uma senha forte"
                    required
                    :has-error="Boolean(form.errors.password)"
                    :aria-describedby="showChecklist ? 'register-password-checklist' : undefined"
                />

                <PasswordStrengthChecklist
                    v-if="showChecklist"
                    id="register-password-checklist"
                    :password="form.password"
                />

                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div>
                <label
                    for="password_confirmation"
                    class="mb-1.5 block font-body text-wego-label font-semibold text-ink"
                >
                    Confirmar senha
                    <span class="ml-0.5 text-danger" aria-hidden="true">*</span>
                </label>

                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    autocomplete="new-password"
                    placeholder="Repita a senha"
                    required
                    :has-error="
                        Boolean(form.errors.password_confirmation) ||
                        confirmationStatus === 'mismatch'
                    "
                />

                <p
                    v-if="confirmationStatus === 'match'"
                    role="status"
                    class="mt-1.5 inline-flex items-center gap-1.5 font-body text-xs font-semibold text-accent-deep"
                >
                    <CheckCircle2 class="h-4 w-4 shrink-0 text-accent-deep" aria-hidden="true" />
                    <span>Senhas iguais</span>
                </p>

                <p
                    v-else-if="confirmationStatus === 'mismatch'"
                    role="alert"
                    class="mt-1.5 inline-flex items-center gap-1.5 font-body text-xs font-semibold text-danger"
                >
                    <AlertCircle class="h-4 w-4 shrink-0 text-danger" aria-hidden="true" />
                    <span>As senhas não conferem</span>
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
                    <span>{{ form.processing ? 'Criando...' : 'Criar conta' }}</span>
                </WeGoButton>
            </div>
        </form>

        <div class="mt-6 border-t border-line pt-5 text-center font-body text-sm text-ink-soft">
            <span>Já tem conta?</span>
            <Link
                :href="route('login')"
                class="ml-1 inline-flex min-h-[44px] items-center rounded-xl px-2 font-semibold text-primary-deep underline-offset-2 transition hover:bg-pastel-lavender hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                Entrar
            </Link>
        </div>
    </GuestLayout>
</template>
