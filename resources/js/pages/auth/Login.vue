<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    Clock,
    Eye,
    EyeOff,
    Lock,
    Moon,
    ShieldCheck,
    Sun,
    User,
} from '@lucide/vue';
import { computed, onUnmounted, shallowRef } from 'vue';
import BrandMark from '@/components/BrandMark.vue';
import InputError from '@/components/InputError.vue';
import { Spinner } from '@/components/ui/spinner';
import { useAppearance } from '@/composables/useAppearance';
import { store } from '@/routes/login';

const props = defineProps<{
    status?: string;
    expired?: boolean;
}>();

interface TelemetryRow {
    id: string;
    module: string;
    detail: string;
    metric: string;
    tone: 'emerald' | 'neutral';
}

const telemetryPreviewRows: readonly TelemetryRow[] = [
    {
        id: 'on-page',
        module: 'On-Page Structure',
        detail: 'Heading tree, meta tags, canonical, alt coverage',
        metric: '94 / 100',
        tone: 'emerald',
    },
    {
        id: 'pagespeed',
        module: 'PageSpeed Core',
        detail: 'LCP 1.4 s · INP 78 ms · CLS 0.02',
        metric: '89 / 100',
        tone: 'emerald',
    },
    {
        id: 'tech-stack',
        module: 'Tech Stack Probe',
        detail: 'Framework, edge CDN, analytics, schema.org',
        metric: '12 sinyal',
        tone: 'neutral',
    },
    {
        id: 'pdf-export',
        module: 'Executive PDF',
        detail: 'Ringkasan skor & prioritas perbaikan klien',
        metric: 'Siap ekspor',
        tone: 'neutral',
    },
];

const form = useForm({
    username: '',
    password: '',
});

const showPassword = shallowRef(false);
const cooldownSeconds = shallowRef(0);
const rateLimitMessage = shallowRef<string | null>(null);
let cooldownTimerId: number | null = null;

const { resolvedAppearance, updateAppearance } = useAppearance();

const isDark = computed(() => resolvedAppearance.value === 'dark');
const isRateLimited = computed(() => cooldownSeconds.value > 0);

const formattedCooldown = computed(() => {
    const mins = Math.floor(cooldownSeconds.value / 60);
    const secs = cooldownSeconds.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const statusBanner = computed(() => {
    if (rateLimitMessage.value && cooldownSeconds.value > 0) {
        return {
            kind: 'throttle' as const,
            message: `Terlalu banyak percobaan masuk. Coba lagi dalam ${formattedCooldown.value}.`,
        };
    }

    if (props.expired || props.status) {
        return {
            kind: props.expired ? ('expired' as const) : ('status' as const),
            message:
                props.status ||
                'Sesi Anda telah berakhir karena tidak ada aktivitas selama 15 menit. Silakan masuk kembali.',
        };
    }

    return null;
});

function clearCooldownTimer() {
    if (cooldownTimerId !== null) {
        window.clearInterval(cooldownTimerId);
        cooldownTimerId = null;
    }
}

function startCooldown(seconds: number, message?: string) {
    clearCooldownTimer();
    cooldownSeconds.value = Math.max(1, seconds);
    rateLimitMessage.value =
        message ||
        `Terlalu banyak percobaan masuk. Coba lagi dalam ${cooldownSeconds.value} detik.`;

    cooldownTimerId = window.setInterval(() => {
        if (cooldownSeconds.value <= 1) {
            cooldownSeconds.value = 0;
            rateLimitMessage.value = null;
            clearCooldownTimer();
            return;
        }

        cooldownSeconds.value -= 1;
    }, 1000);
}

function toggleTheme() {
    updateAppearance(isDark.value ? 'light' : 'dark');
}

function submit() {
    if (form.processing || isRateLimited.value) {
        return;
    }

    form.clearErrors();

    form.post(store.url(), {
        onHttpException: (response) => {
            if (response.status === 429) {
                const headerRetry = Number(response.headers?.['retry-after']);
                const payload = response.data as
                    | { retry_after?: number; message?: string }
                    | undefined;
                const retryAfter =
                    Number(payload?.retry_after) ||
                    (Number.isFinite(headerRetry) && headerRetry > 0
                        ? headerRetry
                        : 60);

                startCooldown(retryAfter, payload?.message);
                form.reset('password');
                return false;
            }

            return true;
        },
        onError: () => {
            form.reset('password');
        },
    });
}

onUnmounted(() => {
    clearCooldownTimer();
});
</script>

<template>
    <Head title="Masuk" />

    <div
        class="login-shell grid min-h-dvh grid-cols-1 bg-[#F5F6F3] text-[#111715] lg:grid-cols-[1.12fr_0.88fr] dark:bg-[#0B100F] dark:text-[#ECF1EE]"
    >
        <!-- Left Zone: Editorial Crawl & Telemetry Instrument -->
        <aside
            class="relative hidden flex-col justify-between overflow-hidden border-r border-[#1C3A32] bg-[#0E221D] px-10 py-10 text-[#EDF3EF] lg:flex xl:px-14 xl:py-12 dark:border-[#1A2925] dark:bg-[#070C0B]"
        >
            <header class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-9 items-center justify-center rounded-lg border border-[#2A5348] bg-[#132E27] text-[#5EEAD4]"
                    >
                        <BrandMark class="size-5" />
                    </div>
                    <span class="text-base font-semibold tracking-tight">
                        SEO Analyst
                    </span>
                </div>

                <div
                    class="inline-flex items-center gap-2 rounded-full border border-[#24473E] bg-[#122A24] px-3 py-1 font-mono text-xs text-[#A7C7BE] tabular-nums"
                >
                    <Clock class="size-3.5 text-[#5EEAD4]" />
                    <span>Idle Timeout 15:00</span>
                </div>
            </header>

            <div class="my-auto max-w-xl py-10">
                <p
                    class="text-3xl leading-[1.18] font-semibold tracking-[-0.025em] text-balance text-[#F4F8F6] xl:text-4xl"
                >
                    Workbench audit SEO untuk evaluasi teknis kompetitor dan
                    prospek.
                </p>
                <p
                    class="mt-4 max-w-lg text-[15px] leading-relaxed text-[#A7BDB6]"
                >
                    Satukan pemeriksaan struktur on-page, skor PageSpeed,
                    deteksi tech stack, dan ekspor laporan PDF dalam satu ruang
                    kerja internal.
                </p>

                <!-- Signature Move: Crawl & Signal Telemetry Ledger -->
                <section
                    aria-label="Pratinjau Telemetri Audit"
                    class="telemetry-ledger relative mt-9 overflow-hidden rounded-xl border border-[#22453C] bg-[#112721] dark:border-[#1D2E29] dark:bg-[#0C1412]"
                >
                    <div
                        class="flex items-center justify-between border-b border-[#22453C] px-4 py-3 dark:border-[#1D2E29]"
                    >
                        <span class="text-xs font-medium text-[#D1E2DC]">
                            Pratinjau Telemetri Audit
                        </span>
                        <span
                            class="font-mono text-[11px] text-[#84A49B] tabular-nums"
                        >
                            Data Ilustratif · 4 Modul
                        </span>
                    </div>

                    <div
                        class="relative divide-y divide-[#1D3B33] dark:divide-[#172521]"
                    >
                        <div class="scan-rule" aria-hidden="true" />
                        <div
                            v-for="row in telemetryPreviewRows"
                            :key="row.id"
                            class="flex items-center justify-between gap-4 px-4 py-3.5"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-[#F1F6F4]">
                                    {{ row.module }}
                                </p>
                                <p
                                    class="mt-0.5 truncate text-xs text-[#90AEA5]"
                                >
                                    {{ row.detail }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-md border px-2.5 py-1 font-mono text-xs font-medium tabular-nums"
                                :class="
                                    row.tone === 'emerald'
                                        ? 'border-[#2B6656] bg-[#153A30] text-[#6EE7B7]'
                                        : 'border-[#25473E] bg-[#132C25] text-[#C4D8D1]'
                                "
                            >
                                {{ row.metric }}
                            </span>
                        </div>
                    </div>
                </section>
            </div>

            <footer
                class="flex flex-wrap items-center justify-between gap-4 border-t border-[#1D3C34] pt-6 text-xs text-[#8FAEA5] dark:border-[#192824]"
            >
                <span>Akses internal · Tanpa registrasi publik</span>
                <span class="font-mono tabular-nums">
                    CSRF · Rate Limit · Encrypted Session
                </span>
            </footer>
        </aside>

        <!-- Right Zone: Focused Credential Gate -->
        <main
            class="flex flex-col justify-between px-6 py-6 sm:px-10 sm:py-8 lg:px-12"
        >
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-2.5 lg:hidden">
                    <div
                        class="flex size-8 items-center justify-center rounded-lg border border-[#0F5C4D]/25 bg-[#0F5C4D] text-white dark:border-emerald-400/30 dark:bg-emerald-500/15 dark:text-emerald-300"
                    >
                        <BrandMark class="size-4.5" />
                    </div>
                    <span class="text-sm font-semibold tracking-tight">
                        SEO Analyst
                    </span>
                </div>

                <div class="ml-auto flex items-center gap-2">
                    <button
                        type="button"
                        @click="toggleTheme"
                        class="inline-flex h-9 items-center gap-2 rounded-lg border border-[#D7DDD8] bg-white px-3 text-xs font-medium text-[#37433F] transition-colors hover:border-[#B6C2BA] hover:text-[#111715] focus-visible:ring-2 focus-visible:ring-[#0F5C4D]/40 focus-visible:outline-none dark:border-[#24322E] dark:bg-[#131C1A] dark:text-[#B8C7C2] dark:hover:border-[#344842] dark:hover:text-[#F0F5F2] dark:focus-visible:ring-emerald-400/40"
                        :aria-label="
                            isDark
                                ? 'Aktifkan mode terang'
                                : 'Aktifkan mode gelap'
                        "
                    >
                        <Sun v-if="isDark" class="size-3.5" />
                        <Moon v-else class="size-3.5" />
                        <span>{{ isDark ? 'Mode Terang' : 'Mode Gelap' }}</span>
                    </button>
                </div>
            </div>

            <div class="mx-auto my-auto w-full max-w-[390px] py-10">
                <div class="space-y-2">
                    <h1
                        class="text-2xl font-semibold tracking-[-0.02em] text-[#111715] sm:text-[26px] dark:text-[#F2F6F4]"
                    >
                        Masuk ke SEO Analyst
                    </h1>
                    <p
                        class="text-sm leading-relaxed text-[#52605B] dark:text-[#96A8A2]"
                    >
                        Masukkan username dan kata sandi akun analis Anda untuk
                        membuka workspace.
                    </p>
                </div>

                <!-- Contextual Status / Expired / Rate-Limit Banner -->
                <div
                    v-if="statusBanner"
                    role="alert"
                    class="mt-6 flex items-start gap-3 rounded-xl border px-4 py-3.5 text-sm leading-snug"
                    :class="
                        statusBanner.kind === 'throttle'
                            ? 'border-red-500/35 bg-red-500/8 text-red-900 dark:border-red-400/30 dark:bg-red-500/12 dark:text-red-200'
                            : 'border-amber-600/30 bg-amber-500/10 text-amber-950 dark:border-amber-400/30 dark:bg-amber-400/12 dark:text-amber-100'
                    "
                >
                    <AlertTriangle
                        v-if="statusBanner.kind === 'throttle'"
                        class="mt-0.5 size-4 shrink-0 text-red-600 dark:text-red-400"
                    />
                    <Clock
                        v-else
                        class="mt-0.5 size-4 shrink-0 text-amber-700 dark:text-amber-300"
                    />
                    <span class="font-medium tabular-nums">
                        {{ statusBanner.message }}
                    </span>
                </div>

                <form
                    @submit.prevent="submit"
                    class="mt-7 flex flex-col gap-5"
                    novalidate
                >
                    <div class="flex flex-col gap-2">
                        <label
                            for="username"
                            class="text-sm font-medium text-[#1D2623] dark:text-[#DCE5E1]"
                        >
                            Username
                        </label>
                        <div class="relative">
                            <User
                                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-[#6B7A75] dark:text-[#7E928C]"
                            />
                            <input
                                id="username"
                                v-model="form.username"
                                name="username"
                                type="text"
                                required
                                v-focus
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                maxlength="50"
                                placeholder="Masukkan username"
                                :aria-invalid="Boolean(form.errors.username)"
                                :disabled="form.processing || isRateLimited"
                                class="login-input h-11 w-full rounded-xl border border-[#D4DBD6] bg-white pr-3.5 pl-10 text-sm text-[#111715] transition-colors placeholder:text-[#7A8883] focus:border-[#0F5C4D] focus:ring-3 focus:ring-[#0F5C4D]/15 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 dark:border-[#24322E] dark:bg-[#121A18] dark:text-[#F0F5F2] dark:placeholder:text-[#6B7E78] dark:focus:border-emerald-400 dark:focus:ring-emerald-400/20"
                            />
                        </div>
                        <InputError :message="form.errors.username" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <label
                            for="password"
                            class="text-sm font-medium text-[#1D2623] dark:text-[#DCE5E1]"
                        >
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <Lock
                                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-[#6B7A75] dark:text-[#7E928C]"
                            />
                            <input
                                id="password"
                                v-model="form.password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                maxlength="255"
                                placeholder="Masukkan kata sandi"
                                :aria-invalid="Boolean(form.errors.password)"
                                :disabled="form.processing || isRateLimited"
                                class="login-input h-11 w-full rounded-xl border border-[#D4DBD6] bg-white pr-11 pl-10 text-sm text-[#111715] transition-colors placeholder:text-[#7A8883] focus:border-[#0F5C4D] focus:ring-3 focus:ring-[#0F5C4D]/15 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 dark:border-[#24322E] dark:bg-[#121A18] dark:text-[#F0F5F2] dark:placeholder:text-[#6B7E78] dark:focus:border-emerald-400 dark:focus:ring-emerald-400/20"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-pressed="showPassword"
                                :aria-label="
                                    showPassword
                                        ? 'Sembunyikan kata sandi'
                                        : 'Tampilkan kata sandi'
                                "
                                class="absolute inset-y-1 right-1 flex w-9 items-center justify-center rounded-lg text-[#5D6D67] transition-colors hover:bg-[#EDF1EE] hover:text-[#111715] focus-visible:ring-2 focus-visible:ring-[#0F5C4D]/40 focus-visible:outline-none dark:text-[#8CA09A] dark:hover:bg-[#1B2724] dark:hover:text-[#F0F5F2]"
                            >
                                <EyeOff v-if="showPassword" class="size-4" />
                                <Eye v-else class="size-4" />
                            </button>
                        </div>
                        <InputError :message="form.errors.password" />
                    </div>

                    <button
                        type="submit"
                        data-test="login-button"
                        :disabled="form.processing || isRateLimited"
                        class="mt-1 inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#0F5C4D] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#0B4A3E] focus-visible:ring-3 focus-visible:ring-[#0F5C4D]/35 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-55 dark:bg-emerald-500 dark:text-[#051B14] dark:hover:bg-emerald-400 dark:focus-visible:ring-emerald-400/35"
                    >
                        <Spinner v-if="form.processing" class="size-4" />
                        <template v-else-if="isRateLimited">
                            <span class="font-mono tabular-nums">
                                Tunggu {{ formattedCooldown }}
                            </span>
                        </template>
                        <template v-else>
                            <span>Masuk ke Workspace</span>
                            <ArrowRight class="size-4" />
                        </template>
                    </button>
                </form>

                <div
                    class="mt-6 flex items-start gap-2.5 rounded-xl border border-[#DCE2DD] bg-[#ECEFE9] px-3.5 py-3 text-xs leading-relaxed text-[#46544F] dark:border-[#1E2B27] dark:bg-[#111917] dark:text-[#96ABA4]"
                >
                    <ShieldCheck
                        class="mt-0.5 size-4 shrink-0 text-[#0F5C4D] dark:text-emerald-400"
                    />
                    <span>
                        Demi keamanan, sesi akan keluar otomatis setelah
                        <strong
                            class="font-semibold text-[#111715] dark:text-[#ECF1EE]"
                        >
                            15 menit
                        </strong>
                        tanpa aktivitas.
                    </span>
                </div>
            </div>

            <div
                class="flex items-center justify-between text-xs text-[#64736D] dark:text-[#748781]"
            >
                <span>SEO Analyst Workbench</span>
                <span>Hanya untuk akun internal terdaftar</span>
            </div>
        </main>
    </div>
</template>

<style scoped>
.login-shell {
    font-family: var(--font-login);
}

.login-input {
    caret-color: #0f5c4d;
}

.dark .login-input {
    caret-color: #34d399;
}

.scan-rule {
    position: absolute;
    left: 0;
    right: 0;
    top: 0;
    height: 1px;
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(94, 234, 212, 0.55) 50%,
        transparent 100%
    );
    animation: ledger-scan 6s cubic-bezier(0.22, 1, 0.36, 1) infinite;
    pointer-events: none;
}

@keyframes ledger-scan {
    0% {
        transform: translateY(0);
        opacity: 0;
    }
    12% {
        opacity: 0.9;
    }
    88% {
        opacity: 0.7;
    }
    100% {
        transform: translateY(230px);
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .scan-rule {
        animation: none;
        opacity: 0;
    }
}
</style>
