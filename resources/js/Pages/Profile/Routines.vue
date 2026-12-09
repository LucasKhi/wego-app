<script setup>
import WeGoBadgeStatus from '@/Components/DesignSystem/WeGoBadgeStatus.vue';
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoConfirmModal from '@/Components/DesignSystem/WeGoConfirmModal.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import Modal from '@/Components/Modal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    PauseCircle,
    Pencil,
    PlayCircle,
    Plus,
    Search,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    routines: {
        type: Array,
        default: () => [],
    },
    dayOptions: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const managedRoutine = ref(null);
const routineToDelete = ref(null);
const togglingId = ref(null);
const deletingRoutine = ref(false);

const weekDays = computed(() => {
    if (props.dayOptions?.length) {
        return props.dayOptions;
    }
    return [
        { value: 'mon', short: 'Seg' },
        { value: 'tue', short: 'Ter' },
        { value: 'wed', short: 'Qua' },
        { value: 'thu', short: 'Qui' },
        { value: 'fri', short: 'Sex' },
        { value: 'sat', short: 'Sáb' },
        { value: 'sun', short: 'Dom' },
    ];
});

function formatTime(timeStr) {
    if (!timeStr) return '--h--';
    const [hh = '00', mm = '00'] = String(timeStr).split(':');
    return `${hh}h${mm}`;
}

function formatDetourKm(km) {
    const num = Number(km ?? 0);
    if (!Number.isFinite(num) || num <= 0) return null;
    const formatted = Number.isInteger(num) ? String(num) : num.toFixed(1).replace('.', ',');
    return `Desvio máx. ${formatted} km`;
}

function isDayActive(routine, dayValue) {
    return Array.isArray(routine.days_of_week) && routine.days_of_week.includes(dayValue);
}

function openManageModal(routine) {
    managedRoutine.value = routine;
}

function closeManageModal() {
    if (togglingId.value !== null) return;
    managedRoutine.value = null;
}

function toggleRoutine(routine) {
    if (!routine || togglingId.value !== null) return;
    togglingId.value = routine.id;

    router.patch(
        route('routines.toggle', routine.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                togglingId.value = null;
                managedRoutine.value = null;
            },
        },
    );
}

function requestDeleteRoutine(routine) {
    managedRoutine.value = null;
    routineToDelete.value = routine;
}

function confirmDeleteRoutine() {
    const target = routineToDelete.value;
    if (!target || deletingRoutine.value) return;

    deletingRoutine.value = true;
    router.delete(route('routines.destroy', target.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingRoutine.value = false;
            routineToDelete.value = null;
        },
    });
}
</script>

<template>
    <Head title="Minhas rotinas" />

    <AuthenticatedLayout :hide-mobile-header="true">
        <div
            class="mx-auto w-full max-w-lg space-y-4 px-4 pb-10 md:max-w-xl md:px-0"
            style="padding-top: max(1rem, env(safe-area-inset-top, 0px));"
        >
            <!-- Top bar limpa (← Minhas rotinas) -->
            <header class="flex items-center gap-2">
                <Link
                    :href="route('profile.edit')"
                    class="inline-flex h-11 w-11 shrink-0 touch-manipulation items-center justify-center rounded-xl text-ink transition hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    aria-label="Voltar para o perfil"
                >
                    <ArrowLeft class="h-5 w-5" :stroke-width="2.2" aria-hidden="true" />
                </Link>
                <h1 class="truncate font-display text-xl font-extrabold text-ink">
                    Minhas rotinas
                </h1>
            </header>

            <WeGoInfoBanner
                v-if="flashSuccess"
                tone="accent"
                :description="flashSuccess"
            />
            <WeGoInfoBanner
                v-if="flashError"
                tone="danger"
                :description="flashError"
            />

            <!-- Estado vazio -->
            <section
                v-if="routines.length === 0"
                class="rounded-xl border border-line bg-white p-6 text-center shadow-wego-card"
            >
                <p class="font-display text-base font-extrabold text-ink">
                    Nenhuma rotina cadastrada
                </p>
                <p class="mt-1 font-body text-sm text-ink-soft">
                    Cadastre seu trajeto recorrente no mapa da Home para encontrar caronas.
                </p>
            </section>

            <!-- Lista vertical de rotinas (fiel ao print C2) -->
            <div v-else class="space-y-4">
                <article
                    v-for="routine in routines"
                    :key="routine.id"
                    class="space-y-3 rounded-xl border border-line bg-white p-4 shadow-wego-card transition"
                    :class="routine.is_active ? '' : 'opacity-75'"
                >
                    <!-- Topo: título + horário (+X laranja só para passageiro) -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate font-display text-base font-extrabold text-ink">
                                {{ routine.title }}
                            </h2>
                            <div v-if="!routine.is_active" class="mt-1">
                                <WeGoBadgeStatus tone="neutro" size="sm" label="Pausada" />
                            </div>
                        </div>

                        <div class="flex shrink-0 items-baseline gap-1">
                            <span class="font-display text-lg font-extrabold text-primary">
                                {{ formatTime(routine.departure_time) }}
                            </span>
                            <span
                                v-if="
                                    routine.role_in_routine === 'passenger' &&
                                    Number(routine.time_tolerance_minutes) > 0
                                "
                                class="font-body text-xs font-extrabold text-warn"
                            >
                                +{{ routine.time_tolerance_minutes }}
                            </span>
                        </div>
                    </div>

                    <!-- Barra roxa de 7 dias com círculos brancos ativos -->
                    <div
                        class="grid grid-cols-7 gap-1 rounded-xl bg-primary p-1.5"
                        aria-label="Dias da semana da rotina"
                    >
                        <div
                            v-for="day in weekDays"
                            :key="day.value"
                            class="flex items-center justify-center"
                        >
                            <span
                                class="inline-flex h-8 w-8 items-center justify-center rounded-full font-body text-[11px] transition"
                                :class="
                                    isDayActive(routine, day.value)
                                        ? 'bg-white font-extrabold text-primary shadow-sm'
                                        : 'font-medium text-white/75'
                                "
                            >
                                {{ day.short }}
                            </span>
                        </div>
                    </div>

                    <!-- Caixa Origem / Destino -->
                    <div class="space-y-1.5 rounded-xl bg-surface px-3.5 py-2.5 text-sm">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="h-2.5 w-2.5 shrink-0 rounded-full bg-primary"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 truncate font-body font-medium text-ink">
                                {{ routine.origin_label }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span
                                class="h-2.5 w-2.5 shrink-0 rounded-[3px] bg-accent"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 truncate font-body font-medium text-ink">
                                {{ routine.destination_label }}
                            </span>
                        </div>
                        <p
                            v-if="
                                routine.role_in_routine === 'driver' &&
                                formatDetourKm(routine.detour_radius_km)
                            "
                            class="pt-0.5 font-body text-[11px] font-medium text-ink-soft"
                        >
                            {{ formatDetourKm(routine.detour_radius_km) }}
                        </p>
                    </div>

                    <!-- Ações inferiores: Pencil + Ver caronas -->
                    <div class="flex items-center gap-2.5">
                        <button
                            type="button"
                            class="inline-flex h-12 w-12 shrink-0 touch-manipulation items-center justify-center rounded-xl border border-line bg-white text-primary transition hover:bg-pastel-lavender/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :aria-label="`Gerenciar rotina ${routine.title}`"
                            title="Gerenciar rotina"
                            @click="openManageModal(routine)"
                        >
                            <Pencil class="h-5 w-5" :stroke-width="2" aria-hidden="true" />
                        </button>

                        <Link
                            v-if="routine.is_active"
                            :href="route('matches.index', { routine_id: routine.id })"
                            class="inline-flex min-h-[48px] flex-1 touch-manipulation items-center justify-center gap-2 rounded-xl bg-primary px-4 font-body text-sm font-semibold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                        >
                            <Search class="h-4 w-4 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                            <span>Ver caronas</span>
                        </Link>

                        <button
                            v-else
                            type="button"
                            class="inline-flex min-h-[48px] flex-1 touch-manipulation items-center justify-center gap-2 rounded-xl border border-line bg-surface px-4 font-body text-sm font-semibold text-ink-soft transition hover:bg-pastel-lavender/60 hover:text-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            @click="toggleRoutine(routine)"
                        >
                            <PlayCircle class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                            <span>Reativar rotina</span>
                        </button>
                    </div>
                </article>
            </div>

            <!-- Botão inferior + Nova rotina (leva para Home buscar e salvar) -->
            <div class="pt-1">
                <Link
                    :href="route('routines.index')"
                    class="inline-flex min-h-[52px] w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-primary px-5 font-body text-base font-bold text-white shadow-wego-card transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2"
                >
                    <Plus class="h-5 w-5 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                    <span>Nova rotina</span>
                </Link>
            </div>
        </div>

        <!-- Modal de gestão da rotina (Pausar/Reativar + Remover) -->
        <Modal
            :show="Boolean(managedRoutine)"
            :title="managedRoutine?.title || 'Gerenciar rotina'"
            max-width="md"
            @close="closeManageModal"
        >
            <div v-if="managedRoutine" class="space-y-3 p-5">
                <WeGoButton
                    variant="secondary"
                    size="md"
                    block
                    :loading="togglingId === managedRoutine.id"
                    :disabled="togglingId === managedRoutine.id"
                    @click="toggleRoutine(managedRoutine)"
                >
                    <PauseCircle
                        v-if="managedRoutine.is_active && togglingId !== managedRoutine.id"
                        class="h-5 w-5 shrink-0"
                        :stroke-width="2"
                        aria-hidden="true"
                    />
                    <PlayCircle
                        v-else-if="togglingId !== managedRoutine.id"
                        class="h-5 w-5 shrink-0"
                        :stroke-width="2"
                        aria-hidden="true"
                    />
                    <span>
                        {{ managedRoutine.is_active ? 'Pausar rotina' : 'Reativar rotina' }}
                    </span>
                </WeGoButton>

                <WeGoButton
                    variant="danger"
                    size="md"
                    block
                    :disabled="togglingId === managedRoutine.id"
                    @click="requestDeleteRoutine(managedRoutine)"
                >
                    <Trash2 class="h-5 w-5 shrink-0" :stroke-width="2" aria-hidden="true" />
                    <span>Remover rotina</span>
                </WeGoButton>
            </div>
        </Modal>

        <!-- Popup centralizado de confirmação de remoção -->
        <WeGoConfirmModal
            :show="Boolean(routineToDelete)"
            tone="danger"
            title="Remover rotina?"
            :description="
                routineToDelete
                    ? `A rotina '${routineToDelete.title}' será excluída permanentemente.`
                    : ''
            "
            confirm-label="Sim, remover"
            cancel-label="Cancelar"
            :processing="deletingRoutine"
            @confirm="confirmDeleteRoutine"
            @close="routineToDelete = null"
        >
            <template #icon>
                <Trash2 class="h-7 w-7" :stroke-width="2" />
            </template>
        </WeGoConfirmModal>
    </AuthenticatedLayout>
</template>
