<script setup>
import { ref, computed } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import {
    ShieldCheck, RefreshCw, CheckCircle2, AlertTriangle, Search,
    Send, KeyRound, Activity, Users, FileCode2, Save, PlugZap
} from 'lucide-vue-next'

const props = defineProps({
    config: Object,
    stats: Object,
    visits: { type: Array, default: () => [] },
    patients: { type: Array, default: () => [] },
    doctors: { type: Array, default: () => [] },
    logs: { type: Array, default: () => [] },
    filters: Object,
    canManageConfig: Boolean,
})

const activeTab = ref('sync')
const search = ref(props.filters?.search || '')
const logStatus = ref(props.filters?.log_status || '')
const logAction = ref(props.filters?.log_action || '')
const busyKey = ref(null)
const selectedLog = ref(null)

// Live BPJS checker state
const lookupType = ref('noka')
const lookupValue = ref('')
const lookupLoading = ref(false)
const lookupResult = ref(null)
const lookupError = ref('')

const doctorCodes = ref(
    Object.fromEntries((props.doctors || []).map((d) => [d.id, d.pcare_doctor_code || '']))
)

const configForm = useForm({
    is_enabled: Boolean(props.config?.is_enabled),
    mode: props.config?.mode || 'mock',
    app_code: props.config?.app_code || '095',
    default_poli_code: props.config?.default_poli_code || '001',
    default_poli_name: props.config?.default_poli_name || 'POLI UMUM',
    cons_id: '',
    secret_key: '',
    username: '',
    password: '',
    user_key: '',
    auto_sync_on_rme: Boolean(props.config?.auto_sync_on_rme),
})

const modeMeta = computed(() => {
    const mode = props.config?.mode || 'mock'
    if (mode === 'production') {
        return { label: 'Production BPJS', cls: 'bg-[#E6F5EE] text-[#126349] border-[#B3DEC9]' }
    }
    if (mode === 'dev') {
        return { label: 'Dev / Sandbox BPJS', cls: 'bg-[#E8F3F8] text-[#194F69] border-[#B9DAE9]' }
    }
    return { label: 'Mock Simulator', cls: 'bg-[#F9EDE5] text-[#9E5225] border-[#E9C5AD]' }
})

const applyFilters = () => {
    router.get(route('pcare.index'), {
        search: search.value || undefined,
        log_status: logStatus.value || undefined,
        log_action: logAction.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

const saveConfig = () => {
    configForm.put(route('pcare.config.update'), {
        preserveScroll: true,
        onSuccess: () => {
            configForm.cons_id = ''
            configForm.secret_key = ''
            configForm.username = ''
            configForm.password = ''
            configForm.user_key = ''
        },
    })
}

const testConnection = () => {
    busyKey.value = 'test'
    router.post(route('pcare.test'), {}, {
        preserveScroll: true,
        onFinish: () => { busyKey.value = null },
    })
}

const syncVisit = (visitId) => {
    busyKey.value = `visit-${visitId}`
    router.post(route('pcare.visits.sync', visitId), {}, {
        preserveScroll: true,
        onFinish: () => { busyKey.value = null },
    })
}

const checkPatient = (patientId) => {
    busyKey.value = `patient-${patientId}`
    router.post(route('pcare.patients.check', patientId), {}, {
        preserveScroll: true,
        onFinish: () => { busyKey.value = null },
    })
}

const saveDoctorCode = (doctorId) => {
    busyKey.value = `doc-${doctorId}`
    router.put(route('pcare.doctors.code', doctorId), {
        pcare_doctor_code: doctorCodes.value[doctorId],
    }, {
        preserveScroll: true,
        onFinish: () => { busyKey.value = null },
    })
}

const runLookup = async () => {
    lookupError.value = ''
    lookupResult.value = null
    lookupLoading.value = true
    try {
        const { data } = await axios.post(route('pcare.peserta.lookup'), {
            type: lookupType.value,
            identifier: lookupValue.value,
        })
        lookupResult.value = data.data
    } catch (err) {
        lookupError.value = err.response?.data?.message || 'Gagal memeriksa kepesertaan BPJS.'
    } finally {
        lookupLoading.value = false
    }
}

const formatDateTime = (val) => {
    if (!val) return '-'
    return new Date(val).toLocaleString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
    })
}

const prettyJson = (obj) => {
    if (!obj) return '-'
    try {
        return JSON.stringify(obj, null, 2)
    } catch {
        return String(obj)
    }
}
</script>

<template>
    <Head title="Integrasi BPJS PCare" />
    <AppLayout>
        <!-- Editorial Header -->
        <div class="mb-6 pb-5 border-b border-[#E5E0D5] flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <p class="font-mono text-[11px] uppercase tracking-[0.12em] text-[#C26D3A] font-semibold mb-1.5">
                    Bridging FKTP · BPJS Kesehatan PCare API v4
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-display text-3xl font-semibold text-[#16201D] leading-tight">
                        Integrasi BPJS PCare
                    </h1>
                    <span class="font-mono text-[11px] font-semibold px-2.5 py-1 rounded-md border" :class="modeMeta.cls">
                        {{ modeMeta.label }}
                    </span>
                </div>
                <p class="text-sm text-[#55615C] mt-1">
                    Cek kepesertaan BPJS, bridging pendaftaran & kunjungan FKTP dari RME, serta kelola kredensial PCare per cabang.
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                <button
                    v-if="canManageConfig"
                    type="button"
                    @click="testConnection"
                    :disabled="busyKey === 'test'"
                    class="btn btn-secondary btn-sm"
                >
                    <PlugZap class="w-4 h-4" />
                    {{ busyKey === 'test' ? 'Menguji...' : 'Uji Koneksi' }}
                </button>
                <button
                    v-if="canManageConfig"
                    type="button"
                    @click="activeTab = 'config'"
                    class="btn btn-primary btn-sm"
                >
                    <KeyRound class="w-4 h-4" />
                    Konfigurasi
                </button>
            </div>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="card p-5 border-t-2" :class="config.is_enabled ? 'border-t-[#135D4D]' : 'border-t-[#CFC8B9]'">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Status PCare</p>
                        <p class="font-display text-2xl font-semibold mt-2 leading-none" :class="config.is_enabled ? 'text-[#135D4D]' : 'text-[#7C847F]'">
                            {{ config.is_enabled ? 'Aktif' : 'Nonaktif' }}
                        </p>
                        <p class="text-[11px] text-[#7C847F] mt-1.5">{{ config.default_poli_name }} ({{ config.default_poli_code }})</p>
                    </div>
                    <div class="p-2.5 rounded-md bg-[#E6F2EE] text-[#135D4D]">
                        <ShieldCheck class="w-4.5 h-4.5" />
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Kunjungan Terbridging</p>
                        <p class="font-display text-3xl font-semibold text-[#16201D] mt-2 tabular-nums leading-none">
                            {{ stats.bridged_visits }}
                        </p>
                        <p class="text-[11px] text-[#7C847F] mt-1.5 tabular-nums">dari {{ stats.total_done_visits }} kunjungan selesai</p>
                    </div>
                    <div class="p-2.5 rounded-md bg-[#EFECE3] text-[#42504A]">
                        <Activity class="w-4.5 h-4.5" />
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Transaksi Sukses</p>
                        <p class="font-display text-3xl font-semibold text-[#126349] mt-2 tabular-nums leading-none">
                            {{ stats.success_logs }}
                        </p>
                        <p class="text-[11px] text-[#7C847F] mt-1.5 tabular-nums">{{ stats.active_bpjs_patients }}/{{ stats.total_patients }} pasien BPJS aktif</p>
                    </div>
                    <div class="p-2.5 rounded-md bg-[#E6F5EE] text-[#16795A]">
                        <CheckCircle2 class="w-4.5 h-4.5" />
                    </div>
                </div>
            </div>

            <div class="card p-5" :class="stats.failed_logs > 0 ? 'border-t-2 border-t-[#B83232]' : ''">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Gagal / Retry</p>
                        <p class="font-display text-3xl font-semibold mt-2 tabular-nums leading-none" :class="stats.failed_logs > 0 ? 'text-[#B83232]' : 'text-[#16201D]'">
                            {{ stats.failed_logs }}
                        </p>
                        <p class="text-[11px] text-[#7C847F] mt-1.5">Periksa tab Log Bridging</p>
                    </div>
                    <div class="p-2.5 rounded-md" :class="stats.failed_logs > 0 ? 'bg-[#FDEBEB] text-[#B83232]' : 'bg-[#EFECE3] text-[#55615C]'">
                        <AlertTriangle class="w-4.5 h-4.5" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="flex flex-wrap gap-1.5 p-1 mb-6 rounded-lg bg-[#EFECE3] border border-[#E5E0D5] w-fit">
            <button
                type="button"
                @click="activeTab = 'sync'"
                class="px-4 py-2 rounded-md text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                :class="activeTab === 'sync' ? 'bg-[#FFFEFA] text-[#135D4D] border border-[#DDD7C9]' : 'text-[#55615C] hover:text-[#16201D]'"
            >
                <Send class="w-3.5 h-3.5" /> Bridging Kunjungan
            </button>
            <button
                type="button"
                @click="activeTab = 'peserta'"
                class="px-4 py-2 rounded-md text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                :class="activeTab === 'peserta' ? 'bg-[#FFFEFA] text-[#135D4D] border border-[#DDD7C9]' : 'text-[#55615C] hover:text-[#16201D]'"
            >
                <Users class="w-3.5 h-3.5" /> Cek Peserta & Dokter
            </button>
            <button
                type="button"
                @click="activeTab = 'logs'"
                class="px-4 py-2 rounded-md text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                :class="activeTab === 'logs' ? 'bg-[#FFFEFA] text-[#135D4D] border border-[#DDD7C9]' : 'text-[#55615C] hover:text-[#16201D]'"
            >
                <FileCode2 class="w-3.5 h-3.5" /> Log Bridging ({{ logs.length }})
            </button>
            <button
                v-if="canManageConfig"
                type="button"
                @click="activeTab = 'config'"
                class="px-4 py-2 rounded-md text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                :class="activeTab === 'config' ? 'bg-[#FFFEFA] text-[#135D4D] border border-[#DDD7C9]' : 'text-[#55615C] hover:text-[#16201D]'"
            >
                <KeyRound class="w-3.5 h-3.5" /> Kredensial & Mode
            </button>
        </div>

        <!-- Tab 1: Bridging Kunjungan -->
        <div v-if="activeTab === 'sync'" class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-[#ECE7DC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-semibold text-[#16201D]">Kunjungan Siap Bridging PCare</h2>
                    <p class="text-xs text-[#55615C]">Mengirim POST /pendaftaran lalu POST /kunjungan lengkap dengan ICD-10, kesadaran, dan TTV.</p>
                </div>
                <form @submit.prevent="applyFilters" class="flex gap-2">
                    <div class="relative">
                        <Search class="w-4 h-4 text-[#8B948F] absolute left-3 top-1/2 -translate-y-1/2" />
                        <input v-model="search" type="text" placeholder="Cari pasien / No. BPJS..." class="form-input pl-9 py-1.5 text-xs sm:w-56" />
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Pasien & No. BPJS</th>
                            <th>Diagnosa (ICD-10)</th>
                            <th>No. Urut / Kunjungan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="v in visits" :key="v.id">
                            <td class="font-mono text-xs whitespace-nowrap">{{ formatDateTime(v.visit_date) }}</td>
                            <td>
                                <p class="font-semibold text-[#16201D]">{{ v.patient?.name }}</p>
                                <p class="text-[11px] font-mono text-[#55615C]">
                                    {{ v.patient?.bpjs_number || 'Belum ada No. BPJS' }}
                                    <span v-if="v.patient?.bpjs_status" class="ml-1.5 text-[#126349]">· {{ v.patient.bpjs_status }}</span>
                                </p>
                            </td>
                            <td>
                                <div v-if="v.medical_record?.icd10_code">
                                    <span class="font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded bg-[#E6F2EE] text-[#135D4D] border border-[#C6E0D7]">
                                        {{ v.medical_record.icd10_code }}
                                    </span>
                                    <p class="text-xs text-[#55615C] mt-0.5 truncate max-w-[200px]">{{ v.medical_record.icd10_description }}</p>
                                </div>
                                <span v-else class="text-xs text-[#7C847F]">-</span>
                            </td>
                            <td class="font-mono text-[11px]">
                                <div v-if="v.pcare_no_urut || v.pcare_no_kunjungan">
                                    <p class="text-[#16201D] font-semibold">Urut: {{ v.pcare_no_urut || '-' }}</p>
                                    <p class="text-[#55615C]">{{ v.pcare_no_kunjungan || '-' }}</p>
                                </div>
                                <span v-else class="text-[#8B948F]">Belum dikirim</span>
                            </td>
                            <td>
                                <span v-if="v.pcare_no_kunjungan" class="badge badge-done">Terbridging</span>
                                <span v-else-if="v.pcare_no_urut" class="badge badge-in-progress">Terdaftar</span>
                                <span v-else class="badge badge-waiting">Menunggu</span>
                            </td>
                            <td class="text-right">
                                <button
                                    type="button"
                                    @click="syncVisit(v.id)"
                                    :disabled="busyKey === `visit-${v.id}`"
                                    class="btn btn-sm"
                                    :class="v.pcare_no_kunjungan ? 'btn-secondary' : 'btn-primary'"
                                >
                                    <RefreshCw v-if="busyKey === `visit-${v.id}`" class="w-3.5 h-3.5 animate-spin" />
                                    <Send v-else class="w-3.5 h-3.5" />
                                    {{ v.pcare_no_kunjungan ? 'Kirim Ulang' : 'Kirim PCare' }}
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!visits.length">
                            <td colspan="6" class="text-center py-10 text-xs text-[#7C847F]">Belum ada kunjungan selesai untuk bridging PCare.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 2: Cek Peserta & Mapping Dokter -->
        <div v-else-if="activeTab === 'peserta'" class="space-y-5">
            <!-- Live BPJS Checker -->
            <div class="card p-5">
                <h2 class="font-display text-lg font-semibold text-[#16201D] mb-1">Cek Kepesertaan BPJS Kesehatan</h2>
                <p class="text-xs text-[#55615C] mb-4">Periksa status aktif peserta menggunakan No. Kartu BPJS (13 digit) atau NIK (16 digit).</p>
                <form @submit.prevent="runLookup" class="flex flex-col sm:flex-row gap-2.5">
                    <select v-model="lookupType" class="form-input sm:w-44 text-sm">
                        <option value="noka">No. Kartu BPJS (13 digit)</option>
                        <option value="nik">NIK (16 digit)</option>
                    </select>
                    <input
                        v-model="lookupValue"
                        type="text"
                        class="form-input font-mono text-sm flex-1"
                        :placeholder="lookupType === 'noka' ? 'Contoh: 0001234567890' : 'Contoh: 3271010101900001'"
                        required
                    />
                    <button type="submit" :disabled="lookupLoading" class="btn btn-primary shrink-0">
                        <Search class="w-4 h-4" />
                        {{ lookupLoading ? 'Mencari...' : 'Cek Peserta' }}
                    </button>
                </form>

                <div v-if="lookupError" class="mt-3 p-3 rounded-md bg-[#FDEBEB] border border-[#ECC0C0] text-xs text-[#9F2727]">
                    {{ lookupError }}
                </div>
                <div v-if="lookupResult" class="mt-4 p-4 rounded-lg bg-[#E6F5EE] border border-[#B3DEC9] grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div>
                        <p class="text-[#55615C] uppercase text-[10px] font-semibold">Nama Peserta</p>
                        <p class="font-semibold text-[#16201D] mt-0.5">{{ lookupResult.nama }}</p>
                    </div>
                    <div>
                        <p class="text-[#55615C] uppercase text-[10px] font-semibold">No. Kartu</p>
                        <p class="font-mono font-semibold text-[#135D4D] mt-0.5">{{ lookupResult.noKartu }}</p>
                    </div>
                    <div>
                        <p class="text-[#55615C] uppercase text-[10px] font-semibold">Status & Kelas</p>
                        <p class="font-semibold text-[#126349] mt-0.5">{{ lookupResult.ketAktif }} · {{ lookupResult.jnsKelas?.nama }}</p>
                    </div>
                    <div>
                        <p class="text-[#55615C] uppercase text-[10px] font-semibold">Faskes Tingkat 1</p>
                        <p class="font-medium text-[#16201D] mt-0.5">{{ lookupResult.kdProviderPst?.nmProvider }}</p>
                    </div>
                </div>
            </div>

            <!-- Mapping Kode Dokter PCare -->
            <div class="card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#ECE7DC]">
                    <h2 class="font-display text-lg font-semibold text-[#16201D]">Mapping Kode Dokter PCare (kdDokter)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Dokter</th>
                                <th>Kode Dokter PCare</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="doc in doctors" :key="doc.id">
                                <td>
                                    <p class="font-semibold text-[#16201D]">{{ doc.user?.name }}</p>
                                    <p class="text-[11px] text-[#7C847F]">{{ doc.specialization || 'Dokter Umum' }}</p>
                                </td>
                                <td>
                                    <input v-model="doctorCodes[doc.id]" type="text" class="form-input py-1.5 text-xs font-mono sm:w-44" placeholder="DR001" />
                                </td>
                                <td class="text-right">
                                    <button
                                        type="button"
                                        @click="saveDoctorCode(doc.id)"
                                        :disabled="busyKey === `doc-${doc.id}`"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Simpan
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Cek BPJS Pasien Terdaftar -->
            <div class="card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#ECE7DC]">
                    <h2 class="font-display text-lg font-semibold text-[#16201D]">Status BPJS Pasien Terdaftar</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Pasien</th>
                                <th>No. BPJS / NIK</th>
                                <th>Status BPJS</th>
                                <th>Faskes</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in patients" :key="p.id">
                                <td>
                                    <p class="font-semibold text-[#16201D]">{{ p.name }}</p>
                                    <p class="font-mono text-[11px] text-[#7C847F]">{{ p.medical_record_number }}</p>
                                </td>
                                <td class="font-mono text-xs">
                                    <p>{{ p.bpjs_number || '-' }}</p>
                                    <p class="text-[10px] text-[#7C847F]">{{ p.nik || '-' }}</p>
                                </td>
                                <td>
                                    <span v-if="p.bpjs_status" class="badge" :class="p.bpjs_status === 'AKTIF' ? 'badge-done' : 'badge-cancelled'">{{ p.bpjs_status }}</span>
                                    <span v-else class="text-xs text-[#8B948F]">Belum dicek</span>
                                </td>
                                <td class="text-xs text-[#55615C]">{{ p.bpjs_provider_name || '-' }}</td>
                                <td class="text-right">
                                    <button
                                        type="button"
                                        @click="checkPatient(p.id)"
                                        :disabled="busyKey === `patient-${p.id}`"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Cek Status
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab 3: Log Bridging -->
        <div v-else-if="activeTab === 'logs'" class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-[#ECE7DC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-semibold text-[#16201D]">Log Bridging BPJS PCare</h2>
                    <p class="text-xs text-[#55615C]">Riwayat request & response API PCare (sudah didekripsi).</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <select v-model="logAction" @change="applyFilters" class="form-input py-1.5 text-xs sm:w-40">
                        <option value="">Semua Aksi</option>
                        <option value="test">Test Koneksi</option>
                        <option value="lookup_peserta">Cek Peserta</option>
                        <option value="pendaftaran">Pendaftaran</option>
                        <option value="kunjungan">Kunjungan</option>
                    </select>
                    <select v-model="logStatus" @change="applyFilters" class="form-input py-1.5 text-xs sm:w-36">
                        <option value="">Semua Status</option>
                        <option value="success">Success</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Aksi & Endpoint</th>
                            <th>Mode</th>
                            <th>Referensi</th>
                            <th>Status</th>
                            <th class="text-right">Payload</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="log in logs" :key="log.id">
                            <td class="font-mono text-[11px] whitespace-nowrap">{{ formatDateTime(log.synced_at || log.created_at) }}</td>
                            <td>
                                <p class="font-semibold text-xs text-[#16201D]">{{ log.action }}</p>
                                <p class="font-mono text-[10px] text-[#7C847F]">{{ log.endpoint }}</p>
                            </td>
                            <td><span class="font-mono text-[10px] uppercase px-1.5 py-0.5 rounded bg-[#EFECE3] text-[#42504A]">{{ log.mode }}</span></td>
                            <td class="font-mono text-[11px] text-[#55615C]">{{ log.reference_no || log.error_message || '-' }}</td>
                            <td>
                                <span class="badge" :class="log.status === 'success' ? 'badge-done' : 'badge-cancelled'">
                                    {{ log.status }} {{ log.http_status ? `(${log.http_status})` : '' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <button type="button" @click="selectedLog = log" class="text-xs font-semibold text-[#135D4D] hover:underline cursor-pointer">
                                    Lihat JSON
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!logs.length">
                            <td colspan="6" class="text-center py-10 text-xs text-[#7C847F]">Belum ada log bridging BPJS PCare.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 4: Konfigurasi -->
        <div v-else-if="activeTab === 'config' && canManageConfig" class="card p-6 max-w-3xl">
            <h2 class="font-display text-xl font-semibold text-[#16201D] mb-1">Konfigurasi BPJS PCare Cabang Aktif</h2>
            <p class="text-xs text-[#55615C] mb-5">Seluruh kredensial BPJS disimpan terenkripsi dengan Laravel `encrypted` cast.</p>

            <div
                v-if="config.last_test_message"
                class="mb-5 p-3.5 rounded-lg border text-xs"
                :class="config.last_test_status === 'success' ? 'bg-[#E6F5EE] border-[#B3DEC9] text-[#126349]' : 'bg-[#FDEBEB] border-[#ECC0C0] text-[#9F2727]'"
            >
                <p class="font-semibold">{{ config.last_test_message }}</p>
                <p class="mt-1 opacity-80 font-mono">Terakhir diuji: {{ formatDateTime(config.last_tested_at) }}</p>
            </div>

            <form @submit.prevent="saveConfig" class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <label class="flex items-center gap-3 p-3.5 rounded-lg bg-[#F6F4EE] border border-[#E5E0D5] cursor-pointer">
                        <input type="checkbox" v-model="configForm.is_enabled" class="w-4 h-4 rounded text-[#135D4D]" />
                        <div>
                            <p class="text-sm font-semibold text-[#16201D]">Aktifkan Bridging PCare</p>
                            <p class="text-[11px] text-[#55615C]">Izinkan cek peserta & bridging dari cabang ini</p>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-3.5 rounded-lg bg-[#F6F4EE] border border-[#E5E0D5] cursor-pointer">
                        <input type="checkbox" v-model="configForm.auto_sync_on_rme" class="w-4 h-4 rounded text-[#135D4D]" />
                        <div>
                            <p class="text-sm font-semibold text-[#16201D]">Auto-bridging saat Simpan RME</p>
                            <p class="text-[11px] text-[#55615C]">Kirim otomatis untuk pasien ber-BPJS / Mock</p>
                        </div>
                    </label>
                </div>

                <div>
                    <label class="form-label">Mode Lingkungan</label>
                    <select v-model="configForm.mode" class="form-input">
                        <option value="mock">Mock / Sandbox Simulator (Lokal & Demo Open Source)</option>
                        <option value="dev">Development BPJS (apijkn-dev.bpjs-kesehatan.go.id)</option>
                        <option value="production">Production BPJS (apijkn.bpjs-kesehatan.go.id)</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label">Kode Aplikasi</label>
                        <input v-model="configForm.app_code" type="text" class="form-input font-mono text-sm" placeholder="095" />
                    </div>
                    <div>
                        <label class="form-label">Kode Poli Default</label>
                        <input v-model="configForm.default_poli_code" type="text" class="form-input font-mono text-sm" placeholder="001" />
                    </div>
                    <div>
                        <label class="form-label">Nama Poli Default</label>
                        <input v-model="configForm.default_poli_name" type="text" class="form-input text-sm" placeholder="POLI UMUM" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Cons ID</label>
                        <input v-model="configForm.cons_id" type="password" autocomplete="off" class="form-input font-mono text-sm" :placeholder="config.has_cons_id ? 'Tersimpan terenkripsi' : 'Cons ID BPJS'" />
                    </div>
                    <div>
                        <label class="form-label">Secret Key</label>
                        <input v-model="configForm.secret_key" type="password" autocomplete="off" class="form-input font-mono text-sm" :placeholder="config.has_secret_key ? 'Tersimpan terenkripsi' : 'Secret Key BPJS'" />
                    </div>
                    <div>
                        <label class="form-label">Username PCare</label>
                        <input v-model="configForm.username" type="password" autocomplete="off" class="form-input font-mono text-sm" :placeholder="config.has_username ? 'Tersimpan terenkripsi' : 'Username PCare'" />
                    </div>
                    <div>
                        <label class="form-label">Password PCare</label>
                        <input v-model="configForm.password" type="password" autocomplete="off" class="form-input font-mono text-sm" :placeholder="config.has_password ? 'Tersimpan terenkripsi' : 'Password PCare'" />
                    </div>
                </div>

                <div>
                    <label class="form-label">User Key</label>
                    <input v-model="configForm.user_key" type="password" autocomplete="off" class="form-input font-mono text-sm" :placeholder="config.has_user_key ? 'Tersimpan terenkripsi' : 'User Key BPJS PCare'" />
                </div>

                <div class="pt-3 flex flex-wrap gap-3">
                    <button type="submit" :disabled="configForm.processing" class="btn btn-primary">
                        <Save class="w-4 h-4" /> Simpan Konfigurasi
                    </button>
                    <button type="button" @click="testConnection" class="btn btn-secondary">
                        <PlugZap class="w-4 h-4" /> Uji Koneksi
                    </button>
                </div>
            </form>
        </div>

        <!-- JSON Payload Modal -->
        <AppModal
            :show="Boolean(selectedLog)"
            @close="selectedLog = null"
            :title="`Payload PCare — ${selectedLog?.action || ''} (${selectedLog?.status || ''})`"
        >
            <div v-if="selectedLog" class="space-y-4">
                <div v-if="selectedLog.error_message" class="p-3 rounded-md bg-[#FDEBEB] border border-[#ECC0C0] text-xs text-[#9F2727]">
                    {{ selectedLog.error_message }}
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-[#55615C] mb-1.5">Request Payload</p>
                    <pre class="p-3 rounded-lg bg-[#0F241F] text-[#E6F2EE] text-[11px] font-mono overflow-x-auto max-h-64">{{ prettyJson(selectedLog.request_payload) }}</pre>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-[#55615C] mb-1.5">Response Payload</p>
                    <pre class="p-3 rounded-lg bg-[#0F241F] text-[#E6F2EE] text-[11px] font-mono overflow-x-auto max-h-64">{{ prettyJson(selectedLog.response_payload) }}</pre>
                </div>
            </div>
            <template #footer>
                <button @click="selectedLog = null" class="btn btn-secondary">Tutup</button>
            </template>
        </AppModal>
    </AppLayout>
</template>
