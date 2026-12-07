<script setup>
import BottomNav from '@/Components/BottomNav.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import WeGoLogo from '@/Components/DesignSystem/WeGoLogo.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, Home, LogOut, MapPin, ShieldCheck, User } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const desktopNav = [
    { label: 'Início', routeName: 'routines.index', pattern: 'routines.*', icon: Home },
    { label: 'Mapa', routeName: 'matches.index', pattern: 'matches.*', icon: MapPin },
    { label: 'Notificações', routeName: 'rides.index', pattern: 'rides.*', icon: Bell },
    { label: 'Perfil', routeName: 'profile.edit', pattern: 'profile.*', icon: User },
];
</script>

<template>
    <div class="min-h-screen bg-surface text-ink">
        <!-- Top Bar (mobile-first 390px, responsive desktop nav) -->
        <header class="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur-md">
            <div class="mx-auto flex h-14 max-w-lg items-center justify-between px-4 md:h-16 md:max-w-5xl md:px-6">
                <Link :href="route('routines.index')">
                    <WeGoLogo size="sm" />
                </Link>

                <!-- Desktop navigation -->
                <nav class="hidden items-center gap-1 md:flex" aria-label="Navegação desktop">
                    <Link
                        v-for="item in desktopNav"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        class="inline-flex items-center gap-2 rounded-full px-3.5 py-2 font-body text-sm font-semibold transition-colors"
                        :class="
                            route().current(item.pattern)
                                ? 'bg-primary-tint text-primary'
                                : 'text-ink-soft hover:bg-surface hover:text-ink'
                        "
                    >
                        <component :is="item.icon" class="h-4 w-4" />
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="flex items-center gap-2">
                    <slot name="header-action" />
                    <div
                        v-if="user"
                        class="hidden items-center gap-2 rounded-full border border-line bg-surface py-1 pl-3 pr-2 md:flex"
                    >
                        <span class="text-xs font-semibold text-ink">{{ user.name.split(' ')[0] }}</span>
                        <ShieldCheck
                            v-if="user.is_verified"
                            class="h-4 w-4 text-accent"
                            title="Comunidade verificada"
                        />
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="rounded-full p-1 text-ink-soft transition hover:bg-danger-tint hover:text-danger"
                            title="Sair"
                        >
                            <LogOut class="h-3.5 w-3.5" />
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
