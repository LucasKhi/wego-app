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
    <div class="min-h-[100dvh] bg-canvas text-ink">
        <a href="#conteudo-principal" class="skip-link">
            Pular para o conteúdo principal
        </a>

        <!-- Top Bar: Subtle Apple Liquid Glass + Safe Area Top -->
        <header
            class="wego-glass-bar sticky top-0 z-30"
            style="padding-top: env(safe-area-inset-top, 0px);"
        >
            <div
                class="mx-auto flex min-h-[60px] max-w-lg items-center justify-between gap-2 px-4 md:min-h-[68px] md:max-w-5xl md:px-6"
            >
                <Link
                    :href="route('routines.index')"
                    class="inline-flex min-h-[44px] items-center rounded-2xl px-1.5 py-1 transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    aria-label="Ir para Minhas Rotinas"
                >
                    <WeGoLogo size="sm" />
                </Link>

                <!-- Desktop navigation (RBAC-aware via getNavigationItems) -->
                <nav class="hidden items-center gap-1.5 md:flex" aria-label="Navegação principal">
                    <Link
                        v-for="item in desktopNav"
                        :key="item.key"
                        :href="route(item.routeName)"
                        :aria-current="route().current(item.pattern) ? 'page' : undefined"
                        class="inline-flex min-h-[44px] touch-manipulation items-center gap-2 rounded-full px-4 py-2 font-body text-sm font-semibold transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :class="
                            route().current(item.pattern)
                                ? 'bg-pastel-lavender text-primary-deep shadow-sm ring-1 ring-primary/15'
                                : item.adminOnly
                                  ? 'text-primary hover:bg-pastel-lavender/70 hover:text-primary-deep'
                                  : 'text-ink-soft hover:bg-white/75 hover:text-ink'
                        "
                    >
                        <component
                            :is="item.iconComponent"
                            class="h-5 w-5 shrink-0"
                            :stroke-width="route().current(item.pattern) ? 2.2 : 2"
                            aria-hidden="true"
                        />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="flex items-center gap-2">
                    <slot name="header-action" />

                    <!-- Desktop account pill -->
                    <div
                        v-if="user"
                        class="hidden min-h-[44px] items-center gap-2 rounded-full border border-line/90 bg-white/85 py-1 pl-3.5 pr-1 shadow-sm md:flex"
                    >
                        <span class="max-w-[120px] truncate text-xs font-semibold text-ink">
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
                            class="h-4 w-4 shrink-0 text-accent-deep"
                            title="E-mail verificado"
                            aria-label="E-mail verificado"
                        />
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="inline-flex h-10 w-10 touch-manipulation items-center justify-center rounded-full text-ink-soft transition hover:bg-pastel-rose hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50"
                            title="Sair da conta"
                            aria-label="Sair da conta"
                        >
                            <LogOut class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                        </Link>
                    </div>

                    <!-- Mobile accessible logout button -->
                    <Link
                        v-if="user"
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-2xl border border-line/80 bg-white/80 text-ink-soft transition hover:bg-pastel-rose hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50 md:hidden"
                        title="Sair da conta"
                        aria-label="Sair da conta"
                    >
                        <LogOut class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                    </Link>
                </div>
            </div>
        </header>

        <!-- Page Heading Slot (optional, calm opaque surface) -->
        <div v-if="$slots.header" class="border-b border-line/80 bg-white/80">
            <div class="mx-auto max-w-lg min-w-0 px-4 py-4 md:max-w-5xl md:px-6 md:py-5">
                <slot name="header" />
            </div>
        </div>

        <!-- Main content area with generous mobile clearance above floating Liquid Glass dock -->
        <main
            id="conteudo-principal"
            tabindex="-1"
            class="mx-auto w-full max-w-lg min-w-0 px-4 pb-32 pt-4 focus:outline-none md:max-w-5xl md:px-6 md:pb-14 md:pt-6"
        >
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

        <!-- Fixed Mobile Floating Liquid Glass Tab Bar -->
        <BottomNav />
    </div>
</template>
