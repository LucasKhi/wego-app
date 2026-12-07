<script setup>
import { getNavigationItems } from '@/constants/routes';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, Home, MapPin, Shield, User } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    activeTab: {
        type: String,
        default: null, // inicio | mapa | notificacoes | perfil | admin
    },
    fixed: {
        type: Boolean,
        default: true,
    },
    items: {
        type: Array,
        default: null,
    },
});

const page = usePage();

const resolvedItems = computed(() =>
    props.items && props.items.length > 0
        ? props.items
        : getNavigationItems(page.props.auth?.user ?? null),
);

const gridClasses = computed(() =>
    resolvedItems.value.length >= 5
        ? 'max-w-[440px] grid-cols-5'
        : 'max-w-[390px] grid-cols-4',
);

const iconMap = {
    home: Home,
    map: MapPin,
    bell: Bell,
    user: User,
    shield: Shield,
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
                ? 'pointer-events-none fixed inset-x-0 bottom-0 z-40 px-3 pb-3 md:hidden'
                : 'w-full max-w-[440px]'
        "
        :style="fixed ? 'padding-bottom: calc(0.75rem + env(safe-area-inset-bottom, 0px));' : undefined"
    >
        <nav
            aria-label="Navegação móvel"
            class="wego-glass-dock pointer-events-auto mx-auto grid min-h-[68px] gap-1 rounded-wego-dock p-1.5"
            :class="gridClasses"
        >
            <component
                :is="item.routeName && typeof route === 'function' ? Link : 'button'"
                v-for="item in resolvedItems"
                :key="item.key"
                :href="item.routeName && typeof route === 'function' ? route(item.routeName) : undefined"
                :type="item.routeName && typeof route === 'function' ? undefined : 'button'"
                :aria-current="isItemActive(item, activeTab) ? 'page' : undefined"
                class="flex min-h-[54px] min-w-0 touch-manipulation flex-col items-center justify-center gap-1 rounded-[24px] px-1.5 py-1.5 text-[11px] font-semibold transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                :class="
                    isItemActive(item, activeTab)
                        ? 'bg-pastel-lavender/95 text-primary-deep shadow-sm ring-1 ring-primary/15'
                        : item.adminOnly
                          ? 'text-primary hover:bg-pastel-lavender/60'
                          : 'text-ink-soft hover:bg-white/60 hover:text-ink'
                "
            >
                <component
                    :is="iconMap[item.icon] || Home"
                    class="h-[22px] w-[22px] shrink-0"
                    :stroke-width="isItemActive(item, activeTab) ? 2.25 : 2"
                    aria-hidden="true"
                />
                <span class="max-w-full truncate leading-none">
                    {{ item.shortLabel || item.label }}
                </span>
            </component>
        </nav>
    </div>
</template>
