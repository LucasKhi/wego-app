<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { useForm } from '@inertiajs/vue3';
import { AlertTriangle, Trash2 } from 'lucide-vue-next';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-5">
        <header class="flex items-start gap-3.5">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-danger/20 bg-pastel-rose text-danger shadow-sm"
                aria-hidden="true"
            >
                <AlertTriangle class="h-6 w-6" :stroke-width="2" />
            </div>

            <div class="min-w-0">
                <h2 class="wego-title text-danger">Excluir conta</h2>
                <p class="wego-support mt-1 leading-relaxed">
                    Ao excluir sua conta, todas as suas rotinas, solicitações e dados vinculados
                    serão removidos permanentemente. Essa ação não pode ser desfeita.
                </p>
            </div>
        </header>

        <div>
            <WeGoButton
                variant="danger"
                class="w-full sm:w-auto"
                @click="confirmUserDeletion"
            >
                <Trash2 class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                <span>Excluir minha conta</span>
            </WeGoButton>
        </div>

        <Modal
            :show="confirmingUserDeletion"
            max-width="md"
            title="Confirmar exclusão da conta"
            @close="closeModal"
        >
            <form class="space-y-5 p-5 sm:p-6" @submit.prevent="deleteUser">
                <div
                    class="flex items-start gap-3.5 rounded-wego-card border border-danger/20 bg-pastel-rose/75 p-4"
                >
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-danger/15 bg-white/90 text-danger shadow-sm"
                        aria-hidden="true"
                    >
                        <AlertTriangle class="h-6 w-6" :stroke-width="2" />
                    </div>
                    <div class="min-w-0">
                        <p class="font-display text-sm font-extrabold text-danger">
                            Esta ação é permanente
                        </p>
                        <p class="wego-support mt-1 text-ink">
                            Todos os seus dados e registros de caronas serão removidos. Informe sua
                            senha atual para confirmar.
                        </p>
                    </div>
                </div>

                <div>
                    <label
                        for="delete-account-password"
                        class="mb-1.5 block font-body text-wego-label font-semibold text-ink"
                    >
                        Senha atual
                        <span class="ml-0.5 text-danger" aria-hidden="true">*</span>
                    </label>

                    <PasswordInput
                        id="delete-account-password"
                        ref="passwordInput"
                        v-model="form.password"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Digite sua senha para confirmar"
                        required
                        :has-error="Boolean(form.errors.password)"
                        @enter="deleteUser"
                    />

                    <InputError :message="form.errors.password" class="mt-1.5" />
                </div>

                <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                    <WeGoButton
                        type="button"
                        variant="secondary"
                        class="w-full sm:w-auto"
                        @click="closeModal"
                    >
                        Cancelar
                    </WeGoButton>

                    <WeGoButton
                        type="submit"
                        variant="danger"
                        class="w-full sm:w-auto"
                        :loading="form.processing"
                        :disabled="form.processing"
                    >
                        <Trash2
                            v-if="!form.processing"
                            class="h-4 w-4"
                            :stroke-width="2"
                            aria-hidden="true"
                        />
                        <span>Confirmar exclusão</span>
                    </WeGoButton>
                </div>
            </form>
        </Modal>
    </section>
</template>
