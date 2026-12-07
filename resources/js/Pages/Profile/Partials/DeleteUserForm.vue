<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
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
        <header>
            <div class="flex items-center gap-2">
                <AlertTriangle class="h-5 w-5 text-danger" aria-hidden="true" />
                <h2 class="wego-title text-danger">Excluir conta</h2>
            </div>

            <p class="mt-1.5 font-body text-sm leading-relaxed text-ink-soft">
                Ao excluir sua conta, todas as suas rotinas, solicitações e dados vinculados serão
                removidos permanentemente. Essa ação não pode ser desfeita.
            </p>
        </header>

        <WeGoButton variant="danger" @click="confirmUserDeletion">
            <Trash2 class="h-4 w-4" aria-hidden="true" />
            Excluir minha conta
        </WeGoButton>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-6">
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-danger-tint text-danger"
                    >
                        <AlertTriangle class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-ink">
                            Tem certeza de que deseja excluir sua conta?
                        </h2>
                        <p class="mt-1 font-body text-sm leading-relaxed text-ink-soft">
                            Todos os seus dados e registros de caronas serão removidos permanentemente.
                            Digite sua senha atual para confirmar a exclusão definitiva.
                        </p>
                    </div>
                </div>

                <div class="mt-5">
                    <label for="delete-account-password" class="block font-body text-xs font-semibold text-ink">
                        Senha atual
                    </label>

                    <input
                        id="delete-account-password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        placeholder="Digite sua senha para confirmar"
                        @keyup.enter="deleteUser"
                        class="mt-1.5 h-[44px] w-full rounded-wego-input border border-line bg-surface px-3.5 text-sm text-ink placeholder:text-ink-soft/80 transition focus:border-danger focus:bg-wego-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/30"
                        :aria-invalid="form.errors.password ? 'true' : undefined"
                    />

                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <WeGoButton variant="secondary" @click="closeModal">
                        Cancelar
                    </WeGoButton>

                    <WeGoButton
                        variant="danger"
                        :loading="form.processing"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        Confirmar exclusão
                    </WeGoButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
