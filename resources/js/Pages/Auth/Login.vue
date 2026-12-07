<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { CheckCircle2, AlertCircle, LogIn } from 'lucide-vue-next';

const props = defineProps({
    canResetPassword: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
});

const page = usePage();

const successMessage = computed(() => props.status || page.props.flash?.success || '');
const errorMessage = computed(() => page.props.flash?.error || '');

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Entrar" />

        <div class="mb-6">
            <h1 class="font-display text-2xl font-extrabold tracking-tight text-ink">
                Entrar na sua conta
            </h1>
            <p class="mt-1 text-sm text-ink-soft">
                Acesse o WeGo para gerenciar suas rotinas e caronas solidárias.
            </p>
        </div>

        <div
            v-if="successMessage"
            role="status"
            class="mb-4 flex items-start gap-2.5 rounded-wego-input border border-accent/30 bg-accent-tint px-3.5 py-3 text-sm font-medium text-accent-deep"
        >
            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
            <span>{{ successMessage }}</span>
        </div>

        <div
            v-if="errorMessage"
            role="alert"
            class="mb-4 flex items-start gap-2.5 rounded-wego-input border border-danger/30 bg-danger-tint px-3.5 py-3 text-sm font-medium text-danger"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-danger" aria-hidden="true" />
            <span>{{ errorMessage }}</span>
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
                <div class="flex items-center justify-between gap-2">
                    <InputLabel for="password" value="Senha" class="text-ink" />

                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="rounded text-xs font-semibold text-primary underline-offset-2 transition hover:text-primary-deep hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Esqueci minha senha
                    </Link>
                </div>

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    class="mt-1.5"
                    autocomplete="current-password"
                    placeholder="Digite sua senha"
                    required
                    :has-error="Boolean(form.errors.password)"
                />

                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div class="pt-0.5">
                <label class="inline-flex cursor-pointer items-center gap-2.5">
                    <Checkbox
                        name="remember"
                        v-model:checked="form.remember"
                        class="rounded border-line text-primary focus:ring-primary"
                    />
                    <span class="text-sm text-ink-soft">Manter conectado</span>
                </label>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex w-full items-center justify-center gap-2 rounded-wego-btn bg-primary px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <LogIn class="h-4 w-4" aria-hidden="true" />
                <span>{{ form.processing ? 'Entrando...' : 'Entrar' }}</span>
            </button>
        </form>

        <div class="mt-6 border-t border-line pt-5 text-center text-sm text-ink-soft">
            Ainda não tem conta?
            <Link
                :href="route('register')"
                class="rounded font-semibold text-primary underline-offset-2 transition hover:text-primary-deep hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                Criar conta gratuita
            </Link>
        </div>
    </GuestLayout>
</template>
