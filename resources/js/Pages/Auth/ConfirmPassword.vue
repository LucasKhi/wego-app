<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ShieldAlert, ShieldCheck } from 'lucide-vue-next';

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Confirmar senha" />

        <header class="mb-6 flex items-start gap-3.5">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-warn/20 bg-pastel-butter text-warn shadow-sm"
                aria-hidden="true"
            >
                <ShieldAlert class="h-6 w-6" :stroke-width="2" />
            </div>

            <div class="min-w-0">
                <h1 class="wego-display">Confirme sua senha</h1>
                <p class="wego-support mt-1">
                    Esta é uma área protegida da plataforma. Informe sua senha atual para continuar
                    com segurança.
                </p>
            </div>
        </header>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label
                    for="password"
                    class="mb-1.5 block font-body text-wego-label font-semibold text-ink"
                >
                    Senha atual
                    <span class="ml-0.5 text-danger" aria-hidden="true">*</span>
                </label>

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    autocomplete="current-password"
                    placeholder="Digite sua senha atual"
                    required
                    autofocus
                    :has-error="Boolean(form.errors.password)"
                />

                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <WeGoButton
                type="submit"
                size="lg"
                block
                :loading="form.processing"
                :disabled="form.processing"
            >
                <ShieldCheck
                    v-if="!form.processing"
                    class="h-5 w-5"
                    :stroke-width="2"
                    aria-hidden="true"
                />
                <span>{{ form.processing ? 'Confirmando...' : 'Confirmar senha' }}</span>
            </WeGoButton>
        </form>
    </GuestLayout>
</template>
