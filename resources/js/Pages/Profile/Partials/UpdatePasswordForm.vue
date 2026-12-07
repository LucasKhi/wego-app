<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PasswordStrengthChecklist from '@/Components/PasswordStrengthChecklist.vue';
import { useForm } from '@inertiajs/vue3';
import { CheckCircle2 } from 'lucide-vue-next';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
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
        <header>
            <h2 class="wego-title">Alterar senha</h2>

            <p class="mt-1 font-body text-sm text-ink-soft">
                Use uma senha forte e exclusiva para manter sua conta WeGo protegida.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-5">
            <div>
                <label for="current_password" class="mb-1.5 block font-body text-xs font-semibold text-ink">
                    Senha atual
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

                <InputError :message="form.errors.current_password" class="mt-2" />
            </div>

            <div>
                <label for="new_password" class="mb-1.5 block font-body text-xs font-semibold text-ink">
                    Nova senha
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

                <InputError :message="form.errors.password" class="mt-2" />
            </div>

            <div>
                <label
                    for="password_confirmation"
                    class="mb-1.5 block font-body text-xs font-semibold text-ink"
                >
                    Confirmar nova senha
                </label>

                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Repita a nova senha"
                    required
                    :has-error="Boolean(form.errors.password_confirmation)"
                />

                <InputError :message="form.errors.password_confirmation" class="mt-2" />
            </div>

            <div class="flex flex-wrap items-center gap-4 pt-1">
                <WeGoButton type="submit" :loading="form.processing" :disabled="form.processing">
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
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-accent-deep"
                    >
                        <CheckCircle2 class="h-4 w-4" aria-hidden="true" />
                        Senha atualizada com sucesso.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
