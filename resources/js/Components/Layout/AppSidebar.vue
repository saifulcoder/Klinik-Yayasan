<script setup>
import { computed } from 'vue'
import { usePage, Link } from '@inertiajs/vue3'
import AppLogo from '../UI/AppLogo.vue'
import {
    LayoutDashboard, Users, Stethoscope, Pill, Calendar,
    ClipboardList, Package, Eye, FileDown, Building2,
    UserCog, Syringe, FolderOpen, Settings, ChevronLeft,
    Heart, Shield, ShieldCheck, GraduationCap, FileUp, Globe
} from 'lucide-vue-next'

const props = defineProps({
    collapsed: Boolean,
    mobileOpen: Boolean,
})

const emit = defineEmits(['closeMobile'])

const page = usePage()
const user = computed(() => page.props.auth?.user)
const appName = computed(() => page.props.app?.name || 'KlinikYayasan')

const menuItems = computed(() => {
    const role = user.value?.role
    if (!role) return []

    const items = {
        super_admin: [
            { label: 'Dashboard', icon: LayoutDashboard, route: 'dashboard' },
            { type: 'divider', label: 'Master Data' },
            { label: 'Klinik', icon: Building2, route: 'master.clinics.index' },
            { label: 'Dokter', icon: Stethoscope, route: 'master.doctors.index' },
            { label: 'Pengguna', icon: UserCog, route: 'master.users.index' },
            { label: 'Obat', icon: Pill, route: 'inventory.medicines.index' },
            { label: 'Kategori Obat', icon: FolderOpen, route: 'inventory.medicine-categories.index' },
            { type: 'divider', label: 'Pelayanan' },
            { label: 'Antrean Hari Ini', icon: Calendar, route: 'visits.index' },
            { type: 'divider', label: 'Pasien' },
            { label: 'Pasien Umum', icon: Users, route: 'patients.index' },
            { label: 'Data Santri', icon: GraduationCap, route: 'santri.index' },
            { label: 'Karyawan', icon: Users, route: 'employees.index' },
            { label: 'Import Pasien', icon: FileUp, route: 'patients.import' },
            { type: 'divider', label: 'Farmasi' },
            { label: 'Resep Obat', icon: ClipboardList, route: 'inventory.prescriptions.index' },
            { label: 'Stok Obat', icon: Package, route: 'inventory.stocks.index' },
            { type: 'divider', label: 'Monitoring' },
            { label: 'Laporan', icon: FileDown, route: 'reports.index' },
            { label: 'MCU Karyawan', icon: Heart, route: 'mcu.index' },
            { label: 'SATUSEHAT', icon: Globe, route: 'satusehat.index' },
            { label: 'BPJS PCare', icon: ShieldCheck, route: 'pcare.index' },
            { label: 'Audit Log', icon: Shield, route: 'audit-logs.index' },
            { label: 'Pengaturan', icon: Settings, route: 'settings.index' },
        ],
        manager: [
            { label: 'Dashboard', icon: LayoutDashboard, route: 'dashboard' },
            { type: 'divider', label: 'Master Data' },
            { label: 'Klinik', icon: Building2, route: 'master.clinics.index' },
            { label: 'Dokter', icon: Stethoscope, route: 'master.doctors.index' },
            { label: 'Pengguna', icon: UserCog, route: 'master.users.index' },
            { label: 'Obat', icon: Pill, route: 'inventory.medicines.index' },
            { type: 'divider', label: 'Operasional' },
            { label: 'Antrean Hari Ini', icon: Calendar, route: 'visits.index' },
            { type: 'divider', label: 'Pasien' },
            { label: 'Pasien Umum', icon: Users, route: 'patients.index' },
            { label: 'Data Santri', icon: GraduationCap, route: 'santri.index' },
            { label: 'Karyawan', icon: Users, route: 'employees.index' },
            { label: 'Stok Obat', icon: Package, route: 'inventory.stocks.index' },
            { type: 'divider', label: 'Analisis' },
            { label: 'Laporan Klinik', icon: FileDown, route: 'reports.index' },
            { label: 'MCU Karyawan', icon: Heart, route: 'mcu.index' },
            { label: 'SATUSEHAT', icon: Globe, route: 'satusehat.index' },
            { label: 'BPJS PCare', icon: ShieldCheck, route: 'pcare.index' },
            { label: 'Pengaturan', icon: Settings, route: 'settings.index' },
        ],
        admin: [
            { label: 'Dashboard', icon: LayoutDashboard, route: 'dashboard' },
            { type: 'divider', label: 'Pelayanan' },
            { label: 'Antrean Hari Ini', icon: Calendar, route: 'visits.index' },
            { label: 'MCU Karyawan', icon: Heart, route: 'mcu.index' },
            { type: 'divider', label: 'Pasien' },
            { label: 'Pasien Umum', icon: Users, route: 'patients.index' },
            { label: 'Karyawan', icon: Users, route: 'employees.index' },
            { label: 'Data Santri', icon: GraduationCap, route: 'santri.index' },
            { label: 'Import Pasien', icon: FileUp, route: 'patients.import' },
            { type: 'divider', label: 'Farmasi' },
            { label: 'Kategori Obat', icon: FolderOpen, route: 'inventory.medicine-categories.index' },
            { label: 'Obat', icon: Pill, route: 'inventory.medicines.index' },
            { label: 'Resep Obat', icon: ClipboardList, route: 'inventory.prescriptions.index' },
            { label: 'Stok Obat', icon: Package, route: 'inventory.stocks.index' },
            { type: 'divider', label: 'Monitoring' },
            { label: 'Laporan', icon: FileDown, route: 'reports.index' },
            { label: 'SATUSEHAT', icon: Globe, route: 'satusehat.index' },
            { label: 'BPJS PCare', icon: ShieldCheck, route: 'pcare.index' },
            { label: 'Pengaturan', icon: Settings, route: 'settings.index' },
        ],
        doctor: [
            { label: 'Dashboard', icon: LayoutDashboard, route: 'dashboard' },
            { type: 'divider', label: 'Pelayanan' },
            { label: 'Antrean Pasien', icon: Calendar, route: 'visits.index' },
            { label: 'MCU Karyawan', icon: Heart, route: 'mcu.index' },
            { type: 'divider', label: 'Pasien' },
            { label: 'Pasien Umum', icon: Users, route: 'patients.index' },
            { label: 'Karyawan', icon: Users, route: 'employees.index' },
            { label: 'Data Santri', icon: GraduationCap, route: 'santri.index' },
            { type: 'divider', label: 'Monitoring' },
            { label: 'Laporan Klinis', icon: FileDown, route: 'reports.index' },
            { label: 'SATUSEHAT', icon: Globe, route: 'satusehat.index' },
            { label: 'BPJS PCare', icon: ShieldCheck, route: 'pcare.index' },
            { type: 'divider', label: 'Farmasi' },
            { label: 'Kategori Obat', icon: FolderOpen, route: 'inventory.medicine-categories.index' },
            { label: 'Obat', icon: Pill, route: 'inventory.medicines.index' },
            { label: 'Stok Obat', icon: Package, route: 'inventory.stocks.index' },
        ],
        pharmacist: [
            { label: 'Dashboard', icon: LayoutDashboard, route: 'dashboard' },
            { type: 'divider', label: 'Farmasi' },
            { label: 'Kategori Obat', icon: FolderOpen, route: 'inventory.medicine-categories.index' },
            { label: 'Obat', icon: Pill, route: 'inventory.medicines.index' },
            { label: 'Resep Obat', icon: ClipboardList, route: 'inventory.prescriptions.index' },
            { label: 'Stok Obat', icon: Package, route: 'inventory.stocks.index' },
            { label: 'Stok Klinik Lain', icon: Eye, route: 'inventory.other-clinics.index' },
            { label: 'Penerimaan Obat', icon: Syringe, route: 'inventory.receipts.index' },
            { label: 'Laporan Stok', icon: FileDown, route: 'inventory.reports.index' },
        ],
    }

    return items[role] || []
})

const isActive = (routeName) => {
    try {
        return route().current(routeName) || route().current(routeName.replace('.index', '.*'))
    } catch (e) {
        return false
    }
}
</script>

<template>
    <!-- Desktop Sidebar -->
    <aside
        class="fixed top-0 left-0 h-full z-50 transition-all duration-300 hidden lg:flex flex-col border-r border-white/10"
        :class="collapsed ? 'w-[72px]' : 'w-[260px]'"
        style="background: var(--color-sidebar)"
    >
        <!-- Brand -->
        <div class="flex items-center gap-3 px-4 h-16 border-b border-white/10 shrink-0">
            <AppLogo class="w-9 h-9 shrink-0" />
            <Transition
                enter-active-class="transition-opacity duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-opacity duration-150"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div v-if="!collapsed" class="overflow-hidden">
                    <h1 class="font-display text-[#F6F4EE] font-semibold text-base leading-tight whitespace-nowrap">{{ appName }}</h1>
                    <p class="text-[#8DA39B] text-[10px] tracking-wide whitespace-nowrap">Manajemen Klinik Yayasan</p>
                </div>
            </Transition>
        </div>

        <!-- Nav Items -->
        <nav class="flex-1 overflow-y-auto py-3 px-2.5 space-y-0.5">
            <template v-for="(item, index) in menuItems" :key="index">
                <div v-if="item.type === 'divider'" class="pt-4 pb-1.5">
                    <p v-if="!collapsed" class="text-[10px] uppercase tracking-[0.12em] font-semibold text-[#6F887F] px-3">
                        {{ item.label }}
                    </p>
                    <hr v-else class="border-white/10 mx-2" />
                </div>
                <Link
                    v-else
                    :href="route(item.route)"
                    class="flex items-center gap-3 px-3 py-2 rounded-md text-[13px] font-medium transition-colors duration-150 group"
                    :class="isActive(item.route)
                        ? 'bg-[#1B3C34] text-[#F6F4EE] border-l-2 border-[#C26D3A]'
                        : 'text-[#A6B8B1] hover:text-[#F6F4EE] hover:bg-white/5 border-l-2 border-transparent'"
                    :title="collapsed ? item.label : ''"
                >
                    <component
                        :is="item.icon"
                        class="w-[17px] h-[17px] shrink-0 transition-colors"
                        :class="isActive(item.route) ? 'text-[#E39A6C]' : 'text-[#7C958C] group-hover:text-[#D1DDD8]'"
                    />
                    <span v-if="!collapsed" class="whitespace-nowrap">{{ item.label }}</span>
                </Link>
            </template>
        </nav>

        <!-- Footer -->
        <div class="px-3 pb-3 border-t border-white/10 pt-2.5 shrink-0">
            <div v-if="!collapsed" class="px-2 flex items-center justify-between text-[10px] font-mono text-[#6F887F]">
                <span>v1.0.0</span>
                <span>Apache-2.0</span>
            </div>
        </div>
    </aside>

    <!-- Mobile Sidebar -->
    <Transition
        enter-active-class="transition-transform duration-300 ease-out"
        enter-from-class="-translate-x-full"
        enter-to-class="translate-x-0"
        leave-active-class="transition-transform duration-300 ease-in"
        leave-from-class="translate-x-0"
        leave-to-class="-translate-x-full"
    >
        <aside
            v-if="mobileOpen"
            class="fixed top-0 left-0 h-full z-50 w-[280px] lg:hidden flex flex-col border-r border-white/10"
            style="background: var(--color-sidebar)"
        >
            <div class="flex items-center justify-between px-4 h-16 border-b border-white/10 shrink-0">
                <div class="flex items-center gap-3">
                    <AppLogo class="w-9 h-9 shrink-0" />
                    <div>
                        <h1 class="font-display text-[#F6F4EE] font-semibold text-base leading-tight">{{ appName }}</h1>
                        <p class="text-[#8DA39B] text-[10px]">Manajemen Klinik Yayasan</p>
                    </div>
                </div>
                <button @click="emit('closeMobile')" class="text-[#A6B8B1] hover:text-white p-1">
                    <ChevronLeft class="w-5 h-5" />
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto py-3 px-2.5 space-y-0.5">
                <template v-for="(item, index) in menuItems" :key="index">
                    <div v-if="item.type === 'divider'" class="pt-4 pb-1.5">
                        <p class="text-[10px] uppercase tracking-[0.12em] font-semibold text-[#6F887F] px-3">
                            {{ item.label }}
                        </p>
                    </div>
                    <Link
                        v-else
                        :href="route(item.route)"
                        class="flex items-center gap-3 px-3 py-2 rounded-md text-[13px] font-medium transition-colors duration-150 group"
                        :class="isActive(item.route)
                            ? 'bg-[#1B3C34] text-[#F6F4EE] border-l-2 border-[#C26D3A]'
                            : 'text-[#A6B8B1] hover:text-[#F6F4EE] hover:bg-white/5 border-l-2 border-transparent'"
                        @click="emit('closeMobile')"
                    >
                        <component
                            :is="item.icon"
                            class="w-[17px] h-[17px] shrink-0"
                            :class="isActive(item.route) ? 'text-[#E39A6C]' : 'text-[#7C958C] group-hover:text-[#D1DDD8]'"
                        />
                        <span>{{ item.label }}</span>
                    </Link>
                </template>
            </nav>
        </aside>
    </Transition>
</template>
