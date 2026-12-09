<script setup>
import WeGoButton from '@/Components/DesignSystem/WeGoButton.vue';
import WeGoInfoBanner from '@/Components/DesignSystem/WeGoInfoBanner.vue';
import WeGoInput from '@/Components/DesignSystem/WeGoInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { Car, CheckCircle2, RotateCcw, Trash2, UserRound } from 'lucide-vue-next';
import { computed, watch } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
    genderOptions: {
        type: Array,
        default: () => [
            { value: 'female', label: 'Feminino' },
            { value: 'male', label: 'Masculino' },
            { value: 'non_binary', label: 'Não-binário' },
            { value: 'prefer_not_to_say', label: 'Prefiro não informar' },
            { value: 'other', label: 'Outro' },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const isEmailUnverified = computed(
    () => user.value?.email_verified_at === null && !user.value?.is_verified,
);
const hasExistingVehicle = computed(() => Boolean(user.value?.has_vehicle || user.value?.vehicle));

const form = useForm({
    name: user.value?.name ?? '',
    birth_date: user.value?.birth_date ?? '',
    email: user.value?.email ?? '',
    gender: user.value?.gender ?? '',
    vehicle_model: user.value?.vehicle?.model ?? '',
    vehicle_plate: user.value?.vehicle?.plate ?? '',
    vehicle_color: user.value?.vehicle?.color ?? '',
    remove_vehicle: false,
});

watch(
    () => user.value,
    (next) => {
        if (!next) return;
        form.name = next.name ?? '';
        form.birth_date = next.birth_date ?? '';
        form.email = next.email ?? '';
        form.gender = next.gender ?? '';
        form.vehicle_model = next.vehicle?.model ?? '';
        form.vehicle_plate = next.vehicle?.plate ?? '';
        form.vehicle_color = next.vehicle?.color ?? '';
        form.remove_vehicle = false;
    },
);

function markRemoveVehicle() {
    form.vehicle_model = '';
    form.vehicle_plate = '';
    form.vehicle_color = '';
    form.remove_vehicle = true;
}

function undoRemoveVehicle() {
    form.vehicle_model = user.value?.vehicle?.model ?? '';
    form.vehicle_plate = user.value?.vehicle?.plate ?? '';
    form.vehicle_color = user.value?.vehicle?.color ?? '';
    form.remove_vehicle = false;
}

function submitProfile() {
    if (form.vehicle_model || form.vehicle_plate || form.vehicle_color) {
        form.remove_vehicle = false;
    }

    form.patch(route('profile.update'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <section>
        <header class="flex items-center gap-3.5">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-sky-ink/15 bg-pastel-sky text-sky-ink shadow-sm"
                aria-hidden="true"
            >
                <UserRound class="h-6 w-6" :stroke-width="2" />
            </div>

            <h2 class="wego-title">Seus dados</h2>
        </header>

        <form class="mt-5 space-y-4" @submit.prevent="submitProfile">
            <WeGoInput
                id="profile-name"
                v-model="form.name"
                name="name"
                type="text"
                label="Nome"
                placeholder="Seu nome completo"
                required
                autocomplete="name"
                :error="form.errors.name"
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <WeGoInput
                    id="profile-birth-date"
                    v-model="form.birth_date"
                    name="birth_date"
                    type="date"
                    label="Data de nascimento"
                    autocomplete="bday"
                    :error="form.errors.birth_date"
                />

                <div class="min-w-0">
                    <label
                        for="profile-gender"
                        class="mb-1.5 block font-body text-xs font-semibold text-ink"
                    >
                        Gênero
                    </label>
                    <select
                        id="profile-gender"
                        v-model="form.gender"
                        name="gender"
                        class="min-h-[48px] w-full rounded-xl border border-line bg-white/95 px-3.5 py-2.5 font-body text-base text-ink transition focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/25"
                        :class="{
                            'border-danger focus:border-danger focus:ring-danger/25':
                                form.errors.gender,
                        }"
                    >
                        <option value="">Selecione...</option>
                        <option
                            v-for="option in genderOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <p
                        v-if="form.errors.gender"
                        class="mt-1.5 font-body text-xs font-medium text-danger"
                    >
                        {{ form.errors.gender }}
                    </p>
                </div>
            </div>

            <WeGoInput
                id="profile-email"
                v-model="form.email"
                name="email"
                type="email"
                inputmode="email"
                label="E-mail"
                placeholder="voce@exemplo.com.br"
                required
                autocomplete="username"
                :error="form.errors.email"
            />

            <!-- Bloco Dados do Carro -->
            <div class="space-y-3.5 rounded-xl border border-line bg-surface/75 p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-primary/15 bg-pastel-lavender text-primary-deep"
                            aria-hidden="true"
                        >
                            <Car class="h-5 w-5" :stroke-width="2" />
                        </span>
                        <div class="min-w-0">
                            <h3 class="font-display text-sm font-extrabold text-ink">
                                Dados do carro
                            </h3>
                            <p class="font-body text-xs text-ink-soft">
                                Opcional — necessário apenas para oferecer caronas.
                            </p>
                        </div>
                    </div>

                    <button
                        v-if="hasExistingVehicle && !form.remove_vehicle"
                        type="button"
                        class="inline-flex min-h-[44px] shrink-0 touch-manipulation items-center gap-1.5 rounded-xl px-2.5 text-xs font-semibold text-danger transition hover:bg-pastel-rose/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50"
                        @click="markRemoveVehicle"
                    >
                        <Trash2 class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                        <span class="hidden sm:inline">Remover</span>
                    </button>
                </div>

                <div
                    v-if="form.remove_vehicle"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-danger/25 bg-pastel-rose/60 px-3.5 py-2.5 text-xs font-semibold text-danger"
                >
                    <span>O carro cadastrado será removido ao salvar.</span>
                    <button
                        type="button"
                        class="inline-flex min-h-[44px] items-center gap-1 rounded-xl px-2.5 text-xs font-bold text-primary-deep underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="undoRemoveVehicle"
                    >
                        <RotateCcw class="h-3.5 w-3.5" :stroke-width="2" aria-hidden="true" />
                        <span>Desfazer</span>
                    </button>
                </div>

                <div v-else class="space-y-3.5">
                    <WeGoInput
                        id="profile-vehicle-model"
                        v-model="form.vehicle_model"
                        name="vehicle_model"
                        type="text"
                        label="Modelo do carro"
                        placeholder="Ex.: Hyundai HB20"
                        :error="form.errors.vehicle_model"
                    />

                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <WeGoInput
                            id="profile-vehicle-plate"
                            v-model="form.vehicle_plate"
                            name="vehicle_plate"
                            type="text"
                            label="Placa"
                            placeholder="Ex.: RQA-4E21"
                            :error="form.errors.vehicle_plate"
                        />

                        <WeGoInput
                            id="profile-vehicle-color"
                            v-model="form.vehicle_color"
                            name="vehicle_color"
                            type="text"
                            label="Cor do carro"
                            placeholder="Ex.: Prata"
                            :error="form.errors.vehicle_color"
                        />
                    </div>
                </div>
            </div>

            <div v-if="mustVerifyEmail && isEmailUnverified" class="space-y-3">
                <WeGoInfoBanner tone="warn" title="E-mail pendente de confirmação">
                    <div class="mt-2.5 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                        <Link
                            :href="route('verification.notice')"
                            class="inline-flex min-h-[44px] touch-manipulation items-center justify-center rounded-wego-btn bg-primary px-4 text-xs font-semibold text-white transition hover:bg-primary-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            Informar código
                        </Link>
                        <Link
                            :href="route('verification.send')"
                            method="post"
                            as="button"
                            class="inline-flex min-h-[44px] touch-manipulation items-center justify-center rounded-wego-btn border border-primary/30 bg-white/90 px-4 text-xs font-semibold text-primary-deep transition hover:bg-pastel-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        >
                            Reenviar código
                        </Link>
                    </div>
                </WeGoInfoBanner>

                <WeGoInfoBanner
                    v-show="
                        status === 'verification-link-sent' || status === 'verification-code-sent'
                    "
                    tone="accent"
                    description="Novo código enviado para o seu e-mail."
                />
            </div>

            <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-4">
                <WeGoButton
                    type="submit"
                    class="w-full sm:w-auto"
                    :loading="form.processing"
                    :disabled="form.processing"
                >
                    Salvar
                </WeGoButton>

                <Transition
                    enter-active-class="transition ease-in-out duration-200"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out duration-200"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        role="status"
                        class="inline-flex items-center gap-1.5 font-body text-sm font-semibold text-accent-deep"
                    >
                        <CheckCircle2 class="h-4 w-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                        <span>Salvo</span>
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
