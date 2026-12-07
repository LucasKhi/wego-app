<script setup>
import BottomNav from '@/Components/BottomNav.vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarCheck2,
    CheckCircle2,
    Compass,
    LogOut,
    Route,
    ShieldCheck,
    UserCircle2,
    XCircle,
} from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const desktopNav = [
    { label: 'Rotinas', routeName: 'routines.index', pattern: 'routines.*', icon: Route },
    { label: 'Compatíveis', routeName: 'matches.index', pattern: 'matches.*', icon: Compass },
    { label: 'Agendadas', routeName: 'rides.index', pattern: 'rides.*', icon: CalendarCheck2 },
    { label: 'Perfil', routeName: 'profile.edit', pattern: 'profile.*', icon: UserCircle2 },
];
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <!-- Top Bar (compact on 390px mobile, full nav on desktop) -->
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
            <div class="mx-auto flex h-14 max-w-lg items-center justify-between px-4 md:h-16 md:max-w-5xl md:px-6">
                <Link :href="route('routines.index')" class="flex items-center gap-2.5">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-700 text-white shadow-sm"
                    >
                        <Route class="h-5 w-5" />
                    </div>
                    <div class="leading-tight">
                        <span class="block text-base font-bold tracking-tight text-slate-900">WeGo</span>
                        <span class="block text-[10px] font-medium text-teal-700">Carona solidária</span>
                    </div>
                </Link>

                <!-- Desktop navigation -->
                <nav class="hidden items-center gap-1 md:flex" aria-label="Navegação desktop">
                    <Link
                        v-for="item in desktopNav"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition-colors"
                        :class="
                            route().current(item.pattern)
                                ? 'bg-teal-50 text-teal-800'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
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
                        class="hidden items-center gap-2 rounded-full border border-slate-200 bg-slate-50 py-1 pl-3 pr-2 md:flex"
                    >
                        <span class="text-xs font-semibold text-slate-700">{{ user.name.split(' ')[0] }}</span>
                        <ShieldCheck
                            v-if="user.is_verified"
                            class="h-4 w-4 text-emerald-600"
                            title="Perfil verificado"
                        />
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="rounded-full p-1 text-slate-400 transition hover:bg-slate-200/70 hover:text-slate-700"
                            title="Sair"
                        >
                            <LogOut class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Heading Slot (optional) -->
        <div v-if="$slots.header" class="border-b border-slate-200/70 bg-white">
            <div class="mx-auto max-w-lg px-4 py-4 md:max-w-5xl md:px-6">
                <slot name="header" />
            </div>
        </div>

        <!-- Main content area (mobile-first max-w-lg, responsive to desktop) -->
        <main class="mx-auto max-w-lg px-4 pb-24 pt-4 md:max-w-5xl md:px-6 md:pb-12 md:pt-6">
            <!-- Flash notifications -->
            <div
                v-if="flashSuccess"
                role="status"
                class="mb-4 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 shadow-sm"
            >
                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                <span>{{ flashSuccess }}</span>
            </div>

            <div
                v-if="flashError"
                role="alert"
                class="mb-4 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900 shadow-sm"
            >
                <XCircle class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                <span>{{ flashError }}</span>
            </div>

            <slot />
        </main>

        <!-- Fixed Mobile Bottom Navigation -->
        <BottomNav />
    </div>
</template>
