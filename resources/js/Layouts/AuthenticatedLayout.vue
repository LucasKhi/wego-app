<script setup>
import BottomNav from '@/Components/BottomNav.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import WeGoLogo from '@/Components/DesignSystem/WeGoLogo.vue';
import { getNavigationItems } from '@/constants/routes';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, Home, LogOut, MapPin, Shield, ShieldCheck, User } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const iconMap = {
    home: Home,
    map: MapPin,
    bell: Bell,
    user: User,
    shield: Shield,
};

const desktopNav = computed(() =>
    getNavigationItems(user.value).map((item) => ({
        ...item,
        iconComponent: iconMap[item.icon] || Home,
    })),
);
</script>

<template>
    <div class="min-h-screen bg-surface text-ink">
        <!-- Top Bar (mobile-first, responsive desktop nav) -->
        <header class="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur-md">
            <div
                class="mx-auto flex h-14 max-w-lg items-center justify-between gap-2 px-4 md:h-16 md:max-w-5xl md:px-6"
            >
                <Link
                    :href="route('routines.index')"
                    class="rounded-xl px-1 py-0.5 transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    aria-label="Ir para Minhas Rotinas"
                >
                    <WeGoLogo size="sm" />
                </Link>

                <!-- Desktop navigation (RBAC-aware via getNavigationItems) -->
                <nav class="hidden items-center gap-1 md:flex" aria-label="Navegação principal">
                    <Link
                        v-for="item in desktopNav"
                        :key="item.key"
                        :href="route(item.routeName)"
                        :aria-current="route().current(item.pattern) ? 'page' : undefined"
                        class="inline-flex items-center gap-2 rounded-full px-3.5 py-2 font-body text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :class="
                            route().current(item.pattern)
                                ? 'bg-primary-tint text-primary-deep'
                                : item.adminOnly
                                  ? 'text-primary hover:bg-primary-tint/70 hover:text-primary-deep'
                                  : 'text-ink-soft hover:bg-surface hover:text-ink'
                        "
                    >
                        <component :is="item.iconComponent" class="h-4 w-4" aria-hidden="true" />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="flex items-center gap-2">
                    <slot name="header-action" />
                    <div
                        v-if="user"
                        class="hidden items-center gap-2 rounded-full border border-line bg-surface py-1 pl-3 pr-2 md:flex"
                    >
                        <span class="text-xs font-semibold text-ink">
                            {{ user.name.split(' ')[0] }}
                        </span>
                        <span
                            v-if="user.is_admin"
                            class="rounded-full bg-primary px-2 py-0.5 text-[10px] font-bold tracking-wide text-white"
                            title="Conta com privilégios administrativos"
                        >
                            ADM
                        </span>
                        <ShieldCheck
                            v-if="user.has_verified_email || user.is_verified"
                            class="h-4 w-4 text-accent-deep"
                            title="E-mail verificado"
                            aria-label="E-mail verificado"
                        />
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="rounded-full p-1 text-ink-soft transition hover:bg-danger-tint hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50"
                            title="Sair da conta"
                            aria-label="Sair da conta"
                        >
                            <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
                        </Link>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Heading Slot (optional) -->
        <div v-if="$slots.header" class="border-b border-line bg-wego-bg">
            <div class="mx-auto max-w-lg px-4 py-4 md:max-w-5xl md:px-6">
                <slot name="header" />
            </div>
        </div>

        <!-- Main content area -->
        <main class="mx-auto max-w-lg px-4 pb-28 pt-4 md:max-w-5xl md:px-6 md:pb-12 md:pt-6">
            <WeGoInfoBanner
                v-if="flashSuccess"
                tone="accent"
                :description="flashSuccess"
                class="mb-4"
            />

            <WeGoInfoBanner
                v-if="flashError"
                tone="danger"
                :description="flashError"
                class="mb-4"
            />

            <slot />
        </main>

        <!-- Fixed Mobile Floating Tab Bar -->
        <BottomNav />
    </div>
</template>
