<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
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

        <div class="mb-6">
            <div
                class="mb-3 inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-primary-tint text-primary"
            >
                <ShieldAlert class="h-5 w-5" aria-hidden="true" />
            </div>

            <h1 class="font-display text-2xl font-extrabold tracking-tight text-ink">
                Confirme sua senha
            </h1>
            <p class="mt-1.5 text-sm leading-relaxed text-ink-soft">
                Esta é uma área protegida da plataforma. Informe sua senha atual para continuar com
                segurança.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="password" value="Senha atual" class="text-ink" />

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    class="mt-1.5"
                    autocomplete="current-password"
                    placeholder="Digite sua senha atual"
                    required
                    autofocus
                    :has-error="Boolean(form.errors.password)"
                />

                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex w-full items-center justify-center gap-2 rounded-wego-btn bg-primary px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                <span>{{ form.processing ? 'Confirmando...' : 'Confirmar senha' }}</span>
            </button>
        </form>
    </GuestLayout>
</template>
