<script setup>
import { Link } from '@inertiajs/vue3';
import { CalendarCheck2, Compass, Route, UserCircle2 } from 'lucide-vue-next';

const navItems = [
    {
        label: 'Rotinas',
        routeName: 'routines.index',
        activePattern: 'routines.*',
        icon: Route,
    },
    {
        label: 'Compatíveis',
        routeName: 'matches.index',
        activePattern: 'matches.*',
        icon: Compass,
    },
    {
        label: 'Agendadas',
        routeName: 'rides.index',
        activePattern: 'rides.*',
        icon: CalendarCheck2,
    },
    {
        label: 'Perfil',
        routeName: 'profile.edit',
        activePattern: 'profile.*',
        icon: UserCircle2,
    },
];
</script>

<template>
    <nav
        aria-label="Navegação principal"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/90 bg-white/95 backdrop-blur-md md:hidden"
        style="padding-bottom: env(safe-area-inset-bottom, 0px);"
    >
        <div class="mx-auto grid max-w-lg grid-cols-4">
            <Link
                v-for="item in navItems"
                :key="item.routeName"
                :href="route(item.routeName)"
                class="flex flex-col items-center justify-center gap-1 py-2.5 text-[11px] font-medium transition-colors"
                :class="
                    route().current(item.activePattern)
                        ? 'text-teal-700'
                        : 'text-slate-500 hover:text-slate-800'
                "
            >
                <span
                    class="flex h-7 w-12 items-center justify-center rounded-full transition-colors"
                    :class="
                        route().current(item.activePattern)
                            ? 'bg-teal-50 text-teal-700'
                            : 'bg-transparent'
                    "
                >
                    <component :is="item.icon" class="h-5 w-5" :stroke-width="2" />
                </span>
                <span>{{ item.label }}</span>
            </Link>
        </div>
    </nav>
</template>
