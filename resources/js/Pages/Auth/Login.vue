<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import WeGoInput from '@/Components/DesignSystem/WeGoInput.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { LogIn } from 'lucide-vue-next';
import { computed } from 'vue';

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

        <header class="mb-6 flex items-start gap-3.5">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                aria-hidden="true"
            >
                <LogIn class="h-6 w-6" :stroke-width="2" />
            </div>

            <div class="min-w-0">
                <h1 class="wego-display">Entrar na sua conta</h1>
                <p class="wego-support mt-1">
                    Acesse o WeGo para gerenciar suas rotinas e caronas solidárias.
                </p>
            </div>
        </header>

        <div v-if="successMessage || errorMessage" class="mb-5 space-y-3">
            <WeGoInfoBanner
                v-if="successMessage"
                tone="accent"
                :description="successMessage"
            />
            <WeGoInfoBanner
                v-if="errorMessage"
                tone="danger"
                :description="errorMessage"
            />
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

            <div>
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <label
                        for="password"
                        class="font-body text-wego-label font-semibold text-ink"
                    >
                        Senha
                        <span class="ml-0.5 text-danger" aria-hidden="true">*</span>
                    </label>

                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="inline-flex min-h-[36px] items-center rounded-lg px-1.5 font-body text-xs font-semibold text-primary-deep underline-offset-2 transition hover:bg-pastel-lavender hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    >
                        Esqueci minha senha
                    </Link>
                </div>

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    autocomplete="current-password"
                    placeholder="Digite sua senha"
                    required
                    :has-error="Boolean(form.errors.password)"
                />

                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div class="pt-0.5">
                <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-3">
                    <Checkbox
                        name="remember"
                        v-model:checked="form.remember"
                        class="h-5 w-5 rounded-md border-line text-primary focus:ring-primary/40"
                    />
                    <span class="font-body text-sm font-medium text-ink-soft">
                        Manter conectado neste dispositivo
                    </span>
                </label>
            </div>

            <WeGoButton
                type="submit"
                size="lg"
                block
                :loading="form.processing"
                :disabled="form.processing"
            >
                <LogIn v-if="!form.processing" class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                <span>{{ form.processing ? 'Entrando...' : 'Entrar' }}</span>
            </WeGoButton>
        </form>

        <div class="mt-6 border-t border-line pt-5 text-center font-body text-sm text-ink-soft">
            <span>Ainda não tem conta?</span>
            <Link
                :href="route('register')"
                class="ml-1 inline-flex min-h-[44px] items-center rounded-xl px-2 font-semibold text-primary-deep underline-offset-2 transition hover:bg-pastel-lavender hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                Criar conta gratuita
            </Link>
        </div>
    </GuestLayout>
</template>
