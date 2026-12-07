<script setup>
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Building2, Mail, ShieldCheck, Star, User as UserIcon } from 'lucide-vue-next';
import { computed } from 'vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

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
const user = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => Boolean(user.value?.is_admin || user.value?.role === 'ADMIN'));
const roleLabel = computed(() => user.value?.role_label || (isAdmin.value ? 'Administrador' : 'Usuário'));
const isEmailVerified = computed(() =>
    Boolean(user.value?.email_verified_at || user.value?.is_verified),
);
</script>

<template>
    <Head title="Meu Perfil" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="wego-display">Meu Perfil</h1>
                    <p class="mt-0.5 font-body text-xs text-ink-soft">
                        Gerencie seus dados pessoais, segurança da conta e status de verificação.
                    </p>
                </div>

                <Link
                    v-if="isAdmin"
                    :href="route('admin.dashboard')"
                    class="inline-flex items-center gap-1.5 rounded-wego-btn border border-primary/25 bg-primary-tint px-3.5 py-2 text-xs font-semibold text-primary-deep transition hover:bg-primary hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                >
                    <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                    Abrir Painel Admin
                </Link>
            </div>
        </template>

        <div class="space-y-5">
            <!-- Account Overview Card -->
            <section
                v-if="user"
                class="rounded-wego-card border border-line bg-wego-bg p-5 shadow-wego-card sm:p-6"
            >
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3.5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-primary-tint font-display text-lg font-extrabold text-primary"
                            aria-hidden="true"
                        >
                            {{ user.name?.charAt(0)?.toUpperCase() || 'W' }}
                        </div>

                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate font-display text-lg font-extrabold text-ink">
                                    {{ user.name }}
                                </h2>

                                <span
                                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                    :class="
                                        isAdmin
                                            ? 'border-primary/30 bg-primary-tint text-primary-deep'
                                            : 'border-line bg-surface text-ink'
                                    "
                                >
                                    <ShieldCheck
                                        v-if="isAdmin"
                                        class="h-3.5 w-3.5 text-primary"
                                        aria-hidden="true"
                                    />
                                    <UserIcon v-else class="h-3.5 w-3.5 text-ink-soft" aria-hidden="true" />
                                    {{ roleLabel }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-soft">
                                <span class="inline-flex items-center gap-1.5">
                                    <Mail class="h-3.5 w-3.5 text-primary" aria-hidden="true" />
                                    {{ user.email }}
                                </span>
                                <span
                                    v-if="user.organization_name"
                                    class="inline-flex items-center gap-1.5"
                                >
                                    <Building2 class="h-3.5 w-3.5 text-primary" aria-hidden="true" />
                                    {{ user.organization_name }}
                                </span>
                                <span
                                    v-if="user.rating_avg"
                                    class="inline-flex items-center gap-1 font-semibold text-ink"
                                >
                                    <Star class="h-3.5 w-3.5 fill-wego-star text-wego-star" aria-hidden="true" />
                                    {{ Number(user.rating_avg).toFixed(1) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <WeGoBadgeStatus
                            :tone="isEmailVerified ? 'confirmado' : 'pendente'"
                            :label="isEmailVerified ? 'E-mail verificado' : 'E-mail não verificado'"
                        />
                        <Link
                            v-if="!isEmailVerified"
                            :href="route('verification.notice')"
                            class="inline-flex items-center rounded-full border border-primary/30 bg-primary-tint px-3 py-1 text-[11px] font-semibold text-primary-deep transition hover:bg-primary hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            Verificar agora
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Update Profile Information -->
            <div class="rounded-wego-card border border-line bg-wego-bg p-5 shadow-wego-card sm:p-7">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    class="max-w-xl"
                />
            </div>

            <!-- Update Password -->
            <div class="rounded-wego-card border border-line bg-wego-bg p-5 shadow-wego-card sm:p-7">
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <!-- Delete Account -->
            <div class="rounded-wego-card border border-danger/25 bg-wego-bg p-5 shadow-wego-card sm:p-7">
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
