<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ChevronDown } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
    genderOptions: {
        type: Array,
        default: () => [
            { value: 'female', label: 'Feminino' },
            { value: 'male', label: 'Masculino' },
            { value: 'non_binary', label: 'Não-binário' },
            { value: 'prefer_not_to_say', label: 'Prefiro não informar' },
            { value: 'other', label: 'Outro' },
        ],
    },
    preferences: {
        type: Object,
        default: () => ({
            notify_rides: true,
            quiet_weekends: false,
            hide_photo_until_confirmed: false,
        }),
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const initialSection = (() => {
    if (typeof window === 'undefined') return null;
    const section = new URLSearchParams(window.location.search).get('section');
    return ['account', 'password', 'delete'].includes(section) ? section : null;
})();

const openSection = ref(initialSection);

const form = useForm({
    notify_rides: Boolean(props.preferences?.notify_rides ?? true),
    quiet_weekends: Boolean(props.preferences?.quiet_weekends ?? false),
    hide_photo_until_confirmed: Boolean(props.preferences?.hide_photo_until_confirmed ?? false),
});

watch(
    () => props.preferences,
    (next) => {
        if (!next) return;
        form.notify_rides = Boolean(next.notify_rides ?? true);
        form.quiet_weekends = Boolean(next.quiet_weekends ?? false);
        form.hide_photo_until_confirmed = Boolean(next.hide_photo_until_confirmed ?? false);
    },
    { deep: true },
);

const toggleItems = [
    {
        key: 'notify_rides',
        title: 'Notificações de carona',
        description: 'Avisos de aceite, chegada e imprevistos',
    },
    {
        key: 'quiet_weekends',
        title: 'Modo silencioso no fim de semana',
        description: 'Pausar alertas sábado e domingo',
    },
    {
        key: 'hide_photo_until_confirmed',
        title: 'Ocultar foto até confirmação',
        description: 'Privacidade reforçada antes do aceite',
    },
];

function togglePreference(key) {
    form[key] = !form[key];
}

function submitPreferences() {
    form.patch(route('profile.preferences.update'), {
        preserveScroll: true,
    });
}

function toggleSection(sectionKey) {
    openSection.value = openSection.value === sectionKey ? null : sectionKey;
}
</script>

<template>
    <Head title="Configurações" />

    <AuthenticatedLayout :hide-mobile-header="true">
        <div
            class="mx-auto w-full max-w-lg space-y-5 px-4 pb-10 md:max-w-xl md:px-0"
            style="padding-top: max(1rem, env(safe-area-inset-top, 0px));"
        >
            <!-- Top bar limpa (← Configurações) -->
            <header class="flex items-center gap-2">
                <Link
                    :href="route('profile.edit')"
                    class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    aria-label="Voltar para o perfil"
                >
                    <ArrowLeft class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                </Link>
                <h1 class="truncate font-display text-xl font-extrabold text-ink">Configurações</h1>
            </header>

            <WeGoInfoBanner
                v-if="flashSuccess"
                tone="accent"
                :description="flashSuccess"
            />
            <WeGoInfoBanner
                v-if="flashError"
                tone="danger"
                :description="flashError"
            />

            <!-- Formulário de Preferências (C1) -->
            <form class="space-y-3" @submit.prevent="submitPreferences">
                <div
                    v-for="item in toggleItems"
                    :key="item.key"
                    class="flex items-center justify-between gap-4 rounded-xl bg-surface p-4"
                >
                    <div class="min-w-0 flex-1">
                        <p class="font-body text-sm font-bold text-ink">
                            {{ item.title }}
                        </p>
                        <p class="mt-0.5 font-body text-xs text-ink-soft">
                            {{ item.description }}
                        </p>
                    </div>

                    <button
                        type="button"
                        role="switch"
                        :aria-checked="form[item.key]"
                        :aria-label="item.title"
                        class="inline-flex min-h-[44px] min-w-[52px] shrink-0 touch-manipulation items-center justify-end rounded-xl px-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="togglePreference(item.key)"
                    >
                        <span
                            class="relative inline-flex h-7 w-12 items-center rounded-full transition-colors duration-200"
                            :class="form[item.key] ? 'bg-primary' : 'bg-line'"
                        >
                            <span
                                class="inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition-transform duration-200"
                                :class="form[item.key] ? 'translate-x-6' : 'translate-x-1'"
                            />
                        </span>
                    </button>
                </div>

                <div class="pt-2">
                    <WeGoButton
                        type="submit"
                        variant="primary"
                        size="lg"
                        block
                        :loading="form.processing"
                        :disabled="form.processing"
                    >
                        Salvar preferências
                    </WeGoButton>
                </div>
            </form>

            <!-- Seções colapsáveis de Gerenciamento da Conta -->
            <section aria-label="Gerenciamento da conta" class="space-y-2.5 pt-2">
                <h2 class="px-1 font-body text-xs font-bold uppercase tracking-wider text-ink-soft">
                    Conta e segurança
                </h2>

                <!-- Dados da conta -->
                <div class="overflow-hidden rounded-xl border border-line bg-white shadow-wego-card">
                    <button
                        type="button"
                        :aria-expanded="openSection === 'account'"
                        class="flex min-h-[52px] w-full touch-manipulation items-center justify-between gap-3 px-4 py-3 text-left transition hover:bg-surface/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50"
                        @click="toggleSection('account')"
                    >
                        <span class="font-body text-sm font-semibold text-ink">Dados da conta</span>
                        <ChevronDown
                            class="h-5 w-5 shrink-0 text-ink-soft transition-transform duration-200"
                            :class="{ 'rotate-180': openSection === 'account' }"
                            :stroke-width="2"
                            aria-hidden="true"
                        />
                    </button>
                    <div
                        v-if="openSection === 'account'"
                        class="border-t border-line px-4 py-4 sm:px-5"
                    >
                        <UpdateProfileInformationForm
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                            :gender-options="genderOptions"
                        />
                    </div>
                </div>

                <!-- Alterar senha -->
                <div class="overflow-hidden rounded-xl border border-line bg-white shadow-wego-card">
                    <button
                        type="button"
                        :aria-expanded="openSection === 'password'"
                        class="flex min-h-[52px] w-full touch-manipulation items-center justify-between gap-3 px-4 py-3 text-left transition hover:bg-surface/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50"
                        @click="toggleSection('password')"
                    >
                        <span class="font-body text-sm font-semibold text-ink">Alterar senha</span>
                        <ChevronDown
                            class="h-5 w-5 shrink-0 text-ink-soft transition-transform duration-200"
                            :class="{ 'rotate-180': openSection === 'password' }"
                            :stroke-width="2"
                            aria-hidden="true"
                        />
                    </button>
                    <div
                        v-if="openSection === 'password'"
                        class="border-t border-line px-4 py-4 sm:px-5"
                    >
                        <UpdatePasswordForm />
                    </div>
                </div>

                <!-- Excluir conta -->
                <div class="overflow-hidden rounded-xl border border-danger/25 bg-white shadow-wego-card">
                    <button
                        type="button"
                        :aria-expanded="openSection === 'delete'"
                        class="flex min-h-[52px] w-full touch-manipulation items-center justify-between gap-3 px-4 py-3 text-left transition hover:bg-pastel-rose/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-danger/50"
                        @click="toggleSection('delete')"
                    >
                        <span class="font-body text-sm font-semibold text-danger">Excluir conta</span>
                        <ChevronDown
                            class="h-5 w-5 shrink-0 text-danger transition-transform duration-200"
                            :class="{ 'rotate-180': openSection === 'delete' }"
                            :stroke-width="2"
                            aria-hidden="true"
                        />
                    </button>
                    <div
                        v-if="openSection === 'delete'"
                        class="border-t border-danger/20 px-4 py-4 sm:px-5"
                    >
                        <DeleteUserForm />
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
