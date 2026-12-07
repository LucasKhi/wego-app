<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import WeGoInput from '@/Components/DesignSystem/WeGoInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, UserRound } from 'lucide-vue-next';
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
        <header class="flex items-start gap-3.5">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-sky-ink/15 bg-pastel-sky text-sky-ink shadow-sm"
                aria-hidden="true"
            >
                <UserRound class="h-6 w-6" :stroke-width="2" />
            </div>

            <div class="min-w-0">
                <h2 class="wego-title">Informações do Perfil</h2>
                <p class="wego-support mt-1">
                    Atualize o nome e o endereço de e-mail associados à sua conta WeGo.
                </p>
            </div>
        </header>

        <form class="mt-6 space-y-5" @submit.prevent="form.patch(route('profile.update'))">
            <WeGoInput
                id="profile-name"
                v-model="form.name"
                name="name"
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
                name="email"
                type="email"
                inputmode="email"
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
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                        <Link
                            :href="route('verification.notice')"
                            class="inline-flex min-h-[44px] touch-manipulation items-center justify-center rounded-wego-btn bg-primary px-4 text-xs font-semibold text-white transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                        >
                            Informar código de verificação
                        </Link>
                        <Link
                            :href="route('verification.send')"
                            method="post"
                            as="button"
                            class="inline-flex min-h-[44px] touch-manipulation items-center justify-center rounded-wego-btn border border-primary/30 bg-white/90 px-4 text-xs font-semibold text-primary-deep transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            Reenviar código de verificação
                        </Link>
                    </div>
                </WeGoInfoBanner>

                <WeGoInfoBanner
                    v-show="
                        status === 'verification-link-sent' || status === 'verification-code-sent'
                    "
                    tone="accent"
                    description="Um novo código de verificação foi enviado para o seu endereço de e-mail."
                />
            </div>

            <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-4">
                <WeGoButton
                    type="submit"
                    class="w-full sm:w-auto"
                    :loading="form.processing"
                    :disabled="form.processing"
                >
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
                        class="inline-flex items-center gap-1.5 font-body text-sm font-semibold text-accent-deep"
                    >
                        <CheckCircle2 class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                        <span>Alterações salvas com sucesso.</span>
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
