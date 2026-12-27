<script setup>
import { computed, ref } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import AppLogo from '@/Components/UI/AppLogo.vue'
import { Building2, ChevronRight, LogOut } from 'lucide-vue-next'

const props = defineProps({
    clinics: Array,
})

const appName = computed(() => usePage().props.app?.name || 'KlinikYayasan')
const selecting = ref(null)

const selectClinic = (clinicId) => {
    selecting.value = clinicId
    router.post(route('clinic.set'), { clinic_id: clinicId }, {
        onSuccess: () => {
            window.location.href = route('dashboard')
        },
        onFinish: () => {
            selecting.value = null
        }
    })
}

const logout = () => {
    router.post(route('logout'))
}
</script>

<template>
    <Head :title="`Pilih Klinik — ${appName}`" />

    <div class="min-h-screen flex items-center justify-center bg-[#F6F4EE] px-4 py-12 text-[#16201D]">
        <div class="w-full max-w-lg">
            <div class="bg-[#FFFEFA] border border-[#E5E0D5] rounded-xl overflow-hidden" style="box-shadow: var(--shadow-modal)">
                <div class="bg-[#0F241F] px-7 py-6 flex items-center gap-4 border-b border-white/10">
                    <AppLogo class="w-11 h-11 shrink-0" />
                    <div>
                        <h1 class="font-display text-2xl font-semibold text-[#F6F4EE] leading-tight">{{ appName }}</h1>
                        <p class="text-xs text-[#A6B8B1] mt-0.5">Pilih lokasi klinik tempat Anda bertugas</p>
                    </div>
                </div>

                <div class="p-7">
                    <p class="font-mono text-[11px] uppercase tracking-[0.12em] text-[#C26D3A] font-semibold mb-4">Cabang Klinik Aktif</p>

                    <div class="space-y-2.5">
                        <button
                            v-for="clinic in clinics"
                            :key="clinic.id"
                            @click="selectClinic(clinic.id)"
                            :disabled="selecting !== null"
                            class="w-full group flex items-center justify-between p-4 rounded-lg border transition-colors text-left cursor-pointer"
                            :class="selecting === clinic.id
                                ? 'bg-[#E6F2EE] border-[#135D4D]'
                                : 'bg-[#F6F4EE] border-[#E5E0D5] hover:border-[#135D4D] hover:bg-[#E6F2EE]/60'"
                        >
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-10 h-10 rounded-md bg-[#FFFEFA] border border-[#E5E0D5] flex items-center justify-center text-[#55615C] group-hover:text-[#135D4D] shrink-0 transition-colors">
                                    <Building2 class="w-4.5 h-4.5" />
                                </div>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-semibold text-[#16201D] group-hover:text-[#135D4D] transition-colors truncate">{{ clinic.name }}</h2>
                                    <p class="text-xs text-[#55615C] mt-0.5 truncate">{{ clinic.address }}</p>
                                </div>
                            </div>
                            <div v-if="selecting === clinic.id" class="w-4 h-4 border-2 border-[#135D4D]/30 border-t-[#135D4D] rounded-full animate-spin shrink-0"></div>
                            <ChevronRight v-else class="w-4 h-4 text-[#8B948F] group-hover:text-[#135D4D] transition-colors shrink-0" />
                        </button>

                        <div v-if="!clinics || clinics.length === 0" class="text-center py-8">
                            <p class="text-sm text-[#55615C]">Tidak ada klinik yang tersedia untuk akun Anda.</p>
                        </div>
                    </div>

                    <div class="mt-6 pt-5 border-t border-[#ECE7DC]">
                        <button
                            @click="logout"
                            class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-md text-xs font-semibold text-[#55615C] hover:text-[#B83232] hover:bg-[#FDEBEB] transition-colors cursor-pointer"
                        >
                            <LogOut class="w-4 h-4" />
                            Keluar dari Sistem
                        </button>
                    </div>
                </div>
            </div>

            <p class="text-center text-xs text-[#7C847F] mt-5">
                © {{ new Date().getFullYear() }} {{ appName }} — Aplikasi Manajemen Klinik Yayasan
            </p>
        </div>
    </div>
</template>
