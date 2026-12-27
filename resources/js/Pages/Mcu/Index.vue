<script setup>
import { ref, watch, computed } from 'vue'
import { Head, useForm, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import {
    Search, Plus, ClipboardCheck, FileDown, Users, CheckCircle2,
    Clock, AlertTriangle, RotateCcw, History, X
} from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({
    mcuRecords: Object,
    semesters: Array,
    filters: Object,
    selectedSemester: Object,
    summary: {
        type: Object,
        default: () => ({
            total_employees: 0,
            completed_count: 0,
            pending_count: 0,
            completion_rate: 0,
            follow_up_count: 0,
            status_breakdown: { fit: 0, fit_with_note: 0, temporary_unfit: 0, unfit: 0 },
        }),
    },
    pendingEmployees: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
})

const isManager = computed(() => usePage().props.auth?.user?.role === 'manager')

const search = ref(props.filters?.search || '')
const semesterId = ref(props.filters?.semester_id || props.selectedSemester?.id || '')
const statusFilter = ref(props.filters?.status || '')
const departmentFilter = ref(props.filters?.department || '')

const showAddModal = ref(false)
const showExportModal = ref(false)
const showHistoryModal = ref(false)
const historyLoading = ref(false)
const historyError = ref('')
const selectedHistoryPatient = ref(null)
const mcuHistories = ref([])
const selectedPatientPreview = ref(null)

const exportForm = ref({
    start_date: '',
    end_date: '',
    semester_id: props.filters?.semester_id || props.selectedSemester?.id || ''
})

const handleExport = () => {
    const params = new URLSearchParams()
    if (exportForm.value.start_date) params.append('start_date', exportForm.value.start_date)
    if (exportForm.value.end_date) params.append('end_date', exportForm.value.end_date)
    if (exportForm.value.semester_id) params.append('semester_id', exportForm.value.semester_id)

    window.location.href = route('mcu.export') + (params.toString() ? '?' + params.toString() : '')
    showExportModal.value = false
}

const applyFilters = () => {
    router.get(
        route('mcu.index'),
        {
            search: search.value || undefined,
            semester_id: semesterId.value || undefined,
            status: statusFilter.value || undefined,
            department: departmentFilter.value || undefined,
        },
        { preserveState: true, replace: true }
    )
}

watch([search, semesterId, statusFilter, departmentFilter], debounce(applyFilters, 300))

const setStatusFilter = (value) => {
    statusFilter.value = statusFilter.value === value ? '' : value
}

const hasActiveFilters = computed(() =>
    Boolean(search.value || statusFilter.value || departmentFilter.value)
)

const resetFilters = () => {
    search.value = ''
    statusFilter.value = ''
    departmentFilter.value = ''
}

const pct = (count) => {
    const total = props.summary?.total_employees || 0
    if (!total) return 0
    return Math.round((count / total) * 1000) / 10
}

const breakdownItems = computed(() => {
    const b = props.summary?.status_breakdown || {}
    return [
        { key: 'fit', label: 'Fit', count: b.fit || 0, barClass: 'bg-[#16795A]', dotClass: 'bg-[#16795A]', badgeClass: 'badge-done' },
        { key: 'fit_with_note', label: 'Fit dengan Catatan', count: b.fit_with_note || 0, barClass: 'bg-[#1E5C7B]', dotClass: 'bg-[#1E5C7B]', badgeClass: 'badge-called' },
        { key: 'temporary_unfit', label: 'Unfit Sementara', count: b.temporary_unfit || 0, barClass: 'bg-[#C26D3A]', dotClass: 'bg-[#C26D3A]', badgeClass: 'badge-waiting' },
        { key: 'unfit', label: 'Unfit', count: b.unfit || 0, barClass: 'bg-[#B83232]', dotClass: 'bg-[#B83232]', badgeClass: 'badge-cancelled' },
        { key: 'pending', label: 'Belum MCU', count: props.summary?.pending_count || 0, barClass: 'bg-[#CFC8B9]', dotClass: 'bg-[#CFC8B9]', badgeClass: 'badge-inactive' },
    ]
})

const form = useForm({
    patient_id: '',
    mcu_semester_id: props.selectedSemester?.id || '',
    height: '',
    weight: '',
    blood_pressure: '',
    blood_sugar: '',
    uric_acid: '',
    cholesterol: '',
    blood_type: '',
    physical_exam_summary: '',
    recommendation: '',
    status: 'fit',
})

const openAddModalForPatient = (emp) => {
    form.reset()
    form.clearErrors()
    form.patient_id = emp.patient_id
    form.mcu_semester_id = semesterId.value || props.selectedSemester?.id || ''
    selectedPatientPreview.value = {
        id: emp.patient_id,
        name: emp.patient_name,
        medical_record_number: emp.medical_record_number,
        department: emp.department,
        position: emp.position,
    }
    patientSearchQuery.value = ''
    searchResults.value = []
    showAddModal.value = true
}

const clearSelectedPatient = () => {
    form.patient_id = ''
    selectedPatientPreview.value = null
}

const submit = () => {
    form.post(route('mcu.store'), {
        onSuccess: () => {
            showAddModal.value = false
            form.reset()
            selectedPatientPreview.value = null
            patientSearchQuery.value = ''
        }
    })
}

// Patient search logic
const patientSearchQuery = ref('')
const searchingPatients = ref(false)
const searchResults = ref([])

watch(patientSearchQuery, debounce(async (query) => {
    if (query.length < 2) {
        searchResults.value = []
        return
    }

    searchingPatients.value = true
    try {
        const response = await window.axios.get(route('api.patients.search'), {
            params: { q: query, type: 'karyawan' }
        })
        searchResults.value = response.data
    } catch (e) {
        console.error('Failed to search patients:', e)
    } finally {
        searchingPatients.value = false
    }
}, 300))

watch(showAddModal, (isOpen) => {
    if (isOpen && semesterId.value) {
        form.mcu_semester_id = semesterId.value
    }
    if (!isOpen) {
        selectedPatientPreview.value = null
    }
})

watch(showExportModal, (isOpen) => {
    if (isOpen && semesterId.value) {
        exportForm.value.semester_id = semesterId.value
    }
})

const statusLabel = (status) => ({
    pending: 'Belum MCU',
    fit: 'Fit',
    fit_with_note: 'Fit dengan Catatan',
    unfit: 'Unfit',
    temporary_unfit: 'Unfit Sementara',
}[status] || status)

const statusBadgeClass = (status) => ({
    pending: 'badge-inactive',
    fit: 'badge-done',
    fit_with_note: 'badge-called',
    unfit: 'badge-cancelled',
    temporary_unfit: 'badge-waiting',
}[status] || 'badge-inactive')

const formatExamDate = (record) => {
    const date = record.mcu_completed_date || record.mcu_created_at
    if (!date) return '-'
    return new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
}

const formatTbBbValue = (value) => {
    if (value === null || value === undefined || value === '') return '-'
    const number = Number(value)
    if (Number.isNaN(number)) return value
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(number)
}

const formatPhysical = (record) => {
    if (!record.mcu_id) return '-'
    return `${formatTbBbValue(record.height)} cm / ${formatTbBbValue(record.weight)} kg / ${record.blood_pressure || '-'}`
}

const formatGenderShort = (gender) => {
    if (!gender) return '-'
    const normalized = String(gender).trim().toLowerCase()
    if (['l', 'lk', 'male', 'laki', 'laki-laki', 'pria'].includes(normalized)) return 'L'
    if (['p', 'pr', 'female', 'perempuan', 'wanita'].includes(normalized)) return 'P'
    return gender
}

const formatAge = (dateOfBirth) => {
    if (!dateOfBirth) return '-'
    const birthDate = new Date(dateOfBirth)
    if (Number.isNaN(birthDate.getTime())) return '-'
    const today = new Date()
    let age = today.getFullYear() - birthDate.getFullYear()
    const monthDiff = today.getMonth() - birthDate.getMonth()
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age -= 1
    }
    return age >= 0 ? `${age} th` : '-'
}

const roleLabel = (role) => ({
    admin: 'Admin',
    doctor: 'Dokter',
    manager: 'Manager',
    super_admin: 'Super Admin',
}[role] || role || '-')

const openHistory = async (record) => {
    selectedHistoryPatient.value = {
        id: record.patient_id,
        name: record.patient_name,
        medical_record_number: record.medical_record_number,
    }
    showHistoryModal.value = true
    historyLoading.value = true
    historyError.value = ''
    mcuHistories.value = []

    try {
        const response = await window.axios.get(route('mcu.history', record.patient_id))
        mcuHistories.value = response.data?.histories || []
    } catch (error) {
        historyError.value = 'Gagal memuat riwayat MCU. Silakan coba lagi.'
        console.error('Failed to fetch MCU history:', error)
    } finally {
        historyLoading.value = false
    }
}

const formatHistoryDate = (history) => {
    const date = history.completed_date || history.created_at
    if (!date) return '-'
    return new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
}

const formatHistoryPhysical = (history) =>
    `${formatTbBbValue(history.height)} cm / ${formatTbBbValue(history.weight)} kg / ${history.blood_pressure || '-'}`

const formatHistoryExaminer = (history) => {
    const examinerName = history.examined_by?.name
    if (!examinerName) return '-'
    return `${examinerName} (${roleLabel(history.examined_by?.role)})`
}
</script>

<template>
    <Head title="MCU Karyawan" />
    <AppLayout>
        <!-- Editorial Header -->
        <div class="mb-6 pb-5 border-b border-[#E5E0D5] flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <p class="font-mono text-[11px] uppercase tracking-[0.12em] text-[#C26D3A] font-semibold mb-1.5">
                    Rekapan Pemeriksaan {{ selectedSemester ? `· ${selectedSemester.name}` : '' }}
                </p>
                <h1 class="font-display text-3xl font-semibold text-[#16201D] leading-tight">MCU Karyawan</h1>
                <p class="text-sm text-[#55615C] mt-1">
                    Pantau seluruh karyawan yang sudah maupun belum melaksanakan Medical Check-Up beserta ringkasan hasilnya.
                </p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <button @click="showExportModal = true" class="btn btn-secondary btn-sm">
                    <FileDown class="w-4 h-4 text-[#135D4D]" /> Export Excel
                </button>
                <button v-if="!isManager" @click="showAddModal = true" class="btn btn-primary btn-sm">
                    <Plus class="w-4 h-4" /> Catat Hasil MCU
                </button>
            </div>
        </div>

        <!-- Summary KPI Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <button
                type="button"
                @click="statusFilter = ''"
                class="card p-5 text-left border-t-2 border-t-[#16201D]/30 cursor-pointer transition-colors"
                :class="statusFilter === '' ? 'ring-1 ring-[#135D4D] border-[#135D4D]' : 'hover:border-[#C5BDB0]'"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Total Karyawan</p>
                        <p class="font-display text-4xl font-semibold text-[#16201D] mt-2 tabular-nums leading-none">
                            {{ summary.total_employees }}
                        </p>
                        <p class="text-xs text-[#55615C] mt-2">Seluruh karyawan aktif terdaftar</p>
                    </div>
                    <div class="p-2.5 rounded-md bg-[#EFECE3] text-[#42504A] shrink-0">
                        <Users class="w-4.5 h-4.5" />
                    </div>
                </div>
            </button>

            <button
                type="button"
                @click="setStatusFilter('completed')"
                class="card p-5 text-left border-t-2 border-t-[#16795A] cursor-pointer transition-colors"
                :class="statusFilter === 'completed' ? 'ring-1 ring-[#16795A] border-[#16795A]' : 'hover:border-[#C5BDB0]'"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="w-full">
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Sudah MCU</p>
                        <div class="flex items-baseline gap-2 mt-2">
                            <p class="font-display text-4xl font-semibold text-[#16795A] tabular-nums leading-none">
                                {{ summary.completed_count }}
                            </p>
                            <span class="font-mono text-xs font-semibold text-[#16795A]">{{ summary.completion_rate }}%</span>
                        </div>
                        <div class="mt-2.5 h-1.5 w-full rounded-full bg-[#EFECE3] overflow-hidden">
                            <div
                                class="h-full bg-[#16795A] rounded-full transition-all duration-300"
                                :style="{ width: `${summary.completion_rate}%` }"
                            ></div>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-md bg-[#E6F5EE] text-[#16795A] shrink-0">
                        <CheckCircle2 class="w-4.5 h-4.5" />
                    </div>
                </div>
            </button>

            <button
                type="button"
                @click="setStatusFilter('pending')"
                class="card p-5 text-left border-t-2 cursor-pointer transition-colors"
                :class="[
                    summary.pending_count > 0 ? 'border-t-[#C26D3A]' : 'border-t-[#D6CFC2]',
                    statusFilter === 'pending' ? 'ring-1 ring-[#C26D3A] border-[#C26D3A] bg-[#F9EDE5]/35' : 'hover:border-[#C5BDB0]',
                ]"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Belum MCU</p>
                        <p class="font-display text-4xl font-semibold mt-2 tabular-nums leading-none" :class="summary.pending_count > 0 ? 'text-[#C26D3A]' : 'text-[#16201D]'">
                            {{ summary.pending_count }}
                        </p>
                        <p class="text-xs text-[#55615C] mt-2">
                            {{ summary.pending_count > 0 ? 'Klik untuk menampilkan daftar' : 'Semua karyawan sudah diperiksa' }}
                        </p>
                    </div>
                    <div class="p-2.5 rounded-md shrink-0" :class="summary.pending_count > 0 ? 'bg-[#F9EDE5] text-[#C26D3A]' : 'bg-[#EFECE3] text-[#55615C]'">
                        <Clock class="w-4.5 h-4.5" />
                    </div>
                </div>
            </button>

            <div class="card p-5 border-t-2" :class="summary.follow_up_count > 0 ? 'border-t-[#B83232]' : 'border-t-[#D6CFC2]'">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Perlu Tindak Lanjut</p>
                        <p class="font-display text-4xl font-semibold mt-2 tabular-nums leading-none" :class="summary.follow_up_count > 0 ? 'text-[#B83232]' : 'text-[#16201D]'">
                            {{ summary.follow_up_count }}
                        </p>
                        <p class="text-xs text-[#55615C] mt-2">Catatan khusus, unfit sementara, atau unfit</p>
                    </div>
                    <div class="p-2.5 rounded-md shrink-0" :class="summary.follow_up_count > 0 ? 'bg-[#FDEBEB] text-[#B83232]' : 'bg-[#EFECE3] text-[#55615C]'">
                        <AlertTriangle class="w-4.5 h-4.5" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Ringkasan Hasil Pemeriksaan Breakdown -->
        <div class="card p-5 mb-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3.5">
                <h2 class="font-display text-base font-semibold text-[#16201D]">
                    Ringkasan Hasil Pemeriksaan
                </h2>
                <span class="font-mono text-xs text-[#55615C]">
                    Cakupan: {{ summary.completed_count }} dari {{ summary.total_employees }} karyawan ({{ summary.completion_rate }}%)
                </span>
            </div>

            <!-- Segmented Bar -->
            <div class="h-3 w-full rounded-md bg-[#EFECE3] overflow-hidden flex gap-px mb-4">
                <div
                    v-for="item in breakdownItems"
                    :key="item.key"
                    v-show="item.count > 0"
                    :class="item.barClass"
                    class="h-full transition-all duration-300"
                    :style="{ width: `${pct(item.count)}%` }"
                    :title="`${item.label}: ${item.count} karyawan (${pct(item.count)}%)`"
                ></div>
            </div>

            <!-- Clickable Status Chips -->
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="item in breakdownItems"
                    :key="item.key"
                    type="button"
                    @click="setStatusFilter(item.key)"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md border text-xs font-medium transition-colors cursor-pointer"
                    :class="statusFilter === item.key
                        ? 'bg-[#E6F2EE] border-[#135D4D] text-[#135D4D] font-semibold'
                        : 'bg-[#F6F4EE] border-[#E5E0D5] text-[#2B3833] hover:border-[#C5BDB0]'"
                >
                    <span class="w-2 h-2 rounded-full shrink-0" :class="item.dotClass"></span>
                    <span>{{ item.label }}</span>
                    <span class="font-mono font-semibold tabular-nums">{{ item.count }}</span>
                    <span class="font-mono text-[11px] text-[#7C847F]">({{ pct(item.count) }}%)</span>
                </button>
            </div>
        </div>

        <!-- Quick Panel: Karyawan Belum MCU -->
        <div v-if="pendingEmployees.length" class="card p-5 mb-5 border-l-4 border-l-[#C26D3A]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3.5">
                <div>
                    <h2 class="font-display text-base font-semibold text-[#16201D]">
                        {{ pendingEmployees.length }} Karyawan Belum Melakukan MCU
                    </h2>
                    <p class="text-xs text-[#55615C] mt-0.5">
                        Daftar seluruh karyawan yang belum memiliki hasil MCU pada {{ selectedSemester?.name || 'semester ini' }}.
                    </p>
                </div>
                <button
                    type="button"
                    @click="statusFilter = 'pending'"
                    class="btn btn-secondary btn-sm self-start sm:self-auto"
                >
                    Filter di Tabel
                </button>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                <div
                    v-for="emp in pendingEmployees"
                    :key="emp.patient_id"
                    class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-lg bg-[#F6F4EE] border border-[#E5E0D5]"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-[#16201D] truncate">{{ emp.patient_name }}</p>
                        <p class="text-[11px] text-[#55615C] truncate">
                            <span class="font-mono">{{ emp.medical_record_number }}</span>
                            <span v-if="emp.department"> · {{ emp.department }}</span>
                        </p>
                    </div>
                    <button
                        v-if="!isManager"
                        type="button"
                        @click="openAddModalForPatient(emp)"
                        class="px-2.5 py-1 rounded text-xs font-semibold bg-[#135D4D] text-[#F6F4EE] hover:bg-[#0D4438] transition-colors shrink-0 cursor-pointer"
                    >
                        Catat
                    </button>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card p-4 mb-5">
            <div class="flex flex-col md:flex-row gap-3">
                <div class="relative flex-1 md:max-w-sm">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#8B948F]" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama, No. RM, departemen..."
                        class="form-input pl-9"
                    />
                </div>
                <select v-model="semesterId" class="form-input md:w-52">
                    <option v-for="s in semesters" :key="s.id" :value="s.id">
                        {{ s.name }}
                    </option>
                </select>
                <select v-model="statusFilter" class="form-input md:w-48">
                    <option value="">Semua Status</option>
                    <option value="pending">Belum MCU</option>
                    <option value="completed">Sudah MCU (Semua)</option>
                    <option value="fit">Fit</option>
                    <option value="fit_with_note">Fit dengan Catatan</option>
                    <option value="temporary_unfit">Unfit Sementara</option>
                    <option value="unfit">Unfit</option>
                </select>
                <select v-if="departments.length" v-model="departmentFilter" class="form-input md:w-48">
                    <option value="">Semua Departemen</option>
                    <option v-for="dept in departments" :key="dept" :value="dept">{{ dept }}</option>
                </select>
                <button
                    v-if="hasActiveFilters"
                    type="button"
                    @click="resetFilters"
                    class="btn btn-secondary btn-sm shrink-0"
                >
                    <RotateCcw class="w-3.5 h-3.5" /> Reset
                </button>
            </div>
        </div>

        <!-- Full Employee Recap Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>L/P &amp; Umur</th>
                            <th>Fisik &amp; Lab</th>
                            <th>Ringkasan Pemeriksaan</th>
                            <th>Status</th>
                            <th>Rekomendasi</th>
                            <th>Tanggal Periksa</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="record in mcuRecords.data" :key="record.patient_id">
                            <td>
                                <button
                                    type="button"
                                    class="font-semibold text-[#16201D] hover:text-[#135D4D] hover:underline text-left cursor-pointer"
                                    @click="openHistory(record)"
                                >
                                    {{ record.patient_name }}
                                </button>
                                <p class="text-[11px] text-[#55615C] mt-0.5">
                                    <span class="font-mono">{{ record.medical_record_number }}</span>
                                    <span v-if="record.department || record.position">
                                        · {{ [record.department, record.position].filter(Boolean).join(' / ') }}
                                    </span>
                                </p>
                            </td>
                            <td class="text-xs text-[#55615C] whitespace-nowrap">
                                {{ formatGenderShort(record.gender) }} · {{ formatAge(record.date_of_birth) }}
                            </td>
                            <td class="text-xs text-[#2B3833] whitespace-nowrap">
                                <p class="font-mono">{{ formatPhysical(record) }}</p>
                                <div v-if="record.mcu_id" class="text-[11px] text-[#7C847F] font-mono mt-0.5 flex gap-2.5">
                                    <span>GDS: {{ record.blood_sugar || '-' }}</span>
                                    <span>AU: {{ record.uric_acid || '-' }}</span>
                                    <span>Chol: {{ record.cholesterol || '-' }}</span>
                                </div>
                            </td>
                            <td class="text-xs text-[#2B3833] max-w-xs">
                                <p class="line-clamp-2" :title="record.physical_exam_summary || '-'">
                                    {{ record.physical_exam_summary || '-' }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge" :class="statusBadgeClass(record.mcu_status || 'pending')">
                                    {{ statusLabel(record.mcu_status || 'pending') }}
                                </span>
                            </td>
                            <td class="text-xs text-[#55615C] max-w-[200px] truncate" :title="record.recommendation || '-'">
                                {{ record.recommendation || '-' }}
                            </td>
                            <td class="text-xs font-mono text-[#55615C] whitespace-nowrap">
                                {{ formatExamDate(record) }}
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <button
                                    v-if="!record.mcu_id && !isManager"
                                    type="button"
                                    @click="openAddModalForPatient(record)"
                                    class="btn btn-primary btn-sm py-1.5 px-2.5 text-xs"
                                >
                                    Catat MCU
                                </button>
                                <button
                                    v-else
                                    type="button"
                                    @click="openHistory(record)"
                                    class="btn btn-secondary btn-sm py-1.5 px-2.5 text-xs"
                                >
                                    <History class="w-3.5 h-3.5" /> Riwayat
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!mcuRecords.data.length">
                            <td colspan="8" class="text-center py-12 text-[#7C847F]">
                                <ClipboardCheck class="w-10 h-10 mx-auto mb-2.5 opacity-30" />
                                <p class="text-sm">Tidak ada data karyawan untuk filter ini.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4 border-t border-[#ECE7DC]">
                <AppPagination :links="mcuRecords.links" :from="mcuRecords.from" :to="mcuRecords.to" :total="mcuRecords.total" />
            </div>
        </div>

        <!-- History Modal -->
        <AppModal
            :show="showHistoryModal"
            @close="showHistoryModal = false"
            :title="`Riwayat MCU — ${selectedHistoryPatient?.name || ''}`"
            max-width="full"
        >
            <template #body>
                <div class="font-mono text-xs text-[#55615C] mb-4" v-if="selectedHistoryPatient">
                    {{ selectedHistoryPatient.medical_record_number }}
                </div>

                <div v-if="historyLoading" class="py-10 text-center text-[#55615C] text-sm">
                    Memuat riwayat MCU...
                </div>

                <div v-else-if="historyError" class="py-4 px-4 bg-[#FDEBEB] text-[#9F2727] border border-[#ECC0C0] rounded-lg text-sm">
                    {{ historyError }}
                </div>

                <div v-else-if="!mcuHistories.length" class="py-10 text-center text-[#7C847F] text-sm">
                    Belum ada riwayat MCU untuk karyawan ini.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Semester</th>
                                <th>Klinik</th>
                                <th>Pemeriksa</th>
                                <th>Fisik &amp; Lab</th>
                                <th>Ringkasan Pemeriksaan</th>
                                <th>Status</th>
                                <th>Rekomendasi</th>
                                <th>Tanggal Periksa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="history in mcuHistories" :key="history.id">
                                <td class="text-sm font-medium">{{ history.semester?.name || '-' }}</td>
                                <td class="text-sm text-[#55615C]">{{ history.clinic?.name || '-' }}</td>
                                <td class="text-xs text-[#55615C]">{{ formatHistoryExaminer(history) }}</td>
                                <td class="text-xs text-[#2B3833] font-mono">
                                    {{ formatHistoryPhysical(history) }}
                                    <div class="text-[11px] text-[#7C847F] mt-0.5 flex gap-2">
                                        <span>GDS: {{ history.blood_sugar || '-' }}</span>
                                        <span>AU: {{ history.uric_acid || '-' }}</span>
                                        <span>Chol: {{ history.cholesterol || '-' }}</span>
                                    </div>
                                </td>
                                <td class="text-xs text-[#2B3833] max-w-xs">
                                    <p class="line-clamp-2" :title="history.physical_exam_summary || '-'">
                                        {{ history.physical_exam_summary || '-' }}
                                    </p>
                                </td>
                                <td>
                                    <span class="badge" :class="statusBadgeClass(history.status || 'pending')">
                                        {{ statusLabel(history.status || 'pending') }}
                                    </span>
                                </td>
                                <td class="text-xs text-[#55615C] max-w-xs truncate">{{ history.recommendation || '-' }}</td>
                                <td class="text-xs font-mono text-[#55615C]">{{ formatHistoryDate(history) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
            <template #footer>
                <button class="btn btn-secondary" @click="showHistoryModal = false">Tutup</button>
            </template>
        </AppModal>

        <!-- Add MCU Modal -->
        <AppModal :show="showAddModal" @close="showAddModal = false" title="Catat Hasil MCU Karyawan">
            <template #body>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="form-label">Karyawan <span class="text-[#B83232]">*</span></label>

                        <!-- Pre-selected employee banner -->
                        <div
                            v-if="selectedPatientPreview"
                            class="flex items-center justify-between gap-3 p-3.5 rounded-lg bg-[#E6F5EE] border border-[#B3DEC9]"
                        >
                            <div>
                                <p class="text-sm font-semibold text-[#16201D]">{{ selectedPatientPreview.name }}</p>
                                <p class="text-xs text-[#2B3833] font-mono">
                                    {{ selectedPatientPreview.medical_record_number }}
                                    <span v-if="selectedPatientPreview.department"> · {{ selectedPatientPreview.department }}</span>
                                </p>
                            </div>
                            <button type="button" @click="clearSelectedPatient" class="p-1 text-[#55615C] hover:text-[#B83232] cursor-pointer" title="Ganti karyawan">
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Async search when no employee pre-selected -->
                        <template v-else>
                            <div class="relative mb-2">
                                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#8B948F]" />
                                <input v-model="patientSearchQuery" type="text" placeholder="Ketik nama atau No. RM..." class="form-input pl-9" />
                            </div>
                            <div v-if="patientSearchQuery.length >= 2 || searchResults.length" class="max-h-40 overflow-y-auto border border-[#E5E0D5] rounded-lg bg-[#FFFEFA]">
                                <div v-if="searchingPatients" class="p-4 text-center">
                                    <span class="w-5 h-5 border-2 border-[#135D4D]/30 border-t-[#135D4D] rounded-full animate-spin inline-block"></span>
                                </div>
                                <label
                                    v-else
                                    v-for="p in searchResults"
                                    :key="p.id"
                                    class="flex items-center gap-3 p-3 hover:bg-[#F6F4EE] cursor-pointer border-b border-[#ECE7DC] last:border-0"
                                    :class="{ 'bg-[#E6F2EE]': form.patient_id === p.id }"
                                >
                                    <input type="radio" v-model="form.patient_id" :value="p.id" class="text-[#135D4D] focus:ring-[#135D4D]" />
                                    <div>
                                        <p class="font-semibold text-[#16201D] text-sm">{{ p.name }}</p>
                                        <p class="text-xs text-[#55615C] font-mono">{{ p.medical_record_number }}</p>
                                    </div>
                                </label>
                                <div v-if="!searchingPatients && !searchResults.length && patientSearchQuery.length >= 2" class="p-4 text-center text-sm text-[#7C847F]">
                                    Karyawan tidak ditemukan.
                                </div>
                            </div>
                        </template>
                        <p v-if="form.errors.patient_id" class="form-error">{{ form.errors.patient_id }}</p>
                    </div>

                    <div>
                        <label class="form-label">Semester MCU</label>
                        <select v-model="form.mcu_semester_id" class="form-input" required>
                            <option value="">-- Pilih Semester --</option>
                            <option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="form-label">TB (cm)</label>
                            <input v-model="form.height" type="number" class="form-input" />
                        </div>
                        <div>
                            <label class="form-label">BB (kg)</label>
                            <input v-model="form.weight" type="number" class="form-input" />
                        </div>
                        <div>
                            <label class="form-label">Tensi (mmHg)</label>
                            <input v-model="form.blood_pressure" type="text" class="form-input font-mono" placeholder="120/80" />
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="form-label">Gula Darah</label>
                            <input v-model="form.blood_sugar" type="text" class="form-input font-mono" placeholder="mg/dL" />
                        </div>
                        <div>
                            <label class="form-label">Asam Urat</label>
                            <input v-model="form.uric_acid" type="text" class="form-input font-mono" placeholder="mg/dL" />
                        </div>
                        <div>
                            <label class="form-label">Kolesterol</label>
                            <input v-model="form.cholesterol" type="text" class="form-input font-mono" placeholder="mg/dL" />
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Status Kesehatan</label>
                        <select v-model="form.status" class="form-input" required>
                            <option value="fit">Fit</option>
                            <option value="fit_with_note">Fit dengan Catatan</option>
                            <option value="temporary_unfit">Unfit Sementara</option>
                            <option value="unfit">Unfit</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Ringkasan Pemeriksaan Fisik</label>
                        <textarea v-model="form.physical_exam_summary" class="form-input" rows="2"></textarea>
                    </div>

                    <div>
                        <label class="form-label">Rekomendasi / Saran</label>
                        <textarea v-model="form.recommendation" class="form-input" rows="2"></textarea>
                    </div>
                </form>
            </template>
            <template #footer>
                <button @click="showAddModal = false" class="btn btn-secondary">Batal</button>
                <button @click="submit" class="btn btn-primary" :disabled="form.processing">Simpan Hasil</button>
            </template>
        </AppModal>

        <!-- Export MCU Modal -->
        <AppModal :show="showExportModal" @close="showExportModal = false" title="Filter Export MCU Karyawan">
            <template #body>
                <div class="space-y-4">
                    <div class="p-3 bg-[#E8F3F8] border border-[#B9DAE9] rounded-lg text-xs text-[#194F69] leading-relaxed">
                        Pilih rentang tanggal periksa atau semester untuk menyaring data yang akan di-export ke Excel. Kosongkan jika ingin export semua data.
                    </div>

                    <div>
                        <label class="form-label">Berdasarkan Semester</label>
                        <select v-model="exportForm.semester_id" class="form-input">
                            <option value="">-- Semua Semester --</option>
                            <option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4 border-t border-[#ECE7DC] pt-4">
                        <div>
                            <label class="form-label">Tanggal Mulai</label>
                            <input v-model="exportForm.start_date" type="date" class="form-input" />
                        </div>
                        <div>
                            <label class="form-label">Tanggal Selesai</label>
                            <input v-model="exportForm.end_date" type="date" class="form-input" />
                        </div>
                    </div>
                </div>
            </template>
            <template #footer>
                <button @click="showExportModal = false" class="btn btn-secondary">Batal</button>
                <button @click="handleExport" class="btn btn-success">
                    <FileDown class="w-4 h-4" /> Download Excel
                </button>
            </template>
        </AppModal>
    </AppLayout>
</template>
