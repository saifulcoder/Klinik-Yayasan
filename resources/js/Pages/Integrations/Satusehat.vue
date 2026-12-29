<script setup>
import { ref, computed } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import {
    Globe, RefreshCw, CheckCircle2, AlertTriangle, Search,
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
const logResource = ref(props.filters?.log_resource || '')
const busyKey = ref(null)
const selectedLog = ref(null)
const doctorNiks = ref(
    Object.fromEntries((props.doctors || []).map((d) => [d.id, d.nik || '']))
)

const configForm = useForm({
    is_enabled: Boolean(props.config?.is_enabled),
    mode: props.config?.mode || 'mock',
    organization_id: props.config?.organization_id || '',
    location_id: props.config?.location_id || '',
    location_name: props.config?.location_name || '',
    client_id: '',
    client_secret: '',
    auto_sync_on_rme: Boolean(props.config?.auto_sync_on_rme),
})

const modeMeta = computed(() => {
    const mode = props.config?.mode || 'mock'
    if (mode === 'production') {
        return { label: 'Production', cls: 'bg-[#E6F5EE] text-[#126349] border-[#B3DEC9]' }
    }
    if (mode === 'staging') {
        return { label: 'Staging Kemenkes', cls: 'bg-[#E8F3F8] text-[#194F69] border-[#B9DAE9]' }
    }
    return { label: 'Mock Simulator', cls: 'bg-[#F9EDE5] text-[#9E5225] border-[#E9C5AD]' }
})

const applyFilters = () => {
    router.get(route('satusehat.index'), {
        search: search.value || undefined,
        log_status: logStatus.value || undefined,
        log_resource: logResource.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

const saveConfig = () => {
    configForm.put(route('satusehat.config.update'), {
        preserveScroll: true,
        onSuccess: () => {
            configForm.client_id = ''
            configForm.client_secret = ''
        },
    })
}

const testConnection = () => {
    busyKey.value = 'test'
    router.post(route('satusehat.test'), {}, {
        preserveScroll: true,
        onFinish: () => { busyKey.value = null },
    })
}

const syncVisit = (visitId) => {
    busyKey.value = `visit-${visitId}`
    router.post(route('satusehat.visits.sync', visitId), {}, {
        preserveScroll: true,
        onFinish: () => { busyKey.value = null },
    })
}

const lookupPatient = (patientId) => {
    busyKey.value = `patient-${patientId}`
    router.post(route('satusehat.patients.lookup', patientId), {}, {
        preserveScroll: true,
        onFinish: () => { busyKey.value = null },
    })
}

const lookupDoctor = (doctorId) => {
    busyKey.value = `doctor-${doctorId}`
    router.post(route('satusehat.doctors.lookup', doctorId), {
        nik: doctorNiks.value[doctorId] || undefined,
    }, {
        preserveScroll: true,
        onFinish: () => { busyKey.value = null },
    })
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
    <Head title="Integrasi SATUSEHAT" />
    <AppLayout>
        <!-- Editorial Header -->
        <div class="mb-6 pb-5 border-b border-[#E5E0D5] flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <p class="font-mono text-[11px] uppercase tracking-[0.12em] text-[#C26D3A] font-semibold mb-1.5">
                    Interoperabilitas Kemenkes RI · FHIR R4
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-display text-3xl font-semibold text-[#16201D] leading-tight">
                        Integrasi SATUSEHAT
                    </h1>
                    <span class="font-mono text-[11px] font-semibold px-2.5 py-1 rounded-md border" :class="modeMeta.cls">
                        {{ modeMeta.label }}
                    </span>
                </div>
                <p class="text-sm text-[#55615C] mt-1">
                    Kelola kredensial cabang, mapping IHS Number pasien & dokter, serta kirim bundle FHIR R4 dari RME.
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
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Status Integrasi</p>
                        <p class="font-display text-2xl font-semibold mt-2 leading-none" :class="config.is_enabled ? 'text-[#135D4D]' : 'text-[#7C847F]'">
                            {{ config.is_enabled ? 'Aktif' : 'Nonaktif' }}
                        </p>
                        <p class="text-[11px] text-[#7C847F] mt-1.5">{{ modeMeta.label }}</p>
                    </div>
                    <div class="p-2.5 rounded-md bg-[#E6F2EE] text-[#135D4D]">
                        <Globe class="w-4.5 h-4.5" />
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Kunjungan Tersinkron</p>
                        <p class="font-display text-3xl font-semibold text-[#16201D] mt-2 tabular-nums leading-none">
                            {{ stats.synced_visits }}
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
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Resource FHIR Terkirim</p>
                        <p class="font-display text-3xl font-semibold text-[#126349] mt-2 tabular-nums leading-none">
                            {{ stats.synced_resources }}
                        </p>
                        <p class="text-[11px] text-[#7C847F] mt-1.5 tabular-nums">{{ stats.patients_with_ihs }}/{{ stats.total_patients }} pasien ber-IHS</p>
                    </div>
                    <div class="p-2.5 rounded-md bg-[#E6F5EE] text-[#16795A]">
                        <CheckCircle2 class="w-4.5 h-4.5" />
                    </div>
                </div>
            </div>

            <div class="card p-5" :class="stats.failed_resources > 0 ? 'border-t-2 border-t-[#B83232]' : ''">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[11px] font-semibold text-[#55615C] uppercase tracking-[0.06em]">Gagal / Perlu Retry</p>
                        <p class="font-display text-3xl font-semibold mt-2 tabular-nums leading-none" :class="stats.failed_resources > 0 ? 'text-[#B83232]' : 'text-[#16201D]'">
                            {{ stats.failed_resources }}
                        </p>
                        <p class="text-[11px] text-[#7C847F] mt-1.5">Cek tab Log FHIR</p>
                    </div>
                    <div class="p-2.5 rounded-md" :class="stats.failed_resources > 0 ? 'bg-[#FDEBEB] text-[#B83232]' : 'bg-[#EFECE3] text-[#55615C]'">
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
                <Send class="w-3.5 h-3.5" /> Sinkronisasi Kunjungan
            </button>
            <button
                type="button"
                @click="activeTab = 'mapping'"
                class="px-4 py-2 rounded-md text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                :class="activeTab === 'mapping' ? 'bg-[#FFFEFA] text-[#135D4D] border border-[#DDD7C9]' : 'text-[#55615C] hover:text-[#16201D]'"
            >
                <Users class="w-3.5 h-3.5" /> Mapping IHS
            </button>
            <button
                type="button"
                @click="activeTab = 'logs'"
                class="px-4 py-2 rounded-md text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                :class="activeTab === 'logs' ? 'bg-[#FFFEFA] text-[#135D4D] border border-[#DDD7C9]' : 'text-[#55615C] hover:text-[#16201D]'"
            >
                <FileCode2 class="w-3.5 h-3.5" /> Log FHIR ({{ logs.length }})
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

        <!-- Tab 1: Sinkronisasi Kunjungan -->
        <div v-if="activeTab === 'sync'" class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-[#ECE7DC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-semibold text-[#16201D]">Kunjungan Selesai Siap Kirim</h2>
                    <p class="text-xs text-[#55615C]">Mengirim Encounter, Condition (ICD-10), Observation (TTV LOINC), dan Procedure (ICD-9-CM).</p>
                </div>
                <form @submit.prevent="applyFilters" class="flex gap-2">
                    <div class="relative">
                        <Search class="w-4 h-4 text-[#8B948F] absolute left-3 top-1/2 -translate-y-1/2" />
                        <input v-model="search" type="text" placeholder="Cari pasien / No. RM..." class="form-input pl-9 py-1.5 text-xs sm:w-56" />
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Pasien & IHS</th>
                            <th>Diagnosis (ICD-10)</th>
                            <th>Encounter ID</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="v in visits" :key="v.id">
                            <td class="font-mono text-xs whitespace-nowrap">{{ formatDateTime(v.visit_date) }}</td>
                            <td>
                                <p class="font-semibold text-[#16201D]">{{ v.patient?.name }}</p>
                                <p class="text-[11px] text-[#55615C] font-mono">
                                    {{ v.patient?.medical_record_number }}
                                    <span v-if="v.patient?.ihs_number" class="ml-1.5 text-[#135D4D]">· IHS: {{ v.patient.ihs_number }}</span>
                                    <span v-else class="ml-1.5 text-[#9E5225]">· Belum ada IHS</span>
                                </p>
                            </td>
                            <td>
                                <div v-if="v.medical_record?.icd10_code">
                                    <span class="font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded bg-[#E6F2EE] text-[#135D4D] border border-[#C6E0D7]">
                                        {{ v.medical_record.icd10_code }}
                                    </span>
                                    <p class="text-xs text-[#55615C] mt-0.5 truncate max-w-[220px]">{{ v.medical_record.icd10_description }}</p>
                                </div>
                                <span v-else class="text-xs text-[#7C847F]">-</span>
                            </td>
                            <td>
                                <span v-if="v.satusehat_encounter_id" class="font-mono text-[11px] text-[#16201D] block truncate max-w-[180px]" :title="v.satusehat_encounter_id">
                                    {{ v.satusehat_encounter_id }}
                                </span>
                                <span v-else class="text-xs text-[#8B948F]">Belum dikirim</span>
                            </td>
                            <td>
                                <span v-if="v.satusehat_encounter_id" class="badge badge-done">Tersinkron</span>
                                <span v-else class="badge badge-waiting">Menunggu</span>
                            </td>
                            <td class="text-right">
                                <button
                                    type="button"
                                    @click="syncVisit(v.id)"
                                    :disabled="busyKey === `visit-${v.id}`"
                                    class="btn btn-sm"
                                    :class="v.satusehat_encounter_id ? 'btn-secondary' : 'btn-primary'"
                                >
                                    <RefreshCw v-if="busyKey === `visit-${v.id}`" class="w-3.5 h-3.5 animate-spin" />
                                    <Send v-else class="w-3.5 h-3.5" />
                                    {{ v.satusehat_encounter_id ? 'Kirim Ulang' : 'Kirim FHIR' }}
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!visits.length">
                            <td colspan="6" class="text-center py-10 text-xs text-[#7C847F]">Belum ada kunjungan selesai untuk disinkronkan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 2: Mapping IHS -->
        <div v-else-if="activeTab === 'mapping'" class="space-y-5">
            <!-- Dokter -->
            <div class="card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#ECE7DC]">
                    <h2 class="font-display text-lg font-semibold text-[#16201D]">Practitioner (Dokter Cabang Ini)</h2>
                    <p class="text-xs text-[#55615C]">Isi NIK 16 digit dokter lalu lakukan lookup IHS Practitioner.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Dokter</th>
                                <th>NIK (16 Digit)</th>
                                <th>IHS Number</th>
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
                                    <input
                                        v-model="doctorNiks[doc.id]"
                                        type="text"
                                        maxlength="16"
                                        class="form-input py-1.5 text-xs font-mono sm:w-48"
                                        placeholder="327101..."
                                    />
                                </td>
                                <td>
                                    <span v-if="doc.ihs_number" class="font-mono text-xs text-[#135D4D] font-semibold">{{ doc.ihs_number }}</span>
                                    <span v-else class="text-xs text-[#8B948F]">Belum ada</span>
                                </td>
                                <td class="text-right">
                                    <button
                                        type="button"
                                        @click="lookupDoctor(doc.id)"
                                        :disabled="busyKey === `doctor-${doc.id}`"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Lookup IHS
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pasien -->
            <div class="card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#ECE7DC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-[#16201D]">Patient IHS Number</h2>
                        <p class="text-xs text-[#55615C]">Lookup IHS Number pasien berdasarkan NIK 16 digit yang terdaftar.</p>
                    </div>
                    <form @submit.prevent="applyFilters" class="flex gap-2">
                        <input v-model="search" type="text" placeholder="Cari nama / NIK / RM..." class="form-input py-1.5 text-xs sm:w-56" />
                        <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
                    </form>
                </div>
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Pasien</th>
                                <th>NIK</th>
                                <th>IHS Number</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in patients" :key="p.id">
                                <td>
                                    <p class="font-semibold text-[#16201D]">{{ p.name }}</p>
                                    <p class="font-mono text-[11px] text-[#7C847F]">{{ p.medical_record_number }}</p>
                                </td>
                                <td class="font-mono text-xs">{{ p.nik || '-' }}</td>
                                <td>
                                    <span v-if="p.ihs_number" class="font-mono text-xs text-[#135D4D] font-semibold">{{ p.ihs_number }}</span>
                                    <span v-else class="text-xs text-[#8B948F]">Belum ada</span>
                                </td>
                                <td class="text-right">
                                    <button
                                        type="button"
                                        @click="lookupPatient(p.id)"
                                        :disabled="busyKey === `patient-${p.id}` || !p.nik"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Lookup IHS
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab 3: Log FHIR -->
        <div v-else-if="activeTab === 'logs'" class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-[#ECE7DC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-semibold text-[#16201D]">Log Transaksi FHIR R4</h2>
                    <p class="text-xs text-[#55615C]">Riwayat request & response API SATUSEHAT cabang aktif.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <select v-model="logResource" @change="applyFilters" class="form-input py-1.5 text-xs sm:w-40">
                        <option value="">Semua Resource</option>
                        <option value="Patient">Patient</option>
                        <option value="Practitioner">Practitioner</option>
                        <option value="Encounter">Encounter</option>
                        <option value="Condition">Condition</option>
                        <option value="Observation">Observation</option>
                        <option value="Procedure">Procedure</option>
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
                            <th>Resource</th>
                            <th>Mode</th>
                            <th>FHIR ID</th>
                            <th>Status</th>
                            <th class="text-right">Payload</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="log in logs" :key="log.id">
                            <td class="font-mono text-[11px] whitespace-nowrap">{{ formatDateTime(log.synced_at || log.created_at) }}</td>
                            <td>
                                <span class="font-mono text-xs font-semibold text-[#16201D]">{{ log.resource_type }}</span>
                                <span class="text-[11px] text-[#7C847F] ml-1.5">{{ log.action }}</span>
                            </td>
                            <td><span class="font-mono text-[10px] uppercase px-1.5 py-0.5 rounded bg-[#EFECE3] text-[#42504A]">{{ log.mode }}</span></td>
                            <td class="font-mono text-[11px] text-[#55615C] truncate max-w-[200px]">{{ log.fhir_id || log.error_message || '-' }}</td>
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
                            <td colspan="6" class="text-center py-10 text-xs text-[#7C847F]">Belum ada log sinkronisasi SATUSEHAT.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 4: Konfigurasi -->
        <div v-else-if="activeTab === 'config' && canManageConfig" class="card p-6 max-w-3xl">
            <h2 class="font-display text-xl font-semibold text-[#16201D] mb-1">Konfigurasi SATUSEHAT Cabang Aktif</h2>
            <p class="text-xs text-[#55615C] mb-5">Client ID & Client Secret disimpan terenkripsi menggunakan Laravel `encrypted` cast.</p>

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
                            <p class="text-sm font-semibold text-[#16201D]">Aktifkan Integrasi</p>
                            <p class="text-[11px] text-[#55615C]">Izinkan sinkronisasi FHIR dari cabang ini</p>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-3.5 rounded-lg bg-[#F6F4EE] border border-[#E5E0D5] cursor-pointer">
                        <input type="checkbox" v-model="configForm.auto_sync_on_rme" class="w-4 h-4 rounded text-[#135D4D]" />
                        <div>
                            <p class="text-sm font-semibold text-[#16201D]">Auto-sync saat Simpan RME</p>
                            <p class="text-[11px] text-[#55615C]">Otomatis kirim bundle saat kunjungan selesai</p>
                        </div>
                    </label>
                </div>

                <div>
                    <label class="form-label">Mode Lingkungan</label>
                    <select v-model="configForm.mode" class="form-input">
                        <option value="mock">Mock / Sandbox Simulator (Lokal & Demo Open Source)</option>
                        <option value="staging">Staging Kemenkes (api-satusehat-stg.dto.kemkes.go.id)</option>
                        <option value="production">Production Kemenkes (api-satusehat.kemkes.go.id)</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Organization ID</label>
                        <input v-model="configForm.organization_id" type="text" class="form-input font-mono text-sm" placeholder="Contoh: 10000004" />
                    </div>
                    <div>
                        <label class="form-label">Location ID (Poli)</label>
                        <input v-model="configForm.location_id" type="text" class="form-input font-mono text-sm" placeholder="UUID Location SATUSEHAT" />
                    </div>
                </div>

                <div>
                    <label class="form-label">Nama Lokasi / Poli</label>
                    <input v-model="configForm.location_name" type="text" class="form-input" placeholder="Poli Umum Klinik Utama Pusat" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Client ID</label>
                        <input
                            v-model="configForm.client_id"
                            type="password"
                            autocomplete="off"
                            class="form-input font-mono text-sm"
                            :placeholder="config.has_client_id ? 'Tersimpan terenkripsi (kosongkan jika tidak diubah)' : 'Masukkan Client ID SATUSEHAT'"
                        />
                    </div>
                    <div>
                        <label class="form-label">Client Secret</label>
                        <input
                            v-model="configForm.client_secret"
                            type="password"
                            autocomplete="off"
                            class="form-input font-mono text-sm"
                            :placeholder="config.has_client_secret ? 'Tersimpan terenkripsi (kosongkan jika tidak diubah)' : 'Masukkan Client Secret SATUSEHAT'"
                        />
                    </div>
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
            :title="`Payload FHIR — ${selectedLog?.resource_type || ''} (${selectedLog?.status || ''})`"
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
