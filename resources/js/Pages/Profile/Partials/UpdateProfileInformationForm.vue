<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import WeGoInput from '@/Components/DesignSystem/WeGoInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2 } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const isEmailUnverified = computed(
    () => user.value?.email_verified_at === null && !user.value?.is_verified,
);

const form = useForm({
    name: user.value?.name ?? '',
    email: user.value?.email ?? '',
});
</script>

<template>
    <section>
        <header>
            <h2 class="wego-title">Informações do Perfil</h2>

            <p class="mt-1 font-body text-sm text-ink-soft">
                Atualize o nome e o endereço de e-mail associados à sua conta WeGo.
            </p>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))" class="mt-6 space-y-5">
            <WeGoInput
                id="profile-name"
                v-model="form.name"
                type="text"
                label="Nome completo"
                placeholder="Seu nome completo"
                required
                autofocus
                autocomplete="name"
                :error="form.errors.name"
            />

            <WeGoInput
                id="profile-email"
                v-model="form.email"
                type="email"
                label="Endereço de e-mail"
                placeholder="voce@exemplo.com.br"
                required
                autocomplete="username"
                :error="form.errors.email"
                hint="Se você alterar o seu e-mail, será necessário confirmar o novo endereço."
            />

            <div v-if="mustVerifyEmail && isEmailUnverified" class="space-y-3">
                <WeGoInfoBanner
                    tone="warn"
                    title="Seu endereço de e-mail ainda não foi verificado"
                    description="Confirme seu e-mail para liberar todos os recursos de carona e segurança da plataforma."
                >
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <Link
                            :href="route('verification.notice')"
                            class="inline-flex items-center rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                        >
                            Informar código de verificação
                        </Link>
                        <Link
                            :href="route('verification.send')"
                            method="post"
                            as="button"
                            class="rounded-md text-xs font-semibold text-primary underline decoration-primary/50 underline-offset-2 transition hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            Reenviar código de verificação
                        </Link>
                    </div>
                </WeGoInfoBanner>

                <WeGoInfoBanner
                    v-show="status === 'verification-link-sent' || status === 'verification-code-sent'"
                    tone="accent"
                    description="Um novo código de verificação foi enviado para o seu endereço de e-mail."
                />
            </div>

            <div class="flex flex-wrap items-center gap-4 pt-1">
                <WeGoButton type="submit" :loading="form.processing" :disabled="form.processing">
                    Salvar alterações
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
                        Alterações salvas com sucesso.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
