<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PasswordStrengthChecklist from '@/Components/PasswordStrengthChecklist.vue';
import { useForm } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, KeyRound } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const confirmationStatus = computed(() => {
    if (!form.password_confirmation) {
        return null;
    }

    return form.password === form.password_confirmation ? 'match' : 'mismatch';
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header class="flex items-start gap-3.5">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-pastel-lavender text-primary shadow-sm"
                aria-hidden="true"
            >
                <KeyRound class="h-6 w-6" :stroke-width="2" />
            </div>

            <div class="min-w-0">
                <h2 class="wego-title">Alterar senha</h2>
                <p class="wego-support mt-1">
                    Use uma senha forte e exclusiva para manter sua conta WeGo protegida.
                </p>
            </div>
        </header>

        <form class="mt-6 space-y-5" @submit.prevent="updatePassword">
            <div>
                <label
                    for="current_password"
                    class="mb-1.5 block font-body text-wego-label font-semibold text-ink"
                >
                    Senha atual
                    <span class="ml-0.5 text-danger" aria-hidden="true">*</span>
                </label>

                <PasswordInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    autocomplete="current-password"
                    placeholder="Digite sua senha atual"
                    required
                    :has-error="Boolean(form.errors.current_password)"
                />

                <InputError :message="form.errors.current_password" class="mt-1.5" />
            </div>

            <div>
                <label
                    for="new_password"
                    class="mb-1.5 block font-body text-wego-label font-semibold text-ink"
                >
                    Nova senha
                    <span class="ml-0.5 text-danger" aria-hidden="true">*</span>
                </label>

                <PasswordInput
                    id="new_password"
                    ref="passwordInput"
                    v-model="form.password"
                    name="password"
                    autocomplete="new-password"
                    placeholder="Crie uma nova senha forte"
                    required
                    :has-error="Boolean(form.errors.password)"
                    aria-describedby="profile-password-checklist"
                />

                <PasswordStrengthChecklist
                    id="profile-password-checklist"
                    :password="form.password"
                />

                <InputError :message="form.errors.password" class="mt-1.5" />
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
                    name="password_confirmation"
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

                <InputError :message="form.errors.password_confirmation" class="mt-1.5" />
            </div>

            <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-4">
                <WeGoButton
                    type="submit"
                    class="w-full sm:w-auto"
                    :loading="form.processing"
                    :disabled="form.processing"
                >
                    Atualizar senha
                </WeGoButton>

                <Transition
                    enter-active-class="transition ease-in-out duration-200"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out duration-200"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        role="status"
                        class="inline-flex items-center gap-1.5 font-body text-sm font-semibold text-accent-deep"
                    >
                        <CheckCircle2 class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                        <span>Senha atualizada com sucesso.</span>
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
