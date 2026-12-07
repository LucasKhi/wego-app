<script setup>
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, ShieldCheck, Star, UserRound } from 'lucide-vue-next';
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
const roleLabel = computed(
    () => user.value?.role_label || (isAdmin.value ? 'Administrador' : 'Usuário'),
);
const isEmailVerified = computed(() =>
    Boolean(
        user.value?.email_verified_at || user.value?.has_verified_email || user.value?.is_verified,
    ),
);
</script>

<template>
    <Head title="Conta" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="wego-display">Conta</h1>
        </template>

        <div class="space-y-4 sm:space-y-5">
            <!-- Account Overview Card (Uber / 99Pop clean profile row) -->
            <section v-if="user" class="wego-card-calm p-5 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <WeGoAvatar
                            :name="user.name"
                            :tone="isAdmin ? 'primary' : 'sky'"
                            size="lg"
                        />

                        <div class="min-w-0 flex-1">
                            <h2 class="wego-title truncate">{{ user.name }}</h2>
                            <p class="mt-0.5 truncate font-body text-sm text-ink-soft">
                                {{ user.email }}
                            </p>

                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span
                                    class="inline-flex min-h-[26px] items-center gap-1 rounded-full border px-2.5 py-0.5 font-body text-xs font-semibold"
                                    :class="
                                        isAdmin
                                            ? 'border-primary/20 bg-pastel-lavender text-primary-deep'
                                            : 'border-sky-ink/20 bg-pastel-sky text-sky-ink'
                                    "
                                >
                                    <ShieldCheck
                                        v-if="isAdmin"
                                        class="h-3.5 w-3.5 shrink-0"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    <UserRound
                                        v-else
                                        class="h-3.5 w-3.5 shrink-0"
                                        :stroke-width="2"
                                        aria-hidden="true"
                                    />
                                    <span>{{ roleLabel }}</span>
                                </span>

                                <WeGoBadgeStatus
                                    :tone="isEmailVerified ? 'confirmado' : 'pendente'"
                                    :label="isEmailVerified ? 'Verificado' : 'Pendente'"
                                    size="sm"
                                />

                                <span
                                    v-if="user.rating_avg"
                                    class="inline-flex min-h-[24px] items-center gap-1 rounded-full border border-warn/20 bg-pastel-butter px-2 py-0.5 text-xs font-semibold text-amber-900"
                                >
                                    <Star
                                        class="h-3.5 w-3.5 fill-wego-star text-wego-star"
                                        aria-hidden="true"
                                    />
                                    <span>{{ Number(user.rating_avg).toFixed(1) }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <Link
                        v-if="!isEmailVerified"
                        :href="route('verification.notice')"
                        class="inline-flex min-h-[44px] shrink-0 touch-manipulation items-center justify-center rounded-wego-btn border border-primary/25 bg-pastel-lavender px-4 text-sm font-semibold text-primary-deep transition hover:bg-primary hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    >
                        Verificar e-mail
                    </Link>
                </div>
            </section>

            <!-- Conditional Admin Shortcut (RBAC: ADMIN only) -->
            <section
                v-if="isAdmin"
                class="flex flex-col gap-3 rounded-wego-card border border-primary/20 bg-pastel-lavender/65 p-4 shadow-wego-card sm:flex-row sm:items-center sm:justify-between sm:p-5"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-white/90 text-primary shadow-sm"
                        aria-hidden="true"
                    >
                        <ShieldCheck class="h-6 w-6" :stroke-width="2" />
                    </div>
                    <h2 class="wego-title truncate text-primary-deep">Painel Admin</h2>
                </div>

                <Link
                    :href="route('admin.dashboard')"
                    class="inline-flex min-h-[48px] w-full shrink-0 touch-manipulation items-center justify-center gap-2 rounded-wego-btn bg-primary px-5 text-wego-button font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:w-auto"
                >
                    <span>Abrir</span>
                    <ArrowRight class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                </Link>
            </section>

            <!-- Update Profile Information -->
            <div class="wego-card-calm p-5 sm:p-6">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    class="max-w-xl"
                />
            </div>

            <!-- Update Password -->
            <div class="wego-card-calm p-5 sm:p-6">
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <!-- Delete Account -->
            <div class="wego-card-calm border-danger/25 p-5 sm:p-6">
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
