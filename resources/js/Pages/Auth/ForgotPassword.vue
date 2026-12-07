<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import WeGoInput from '@/Components/DesignSystem/WeGoInput.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, KeyRound, Mail } from 'lucide-vue-next';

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

        <header class="mb-6 flex items-start gap-3.5">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-sky-ink/15 bg-pastel-sky text-sky-ink shadow-sm"
                aria-hidden="true"
            >
                <KeyRound class="h-6 w-6" :stroke-width="2" />
            </div>

            <div class="min-w-0">
                <h1 class="wego-display">Recuperar senha</h1>
                <p class="wego-support mt-1">
                    Informe o e-mail cadastrado na sua conta e enviaremos um link para você criar
                    uma nova senha com segurança.
                </p>
            </div>
        </header>

        <div v-if="status" class="mb-5">
            <WeGoInfoBanner tone="accent" :description="status" />
        </div>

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

            <WeGoButton
                type="submit"
                size="lg"
                block
                :loading="form.processing"
                :disabled="form.processing"
            >
                <Mail v-if="!form.processing" class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                <span>
                    {{ form.processing ? 'Enviando link...' : 'Enviar link de redefinição' }}
                </span>
            </WeGoButton>
        </form>

        <div class="mt-6 border-t border-line pt-5 text-center">
            <Link
                :href="route('login')"
                class="inline-flex min-h-[44px] items-center gap-2 rounded-xl px-3 font-body text-sm font-semibold text-primary-deep underline-offset-2 transition hover:bg-pastel-lavender hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <ArrowLeft class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                <span>Voltar para o login</span>
            </Link>
        </div>
    </GuestLayout>
</template>
