<script setup>
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoConfirmModal from '@/Components/DesignSystem/WeGoConfirmModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calendar,
    ChevronRight,
    Clock,
    LifeBuoy,
    LogOut,
    Settings,
    Shield,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
    stats: {
        type: Object,
        default: () => ({
            rating_avg: 0,
            trips_count: 0,
            routines_count: 0,
        }),
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => Boolean(user.value?.is_admin || user.value?.role === 'ADMIN'));

const showLogoutModal = ref(false);
const loggingOut = ref(false);

const formattedRating = computed(() => {
    const raw = Number(props.stats?.rating_avg ?? user.value?.rating_avg ?? 0);
    if (!Number.isFinite(raw) || raw <= 0) {
        return '—';
    }
    return raw.toFixed(1).replace('.', ',');
});

const tripsCount = computed(() => Number(props.stats?.trips_count ?? user.value?.trips_count ?? 0));

function confirmLogout() {
    if (loggingOut.value) return;
    loggingOut.value = true;
    router.post(
        route('logout'),
        {},
        {
            onFinish: () => {
                loggingOut.value = false;
                showLogoutModal.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Perfil" />

    <AuthenticatedLayout :hide-mobile-header="true">
        <div
            class="mx-auto w-full max-w-lg space-y-5 px-4 pb-8 md:max-w-xl md:px-0"
            style="padding-top: max(1rem, env(safe-area-inset-top, 0px));"
        >
            <!-- Top bar limpa (← Perfil + engrenagem Configurações) -->
            <header class="flex items-center justify-between gap-2">
                <div class="flex min-w-0 items-center gap-2">
                    <Link
                        :href="route('routines.index')"
                        class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        aria-label="Voltar para o início"
                    >
                        <ArrowLeft class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                    </Link>
                    <h1 class="truncate font-display text-xl font-extrabold text-ink">Perfil</h1>
                </div>

                <Link
                    :href="route('profile.settings')"
                    class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-primary transition hover:bg-pastel-lavender/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    aria-label="Configurações"
                    title="Configurações"
                >
                    <Settings class="h-6 w-6" :stroke-width="2" aria-hidden="true" />
                </Link>
            </header>

            <!-- Avatar e nome -->
            <section v-if="user" class="flex items-center gap-4 px-1">
                <WeGoAvatar
                    :name="user.name"
                    tone="primary"
                    size="lg"
                    shape="circle"
                    class="!h-16 !w-16 !text-xl"
                />
                <div class="min-w-0 flex-1">
                    <h2 class="truncate font-display text-xl font-extrabold text-ink">
                        {{ user.name }}
                    </h2>
                    <p class="mt-0.5 truncate font-body text-xs text-ink-soft">
                        {{ user.email }}
                    </p>
                </div>
            </section>

            <!-- Cartão resumo avaliação | caronas -->
            <section
                aria-label="Resumo da conta"
                class="grid grid-cols-2 rounded-xl bg-surface px-4 py-5 text-center"
            >
                <div class="min-w-0 px-2">
                    <p class="font-display text-2xl font-extrabold leading-tight text-primary">
                        {{ formattedRating }}
                    </p>
                    <p class="mt-0.5 font-body text-xs text-ink-soft">avaliação</p>
                </div>
                <div class="min-w-0 px-2">
                    <p class="font-display text-2xl font-extrabold leading-tight text-primary">
                        {{ tripsCount }}
                    </p>
                    <p class="mt-0.5 font-body text-xs text-ink-soft">caronas</p>
                </div>
            </section>

            <!-- Menu principal do perfil -->
            <nav
                aria-label="Opções do perfil"
                class="overflow-hidden rounded-xl border border-line bg-white shadow-wego-card divide-y divide-line"
            >
                <Link
                    :href="route('profile.routines')"
                    class="flex min-h-[56px] w-full touch-manipulation items-center justify-between gap-3 px-4 py-3.5 text-left transition hover:bg-surface/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50"
                >
                    <span class="flex min-w-0 items-center gap-3.5">
                        <Calendar class="h-5 w-5 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
                        <span class="truncate font-body text-sm font-semibold text-ink">
                            Minha rotina
                        </span>
                    </span>
                    <ChevronRight class="h-5 w-5 shrink-0 text-ink-soft" :stroke-width="2" aria-hidden="true" />
                </Link>

                <Link
                    :href="route('profile.history')"
                    class="flex min-h-[56px] w-full touch-manipulation items-center justify-between gap-3 px-4 py-3.5 text-left transition hover:bg-surface/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50"
                >
                    <span class="flex min-w-0 items-center gap-3.5">
                        <Clock class="h-5 w-5 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
                        <span class="truncate font-body text-sm font-semibold text-ink">
                            Histórico de caronas
                        </span>
                    </span>
                    <ChevronRight class="h-5 w-5 shrink-0 text-ink-soft" :stroke-width="2" aria-hidden="true" />
                </Link>

                <Link
                    :href="route('profile.help')"
                    class="flex min-h-[56px] w-full touch-manipulation items-center justify-between gap-3 px-4 py-3.5 text-left transition hover:bg-surface/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50"
                >
                    <span class="flex min-w-0 items-center gap-3.5">
                        <LifeBuoy class="h-5 w-5 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
                        <span class="truncate font-body text-sm font-semibold text-ink">
                            Ajuda e regras da comunidade
                        </span>
                    </span>
                    <ChevronRight class="h-5 w-5 shrink-0 text-ink-soft" :stroke-width="2" aria-hidden="true" />
                </Link>

                <Link
                    v-if="isAdmin"
                    :href="route('admin.dashboard')"
                    class="flex min-h-[56px] w-full touch-manipulation items-center justify-between gap-3 px-4 py-3.5 text-left transition hover:bg-pastel-lavender/45 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50"
                >
                    <span class="flex min-w-0 items-center gap-3.5">
                        <Shield class="h-5 w-5 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
                        <span class="truncate font-body text-sm font-semibold text-primary-deep">
                            Painel Admin
                        </span>
                    </span>
                    <ChevronRight class="h-5 w-5 shrink-0 text-primary" :stroke-width="2" aria-hidden="true" />
                </Link>

                <button
                    type="button"
                    class="flex min-h-[56px] w-full touch-manipulation items-center gap-3.5 px-4 py-3.5 text-left transition hover:bg-pastel-rose/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-danger/50"
                    @click="showLogoutModal = true"
                >
                    <LogOut class="h-5 w-5 shrink-0 text-danger" :stroke-width="2" aria-hidden="true" />
                    <span class="font-body text-sm font-semibold text-danger">Sair</span>
                </button>
            </nav>

            <!-- Rodapé discreto -->
            <p class="pt-1 text-center font-body text-xs text-ink-soft">
                WeGo MVP · piloto de carona solidária recorrente
            </p>
        </div>

        <!-- Modal centralizado de confirmação de logout (C5) -->
        <WeGoConfirmModal
            :show="showLogoutModal"
            tone="danger"
            title="Sair da conta?"
            description="Você precisará fazer login novamente para acessar suas rotinas."
            cancel-label="Não"
            confirm-label="Sim, sair"
            :processing="loggingOut"
            @confirm="confirmLogout"
            @close="showLogoutModal = false"
        >
            <template #icon>
                <LogOut class="h-7 w-7" :stroke-width="2" />
            </template>
        </WeGoConfirmModal>
    </AuthenticatedLayout>
</template>
