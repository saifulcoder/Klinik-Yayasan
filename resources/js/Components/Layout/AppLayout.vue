<script setup>
import { ref, computed } from 'vue'
import { usePage, Link, router } from '@inertiajs/vue3'
import AppSidebar from './AppSidebar.vue'
import AppTopbar from './AppTopbar.vue'
import AppToast from '../UI/AppToast.vue'
import AppLogo from '../UI/AppLogo.vue'
import { Building2, ChevronRight, LogOut, AlertTriangle } from 'lucide-vue-next'

const page = usePage()
const sidebarOpen = ref(true)
const mobileSidebarOpen = ref(false)

const user = computed(() => page.props.auth?.user)
const activeClinicId = computed(() => page.props.auth?.active_clinic_id)
const availableClinics = computed(() => page.props.auth?.available_clinics || [])

// Modal state
const showSelectionModal = computed(() => {
    // Show if no clinic selected for ANY role to ensure data consistency
    return !activeClinicId.value
})

const selecting = ref(null)

const selectClinic = (clinicId) => {
    selecting.value = clinicId
    router.post(route('clinic.set'), { clinic_id: clinicId }, {
        onSuccess: () => {
            window.location.reload()
        },
        onFinish: () => {
            selecting.value = null
        }
    })
}

const logout = () => {
    router.post(route('logout'))
}

const toggleSidebar = () => {
    sidebarOpen.value = !sidebarOpen.value
}

const toggleMobileSidebar = () => {
    mobileSidebarOpen.value = !mobileSidebarOpen.value
}
</script>

<template>
    <div class="min-h-screen bg-surface flex">
        <!-- Mobile Sidebar Overlay -->
        <Transition
            enter-active-class="transition-opacity duration-300"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-300"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileSidebarOpen"
                class="fixed inset-0 bg-black/50 z-40 lg:hidden"
                @click="mobileSidebarOpen = false"
            />
        </Transition>

        <!-- Sidebar -->
        <AppSidebar
            v-if="!showSelectionModal"
            :collapsed="!sidebarOpen"
            :mobile-open="mobileSidebarOpen"
            @close-mobile="mobileSidebarOpen = false"
        />

        <!-- Main Content -->
        <div
            class="flex-1 min-w-0 flex flex-col min-h-screen transition-all duration-300"
            :class="sidebarOpen && !showSelectionModal ? 'lg:ml-[260px]' : (showSelectionModal ? 'ml-0' : 'lg:ml-[72px]')"
        >
            <!-- Topbar -->
            <AppTopbar
                v-if="!showSelectionModal"
                @toggle-sidebar="toggleSidebar"
                @toggle-mobile-sidebar="toggleMobileSidebar"
            />

            <!-- Page Content -->
            <main class="flex-1 p-4 lg:p-6" :class="{'blur-sm': showSelectionModal}">
                <slot />
            </main>
        </div>

        <!-- Toast Notifications -->
        <AppToast />

        <!-- Mandatory Clinic Selection Modal -->
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showSelectionModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
                <!-- Backdrop -->
                <div class="absolute inset-0 bg-[#0F241F]/70 backdrop-blur-sm"></div>
                
                <!-- Modal Content -->
                <div class="relative w-full max-w-lg bg-[#FFFEFA] rounded-xl shadow-2xl overflow-hidden border border-[#E5E0D5] animate-scale-in">
                    <div class="bg-[#0F241F] px-6 py-5 flex items-center gap-4 border-b border-white/10">
                        <AppLogo class="w-10 h-10 shrink-0" />
                        <div>
                            <h2 class="font-display text-xl font-semibold text-[#F6F4EE] leading-tight">Pilih Lokasi Klinik</h2>
                            <p class="text-xs text-[#A6B8B1] mt-0.5">Pilih cabang aktif sebelum melanjutkan pekerjaan</p>
                        </div>
                    </div>
                    <div class="p-6 sm:p-7">

                        <div v-if="page.props.flash.error" class="mb-4 p-3 bg-[#FDEBEB] text-[#B83232] rounded-md text-xs font-medium border border-[#ECC0C0] flex items-center gap-2">
                            <AlertTriangle class="w-4 h-4 flex-shrink-0" />
                            {{ page.props.flash.error }}
                        </div>

                        <div class="space-y-2.5">
                            <button
                                v-for="clinic in availableClinics"
                                :key="clinic.id"
                                @click="selectClinic(clinic.id)"
                                :disabled="selecting !== null"
                                class="w-full group relative flex items-center justify-between p-4 rounded-lg transition-colors duration-150 border text-left cursor-pointer"
                                :class="selecting === clinic.id ? 'bg-[#E6F2EE] border-[#135D4D]' : 'bg-[#F6F4EE] border-[#E5E0D5] hover:border-[#135D4D] hover:bg-[#E6F2EE]/60'"
                            >
                                <div class="flex items-center gap-3.5">
                                    <div class="w-9 h-9 rounded-md bg-[#FFFEFA] border border-[#E5E0D5] flex items-center justify-center text-[#55615C] group-hover:text-[#135D4D] transition-colors">
                                        <Building2 class="w-4.5 h-4.5" />
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-semibold text-[#16201D] group-hover:text-[#135D4D] transition-colors">{{ clinic.name }}</h3>
                                        <p class="text-[11px] text-[#55615C] mt-0.5 truncate max-w-[240px]">{{ clinic.address }}</p>
                                    </div>
                                </div>
                                <div v-if="selecting === clinic.id" class="w-4 h-4 border-2 border-[#135D4D]/30 border-t-[#135D4D] rounded-full animate-spin"></div>
                                <ChevronRight v-else class="w-4 h-4 text-[#8B948F] group-hover:text-[#135D4D] transition-colors" />
                            </button>
                        </div>

                        <div class="mt-6 pt-5 border-t border-[#ECE7DC]">
                            <button
                                @click="logout"
                                class="w-full flex items-center justify-center gap-2 px-4 py-2 rounded-md text-xs font-semibold text-[#55615C] hover:text-[#B83232] hover:bg-[#FDEBEB] transition-colors cursor-pointer"
                            >
                                <LogOut class="w-4 h-4" />
                                Keluar dari Akun
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
