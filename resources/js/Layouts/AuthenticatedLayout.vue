<script setup>
import WeGoAvatar from '@/Components/DesignSystem/WeGoAvatar.vue';
import WeGoLogo from '@/Components/DesignSystem/WeGoLogo.vue';
import { getNavigationItems } from '@/constants/routes';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, Home, LogOut, MapPin, Shield, ShieldCheck, User } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps({
    hideMobileHeader: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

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
            :class="{ 'hidden md:block': hideMobileHeader }"
            style="padding-top: env(safe-area-inset-top, 0px);"
        >
            <div
                class="mx-auto flex min-h-[60px] max-w-lg items-center justify-between gap-2 px-4 md:min-h-[68px] md:max-w-5xl md:px-6"
            >
                <Link
                    :href="route('routines.index')"
                    class="inline-flex min-h-[44px] items-center rounded-xl px-1.5 py-1 transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    aria-label="Ir para o início"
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
                        class="inline-flex min-h-[44px] touch-manipulation items-center gap-2 rounded-xl px-4 py-2 font-body text-sm font-semibold transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :class="
                            route().current(item.pattern)
                                ? 'bg-primary-tint text-primary shadow-sm ring-1 ring-primary/15'
                                : item.adminOnly
                                  ? 'text-primary hover:bg-primary-tint/70 hover:text-primary-deep'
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

                    <!-- Desktop account pill (clickable avatar/name -> profile) -->
                    <div
                        v-if="user"
                        class="hidden min-h-[44px] items-center gap-1 rounded-xl border border-line/90 bg-white/85 p-1 shadow-sm md:flex"
                    >
                        <Link
                            :href="route('profile.edit')"
                            aria-label="Abrir perfil"
                            class="inline-flex min-h-[40px] touch-manipulation items-center gap-2 rounded-xl px-2 py-1 transition hover:bg-primary-tint/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            <WeGoAvatar :name="user.name" size="sm" class="!h-8 !w-8 text-[11px]" />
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
                        </Link>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="inline-flex h-10 w-10 touch-manipulation items-center justify-center rounded-xl text-ink-soft transition hover:bg-pastel-rose hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50"
                            title="Sair da conta"
                            aria-label="Sair da conta"
                        >
                            <LogOut class="h-4 w-4" :stroke-width="2" aria-hidden="true" />
                        </Link>
                    </div>

                    <!-- Mobile subpages quick profile + logout -->
                    <div v-if="user" class="flex items-center gap-1.5 md:hidden">
                        <Link
                            :href="route('profile.edit')"
                            aria-label="Abrir perfil"
                            class="inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-xl transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            <WeGoAvatar :name="user.name" size="sm" />
                        </Link>

                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="inline-flex h-11 w-11 touch-manipulation items-center justify-center rounded-xl border border-line/80 bg-white/80 text-ink-soft transition hover:bg-pastel-rose hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50"
                            title="Sair da conta"
                            aria-label="Sair da conta"
                        >
                            <LogOut class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                        </Link>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Heading Slot (optional, calm opaque surface) -->
        <div v-if="$slots.header" class="border-b border-line/80 bg-white/80">
            <div class="mx-auto max-w-lg min-w-0 px-4 py-4 md:max-w-5xl md:px-6 md:py-5">
                <slot name="header" />
            </div>
        </div>

        <!-- Main content area -->
        <main
            id="conteudo-principal"
            tabindex="-1"
            class="mx-auto w-full min-w-0 pb-[max(2rem,env(safe-area-inset-bottom))] focus:outline-none md:max-w-5xl md:pb-14"
            :class="
                hideMobileHeader
                    ? 'max-w-none px-0 pt-0 md:px-6 md:pt-7'
                    : 'max-w-lg px-4 pt-4 md:px-6 md:pt-6'
            "
        >
            <slot />
        </main>
    </div>
</template>
