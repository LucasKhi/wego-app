<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, Mail } from 'lucide-vue-next';

defineProps({
    status: {
        type: String,
        default: '',
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Esqueci minha senha" />

        <div class="mb-6">
            <h1 class="font-display text-2xl font-extrabold tracking-tight text-ink">
                Recuperar senha
            </h1>
            <p class="mt-1.5 text-sm leading-relaxed text-ink-soft">
                Informe o e-mail cadastrado na sua conta e enviaremos um link para você criar uma
                nova senha com segurança.
            </p>
        </div>

        <div
            v-if="status"
            role="status"
            class="mb-4 flex items-start gap-2.5 rounded-wego-input border border-accent/30 bg-accent-tint px-3.5 py-3 text-sm font-medium text-accent-deep"
        >
            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
            <span>{{ status }}</span>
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

            <button
                type="submit"
                :disabled="form.processing"
                class="flex w-full items-center justify-center gap-2 rounded-wego-btn bg-primary px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <Mail class="h-4 w-4" aria-hidden="true" />
                <span>
                    {{ form.processing ? 'Enviando link...' : 'Enviar link de redefinição' }}
                </span>
            </button>
        </form>

        <div class="mt-6 border-t border-line pt-5 text-center">
            <Link
                :href="route('login')"
                class="inline-flex items-center gap-1.5 rounded text-sm font-semibold text-primary underline-offset-2 transition hover:text-primary-deep hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                <span>Voltar para o login</span>
            </Link>
        </div>
    </GuestLayout>
</template>
