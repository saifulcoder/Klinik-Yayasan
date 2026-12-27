<script setup>
import { ref, watch, computed } from 'vue'
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import DeleteConfirmModal from '@/Components/UI/DeleteConfirmModal.vue'
import { 
    Calendar, Users, Search, Plus, UserPlus, 
    Stethoscope, CheckCircle, XCircle, 
    Trash2, Clock, PlayCircle, Eye, FileText,
    Thermometer, Weight, Activity
} from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({
    visits: Array,
    doctors: Array,
    filters: Object
})

const search = ref(props.filters?.search || '')
const filterStatus = ref(props.filters?.status || '')
const filterDate = ref(props.filters?.date || new Date().toISOString().split('T')[0])

const showCreateModal = ref(false)
const showStatusModal = ref(false)
const showDeleteModal = ref(false)
const selectedVisit = ref(null)

// Filtering
const applyFilters = debounce(() => {
    router.get(route('visits.index'), {
        search: search.value || undefined,
        status: filterStatus.value || undefined,
        date: filterDate.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}, 300)

watch([search, filterStatus, filterDate], applyFilters)

// Form Create
const createForm = useForm({
    patient_id: '',
    doctor_id: '',
    visit_date: filterDate.value,
    visit_type: 'regular',
    chief_complaint: '',
    objective: '',
    // TTV (Vital Signs)
    blood_pressure_systolic: '',
    blood_pressure_diastolic: '',
    heart_rate: '',
    temperature: '',
    weight: '',
    height: '',
    oxygen_saturation: '',
})

const submitCreate = () => {
    createForm.post(route('visits.store'), {
        onSuccess: () => {
            showCreateModal.value = false
            createForm.reset()
        }
    })
}

// Status Update
const statusForm = useForm({
    status: '',
})

const updateStatus = (visit, newStatus) => {
    statusForm.status = newStatus
    statusForm.put(route('visits.update', visit.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (newStatus === 'in_progress') {
                router.visit(route('medical-records.edit', visit.id))
            }
        }
    })
}

const confirmCancel = (visit) => {
    if (confirm(`Batalkan antrean No. ${visit.queue_number} (${visit.patient?.name})?`)) {
        updateStatus(visit, 'cancelled')
    }
}

// Delete Handle
const confirmDelete = (visit) => {
    selectedVisit.value = visit
    showDeleteModal.value = true
}

const deleteVisit = () => {
    router.delete(route('visits.destroy', selectedVisit.value.id), {
        onSuccess: () => { showDeleteModal.value = false }
    })
}

// Helpers
const getStatusLabel = (status) => {
    return {
        waiting: 'Menunggu',
        called: 'Dipanggil',
        in_progress: 'Diperiksa',
        done: 'Selesai',
        cancelled: 'Batal',
    }[status] || status
}

const getStatusBadge = (status) => {
    return {
        waiting: 'bg-amber-50 text-amber-700 border-amber-200',
        called: 'bg-blue-50 text-blue-700 border-blue-200 animate-pulse',
        in_progress: 'bg-purple-50 text-purple-700 border-purple-200',
        done: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        cancelled: 'bg-rose-50 text-rose-700 border-rose-200',
    }[status] || 'bg-slate-50 text-slate-700 border-slate-200'
}

// Patient search logic — fully server-side live search
const patientSearchQuery = ref('')
const searchingPatients = ref(false)
const searchResults = ref([])
const hasSearched = ref(false)

watch(patientSearchQuery, debounce(async (query) => {
    if (!query || query.length < 2) {
        searchResults.value = []
        hasSearched.value = false
        return
    }
    
    searchingPatients.value = true
    hasSearched.value = true
    try {
        const response = await window.axios.get(route('api.patients.search'), { params: { q: query } })
        searchResults.value = response.data
    } catch (e) {
        console.error('Failed to search patients:', e)
        searchResults.value = []
    } finally {
        searchingPatients.value = false
    }
}, 300))

const selectPatient = (patient) => {
    createForm.patient_id = patient.id
    selectedPatientName.value = patient.name
}

const selectedPatientName = ref('')

// Reset search on modal open
watch(showCreateModal, (val) => {
    if (val) {
        patientSearchQuery.value = ''
        searchResults.value = []
        hasSearched.value = false
        selectedPatientName.value = ''
    }
})

const user = computed(() => usePage().props.auth.user)
const canServe = computed(() => ['super_admin', 'manager', 'doctor'].includes(user.value?.role))
const isManager = computed(() => user.value?.role === 'manager')
</script>

<template>
    <Head title="Antrean Hari Ini" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Antrean Kunjungan</h1>
                <p class="text-sm text-slate-500 mt-0.5">Kelola antrean dan status kunjungan pasien klinik</p>
            </div>
            <div class="flex items-center gap-3">
                <input v-model="filterDate" type="date" class="form-input shadow-none w-40" />
                <button v-if="!isManager" @click="showCreateModal = true; createForm.visit_date = filterDate" class="btn btn-primary inline-flex items-center gap-2">
                    <Plus class="w-4 h-4" /> Daftarkan Antrean
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="card p-4 mb-6">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <input v-model="search" type="text" placeholder="Cari nama atau No. RM di antrean..." class="form-input pl-10 w-full" />
                </div>
                <select v-model="filterStatus" class="form-input w-full sm:w-48">
                    <option value="">Semua Status</option>
                    <option value="waiting">Menunggu</option>
                    <option value="called">Dipanggil</option>
                    <option value="in_progress">Sedang Diperiksa</option>
                    <option value="done">Selesai</option>
                    <option value="cancelled">Batal</option>
                </select>
            </div>
        </div>

        <!-- Stats / Quick Overview -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            <div class="card p-4 flex items-center gap-4">
                <div class="p-3 bg-amber-100 text-amber-600 rounded-xl">
                    <Clock class="w-6 h-6" />
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Menunggu</p>
                    <p class="text-2xl font-bold text-slate-800">{{ visits.filter(v => v.status === 'waiting').length }}</p>
                </div>
            </div>
            <div class="card p-4 flex items-center gap-4">
                <div class="p-3 bg-purple-100 text-purple-600 rounded-xl">
                    <Stethoscope class="w-6 h-6" />
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Diperiksa</p>
                    <p class="text-2xl font-bold text-slate-800">{{ visits.filter(v => v.status === 'in_progress').length }}</p>
                </div>
            </div>
            <div class="card p-4 flex items-center gap-4">
                <div class="p-3 bg-emerald-100 text-emerald-600 rounded-xl">
                    <CheckCircle class="w-6 h-6" />
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Selesai</p>
                    <p class="text-2xl font-bold text-slate-800">{{ visits.filter(v => v.status === 'done').length }}</p>
                </div>
            </div>
            <div class="card p-4 flex items-center gap-4">
                <div class="p-3 bg-blue-100 text-blue-600 rounded-xl">
                    <Users class="w-6 h-6" />
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Hari Ini</p>
                    <p class="text-2xl font-bold text-slate-800">{{ visits.length }}</p>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-center w-16">No. Urut</th>
                            <th>Pasien & RM</th>
                            <th>Tipe & Tujuan</th>
                            <th>Keluhan</th>
                            <th>Status</th>
                            <th v-if="!isManager" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="visit in visits" :key="visit.id" :class="{'bg-slate-50 opacity-60': ['done', 'cancelled'].includes(visit.status)}">
                            <td class="text-center font-bold text-lg text-slate-700">
                                {{ visit.queue_number }}
                            </td>
                            <td>
                                <Link 
                                    v-if="['in_progress', 'done'].includes(visit.status) && canServe" 
                                    :href="route('medical-records.edit', visit.id)"
                                    class="font-semibold text-slate-800 hover:text-primary transition-colors cursor-pointer block"
                                >
                                    {{ visit.patient?.name }}
                                </Link>
                                <p v-else class="font-semibold text-slate-800">{{ visit.patient?.name }}</p>
                                <p class="text-xs text-slate-500 font-mono mt-0.5">{{ visit.patient?.medical_record_number }}</p>
                            </td>
                            <td>
                                <div class="flex flex-col gap-1 items-start">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-slate-100 text-slate-600 border border-slate-200">
                                        {{ visit.visit_type === 'mcu' ? 'MCU' : 'Tanya Dokter' }}
                                    </span>
                                    <span v-if="visit.doctor" class="text-xs text-slate-600 font-medium flex items-center gap-1">
                                        <Stethoscope class="w-3 h-3" /> {{ visit.doctor?.user?.name }}
                                    </span>
                                    <span v-else class="text-xs text-slate-400 italic flex items-center gap-1">
                                        <Stethoscope class="w-3 h-3" /> Dokter Umum
                                    </span>
                                </div>
                            </td>
                            <td>
                                <p class="text-sm text-slate-600 max-w-xs truncate" :title="visit.chief_complaint">
                                    {{ visit.chief_complaint || '-' }}
                                </p>
                            </td>
                            <td>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border" :class="getStatusBadge(visit.status)">
                                    {{ getStatusLabel(visit.status) }}
                                </span>
                            </td>
                            <td v-if="!isManager" class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <!-- Status controls based on current status -->
                                    <template v-if="visit.status === 'waiting'">
                                        <button v-if="canServe" @click="updateStatus(visit, 'in_progress')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-primary hover:bg-primary/10 rounded-lg transition-colors" title="Mulai Pemeriksaan">
                                            <PlayCircle class="w-4 h-4" />
                                            Mulai Pemeriksaan
                                        </button>
                                        <span v-else class="text-[10px] text-slate-400 font-medium italic px-3 py-1.5">Menunggu Dokter</span>
                                        <button @click="confirmCancel(visit)" class="p-2 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Batalkan Antrean">
                                            <XCircle class="w-4 h-4" />
                                        </button>
                                        <button @click="confirmDelete(visit)" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus (Salah Input)">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </template>
                                    
                                    
                                    <template v-else-if="visit.status === 'in_progress'">
                                        <Link v-if="canServe" :href="route('medical-records.edit', visit.id)" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Periksa Pasien & Isi RM">
                                            <FileText class="w-4 h-4" />
                                        </Link>
                                        <Stethoscope v-else class="w-4 h-4 text-purple-400 mx-2" aria-label="Diperiksa" />
                                    </template>
                                    
                                    <template v-else>
                                        <Link v-if="canServe" :href="route('medical-records.edit', visit.id)" class="p-2 text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors" title="Lihat Rekam Medis">
                                            <Eye class="w-4 h-4" />
                                        </Link>
                                        <CheckCircle v-else class="w-4 h-4 text-emerald-400 mx-2" />
                                    </template>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!visits?.length">
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                <Calendar class="w-12 h-12 mx-auto mb-3 opacity-30" />
                                <p class="text-lg">Tidak ada antrean</p>
                                <p class="text-sm">Belum ada pasien yang didaftarkan untuk tanggal ini.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Create Modal -->
        <AppModal :show="showCreateModal" @close="showCreateModal = false" title="Daftarkan Pasien ke Antrean">
            <template #body>
                <form @submit.prevent="submitCreate" class="space-y-4 pt-2">
                    <div>
                        <label class="form-label">Tanggal Kunjungan</label>
                        <input type="date" v-model="createForm.visit_date" class="form-input" required />
                        <p v-if="createForm.errors.visit_date" class="form-error">{{ createForm.errors.visit_date }}</p>
                    </div>

                    <div>
                        <label class="form-label">Pilih Pasien <span class="text-danger">*</span></label>
                        <div class="relative mb-2">
                            <Search class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                            <input v-model="patientSearchQuery" type="text" placeholder="Ketik nama atau No RM pasien (min. 2 huruf)..." class="form-input pl-10" autocomplete="off" />
                        </div>
                        <!-- Selected patient indicator -->
                        <div v-if="createForm.patient_id && selectedPatientName" class="mb-2 p-2.5 bg-primary/5 border border-primary/20 rounded-lg flex items-center justify-between">
                            <span class="text-sm font-semibold text-primary">✓ {{ selectedPatientName }}</span>
                            <button type="button" @click="createForm.patient_id = ''; selectedPatientName = ''" class="text-xs text-slate-400 hover:text-red-500 transition-colors">Ganti</button>
                        </div>
                        <div v-if="!createForm.patient_id" class="max-h-48 overflow-y-auto border border-slate-200 rounded-lg">
                            <!-- Loading -->
                            <div v-if="searchingPatients" class="p-6 text-center">
                                <span class="w-5 h-5 border-2 border-primary/30 border-t-primary rounded-full animate-spin inline-block"></span>
                                <p class="text-xs text-slate-400 mt-2">Mencari pasien...</p>
                            </div>
                            <!-- Initial state: instruction -->
                            <div v-else-if="!hasSearched" class="p-6 text-center text-sm text-slate-400">
                                <Search class="w-8 h-8 mx-auto mb-2 text-slate-200" />
                                <p>Ketik <strong>minimal 2 huruf</strong> dari nama atau No RM pasien</p>
                            </div>
                            <!-- Results -->
                            <div 
                                v-else-if="searchResults.length"
                                v-for="p in searchResults" 
                                :key="p.id" 
                                @click="selectPatient(p)"
                                class="flex items-center gap-3 p-3 hover:bg-primary/5 cursor-pointer border-b border-slate-100 last:border-0 transition-colors" 
                                :class="{'bg-primary/10 border-l-4 border-l-primary': createForm.patient_id === p.id}"
                            >
                                <div class="w-4 h-4 rounded-full border border-slate-300 flex items-center justify-center" :class="{'border-primary bg-primary': createForm.patient_id === p.id}">
                                    <div v-if="createForm.patient_id === p.id" class="w-1.5 h-1.5 rounded-full bg-white"></div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-slate-800 text-sm flex items-center justify-between">
                                        {{ p.name }}
                                        <span class="text-[10px] uppercase px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-bold border border-slate-200">{{ p.patient_type }}</span>
                                    </p>
                                    <p class="text-xs text-slate-500 font-mono flex items-center gap-2 mt-0.5">
                                        {{ p.medical_record_number }}
                                        <template v-if="p.date_of_birth">
                                            <span class="text-slate-300">|</span>
                                            <span>{{ new Date(p.date_of_birth).toLocaleDateString('id-ID') }} ({{ Math.floor((new Date() - new Date(p.date_of_birth)) / (365.25 * 24 * 60 * 60 * 1000)) }} thn)</span>
                                        </template>
                                    </p>
                                    <p v-if="p.address" class="text-[11px] text-slate-400 mt-0.5 truncate">📍 {{ p.address }}</p>
                                </div>
                            </div>
                            <!-- Not found -->
                            <div v-else-if="hasSearched && !searchResults.length" class="p-6 text-center text-sm text-slate-500">
                                <Users class="w-8 h-8 mx-auto mb-2 text-slate-200" />
                                <p>Pasien tidak ditemukan untuk "<strong>{{ patientSearchQuery }}</strong>"</p>
                                <Link :href="route('patients.create')" class="text-primary font-bold hover:underline mt-1 inline-block text-xs">+ Daftarkan Pasien Baru</Link>
                            </div>
                        </div>
                        <p v-if="createForm.errors.patient_id" class="form-error">{{ createForm.errors.patient_id }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Tujuan Pemeriksaan</label>
                            <select v-model="createForm.visit_type" class="form-input">
                                <option value="regular">Pemeriksaan Umum (Tanya Dokter)</option>
                                <option value="mcu">Medical Check Up (MCU)</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Dokter Tujuan (Opsional)</label>
                            <select v-model="createForm.doctor_id" class="form-input">
                                <option value="">Antrean Umum</option>
                                <option v-for="d in doctors" :key="d.id" :value="d.id">{{ d.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="bg-blue-50/50 p-4 border border-blue-100 rounded-xl">
                        <label class="form-label text-blue-900 font-bold mb-2">Keluhan Utama (Keluhan Awal)</label>
                        <textarea v-model="createForm.chief_complaint" rows="2" class="form-input border-blue-200 focus:border-blue-400 focus:ring-blue-100 bg-white" placeholder="Batuk, pilek, demam sejak 2 hari..."></textarea>
                    </div>

                    <div class="bg-emerald-50/50 p-4 border border-emerald-100 rounded-xl">
                        <label class="form-label text-emerald-900 font-bold mb-2">Hasil Pemeriksaan Fisik & Penunjang (Opsional)</label>
                        <textarea v-model="createForm.objective" rows="2" class="form-input border-emerald-200 focus:border-emerald-400 focus:ring-emerald-100 bg-white" placeholder="Tensi tinggi, Gula darah puasa (GDP) normal..."></textarea>
                    </div>

                    <!-- Vital Signs Section -->
                    <div class="pt-4 border-t border-slate-100">
                        <div class="flex items-center gap-2 mb-4">
                            <Activity class="w-4 h-4 text-primary" />
                            <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Tanda-tanda Vital (TTV)</h3>
                            <span class="text-[10px] text-slate-400 font-normal normal-case ml-auto">Opsional, bisa diisi oleh Admin</span>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Blood Pressure -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1.5 px-0.5">Tekanan Darah (mmHg)</label>
                                <div class="flex items-center gap-2">
                                    <input type="number" v-model="createForm.blood_pressure_systolic" class="form-input text-center" placeholder="Sistol" />
                                    <span class="text-slate-400">/</span>
                                    <input type="number" v-model="createForm.blood_pressure_diastolic" class="form-input text-center" placeholder="Diastol" />
                                </div>
                                <div class="flex gap-2">
                                    <p v-if="createForm.errors.blood_pressure_systolic" class="form-error text-[10px] flex-1">{{ createForm.errors.blood_pressure_systolic }}</p>
                                    <p v-if="createForm.errors.blood_pressure_diastolic" class="form-error text-[10px] flex-1">{{ createForm.errors.blood_pressure_diastolic }}</p>
                                </div>
                            </div>

                            <!-- Temperature -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1.5 px-0.5">Suhu & Saturasi</label>
                                <div class="flex items-center gap-2">
                                    <div class="relative flex-1">
                                        <input type="number" step="0.1" v-model="createForm.temperature" class="form-input pl-9" placeholder="Suhu" />
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400">°C</span>
                                    </div>
                                    <div class="relative flex-1">
                                        <input type="number" v-model="createForm.oxygen_saturation" class="form-input pl-9" placeholder="SpO2" />
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400">%</span>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <p v-if="createForm.errors.temperature" class="form-error text-[10px] flex-1">{{ createForm.errors.temperature }}</p>
                                    <p v-if="createForm.errors.oxygen_saturation" class="form-error text-[10px] flex-1">{{ createForm.errors.oxygen_saturation }}</p>
                                </div>
                            </div>

                            <!-- HR & Weight -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1.5 px-0.5">Nadi & Berat Badan</label>
                                <div class="flex items-center gap-2">
                                    <div class="relative flex-1">
                                        <input type="number" v-model="createForm.heart_rate" class="form-input pl-9" placeholder="Nadi" />
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400">bpm</span>
                                    </div>
                                    <div class="relative flex-1">
                                        <input type="number" step="0.1" v-model="createForm.weight" class="form-input pl-9" placeholder="Berat" />
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400">Kg</span>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <p v-if="createForm.errors.heart_rate" class="form-error text-[10px] flex-1">{{ createForm.errors.heart_rate }}</p>
                                    <p v-if="createForm.errors.weight" class="form-error text-[10px] flex-1">{{ createForm.errors.weight }}</p>
                                </div>
                            </div>

                            <!-- Height -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1.5 px-0.5">Tinggi Badan</label>
                                <div class="relative">
                                    <input type="number" step="0.1" v-model="createForm.height" class="form-input" placeholder="Tinggi" />
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-bold">cm</span>
                                </div>
                                <p v-if="createForm.errors.height" class="form-error text-[10px]">{{ createForm.errors.height }}</p>
                            </div>
                        </div>
                    </div>
                </form>
            </template>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <button type="button" class="btn btn-secondary" @click="showCreateModal = false">Batal</button>
                    <button type="button" class="btn btn-primary" @click="submitCreate" :disabled="createForm.processing || !createForm.patient_id">
                        Daftarkan
                    </button>
                </div>
            </template>
        </AppModal>

        <DeleteConfirmModal
            :show="showDeleteModal"
            :message="`Anda yakin ingin MENGHAPUS antrean pasien '${selectedVisit?.patient?.name}'? Hapus hanya digunakan jika ada kesalahan input/pasien ganda. Untuk pasien yang batal berobat, gunakan tombol BATAL (silang merah).`"
            @close="showDeleteModal = false"
            @confirm="deleteVisit"
        />
    </AppLayout>
</template>
