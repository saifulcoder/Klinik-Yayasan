<script setup>
import { computed } from 'vue'
import { Head, usePage, Link } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import TrendChart from '@/Components/Dashboard/TrendChart.vue'
import {
    Users, Calendar, ClipboardCheck, UserPlus, Clock, Stethoscope,
    AlertTriangle, Package, Pill, TrendingUp, TrendingDown, Activity,
    ArrowRight, PackageCheck, ShieldAlert, CalendarClock, Ban,
    Building2, ClipboardList, HeartPulse, FileText, Minus
} from 'lucide-vue-next'

const props = defineProps({
    stats: Object,
    stock_stats: Object,
    critical_stocks: Array,
    follow_ups_today: Array,
    visit_trend: Object,
    patient_composition: Object,
    mcu_summary: Object,
    queue_overview: Object,
    top_diagnoses: Array,
    top_medicines: Array,
    clinic_comparison: Array,
    pending_prescriptions_list: Array,
})

const page = usePage()
const user = computed(() => page.props.auth?.user)
const role = computed(() => user.value?.role)
const activeClinic = computed(() => page.props.auth?.active_clinic)

const greeting = computed(() => {
    const hour = new Date().getHours()
    if (hour < 12) return 'Selamat Pagi'
    if (hour < 15) return 'Selamat Siang'
    if (hour < 18) return 'Selamat Sore'
    return 'Selamat Malam'
})

const statCards = computed(() => {
    const s = props.stats || {}

    switch (role.value) {
        case 'super_admin':
            return [
                { label: 'Kunjungan Hari Ini', value: s.total_visits_today || 0, icon: Calendar, tone: 'primary' },
                { label: 'Kunjungan Bulan Ini', value: s.visits_this_month || 0, icon: TrendingUp, tone: 'neutral' },
                { label: 'Total Pasien', value: s.total_patients || 0, icon: Users, tone: 'neutral' },
                { label: 'Resep Menunggu', value: s.pending_prescriptions || 0, icon: ClipboardList, tone: (s.pending_prescriptions || 0) > 0 ? 'accent' : 'neutral' },
            ]
        case 'manager':
            return [
                { label: 'Kunjungan Hari Ini', value: s.total_visits_today || 0, icon: Calendar, tone: 'primary' },
                { label: 'Kunjungan Bulan Ini', value: s.visits_this_month || 0, icon: TrendingUp, tone: 'neutral' },
                { label: 'Total Pasien', value: s.total_patients || 0, icon: Users, tone: 'neutral' },
                { label: 'Pasien Baru Bulan Ini', value: s.new_patients_this_month || 0, icon: UserPlus, tone: 'accent' },
            ]
        case 'admin':
            return [
                { label: 'Antrean Hari Ini', value: s.queue_today || 0, icon: Calendar, tone: 'primary' },
                { label: 'Sedang Menunggu', value: s.waiting || 0, icon: Clock, tone: (s.waiting || 0) > 0 ? 'accent' : 'neutral' },
                { label: 'Selesai Hari Ini', value: s.done_today || 0, icon: ClipboardCheck, tone: 'neutral' },
                { label: 'Resep Menunggu', value: s.pending_prescriptions || 0, icon: ClipboardList, tone: (s.pending_prescriptions || 0) > 0 ? 'warning' : 'neutral' },
            ]
        case 'doctor':
            return [
                { label: 'Menunggu Pemeriksaan', value: s.waiting_queue || 0, icon: Clock, tone: (s.waiting_queue || 0) > 0 ? 'accent' : 'neutral' },
                { label: 'Sedang Diperiksa', value: s.in_progress || 0, icon: Stethoscope, tone: 'primary' },
                { label: 'Selesai Hari Ini', value: s.examined_today || 0, icon: ClipboardCheck, tone: 'neutral' },
                { label: 'Jadwal Kontrol Hari Ini', value: s.follow_ups_count || 0, icon: CalendarClock, tone: (s.follow_ups_count || 0) > 0 ? 'warning' : 'neutral' },
            ]
        case 'pharmacist':
            return [
                { label: 'Resep Menunggu', value: s.pending_prescriptions || 0, icon: ClipboardList, tone: (s.pending_prescriptions || 0) > 0 ? 'primary' : 'neutral' },
                { label: 'Stok Hampir Habis', value: s.low_stock_count || 0, icon: AlertTriangle, tone: (s.low_stock_count || 0) > 0 ? 'warning' : 'neutral' },
                { label: 'Hampir Kadaluarsa', value: s.expiring_soon || 0, icon: Package, tone: (s.expiring_soon || 0) > 0 ? 'accent' : 'neutral' },
                { label: 'Sudah Kadaluarsa', value: s.expired || 0, icon: Pill, tone: (s.expired || 0) > 0 ? 'danger' : 'neutral' },
            ]
        default:
            return []
    }
})

const iconWellClass = (tone) => {
    switch (tone) {
        case 'primary': return 'bg-[#E6F2EE] text-[#135D4D]'
        case 'accent': return 'bg-[#F9EDE5] text-[#C26D3A]'
        case 'warning': return 'bg-[#FDF2E2] text-[#A35A11]'
        case 'danger': return 'bg-[#FDEBEB] text-[#B83232]'
        default: return 'bg-[#EFECE3] text-[#42504A]'
    }
}

const topBorderClass = (tone) => {
    switch (tone) {
        case 'primary': return 'border-t-2 border-t-[#135D4D]'
        case 'accent': return 'border-t-2 border-t-[#C26D3A]'
        case 'warning': return 'border-t-2 border-t-[#A35A11]'
        case 'danger': return 'border-t-2 border-t-[#B83232]'
        default: return ''
    }
}

const patientColor = (type) => {
    switch (type) {
        case 'umum': return '#135D4D'
        case 'santri': return '#1E5C7B'
        case 'karyawan': return '#C26D3A'
        default: return '#8B948F'
    }
}

const mcuSegments = computed(() => {
    const m = props.mcu_summary
    if (!m || !m.total_employees) return []
    const total = m.total_employees
    return [
        { key: 'fit', label: 'Fit', count: m.breakdown?.fit || 0, color: '#16795A', pct: ((m.breakdown?.fit || 0) / total) * 100 },
        { key: 'fit_with_note', label: 'Catatan', count: m.breakdown?.fit_with_note || 0, color: '#1E5C7B', pct: ((m.breakdown?.fit_with_note || 0) / total) * 100 },
        { key: 'unfit', label: 'Unfit', count: (m.breakdown?.temporary_unfit || 0) + (m.breakdown?.unfit || 0), color: '#B83232', pct: (((m.breakdown?.temporary_unfit || 0) + (m.breakdown?.unfit || 0)) / total) * 100 },
        { key: 'pending', label: 'Belum MCU', count: m.pending_count || 0, color: '#DDD7C9', pct: ((m.pending_count || 0) / total) * 100 },
    ]
})

const maxDiagnosisCount = computed(() => {
    const list = props.top_diagnoses || []
    return list.length ? Math.max(...list.map((d) => d.count), 1) : 1
})

const maxMedicineQty = computed(() => {
    const list = props.top_medicines || []
    return list.length ? Math.max(...list.map((m) => m.total_quantity), 1) : 1
})

const queueStatusLabel = (status) => ({
    waiting: 'Menunggu',
    called: 'Dipanggil',
    in_progress: 'Diperiksa',
    done: 'Selesai',
    cancelled: 'Batal',
}[status] || status)

const queueStatusBadge = (status) => ({
    waiting: 'badge-waiting',
    called: 'badge-called',
    in_progress: 'badge-in-progress',
    done: 'badge-done',
    cancelled: 'badge-cancelled',
}[status] || 'badge-inactive')

const deltaMeta = computed(() => {
    const d = props.visit_trend?.delta_percent
    if (d === null || d === undefined) return null
    if (d > 0) return { label: `+${d}%`, tone: 'text-[#126349] bg-[#E6F5EE] border-[#B3DEC9]', icon: TrendingUp }
    if (d < 0) return { label: `${d}%`, tone: 'text-[#9E5225] bg-[#F9EDE5] border-[#E9C5AD]', icon: TrendingDown }
    return { label: '0%', tone: 'text-[#55615C] bg-[#EFECE3] border-[#DDD7C9]', icon: Minus }
})

const showPrescriptionHeaderChip = computed(() =>
    ['super_admin', 'admin', 'pharmacist'].includes(role.value) && (props.stats?.pending_prescriptions || 0) > 0
)

const isStaffWithFullAnalytics = computed(() =>
    ['super_admin', 'manager', 'admin', 'doctor'].includes(role.value)
)

const showClinicComparison = computed(() =>
    ['super_admin', 'manager'].includes(role.value) && props.clinic_comparison?.length
)

const showStockCardsSection = computed(() =>
    props.stock_stats && ['super_admin', 'manager', 'admin', 'doctor'].includes(role.value)
)

const showCriticalStocksTable = computed(() =>
    props.critical_stocks?.length && ['super_admin', 'manager', 'admin', 'pharmacist'].includes(role.value)
)

const formatShortDate = (dateStr) => {
    if (!dateStr) return '-'
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    })
}

const isExpired = (dateStr) => {
    if (!dateStr) return false
    const today = new Date()
    today.setHours(23, 59, 59, 999)
    return new Date(dateStr) <= today
}
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout>
        <!-- Editorial Header -->
        <div class="mb-6 pb-5 border-b border-[#E5E0D5] flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <p class="font-mono text-[11px] uppercase tracking-[0.12em] text-[#C26D3A] font-semibold mb-1.5">
                    Ringkasan Operasional
                </p>
                <h1 class="font-display text-3xl font-semibold text-[#16201D] leading-tight">
                    {{ greeting }}, {{ user?.name?.split(' ')[0] }}
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <Link
                    v-if="showPrescriptionHeaderChip"
                    :href="route('inventory.prescriptions.index')"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md bg-[#F9EDE5] border border-[#E9C5AD] text-[#9E5225] text-xs font-semibold hover:bg-[#F5E0D2] transition-colors"
                >
                    <ClipboardList class="w-3.5 h-3.5" />
                    <span class="tabular-nums">{{ stats.pending_prescriptions }} resep menunggu</span>
                    <ArrowRight class="w-3 h-3" />
                </Link>
                <p class="text-xs sm:text-sm text-[#55615C] font-medium">
                    <template v-if="activeClinic?.name || user?.clinic?.name">
                        <span class="text-[#16201D] font-semibold">{{ activeClinic?.name || user?.clinic?.name }}</span>
                        <span class="mx-2 text-[#CFC8B9]">·</span>
                    </template>
                    {{ new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}
                </p>
            </div>
        </div>

        <!-- Row 1: KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div
                v-for="card in statCards"
                :key="card.label"
                class="card p-5"
                :class="topBorderClass(card.tone)"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em] truncate">{{ card.label }}</p>
                        <p class="font-display text-3xl font-semibold text-[#16201D] mt-2 tabular-nums leading-none">
                            {{ (card.value ?? 0).toLocaleString('id-ID') }}
                        </p>
                    </div>
                    <div :class="iconWellClass(card.tone)" class="p-2.5 rounded-md shrink-0">
                        <component :is="card.icon" class="w-4.5 h-4.5" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Role Quick Actions -->
        <div v-if="role === 'admin'" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <Link
                :href="route('patients.create')"
                class="card p-4.5 hover:border-[#135D4D] transition-colors group flex items-center justify-between gap-4"
            >
                <div class="flex items-center gap-3.5">
                    <div class="p-2.5 rounded-md bg-[#E6F2EE] text-[#135D4D] shrink-0">
                        <UserPlus class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="font-semibold text-[#16201D] text-sm group-hover:text-[#135D4D] transition-colors">Daftarkan Pasien Baru</h3>
                        <p class="text-xs text-[#55615C] mt-0.5">Registrasi pasien Umum, Santri, atau Karyawan</p>
                    </div>
                </div>
                <ArrowRight class="w-4 h-4 text-[#8B948F] group-hover:text-[#135D4D] transition-colors shrink-0" />
            </Link>

            <Link
                :href="route('visits.index')"
                class="card p-4.5 hover:border-[#135D4D] transition-colors group flex items-center justify-between gap-4"
            >
                <div class="flex items-center gap-3.5">
                    <div class="p-2.5 rounded-md bg-[#F9EDE5] text-[#C26D3A] shrink-0">
                        <Calendar class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="font-semibold text-[#16201D] text-sm group-hover:text-[#135D4D] transition-colors">Kelola Antrean Hari Ini</h3>
                        <p class="text-xs text-[#55615C] mt-0.5">Tambah atau perbarui status kunjungan pasien</p>
                    </div>
                </div>
                <ArrowRight class="w-4 h-4 text-[#8B948F] group-hover:text-[#135D4D] transition-colors shrink-0" />
            </Link>
        </div>

        <Link
            v-if="role === 'doctor'"
            :href="route('visits.index')"
            class="card p-4.5 border-l-4 border-l-[#135D4D] mb-6 flex items-center justify-between gap-4 hover:border-[#135D4D] transition-colors group"
        >
            <div class="flex items-center gap-3.5">
                <div class="p-2.5 rounded-md bg-[#E6F2EE] text-[#135D4D]">
                    <Activity class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="font-semibold text-[#16201D] text-sm group-hover:text-[#135D4D] transition-colors">Antrean Pasien Anda</h3>
                    <p class="text-xs text-[#55615C] mt-0.5">Buka daftar pasien yang sedang menunggu pemeriksaan hari ini.</p>
                </div>
            </div>
            <ArrowRight class="w-4 h-4 text-[#8B948F] group-hover:text-[#135D4D] transition-colors shrink-0" />
        </Link>

        <!-- Reminder Kontrol Ulang (Doctor) -->
        <div v-if="role === 'doctor' && follow_ups_today?.length" class="mb-6">
            <h2 class="font-display text-lg font-semibold text-[#16201D] mb-3 flex items-center gap-2">
                <CalendarClock class="w-4.5 h-4.5 text-[#C26D3A]" />
                Pengingat Kontrol Pasien Hari Ini
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <Link
                    v-for="record in follow_ups_today"
                    :key="record.id"
                    :href="route('medical-records.edit', record.visit_id)"
                    class="card p-4 border-l-4 border-l-[#C26D3A] hover:border-[#C26D3A] transition-colors block"
                >
                    <p class="font-mono text-[11px] text-[#55615C] mb-1">{{ record.patient?.medical_record_number }}</p>
                    <h3 class="font-semibold text-sm text-[#16201D]">{{ record.patient?.name }}</h3>
                    <p class="text-xs text-[#55615C] mt-1.5 leading-relaxed">
                        {{ record.follow_up_notes || 'Evaluasi lanjutan tanpa catatan khusus.' }}
                    </p>
                </Link>
            </div>
        </div>

        <!-- Row 3: Analytics Bento (14-Day Trend + Composition / MCU OR Top Medicines) -->
        <div v-if="visit_trend" class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
            <!-- Left: Trend Chart -->
            <div class="card p-5 lg:col-span-8 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-4">
                    <div>
                        <p class="font-mono text-[10px] uppercase tracking-[0.1em] text-[#55615C] font-semibold">Statistik 14 Hari</p>
                        <h2 class="font-display text-xl font-semibold text-[#16201D] mt-0.5">
                            {{ visit_trend.title }}
                        </h2>
                    </div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <div class="flex items-baseline gap-1.5">
                            <span class="font-display text-2xl font-semibold text-[#16201D] tabular-nums leading-none">
                                {{ (visit_trend.total_current || 0).toLocaleString('id-ID') }}
                            </span>
                            <span class="text-xs text-[#55615C]">{{ visit_trend.unit }}</span>
                        </div>
                        <span
                            v-if="deltaMeta"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded border text-[11px] font-mono font-semibold tabular-nums"
                            :class="deltaMeta.tone"
                            :title="`14 hari sebelumnya: ${visit_trend.total_previous} ${visit_trend.unit}`"
                        >
                            <component :is="deltaMeta.icon" class="w-3 h-3" />
                            {{ deltaMeta.label }}
                        </span>
                        <Link
                            :href="role === 'pharmacist' ? route('inventory.reports.index') : route('reports.index')"
                            class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1 ml-1"
                        >
                            Laporan
                            <ArrowRight class="w-3 h-3" />
                        </Link>
                    </div>
                </div>
                <TrendChart
                    :points="visit_trend.points || []"
                    :unit="visit_trend.unit || 'kunjungan'"
                    :color="role === 'pharmacist' ? '#C26D3A' : '#135D4D'"
                />
                <p class="text-[11px] text-[#7C847F] mt-3">
                    Dibandingkan 14 hari sebelumnya ({{ (visit_trend.total_previous || 0).toLocaleString('id-ID') }} {{ visit_trend.unit }}).
                </p>
            </div>

            <!-- Right: Composition + MCU (or Top Medicines for Pharmacist) -->
            <div class="lg:col-span-4 space-y-5">
                <template v-if="isStaffWithFullAnalytics">
                    <!-- Komposisi Pasien -->
                    <div v-if="patient_composition" class="card p-5">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-display text-base font-semibold text-[#16201D] flex items-center gap-2">
                                <Users class="w-4 h-4 text-[#135D4D]" />
                                Komposisi Pasien
                            </h3>
                            <span class="font-mono text-[11px] text-[#55615C] tabular-nums">
                                {{ patient_composition.total }} pasien
                            </span>
                        </div>

                        <div class="h-2.5 w-full rounded-full overflow-hidden bg-[#EFECE3] flex mb-4">
                            <div
                                v-for="item in patient_composition.items"
                                :key="item.type"
                                class="h-full transition-all duration-300"
                                :style="{ width: `${item.percent}%`, backgroundColor: patientColor(item.type) }"
                                :title="`${item.label}: ${item.count} (${item.percent}%)`"
                            />
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <div
                                v-for="item in patient_composition.items"
                                :key="item.type"
                                class="rounded-md bg-[#F6F4EE] border border-[#ECE7DC] p-2.5"
                            >
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: patientColor(item.type) }" />
                                    <span class="text-[10px] font-semibold text-[#55615C] truncate">{{ item.label.replace('Pasien ', '') }}</span>
                                </div>
                                <p class="font-display text-xl font-semibold text-[#16201D] tabular-nums leading-none">{{ item.count }}</p>
                                <p class="font-mono text-[10px] text-[#7C847F] mt-1 tabular-nums">{{ item.percent }}%</p>
                            </div>
                        </div>
                    </div>

                    <!-- Progres MCU Karyawan -->
                    <div v-if="mcu_summary" class="card p-5">
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div>
                                <h3 class="font-display text-base font-semibold text-[#16201D] flex items-center gap-2">
                                    <HeartPulse class="w-4 h-4 text-[#C26D3A]" />
                                    Progres MCU Karyawan
                                </h3>
                                <p class="font-mono text-[10px] text-[#7C847F] mt-0.5 uppercase tracking-wider">
                                    {{ mcu_summary.semester_name }}
                                </p>
                            </div>
                            <Link :href="route('mcu.index')" class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1 shrink-0">
                                Rekap
                                <ArrowRight class="w-3 h-3" />
                            </Link>
                        </div>

                        <div class="flex items-baseline justify-between mb-2">
                            <div class="flex items-baseline gap-1.5">
                                <span class="font-display text-3xl font-semibold text-[#16201D] tabular-nums leading-none">
                                    {{ mcu_summary.completion_rate }}%
                                </span>
                                <span class="text-xs text-[#55615C] tabular-nums">
                                    {{ mcu_summary.completed_count }} / {{ mcu_summary.total_employees }}
                                </span>
                            </div>
                            <span
                                v-if="mcu_summary.pending_count > 0"
                                class="font-mono text-[10px] font-semibold px-2 py-0.5 rounded bg-[#F9EDE5] text-[#9E5225] border border-[#E9C5AD] tabular-nums"
                            >
                                {{ mcu_summary.pending_count }} belum
                            </span>
                            <span
                                v-else
                                class="font-mono text-[10px] font-semibold px-2 py-0.5 rounded bg-[#E6F5EE] text-[#126349] border-[#B3DEC9] border"
                            >
                                Lengkap
                            </span>
                        </div>

                        <div class="h-2.5 w-full rounded-full overflow-hidden bg-[#EFECE3] flex mb-3">
                            <div
                                v-for="seg in mcuSegments"
                                :key="seg.key"
                                class="h-full transition-all duration-300"
                                :style="{ width: `${seg.pct}%`, backgroundColor: seg.color }"
                                :title="`${seg.label}: ${seg.count}`"
                            />
                        </div>

                        <div class="flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-[#55615C]">
                            <span v-for="seg in mcuSegments" :key="seg.key" class="inline-flex items-center gap-1.5 tabular-nums">
                                <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: seg.color }" />
                                {{ seg.label }} <strong class="text-[#16201D]">{{ seg.count }}</strong>
                            </span>
                        </div>
                    </div>
                </template>

                <!-- Pharmacist: Top 5 Obat -->
                <div v-else-if="role === 'pharmacist'" class="card p-5 h-full flex flex-col">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-display text-base font-semibold text-[#16201D] flex items-center gap-2">
                            <Pill class="w-4 h-4 text-[#C26D3A]" />
                            Top 5 Obat Diresepkan
                        </h3>
                        <Link :href="route('inventory.reports.index')" class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1">
                            Detail
                            <ArrowRight class="w-3 h-3" />
                        </Link>
                    </div>
                    <div v-if="top_medicines?.length" class="space-y-3.5 flex-1">
                        <div v-for="(med, idx) in top_medicines" :key="idx">
                            <div class="flex items-center justify-between gap-2 text-xs mb-1">
                                <span class="font-medium text-[#16201D] truncate">{{ med.name }}</span>
                                <span class="font-mono font-semibold text-[#9E5225] tabular-nums shrink-0">
                                    {{ med.total_quantity }} {{ med.unit }}
                                </span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-[#EFECE3] overflow-hidden">
                                <div
                                    class="h-full rounded-full bg-[#C26D3A]"
                                    :style="{ width: `${(med.total_quantity / maxMedicineQty) * 100}%` }"
                                />
                            </div>
                        </div>
                    </div>
                    <div v-else class="py-8 text-center text-xs text-[#7C847F]">
                        Belum ada data pemakaian obat dalam 30 hari terakhir.
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Operational Split -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
            <!-- Left 7 Cols -->
            <div class="lg:col-span-7">
                <!-- Super Admin & Manager: Perbandingan Cabang Klinik -->
                <div v-if="showClinicComparison" class="card overflow-hidden h-full">
                    <div class="px-5 py-4 border-b border-[#ECE7DC] flex items-center justify-between">
                        <div>
                            <h3 class="font-display text-lg font-semibold text-[#16201D] flex items-center gap-2">
                                <Building2 class="w-4.5 h-4.5 text-[#135D4D]" />
                                Perbandingan Cabang Klinik
                            </h3>
                            <p class="text-xs text-[#55615C] mt-0.5">Pantau performa seluruh cabang aktif tanpa pindah klinik</p>
                        </div>
                        <span class="font-mono text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-[#EFECE3] text-[#42504A] tabular-nums">
                            {{ clinic_comparison.length }} cabang
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Cabang</th>
                                    <th class="text-right">Hari Ini</th>
                                    <th class="text-right">Menunggu</th>
                                    <th class="text-right">Bulan Ini</th>
                                    <th class="text-right">Resep Draft</th>
                                    <th class="text-right">Stok Kritis</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="clinic in clinic_comparison" :key="clinic.id">
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-[#16201D]">{{ clinic.name }}</span>
                                            <span v-if="clinic.is_current" class="font-mono text-[9px] uppercase tracking-wider px-1.5 py-0.5 rounded bg-[#E6F2EE] text-[#135D4D] border border-[#C6E0D7] font-semibold">
                                                Aktif
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-right font-mono tabular-nums font-semibold text-[#16201D]">{{ clinic.visits_today }}</td>
                                    <td class="text-right font-mono tabular-nums">
                                        <span :class="clinic.waiting_today > 0 ? 'text-[#924E0A] font-semibold' : 'text-[#7C847F]'">
                                            {{ clinic.waiting_today }}
                                        </span>
                                    </td>
                                    <td class="text-right font-mono tabular-nums text-[#26332E]">{{ clinic.visits_this_month }}</td>
                                    <td class="text-right font-mono tabular-nums">
                                        <span :class="clinic.pending_prescriptions > 0 ? 'text-[#9E5225] font-semibold' : 'text-[#7C847F]'">
                                            {{ clinic.pending_prescriptions }}
                                        </span>
                                    </td>
                                    <td class="text-right font-mono tabular-nums">
                                        <span :class="clinic.critical_stocks_count > 0 ? 'badge badge-stock-warning' : 'text-[#7C847F]'">
                                            {{ clinic.critical_stocks_count }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Admin & Doctor: Antrean Hari Ini -->
                <div v-else-if="queue_overview && (role === 'admin' || role === 'doctor')" class="card overflow-hidden h-full">
                    <div class="px-5 py-4 border-b border-[#ECE7DC] flex items-center justify-between gap-3">
                        <div>
                            <h3 class="font-display text-lg font-semibold text-[#16201D] flex items-center gap-2">
                                <Clock class="w-4.5 h-4.5 text-[#135D4D]" />
                                Antrean Hari Ini
                            </h3>
                            <p class="text-xs text-[#55615C] mt-0.5 tabular-nums">
                                {{ queue_overview.counts.waiting }} menunggu · {{ queue_overview.counts.in_progress }} diperiksa · {{ queue_overview.counts.done }} selesai
                            </p>
                        </div>
                        <Link :href="route('visits.index')" class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1 shrink-0">
                            Semua Antrean
                            <ArrowRight class="w-3 h-3" />
                        </Link>
                    </div>
                    <div v-if="queue_overview.recent?.length" class="divide-y divide-[#ECE7DC]">
                        <div
                            v-for="v in queue_overview.recent"
                            :key="v.id"
                            class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[#F8F6F0] transition-colors"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-md bg-[#F6F4EE] border border-[#E5E0D5] flex items-center justify-center font-mono text-sm font-semibold text-[#135D4D] tabular-nums shrink-0">
                                    {{ String(v.queue_number).padStart(2, '0') }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-[#16201D] truncate">{{ v.patient_name }}</p>
                                    <p class="text-[11px] text-[#55615C] truncate">
                                        <span class="font-mono">{{ v.medical_record_number }}</span>
                                        <span class="mx-1.5 text-[#CFC8B9]">·</span>
                                        {{ v.doctor_name }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="badge" :class="queueStatusBadge(v.status)">{{ queueStatusLabel(v.status) }}</span>
                                <Link
                                    v-if="role === 'doctor'"
                                    :href="route('medical-records.edit', v.id)"
                                    class="text-xs font-semibold text-[#135D4D] hover:underline"
                                >
                                    Buka
                                </Link>
                            </div>
                        </div>
                    </div>
                    <div v-else class="px-5 py-10 text-center text-xs text-[#7C847F]">
                        Belum ada antrean kunjungan hari ini.
                    </div>
                </div>

                <!-- Pharmacist: Resep Menunggu Diproses -->
                <div v-else-if="role === 'pharmacist'" class="card overflow-hidden h-full">
                    <div class="px-5 py-4 border-b border-[#ECE7DC] flex items-center justify-between gap-3">
                        <div>
                            <h3 class="font-display text-lg font-semibold text-[#16201D] flex items-center gap-2">
                                <ClipboardList class="w-4.5 h-4.5 text-[#C26D3A]" />
                                Resep Menunggu Diproses
                            </h3>
                            <p class="text-xs text-[#55615C] mt-0.5">Daftar resep dokter berstatus draft yang perlu dispensing</p>
                        </div>
                        <Link :href="route('inventory.prescriptions.index')" class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1 shrink-0">
                            Semua Resep
                            <ArrowRight class="w-3 h-3" />
                        </Link>
                    </div>
                    <div v-if="pending_prescriptions_list?.length" class="divide-y divide-[#ECE7DC]">
                        <div
                            v-for="rx in pending_prescriptions_list"
                            :key="rx.id"
                            class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[#F8F6F0] transition-colors"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-[11px] font-semibold text-[#135D4D]">{{ rx.prescription_number }}</span>
                                    <span class="text-[11px] font-mono text-[#7C847F] tabular-nums">{{ rx.items_count }} item</span>
                                </div>
                                <p class="text-sm font-semibold text-[#16201D] truncate mt-0.5">{{ rx.patient_name }}</p>
                                <p class="text-[11px] text-[#55615C] truncate">{{ rx.doctor_name }}</p>
                            </div>
                            <Link
                                :href="route('inventory.prescriptions.edit', rx.id)"
                                class="btn btn-primary btn-sm shrink-0"
                            >
                                Proses
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Link>
                        </div>
                    </div>
                    <div v-else class="px-5 py-10 text-center text-xs text-[#7C847F]">
                        Semua resep sudah selesai diproses.
                    </div>
                </div>
            </div>

            <!-- Right 5 Cols -->
            <div class="lg:col-span-5">
                <!-- Non-Pharmacist: Top 5 Diagnosa ICD-10 -->
                <div v-if="isStaffWithFullAnalytics" class="card p-5 h-full flex flex-col">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="font-display text-lg font-semibold text-[#16201D] flex items-center gap-2">
                                <FileText class="w-4.5 h-4.5 text-[#135D4D]" />
                                Top 5 Diagnosis (ICD-10)
                            </h3>
                            <p class="text-xs text-[#55615C] mt-0.5">Keluhan & diagnosis terbanyak 30 hari terakhir</p>
                        </div>
                        <Link :href="route('reports.index')" class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1 shrink-0">
                            Detail
                            <ArrowRight class="w-3 h-3" />
                        </Link>
                    </div>
                    <div v-if="top_diagnoses?.length" class="space-y-3.5 flex-1">
                        <div v-for="(diag, idx) in top_diagnoses" :key="idx">
                            <div class="flex items-start justify-between gap-2 text-xs mb-1.5">
                                <div class="min-w-0">
                                    <span class="font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded bg-[#E6F2EE] text-[#135D4D] border border-[#C6E0D7] mr-1.5">
                                        {{ diag.code }}
                                    </span>
                                    <span class="text-[#16201D] font-medium">{{ diag.description }}</span>
                                </div>
                                <span class="font-mono font-semibold text-[#16201D] tabular-nums shrink-0">{{ diag.count }}×</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-[#EFECE3] overflow-hidden">
                                <div
                                    class="h-full rounded-full bg-[#135D4D]"
                                    :style="{ width: `${(diag.count / maxDiagnosisCount) * 100}%` }"
                                />
                            </div>
                        </div>
                    </div>
                    <div v-else class="py-10 text-center text-xs text-[#7C847F]">
                        Belum ada data diagnosis ICD-10 di cabang ini.
                    </div>
                </div>

                <!-- Pharmacist: Ringkasan Kesehatan Stok 2x2 -->
                <div v-else-if="role === 'pharmacist' && stock_stats" class="card p-5 h-full flex flex-col">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-display text-lg font-semibold text-[#16201D] flex items-center gap-2">
                            <Package class="w-4.5 h-4.5 text-[#135D4D]" />
                            Kesehatan Stok
                        </h3>
                        <Link :href="route('inventory.stocks.index')" class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1">
                            Kelola Stok
                            <ArrowRight class="w-3 h-3" />
                        </Link>
                    </div>
                    <div class="grid grid-cols-2 gap-3 flex-1">
                        <div class="rounded-lg bg-[#F6F4EE] border border-[#E5E0D5] p-4">
                            <p class="text-[10px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Total Batch</p>
                            <p class="font-display text-3xl font-semibold text-[#16201D] mt-2 tabular-nums leading-none">{{ stock_stats.total_items }}</p>
                        </div>
                        <div class="rounded-lg border p-4" :class="stock_stats.low_stock > 0 ? 'bg-[#FDF2E2]/60 border-[#EFD0A3]' : 'bg-[#F6F4EE] border-[#E5E0D5]'">
                            <p class="text-[10px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Stok Rendah</p>
                            <p class="font-display text-3xl font-semibold mt-2 tabular-nums leading-none" :class="stock_stats.low_stock > 0 ? 'text-[#924E0A]' : 'text-[#16201D]'">{{ stock_stats.low_stock }}</p>
                        </div>
                        <div class="rounded-lg border p-4" :class="stock_stats.expiring_soon > 0 ? 'bg-[#F9EDE5]/70 border-[#E9C5AD]' : 'bg-[#F6F4EE] border-[#E5E0D5]'">
                            <p class="text-[10px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Hampir ED</p>
                            <p class="font-display text-3xl font-semibold mt-2 tabular-nums leading-none" :class="stock_stats.expiring_soon > 0 ? 'text-[#9E5225]' : 'text-[#16201D]'">{{ stock_stats.expiring_soon }}</p>
                        </div>
                        <div class="rounded-lg border p-4" :class="stock_stats.expired > 0 ? 'bg-[#FDEBEB]/60 border-[#ECC0C0]' : 'bg-[#F6F4EE] border-[#E5E0D5]'">
                            <p class="text-[10px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Kadaluarsa</p>
                            <p class="font-display text-3xl font-semibold mt-2 tabular-nums leading-none" :class="stock_stats.expired > 0 ? 'text-[#9F2727]' : 'text-[#16201D]'">{{ stock_stats.expired }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 5 (Super Admin): Antrean Hari Ini + Resep Menunggu -->
        <div v-if="role === 'super_admin' && (queue_overview || pending_prescriptions_list)" class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
            <div v-if="queue_overview" class="card overflow-hidden lg:col-span-7">
                <div class="px-5 py-4 border-b border-[#ECE7DC] flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-lg font-semibold text-[#16201D] flex items-center gap-2">
                            <Clock class="w-4.5 h-4.5 text-[#135D4D]" />
                            Antrean Hari Ini
                        </h3>
                        <p class="text-xs text-[#55615C] mt-0.5 tabular-nums">
                            {{ queue_overview.counts.waiting }} menunggu · {{ queue_overview.counts.in_progress }} diperiksa · {{ queue_overview.counts.done }} selesai
                        </p>
                    </div>
                    <Link :href="route('visits.index')" class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1">
                        Kelola Antrean
                        <ArrowRight class="w-3 h-3" />
                    </Link>
                </div>
                <div v-if="queue_overview.recent?.length" class="divide-y divide-[#ECE7DC]">
                    <div
                        v-for="v in queue_overview.recent"
                        :key="v.id"
                        class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[#F8F6F0] transition-colors"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-md bg-[#F6F4EE] border border-[#E5E0D5] flex items-center justify-center font-mono text-sm font-semibold text-[#135D4D] tabular-nums shrink-0">
                                {{ String(v.queue_number).padStart(2, '0') }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#16201D] truncate">{{ v.patient_name }}</p>
                                <p class="text-[11px] text-[#55615C] truncate">
                                    <span class="font-mono">{{ v.medical_record_number }}</span>
                                    <span class="mx-1.5 text-[#CFC8B9]">·</span>
                                    {{ v.doctor_name }}
                                </p>
                            </div>
                        </div>
                        <span class="badge shrink-0" :class="queueStatusBadge(v.status)">{{ queueStatusLabel(v.status) }}</span>
                    </div>
                </div>
                <div v-else class="px-5 py-8 text-center text-xs text-[#7C847F]">
                    Belum ada antrean kunjungan hari ini.
                </div>
            </div>

            <div class="card overflow-hidden lg:col-span-5">
                <div class="px-5 py-4 border-b border-[#ECE7DC] flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-lg font-semibold text-[#16201D] flex items-center gap-2">
                            <ClipboardList class="w-4.5 h-4.5 text-[#C26D3A]" />
                            Resep Menunggu
                        </h3>
                        <p class="text-xs text-[#55615C] mt-0.5">Resep draft siap diproses apotek</p>
                    </div>
                    <Link :href="route('inventory.prescriptions.index')" class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1">
                        Lihat
                        <ArrowRight class="w-3 h-3" />
                    </Link>
                </div>
                <div v-if="pending_prescriptions_list?.length" class="divide-y divide-[#ECE7DC]">
                    <div
                        v-for="rx in pending_prescriptions_list"
                        :key="rx.id"
                        class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[#F8F6F0] transition-colors"
                    >
                        <div class="min-w-0">
                            <p class="font-mono text-[11px] font-semibold text-[#135D4D]">{{ rx.prescription_number }}</p>
                            <p class="text-sm font-semibold text-[#16201D] truncate">{{ rx.patient_name }}</p>
                            <p class="text-[11px] text-[#55615C] tabular-nums">{{ rx.items_count }} item · {{ rx.doctor_name }}</p>
                        </div>
                        <Link
                            :href="route('inventory.prescriptions.edit', rx.id)"
                            class="text-xs font-semibold text-[#C26D3A] hover:underline shrink-0"
                        >
                            Proses
                        </Link>
                    </div>
                </div>
                <div v-else class="px-5 py-8 text-center text-xs text-[#7C847F]">
                    Tidak ada resep menunggu saat ini.
                </div>
            </div>
        </div>

        <!-- Row 6: Stock Summary Cards (Super Admin, Manager, Admin, Doctor) -->
        <div v-if="showStockCardsSection" class="mb-6">
            <div class="flex items-center justify-between mb-3.5">
                <h2 class="font-display text-xl font-semibold text-[#16201D] flex items-center gap-2">
                    <Package class="w-4.5 h-4.5 text-[#135D4D]" />
                    Ringkasan Stok Obat
                </h2>
                <Link :href="route('inventory.stocks.index')" class="text-xs font-semibold text-[#135D4D] hover:underline inline-flex items-center gap-1">
                    Lihat semua stok
                    <ArrowRight class="w-3 h-3" />
                </Link>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="card p-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Total Batch Obat</p>
                            <p class="font-display text-3xl font-semibold text-[#16201D] mt-2 tabular-nums leading-none">
                                {{ (stock_stats.total_items || 0).toLocaleString('id-ID') }}
                            </p>
                        </div>
                        <div class="p-2 rounded-md bg-[#EFECE3] text-[#42504A]">
                            <PackageCheck class="w-4.5 h-4.5" />
                        </div>
                    </div>
                </div>

                <div class="card p-4" :class="stock_stats.low_stock > 0 ? 'border-[#EFD0A3] bg-[#FDF2E2]/45' : ''">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Stok Rendah</p>
                            <p class="font-display text-3xl font-semibold mt-2 tabular-nums leading-none" :class="stock_stats.low_stock > 0 ? 'text-[#924E0A]' : 'text-[#16201D]'">
                                {{ (stock_stats.low_stock || 0).toLocaleString('id-ID') }}
                            </p>
                        </div>
                        <div class="p-2 rounded-md" :class="stock_stats.low_stock > 0 ? 'bg-[#FDF2E2] text-[#A35A11]' : 'bg-[#EFECE3] text-[#55615C]'">
                            <ShieldAlert class="w-4.5 h-4.5" />
                        </div>
                    </div>
                </div>

                <div class="card p-4" :class="stock_stats.expiring_soon > 0 ? 'border-[#E9C5AD] bg-[#F9EDE5]/50' : ''">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Hampir Kadaluarsa</p>
                            <p class="font-display text-3xl font-semibold mt-2 tabular-nums leading-none" :class="stock_stats.expiring_soon > 0 ? 'text-[#9E5225]' : 'text-[#16201D]'">
                                {{ (stock_stats.expiring_soon || 0).toLocaleString('id-ID') }}
                            </p>
                        </div>
                        <div class="p-2 rounded-md" :class="stock_stats.expiring_soon > 0 ? 'bg-[#F9EDE5] text-[#C26D3A]' : 'bg-[#EFECE3] text-[#55615C]'">
                            <CalendarClock class="w-4.5 h-4.5" />
                        </div>
                    </div>
                </div>

                <div class="card p-4" :class="stock_stats.expired > 0 ? 'border-[#ECC0C0] bg-[#FDEBEB]/45' : ''">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Sudah Kadaluarsa</p>
                            <p class="font-display text-3xl font-semibold mt-2 tabular-nums leading-none" :class="stock_stats.expired > 0 ? 'text-[#9F2727]' : 'text-[#16201D]'">
                                {{ (stock_stats.expired || 0).toLocaleString('id-ID') }}
                            </p>
                        </div>
                        <div class="p-2 rounded-md" :class="stock_stats.expired > 0 ? 'bg-[#FDEBEB] text-[#B83232]' : 'bg-[#EFECE3] text-[#55615C]'">
                            <Ban class="w-4.5 h-4.5" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Critical Stocks Table (Super Admin, Manager, Admin, Pharmacist) -->
        <div v-if="showCriticalStocksTable" class="card overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[#ECE7DC] flex items-center justify-between bg-[#F2EFE7]/70">
                <h3 class="font-semibold text-[#16201D] text-sm flex items-center gap-2">
                    <AlertTriangle class="w-4 h-4 text-[#A35A11]" />
                    Stok yang Perlu Perhatian
                </h3>
                <div class="flex items-center gap-3">
                    <span class="badge badge-stock-warning">{{ critical_stocks.length }} item</span>
                    <Link :href="route('inventory.stocks.index')" class="text-xs font-semibold text-[#135D4D] hover:underline">
                        Kelola
                    </Link>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Obat</th>
                            <th>Batch</th>
                            <th>Stok</th>
                            <th>Kadaluarsa</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="stock in critical_stocks" :key="stock.id">
                            <td class="font-medium text-[#16201D]">{{ stock.medicine?.name || '-' }}</td>
                            <td class="text-[#55615C] font-mono text-xs">{{ stock.batch_number || '-' }}</td>
                            <td class="font-mono tabular-nums text-xs">
                                <span class="font-semibold" :class="stock.quantity <= stock.minimum_stock_limit ? 'text-[#B83232]' : 'text-[#16201D]'">
                                    {{ stock.quantity }}
                                </span>
                                <span class="text-[#7C847F] ml-1">{{ stock.medicine?.unit || '' }}</span>
                            </td>
                            <td class="font-mono text-xs">{{ formatShortDate(stock.expiry_date) }}</td>
                            <td>
                                <span v-if="isExpired(stock.expiry_date)" class="badge badge-stock-critical">
                                    Kadaluarsa
                                </span>
                                <span v-else-if="stock.quantity <= stock.minimum_stock_limit" class="badge badge-stock-warning">
                                    Stok Rendah
                                </span>
                                <span v-else class="badge badge-in-progress">
                                    Hampir Kadaluarsa
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
