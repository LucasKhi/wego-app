<script setup>
import {
    WeGoAvatar,
    WeGoBadgeStatus,
    WeGoButton,
    WeGoCardPessoa,
    WeGoCardTrajeto,
    WeGoChipDay,
    WeGoConfirmModal,
    WeGoInfoBanner,
    WeGoInput,
    WeGoLogo,
    WeGoTabBar,
} from '@/Components/DesignSystem';
import Modal from '@/Components/Modal.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Sparkles } from 'lucide-vue-next';
import { ref } from 'vue';

const sampleName = ref('Ana Paula');
const selectedDays = ref(['Seg', 'Ter', 'Qua', 'Qui', 'Sex']);
const allDays = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
const showPreviewModal = ref(false);
const showConfirmPreview = ref(false);

function toggleDay(day) {
    const idx = selectedDays.value.indexOf(day);
    if (idx >= 0) {
        selectedDays.value.splice(idx, 1);
    } else {
        selectedDays.value.push(day);
    }
}

const brandTokens = [
    { name: 'primary', hex: '#5B2D8E', swatch: 'bg-primary' },
    { name: 'primary-deep', hex: '#3E1F66', swatch: 'bg-primary-deep' },
    { name: 'accent', hex: '#3FAE49', swatch: 'bg-accent' },
    { name: 'accent-deep', hex: '#2E7D32', swatch: 'bg-accent-deep' },
    { name: 'warn', hex: '#B45309', swatch: 'bg-warn' },
    { name: 'danger', hex: '#B3261E', swatch: 'bg-danger' },
    { name: 'sky-ink', hex: '#1E5B94', swatch: 'bg-sky-ink' },
    { name: 'ink', hex: '#241A38', swatch: 'bg-ink' },
    { name: 'ink-soft', hex: '#5A5170', swatch: 'bg-ink-soft' },
    { name: 'line', hex: '#E7E2F0', swatch: 'bg-line border border-ink/10' },
];

const pastelTokens = [
    { name: 'canvas', hex: '#F8F6FC', role: 'Fundo calmo geral', swatch: 'bg-canvas border border-line' },
    { name: 'pastel-lavender', hex: '#EFE8FA', role: 'Motorista / Ação', swatch: 'bg-pastel-lavender border border-primary/15' },
    { name: 'pastel-sage', hex: '#E6F5E8', role: 'Confirmado / Economia', swatch: 'bg-pastel-sage border border-accent-deep/15' },
    { name: 'pastel-sky', hex: '#E8F2FC', role: 'Passageiro / Destino', swatch: 'bg-pastel-sky border border-sky-ink/15' },
    { name: 'pastel-butter', hex: '#FDF4D7', role: 'Aviso / Desvio', swatch: 'bg-pastel-butter border border-warn/20' },
    { name: 'pastel-rose', hex: '#FCE8E6', role: 'Alerta / Cancelado', swatch: 'bg-pastel-rose border border-danger/20' },
];
</script>

<template>
    <Head title="Sistema de Design · WeGo" />

    <div class="min-h-[100dvh] bg-canvas px-4 py-6 text-ink sm:px-6 sm:py-8">
        <a href="#conteudo-principal" class="skip-link">
            Pular para o conteúdo principal
        </a>

        <main id="conteudo-principal" tabindex="-1" class="mx-auto max-w-4xl space-y-6 focus:outline-none">
            <!-- Header (Subtle Liquid Glass) -->
            <header
                class="wego-glass-surface flex flex-wrap items-center justify-between gap-4 rounded-wego-showcase p-5 sm:p-6"
            >
                <div class="min-w-0 space-y-1.5">
                    <WeGoLogo size="lg" />
                    <p class="wego-support">
                        Sistema de Design WeGo · Mobile-First, Pastel Neurodivergente (WCAG 2.2 AA) e
                        Liquid Glass Sutil
                    </p>
                </div>
                <Link
                    :href="route('welcome')"
                    class="inline-flex min-h-[44px] touch-manipulation items-center gap-2 rounded-wego-btn border border-line bg-white/90 px-4 py-2 text-sm font-semibold text-primary-deep shadow-sm transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                >
                    <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                    Voltar ao início
                </Link>
            </header>

            <!-- Neurodivergent Pastel Palette -->
            <section class="wego-card-calm space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="wego-title">Paleta Pastel Neurodivergente & Marca WeGo</h2>
                    <p class="mt-1 wego-support">
                        Cores pastéis calmas que reduzem fadiga ocular mantendo contraste mínimo WCAG AA
                        (&ge; 4,5:1) com <code>ink (#241A38)</code> e <code>ink-soft (#5A5170)</code>.
                    </p>
                </div>

                <div>
                    <h3 class="wego-label uppercase tracking-wide text-ink-soft">
                        Superfícies Pastéis Semânticas
                    </h3>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-6">
                        <div
                            v-for="token in pastelTokens"
                            :key="token.name"
                            class="flex flex-col gap-1.5 rounded-2xl border border-line/80 bg-white p-2.5"
                        >
                            <div class="h-12 w-full rounded-xl" :class="token.swatch" />
                            <span class="font-body text-xs font-bold text-ink leading-tight">
                                {{ token.name }}
                            </span>
                            <span class="font-body text-[11px] text-ink-soft leading-snug">
                                {{ token.role }}
                            </span>
                            <span class="font-mono text-[10px] text-ink-soft">{{ token.hex }}</span>
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="wego-label uppercase tracking-wide text-ink-soft">
                        Cores de Marca & Contraste
                    </h3>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                        <div
                            v-for="token in brandTokens"
                            :key="token.name"
                            class="flex flex-col items-start gap-1.5"
                        >
                            <div class="h-10 w-full rounded-xl" :class="token.swatch" />
                            <span class="font-body text-xs font-semibold text-ink leading-tight">
                                {{ token.name }}
                            </span>
                            <span class="font-mono text-[10px] text-ink-soft">{{ token.hex }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Liquid Glass Utilities -->
            <section
                class="rounded-wego-showcase border border-primary/15 bg-gradient-to-br from-pastel-lavender via-pastel-sky to-pastel-sage p-5 sm:p-6"
            >
                <h2 class="wego-title">Apple Liquid Glass Sutil (Progressive Enhancement)</h2>
                <p class="mt-1 wego-support">
                    Aplicado exclusivamente em barras de navegação, dock flutuante, pílulas de filtro e
                    modais — superfícies de leitura permanecem calmas e opacas.
                </p>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="wego-glass-bar rounded-2xl p-4">
                        <p class="font-display text-sm font-extrabold text-primary-deep">.wego-glass-bar</p>
                        <p class="mt-1 text-xs text-ink-soft">Top bar sticky com blur 20px e linha especular.</p>
                    </div>
                    <div class="wego-glass-surface rounded-2xl p-4">
                        <p class="font-display text-sm font-extrabold text-primary-deep">.wego-glass-surface</p>
                        <p class="mt-1 text-xs text-ink-soft">Cards de autenticação e modais/sheets.</p>
                    </div>
                    <div class="flex flex-col items-start justify-between gap-2 rounded-2xl bg-white/40 p-4">
                        <span class="wego-glass-pill inline-flex items-center gap-2 rounded-full px-4 text-xs font-semibold text-ink">
                            <Sparkles class="h-4 w-4 text-primary" aria-hidden="true" />
                            .wego-glass-pill (44px)
                        </span>
                        <p class="text-xs text-ink-soft">Chips táteis translúcidos.</p>
                    </div>
                </div>
            </section>

            <!-- Typography -->
            <section class="wego-card-calm space-y-3 p-5 sm:p-6">
                <h2 class="wego-title">Tipografia Fluida (Nunito + Inter · clamp())</h2>
                <div class="space-y-3 border-t border-line pt-3">
                    <div>
                        <span class="wego-label text-ink-soft">Display · clamp(22px → 30px)</span>
                        <p class="wego-display">Compartilhe trajetos recorrentes com tranquilidade</p>
                    </div>
                    <div>
                        <span class="wego-label text-ink-soft">Título · clamp(17px → 20px)</span>
                        <p class="wego-title">Trajetos compatíveis nesta região</p>
                    </div>
                    <div>
                        <span class="wego-label text-ink-soft">Corpo · 15px · max-width 70ch</span>
                        <p class="wego-body">
                            Divisão estimada de despesas (combustível e manutenção). Sem tarifa ou
                            comissão, com foco em conforto visual e previsibilidade.
                        </p>
                    </div>
                    <div>
                        <span class="wego-label text-ink-soft">Apoio · 13px · ink-soft (#5A5170)</span>
                        <p class="wego-support">
                            LGPD: seu endereço exato nunca é exibido. Mostramos apenas bairro e ponto de
                            encontro aproximado até o aceite mútuo.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Primitives Grid -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <section class="wego-card-calm space-y-5 p-5 sm:p-6">
                    <div>
                        <h3 class="wego-label uppercase tracking-wide text-ink-soft">
                            Botões (44px – 52px Touch Target)
                        </h3>
                        <div class="mt-3 flex flex-wrap items-center gap-2.5">
                            <WeGoButton variant="primary">Confirmar</WeGoButton>
                            <WeGoButton variant="secondary">Entrar</WeGoButton>
                            <WeGoButton variant="accent">Aceitar</WeGoButton>
                            <WeGoButton variant="dashed">
                                <Plus class="h-5 w-5" aria-hidden="true" />
                                Adicionar trajeto
                            </WeGoButton>
                            <WeGoButton variant="glass" @click="showPreviewModal = true">
                                Testar Bottom Sheet
                            </WeGoButton>
                            <WeGoButton variant="danger" @click="showConfirmPreview = true">
                                Testar Popup de Confirmação
                            </WeGoButton>
                        </div>
                    </div>

                    <div>
                        <h3 class="wego-label uppercase tracking-wide text-ink-soft">
                            Chip Dia (44×44 Interativo)
                        </h3>
                        <div class="mt-3 flex flex-wrap gap-2">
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
                        <h3 class="wego-label uppercase tracking-wide text-ink-soft">
                            Badges Semânticos Pastéis
                        </h3>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <WeGoBadgeStatus tone="confirmado" />
                            <WeGoBadgeStatus tone="pendente" />
                            <WeGoBadgeStatus tone="cancelado" />
                            <WeGoBadgeStatus tone="motorista" />
                            <WeGoBadgeStatus tone="passageiro" />
                            <WeGoBadgeStatus tone="info" label="Verificado" />
                        </div>
                    </div>

                    <div>
                        <h3 class="wego-label uppercase tracking-wide text-ink-soft">
                            Avatares (48×48 Táteis)
                        </h3>
                        <div class="mt-3 flex items-center gap-3">
                            <WeGoAvatar name="Ana Paula" tone="primary" />
                            <WeGoAvatar name="Rafael Souza" tone="accent" />
                            <WeGoAvatar name="Camila Martins" tone="sky" />
                            <WeGoAvatar name="Lucas Dias" tone="warn" />
                        </div>
                    </div>
                </section>

                <section class="wego-card-calm space-y-4 p-5 sm:p-6">
                    <WeGoInput
                        id="ds-name"
                        v-model="sampleName"
                        label="Nome completo (48px · 16px sem zoom iOS)"
                        placeholder="Digite seu nome"
                        hint="Texto de apoio com contraste AA garantido."
                    />

                    <div class="space-y-2.5">
                        <h3 class="wego-label uppercase tracking-wide text-ink-soft">
                            Card Trajeto (Ícone 48×48 · 24px)
                        </h3>
                        <WeGoCardTrajeto
                            title="Casa → Trabalho"
                            subtitle="Segunda a Sexta · 08h00"
                            icon-type="driver"
                            tone="lavender"
                            :detour-radius-km="3.5"
                        />
                        <WeGoCardTrajeto
                            title="Faculdade → Casa"
                            subtitle="Segunda, Quarta e Sexta · 18h30"
                            icon-type="passenger"
                            tone="sky"
                        />
                    </div>

                    <div class="space-y-2.5">
                        <h3 class="wego-label uppercase tracking-wide text-ink-soft">Card Pessoa</h3>
                        <WeGoCardPessoa
                            name="Ana Paula"
                            :rating="4.9"
                            meta="Sai às 08h00 · motorista verificada"
                            route-summary="Centro → Jardim da Penha"
                        />
                    </div>
                </section>
            </div>

            <!-- Banners & Liquid Glass Tab Bar -->
            <section class="wego-card-calm space-y-5 p-5 sm:p-6">
                <h2 class="wego-title">Banners com Ícones Grandes (48×48) & Dock Liquid Glass</h2>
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
                        tone="sky"
                        title="Perfil Passageiro"
                        description="Use a mesma conta para oferecer ou solicitar caronas na semana."
                    />
                </div>

                <div
                    class="flex flex-col items-center gap-3 rounded-2xl bg-gradient-to-r from-pastel-lavender via-pastel-sky to-pastel-sage p-6"
                >
                    <span class="wego-label text-ink">
                        Tab Bar Flutuante (.wego-glass-dock · Ícones 22px · Alvos &ge; 54px)
                    </span>
                    <WeGoTabBar :fixed="false" active-tab="inicio" />
                </div>
            </section>
        </main>

        <Modal
            :show="showPreviewModal"
            max-width="md"
            title="Exemplo de Bottom Sheet / Dialog"
            @close="showPreviewModal = false"
        >
            <div class="space-y-4 p-5 sm:p-6">
                <p class="wego-body">
                    No mobile (&lt; 640px), este modal sobe como um <strong>bottom-sheet</strong> com
                    alça superior e espaçamento de área segura; no desktop, centraliza-se com acabamento
                    Liquid Glass sutil.
                </p>
                <WeGoButton block @click="showPreviewModal = false">Entendi</WeGoButton>
            </div>
        </Modal>

        <WeGoConfirmModal
            :show="showConfirmPreview"
            tone="danger"
            title="Remover rotina de carona?"
            description="Esta ação remove permanentemente a rotina selecionada e não pode ser desfeita."
            confirm-label="Sim, remover"
            cancel-label="Voltar"
            @close="showConfirmPreview = false"
            @confirm="showConfirmPreview = false"
        />
    </div>
</template>
