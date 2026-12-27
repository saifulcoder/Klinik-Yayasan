<script setup>
import { computed, ref } from 'vue'
import { usePage, Link, router } from '@inertiajs/vue3'
import { Menu, Bell, ChevronDown, LogOut, User, Building2 } from 'lucide-vue-next'

const emit = defineEmits(['toggleSidebar', 'toggleMobileSidebar'])

const page = usePage()
const user = computed(() => page.props.auth?.user)
const activeClinic = computed(() => page.props.auth?.active_clinic)
const availableClinics = computed(() => page.props.auth?.available_clinics || [])
const showDropdown = ref(false)
const showClinicDropdown = ref(false)

const logout = () => {
    router.post(route('logout'))
}

const selectClinic = (clinicId) => {
    router.post(route('clinic.set'), { clinic_id: clinicId }, {
        preserveScroll: true,
        onSuccess: () => {
            showClinicDropdown.value = false
            window.location.reload()
        }
    })
}
</script>

<template>
    <header class="sticky top-0 z-30 h-16 flex items-center justify-between px-4 lg:px-6 bg-[#FFFEFA] border-b border-[#E5E0D5]">
        <div class="flex items-center gap-3">
            <button
                @click="emit('toggleMobileSidebar')"
                class="lg:hidden p-2 rounded-md text-[#55615C] hover:text-[#16201D] hover:bg-[#EFECE3] transition-colors cursor-pointer"
                aria-label="Buka menu"
            >
                <Menu class="w-5 h-5" />
            </button>
            <button
                @click="emit('toggleSidebar')"
                class="hidden lg:block p-2 rounded-md text-[#55615C] hover:text-[#16201D] hover:bg-[#EFECE3] transition-colors cursor-pointer"
                aria-label="Ciutkan menu"
            >
                <Menu class="w-5 h-5" />
            </button>

            <!-- Clinic Selection -->
            <div class="hidden sm:flex items-center relative">
                <button
                    v-if="availableClinics.length > 1"
                    @click="showClinicDropdown = !showClinicDropdown"
                    class="flex items-center gap-2 px-3 py-1.5 bg-[#E6F2EE] hover:bg-[#D5EAE3] border border-[#C6E0D7] rounded-md transition-colors cursor-pointer"
                >
                    <Building2 class="w-3.5 h-3.5 text-[#135D4D]" />
                    <span class="text-xs font-semibold text-[#135D4D]">{{ activeClinic?.name || user?.clinic?.name || 'Pilih Klinik' }}</span>
                    <ChevronDown class="w-3 h-3 text-[#135D4D] transition-transform duration-150" :class="showClinicDropdown ? 'rotate-180' : ''" />
                </button>
                <div v-else class="flex items-center gap-2 px-3 py-1.5 bg-[#E6F2EE] border border-[#C6E0D7] rounded-md">
                    <Building2 class="w-3.5 h-3.5 text-[#135D4D]" />
                    <span class="text-xs font-semibold text-[#135D4D]">{{ activeClinic?.name || user?.clinic?.name || 'Pilih Klinik' }}</span>
                </div>

                <!-- Clinic Dropdown Menu -->
                <Transition
                    enter-active-class="transition duration-150 ease-out"
                    enter-from-class="opacity-0 scale-95 -translate-y-1"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition duration-100 ease-in"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div
                        v-if="showClinicDropdown"
                        class="absolute left-0 top-full mt-2 w-60 bg-[#FFFEFA] rounded-lg border border-[#E5E0D5] py-1.5"
                        style="box-shadow: var(--shadow-modal)"
                    >
                        <div class="px-3.5 py-2 border-b border-[#ECE7DC] text-[10px] font-bold text-[#55615C] uppercase tracking-[0.08em]">
                            Ganti Klinik Aktif
                        </div>
                        <div class="py-1 max-h-60 overflow-y-auto">
                            <button
                                v-for="clinic in availableClinics"
                                :key="clinic.id"
                                @click="selectClinic(clinic.id)"
                                class="w-full flex items-center justify-between px-3.5 py-2 text-sm transition-colors cursor-pointer"
                                :class="activeClinic?.id === clinic.id ? 'bg-[#E6F2EE] text-[#135D4D] font-semibold' : 'text-[#2B3833] hover:bg-[#F6F4EE]'"
                            >
                                <span class="truncate text-left">{{ clinic.name }}</span>
                                <span v-if="activeClinic?.id === clinic.id" class="shrink-0 w-2 h-2 rounded-full bg-[#135D4D]"></span>
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <!-- Notifications -->
            <button
                class="relative p-2 rounded-md text-[#55615C] hover:text-[#16201D] hover:bg-[#EFECE3] transition-colors cursor-pointer"
                aria-label="Notifikasi"
            >
                <Bell class="w-[18px] h-[18px]" />
                <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 bg-[#C26D3A] rounded-full"></span>
            </button>

            <!-- User Dropdown -->
            <div class="relative">
                <button
                    @click="showDropdown = !showDropdown"
                    class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md hover:bg-[#EFECE3] transition-colors cursor-pointer"
                >
                    <div class="w-8 h-8 rounded-md bg-[#135D4D] flex items-center justify-center text-[#F6F4EE] text-xs font-bold">
                        {{ user?.name?.charAt(0) || 'U' }}
                    </div>
                    <div class="hidden sm:block text-left">
                        <p class="text-sm font-semibold text-[#16201D] leading-tight">{{ user?.name }}</p>
                        <p class="text-[11px] text-[#55615C]">{{ user?.role_label }}</p>
                    </div>
                    <ChevronDown class="w-3.5 h-3.5 text-[#7C847F] hidden sm:block" />
                </button>

                <Transition
                    enter-active-class="transition duration-150 ease-out"
                    enter-from-class="opacity-0 scale-95 -translate-y-1"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition duration-100 ease-in"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div
                        v-if="showDropdown"
                        class="absolute right-0 top-full mt-2 w-56 bg-[#FFFEFA] rounded-lg border border-[#E5E0D5] py-1.5"
                        style="box-shadow: var(--shadow-modal)"
                        @mouseleave="showDropdown = false"
                    >
                        <div class="px-4 py-3 border-b border-[#ECE7DC]">
                            <p class="text-sm font-semibold text-[#16201D]">{{ user?.name }}</p>
                            <p class="text-xs text-[#55615C]">{{ user?.email }}</p>
                            <span class="inline-block mt-1.5 px-2 py-0.5 bg-[#E6F2EE] text-[#135D4D] text-[10px] font-semibold rounded">
                                {{ user?.role_label }}
                            </span>
                        </div>
                        <div class="py-1">
                            <Link
                                :href="route('settings.index')"
                                class="w-full flex items-center gap-2.5 px-4 py-2 text-sm text-[#2B3833] hover:bg-[#F6F4EE] transition-colors"
                            >
                                <User class="w-4 h-4 text-[#55615C]" />
                                Pengaturan Akun
                            </Link>
                            <button
                                @click="logout"
                                class="w-full flex items-center gap-2.5 px-4 py-2 text-sm text-[#B83232] hover:bg-[#FDEBEB] transition-colors cursor-pointer"
                            >
                                <LogOut class="w-4 h-4" />
                                Keluar
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </div>
    </header>
</template>
