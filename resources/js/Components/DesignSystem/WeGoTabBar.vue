<script setup>
import { Link } from '@inertiajs/vue3';
import { Bell, Home, MapPin, User } from 'lucide-vue-next';

defineProps({
    activeTab: {
        type: String,
        default: null, // inicio | mapa | notificacoes | perfil
    },
    fixed: {
        type: Boolean,
        default: true,
    },
    items: {
        type: Array,
        default: () => [
            { key: 'inicio', label: 'Início', routeName: 'routines.index', pattern: 'routines.*', icon: 'home' },
            { key: 'mapa', label: 'Mapa', routeName: 'matches.index', pattern: 'matches.*', icon: 'map' },
            { key: 'notificacoes', label: 'Notificações', routeName: 'rides.index', pattern: 'rides.*', icon: 'bell' },
            { key: 'perfil', label: 'Perfil', routeName: 'profile.edit', pattern: 'profile.*', icon: 'user' },
        ],
    },
});

const iconMap = {
    home: Home,
    map: MapPin,
    bell: Bell,
    user: User,
};

function isItemActive(item, activeTab) {
    if (activeTab) {
        return item.key === activeTab;
    }
    if (typeof route === 'function' && item.pattern) {
        return route().current(item.pattern);
    }
    return false;
}
</script>

<template>
    <div
        :class="
            fixed
                ? 'pointer-events-none fixed inset-x-0 bottom-0 z-40 px-4 pb-3 md:hidden'
                : 'w-full max-w-[358px]'
        "
        :style="fixed ? 'padding-bottom: calc(0.75rem + env(safe-area-inset-bottom, 0px));' : undefined"
    >
        <nav
            aria-label="Navegação principal"
            class="pointer-events-auto mx-auto grid h-[60px] max-w-[358px] grid-cols-4 gap-1 rounded-wego-dock border border-line bg-white/90 p-1.5 shadow-wego-dock backdrop-blur-md"
        >
            <component
                :is="item.routeName && typeof route === 'function' ? Link : 'button'"
                v-for="item in items"
                :key="item.key"
                :href="item.routeName && typeof route === 'function' ? route(item.routeName) : undefined"
                type="button"
                class="flex flex-col items-center justify-center gap-0.5 rounded-full px-2 text-[11px] font-semibold transition-colors"
                :class="
                    isItemActive(item, activeTab)
                        ? 'bg-primary-tint text-primary'
                        : 'text-ink-soft hover:text-ink'
                "
            >
                <component
                    :is="iconMap[item.icon] || Home"
                    class="h-[18px] w-[18px]"
                    :stroke-width="isItemActive(item, activeTab) ? 2.25 : 1.9"
                />
                <span class="truncate leading-none">{{ item.label }}</span>
            </component>
        </nav>
    </div>
</template>
