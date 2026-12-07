<script setup>
import {
    WeGoAvatar,
    WeGoBadgeStatus,
    WeGoButton,
    WeGoCardPessoa,
    WeGoCardTrajeto,
    WeGoChipDay,
    WeGoInfoBanner,
    WeGoInput,
    WeGoLogo,
    WeGoTabBar,
} from '@/Components/DesignSystem';
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';

const sampleName = ref('Ana Paula');
const selectedDays = ref(['Seg', 'Ter', 'Qua', 'Qui', 'Sex']);
const allDays = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];

function toggleDay(day) {
    const idx = selectedDays.value.indexOf(day);
    if (idx >= 0) {
        selectedDays.value.splice(idx, 1);
    } else {
        selectedDays.value.push(day);
    }
}

const colorTokens = [
    { name: 'primary', hex: '#5B2D8E', swatch: 'bg-primary' },
    { name: 'primary-deep', hex: '#3E1F66', swatch: 'bg-primary-deep' },
    { name: 'primary-tint', hex: '#F4F0FA', swatch: 'bg-primary-tint border border-line' },
    { name: 'accent', hex: '#3FAE49', swatch: 'bg-accent' },
    { name: 'accent-deep', hex: '#2E7D32', swatch: 'bg-accent-deep' },
    { name: 'accent-tint', hex: '#E9F6EA', swatch: 'bg-accent-tint border border-line' },
    { name: 'warn', hex: '#B45309', swatch: 'bg-warn' },
    { name: 'warn-tint', hex: '#FEF3C7', swatch: 'bg-warn-tint border border-line' },
    { name: 'danger', hex: '#B3261E', swatch: 'bg-danger' },
    { name: 'danger-tint', hex: '#FDECEA', swatch: 'bg-danger-tint border border-line' },
    { name: 'surface', hex: '#F7F5FB', swatch: 'bg-surface border border-line' },
    { name: 'line', hex: '#E7E2F0', swatch: 'bg-line' },
    { name: 'text (ink)', hex: '#241A38', swatch: 'bg-ink' },
    { name: 'text-soft', hex: '#6E6584', swatch: 'bg-ink-soft' },
];
</script>

<template>
    <Head title="01 · Design System" />

    <div class="min-h-screen bg-surface px-4 py-8 text-ink">
        <div class="mx-auto max-w-3xl space-y-6">
            <!-- Header -->
            <header class="flex flex-wrap items-center justify-between gap-4 rounded-wego-showcase border border-line bg-wego-bg p-5 shadow-wego-card">
                <div class="space-y-1">
                    <WeGoLogo size="lg" />
                    <p class="wego-support">
                        01 · Design System — Tokens e componentes base extraídos do protótipo Pen.dev
                    </p>
                </div>
                <Link
                    :href="route('welcome')"
                    class="rounded-wego-btn border border-line px-3.5 py-2 text-xs font-semibold text-primary hover:bg-primary-tint"
                >
                    Voltar ao app
                </Link>
            </header>

            <!-- Color Tokens -->
            <section class="rounded-wego-showcase border border-line bg-wego-bg p-5 shadow-wego-card">
                <h2 class="wego-title">Paleta Semântica (Tailwind Tokens)</h2>
                <p class="mt-1 wego-support">
                    Configurados em <code>tailwind.config.js</code> e como variáveis CSS em <code>resources/css/app.css</code>.
                </p>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-7">
                    <div
                        v-for="token in colorTokens"
                        :key="token.name"
                        class="flex flex-col items-start gap-1.5"
                    >
                        <div class="h-11 w-full rounded-xl" :class="token.swatch" />
                        <span class="font-body text-[11px] font-semibold text-ink leading-tight">
                            {{ token.name }}
                        </span>
                        <span class="font-mono text-[10px] text-ink-soft">{{ token.hex }}</span>
                    </div>
                </div>
            </section>

            <!-- Typography -->
            <section class="rounded-wego-showcase border border-line bg-wego-bg p-5 shadow-wego-card space-y-3">
                <h2 class="wego-title">Tipografia (Nunito + Inter)</h2>
                <div class="space-y-2.5 border-t border-line pt-3">
                    <div>
                        <span class="wego-label">Display · Nunito 800 · 24px</span>
                        <p class="wego-display">Compartilhe trajetos recorrentes com quem faz a mesma rotina</p>
                    </div>
                    <div>
                        <span class="wego-label">Título · Nunito 800 · 18px</span>
                        <p class="wego-title">Trajetos compatíveis nesta região</p>
                    </div>
                    <div>
                        <span class="wego-label">Corpo · Inter 400 · 14px</span>
                        <p class="wego-body">
                            Divisão estimada de despesas (combustível e estacionamento). Sem tarifa ou comissão.
                        </p>
                    </div>
                    <div>
                        <span class="wego-label">Apoio · Inter 400 · 12px</span>
                        <p class="wego-support">
                            LGPD: seu endereço exato nunca é exibido. Mostramos apenas bairro e ponto de encontro aproximado.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Primitives Grid -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Buttons & Chips & Badges -->
                <section class="rounded-wego-showcase border border-line bg-wego-bg p-5 shadow-wego-card space-y-5">
                    <div>
                        <h3 class="wego-label uppercase tracking-wide">Botões</h3>
                        <div class="mt-2.5 flex flex-wrap items-center gap-2.5">
                            <WeGoButton variant="primary">Confirmar</WeGoButton>
                            <WeGoButton variant="secondary">Entrar</WeGoButton>
                            <WeGoButton variant="dashed">
                                <Plus class="h-4 w-4" />
                                Adicionar trajeto
                            </WeGoButton>
                        </div>
                    </div>

                    <div>
                        <h3 class="wego-label uppercase tracking-wide">Chip Dia (interativo)</h3>
                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            <WeGoChipDay
                                v-for="day in allDays"
                                :key="day"
                                :label="day"
                                :active="selectedDays.includes(day)"
                                @click="toggleDay(day)"
                            />
                        </div>
                    </div>

                    <div>
                        <h3 class="wego-label uppercase tracking-wide">Badge Status</h3>
                        <div class="mt-2.5 flex flex-wrap gap-2">
                            <WeGoBadgeStatus tone="confirmado" />
                            <WeGoBadgeStatus tone="pendente" />
                            <WeGoBadgeStatus tone="cancelado" />
                        </div>
                    </div>

                    <div>
                        <h3 class="wego-label uppercase tracking-wide">Avatares</h3>
                        <div class="mt-2.5 flex items-center gap-2.5">
                            <WeGoAvatar name="Ana Paula" tone="primary" />
                            <WeGoAvatar name="Rafael Souza" tone="accent" />
                            <WeGoAvatar name="Camila Martins" tone="warn" />
                        </div>
                    </div>
                </section>

                <!-- Input & Cards -->
                <section class="rounded-wego-showcase border border-line bg-wego-bg p-5 shadow-wego-card space-y-4">
                    <WeGoInput
                        id="ds-name"
                        v-model="sampleName"
                        label="Nome completo"
                        placeholder="Digite seu nome"
                    />

                    <div class="space-y-2.5">
                        <h3 class="wego-label uppercase tracking-wide">Card Trajeto</h3>
                        <WeGoCardTrajeto
                            title="Casa → Trabalho"
                            subtitle="Segunda a Sexta · 08h00"
                            icon-type="home"
                        />
                    </div>

                    <div class="space-y-2.5">
                        <h3 class="wego-label uppercase tracking-wide">Card Pessoa</h3>
                        <WeGoCardPessoa
                            name="Ana Paula"
                            :rating="4.9"
                            meta="Sai às 08h00 · motorista"
                            route-summary="Centro → Jardim da Penha"
                        />
                    </div>
                </section>
            </div>

            <!-- Banners & Tab Bar -->
            <section class="rounded-wego-showcase border border-line bg-wego-bg p-5 shadow-wego-card space-y-4">
                <h2 class="wego-title">Banners Semânticos & Tab Bar Flutuante</h2>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <WeGoInfoBanner
                        tone="accent"
                        title="Divisão de custos · R$ 12,00 por pessoa"
                        description="Divisão estimada de despesas entre 3 participantes. Sem tarifa ou comissão."
                    />
                    <WeGoInfoBanner
                        tone="primary"
                        title="Privacidade LGPD"
                        description="Localizações aproximadas · seu endereço exato nunca é exibido."
                    />
                    <WeGoInfoBanner
                        tone="warn"
                        title="Aguardando aceite"
                        description="Nada é cobrado ou confirmado antes do aceite da motorista."
                    />
                    <WeGoInfoBanner
                        tone="danger"
                        title="Carona de amanhã cancelada"
                        description="Avisos com antecedência não afetam a reputação de ninguém."
                    />
                </div>

                <div class="flex flex-col items-center gap-3 rounded-2xl bg-surface p-5">
                    <span class="wego-label">Tab Bar (358 × 60 · Pill Flutuante)</span>
                    <WeGoTabBar :fixed="false" active-tab="inicio" />
                </div>
            </section>
        </div>
    </div>
</template>
