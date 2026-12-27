<script setup>
import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import AppLogo from '@/Components/UI/AppLogo.vue'
import { Eye, EyeOff, ArrowRight, ArrowLeft } from 'lucide-vue-next'

defineProps({
    errors: Object,
})

const appName = computed(() => usePage().props.app?.name || 'KlinikYayasan')

const form = useForm({
    email: '',
    password: '',
    remember: false,
})

const showPassword = ref(false)

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    })
}
</script>

<template>
    <Head :title="`Masuk Staf — ${appName}`" />

    <div class="min-h-screen grid lg:grid-cols-12 bg-[#F6F4EE] text-[#16201D]">
        <!-- Editorial Left Brand Panel -->
        <aside class="hidden lg:flex lg:col-span-5 flex-col justify-between p-12 bg-[#0F241F] text-[#F6F4EE] relative border-r border-white/10">
            <div class="absolute inset-0 opacity-[0.04]" style="background-image: linear-gradient(to right, #f6f4ee 1px, transparent 1px), linear-gradient(to bottom, #f6f4ee 1px, transparent 1px); background-size: 48px 48px;"></div>

            <div class="relative z-10 flex items-center gap-3">
                <AppLogo class="w-10 h-10 shrink-0" />
                <div>
                    <p class="font-display text-lg font-semibold leading-tight">{{ appName }}</p>
                    <p class="text-[11px] text-[#8DA39B] tracking-wide">Aplikasi Manajemen Klinik Yayasan</p>
                </div>
            </div>

            <div class="relative z-10 max-w-sm">
                <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-[#E39A6C] mb-4">Portal Operasional Staf</p>
                <h1 class="font-display text-4xl font-semibold leading-[1.12] tracking-tight text-[#F6F4EE]">
                    Pelayanan klinis yang tenang, terukur, dan tercatat rapi.
                </h1>
                <p class="mt-5 text-sm text-[#A6B8B1] leading-relaxed">
                    Satu ruang kerja untuk pendaftaran pasien, antrean harian, rekam medis SOAP, resep apotek, dan program MCU lintas cabang.
                </p>
            </div>

            <div class="relative z-10 pt-6 border-t border-white/10 flex items-center justify-between text-xs text-[#7C958C]">
                <span>© {{ new Date().getFullYear() }} {{ appName }}</span>
                <span class="font-mono">Open Source · Apache-2.0</span>
            </div>
        </aside>

        <!-- Right Login Form Panel -->
        <main class="lg:col-span-7 flex flex-col justify-center items-center px-5 py-12 sm:px-10">
            <div class="w-full max-w-md">
                <!-- Mobile Brand -->
                <div class="flex lg:hidden items-center gap-3 mb-8">
                    <AppLogo class="w-10 h-10 shrink-0" />
                    <div>
                        <p class="font-display text-lg font-semibold text-[#16201D] leading-tight">{{ appName }}</p>
                        <p class="text-xs text-[#55615C]">Portal Staf</p>
                    </div>
                </div>

                <div class="bg-[#FFFEFA] border border-[#E5E0D5] rounded-xl p-8 sm:p-9" style="box-shadow: var(--shadow-card)">
                    <div class="mb-7">
                        <p class="font-mono text-[11px] uppercase tracking-[0.12em] text-[#C26D3A] font-semibold mb-2">Akses Internal</p>
                        <h2 class="font-display text-2xl sm:text-3xl font-semibold text-[#16201D]">Masuk ke Akun</h2>
                        <p class="text-sm text-[#55615C] mt-1.5">Gunakan email dan password akun staf yang terdaftar.</p>
                    </div>

                    <form @submit.prevent="submit" class="space-y-5">
                        <div>
                            <label for="login-email" class="form-label">Email</label>
                            <input
                                id="login-email"
                                v-model="form.email"
                                type="email"
                                autocomplete="email"
                                autofocus
                                required
                                class="form-input py-2.5"
                                placeholder="superadmin@example.com"
                            />
                            <p v-if="form.errors.email" class="form-error">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label for="login-password" class="form-label">Password</label>
                            <div class="relative">
                                <input
                                    id="login-password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="current-password"
                                    required
                                    class="form-input py-2.5 pr-11"
                                    placeholder="Masukkan password"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-[#7C847F] hover:text-[#16201D] transition-colors cursor-pointer"
                                    aria-label="Tampilkan password"
                                >
                                    <Eye v-if="!showPassword" class="w-4 h-4" />
                                    <EyeOff v-else class="w-4 h-4" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="form-error">{{ form.errors.password }}</p>
                        </div>

                        <div class="flex items-center gap-2">
                            <input
                                id="login-remember"
                                v-model="form.remember"
                                type="checkbox"
                                class="w-4 h-4 rounded border-[#CFC8B9] text-[#135D4D] focus:ring-[#135D4D]/30"
                            />
                            <label for="login-remember" class="text-sm text-[#55615C] cursor-pointer select-none">Ingat saya</label>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="btn btn-primary w-full py-3"
                        >
                            <span v-if="form.processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                            <span v-else>Masuk ke Dashboard</span>
                            <ArrowRight v-if="!form.processing" class="w-4 h-4" />
                        </button>
                    </form>
                </div>

                <div class="mt-6 flex items-center justify-between text-xs text-[#55615C]">
                    <Link :href="route('landing')" class="inline-flex items-center gap-1.5 font-medium hover:text-[#135D4D] transition-colors">
                        <ArrowLeft class="w-3.5 h-3.5" />
                        Kembali ke Pendaftaran Pasien
                    </Link>
                    <span class="lg:hidden font-mono">© {{ new Date().getFullYear() }}</span>
                </div>
            </div>
        </main>
    </div>
</template>
