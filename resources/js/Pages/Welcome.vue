<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { CalendarCheck2, Route, ShieldCheck, Wallet } from 'lucide-vue-next';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});
</script>

<template>
    <Head title="Carona Solidária Recorrente" />

    <div class="min-h-screen bg-gradient-to-b from-teal-900 via-teal-800 to-slate-900 text-white">
        <div class="mx-auto flex min-h-screen max-w-lg flex-col justify-between px-5 py-8 md:max-w-3xl">
            <header class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-white/15 backdrop-blur">
                        <Route class="h-5 w-5 text-teal-200" />
                    </div>
                    <span class="text-lg font-extrabold tracking-tight">WeGo</span>
                </div>

                <div v-if="canLogin" class="flex items-center gap-2">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('routines.index')"
                        class="rounded-xl bg-white px-4 py-2 text-xs font-bold text-teal-900 shadow-sm"
                    >
                        Abrir app
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="rounded-xl px-3.5 py-2 text-xs font-semibold text-teal-100 hover:bg-white/10"
                        >
                            Entrar
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="rounded-xl bg-white px-4 py-2 text-xs font-bold text-teal-900 shadow-sm"
                        >
                            Criar conta
                        </Link>
                    </template>
                </div>
            </header>

            <main class="my-10 space-y-6">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold text-teal-100">
                    <ShieldCheck class="h-3.5 w-3.5 text-emerald-300" />
                    Grande Vitória · Mobilidade Colaborativa
                </div>

                <h1 class="text-3xl font-extrabold leading-tight tracking-tight md:text-4xl">
                    Sua rotina diária, compartilhada com quem faz o mesmo caminho.
                </h1>

                <p class="text-sm leading-relaxed text-teal-100/90 md:text-base">
                    O WeGo conecta motoristas e passageiros em trajetos recorrentes casa–trabalho e
                    casa–faculdade com rateio solidário transparente e privacidade LGPD por padrão.
                </p>

                <div class="grid grid-cols-1 gap-3 pt-2 md:grid-cols-3">
                    <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                        <Route class="h-5 w-5 text-emerald-300" />
                        <h2 class="mt-2 text-sm font-bold">Rotas compatíveis</h2>
                        <p class="mt-1 text-xs text-teal-100/80">
                            Match por proximidade, dias da semana e tolerância de horário.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                        <Wallet class="h-5 w-5 text-emerald-300" />
                        <h2 class="mt-2 text-sm font-bold">Rateio transparente</h2>
                        <p class="mt-1 text-xs text-teal-100/80">
                            Estimativa justa de combustível e manutenção calculada no servidor.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                        <CalendarCheck2 class="h-5 w-5 text-emerald-300" />
                        <h2 class="mt-2 text-sm font-bold">Privacidade LGPD</h2>
                        <p class="mt-1 text-xs text-teal-100/80">
                            Apenas pontos aproximados antes da confirmação mútua.
                        </p>
                    </div>
                </div>
            </main>

            <footer class="flex flex-col gap-3 sm:flex-row">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('routines.index')"
                    class="flex-1 rounded-2xl bg-emerald-400 py-3.5 text-center text-sm font-extrabold text-slate-950 shadow-lg transition hover:bg-emerald-300"
                >
                    Ir para Minhas Rotinas
                </Link>
                <template v-else>
                    <Link
                        :href="route('register')"
                        class="flex-1 rounded-2xl bg-emerald-400 py-3.5 text-center text-sm font-extrabold text-slate-950 shadow-lg transition hover:bg-emerald-300"
                    >
                        Começar gratuitamente
                    </Link>
                    <Link
                        :href="route('login')"
                        class="flex-1 rounded-2xl border border-white/25 bg-white/10 py-3.5 text-center text-sm font-bold text-white backdrop-blur transition hover:bg-white/20"
                    >
                        Já tenho conta
                    </Link>
                </template>
            </footer>
        </div>
    </div>
</template>
