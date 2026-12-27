<script setup>
import { ref, computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import PrescriptionForm from '@/Components/Doctor/PrescriptionForm.vue'
import { 
    User, ArrowLeft, Save, HeartPulse, Stethoscope, FileText, CalendarClock, CheckCircle2
} from 'lucide-vue-next'

const props = defineProps({
    visit: Object,
    history: Array,
})

const showHistoryModal = ref(false)
const selectedHistory = ref(null)
const prescriptionFormRef = ref(null)

const openHistoryDetail = (h) => {
    selectedHistory.value = h
    showHistoryModal.value = true
}

const patient = computed(() => props.visit.patient)

const patientAge = computed(() => {
    if (!patient.value?.date_of_birth) return null
    const birthDate = new Date(patient.value.date_of_birth)
    const today = new Date()
    let age = today.getFullYear() - birthDate.getFullYear()
    const monthDiff = today.getMonth() - birthDate.getMonth()
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age--
    }
    return age
})

const record = computed(() => props.visit.medical_record)

const form = useForm({
    subjective: record.value?.subjective || props.visit.chief_complaint || '',
    objective: record.value?.objective || '',
    assessment: record.value?.assessment || '',
    plan: record.value?.plan || '',
    icd10_code: record.value?.icd10_code || '',
    icd10_description: record.value?.icd10_description || '',
    blood_pressure_systolic: record.value?.blood_pressure_systolic || '',
    blood_pressure_diastolic: record.value?.blood_pressure_diastolic || '',
    heart_rate: record.value?.heart_rate || '',
    temperature: record.value?.temperature || '',
    weight: record.value?.weight || '',
    height: record.value?.height || '',
    oxygen_saturation: record.value?.oxygen_saturation || '',
    follow_up_date: record.value?.follow_up_date ? record.value.follow_up_date.substring(0, 10) : '',
    follow_up_notes: record.value?.follow_up_notes || '',
})

const submit = () => {
    // Check if prescription is added but not saved
    if (prescriptionFormRef.value && 
        prescriptionFormRef.value.items.length > 0 && 
        !prescriptionFormRef.value.isSaved) {
        alert('Mohon simpan resep obat terlebih dahulu dengan menekan tombol "Simpan & Berikan Obat".')
        return
    }

    // If not in progress, maybe show a warning, but for now just submit
    form.post(route('medical-records.store', props.visit.id), {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head title="Isi Rekam Medis" />
    <AppLayout>
        <!-- Header -->
        <div class="flex items-center gap-4 mb-6">
            <Link :href="route('visits.index')" class="p-2 text-slate-400 hover:bg-white hover:text-slate-600 rounded-lg transition-colors border border-transparent hover:border-slate-200">
                <ArrowLeft class="w-5 h-5" />
            </Link>
            <div>
                <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-3">
                    Rekam Medis: {{ patient.name }}
                    <span class="px-2.5 py-1 bg-emerald-100 text-emerald-700 text-xs rounded-full font-mono uppercase border border-emerald-200">
                        {{ patient.medical_record_number }}
                    </span>
                </h1>
                <p class="text-sm text-slate-500 mt-0.5">
                    Antrean {{ visit.queue_number }} &bull; 
                    {{ new Date(visit.created_at).toLocaleString('id-ID', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' }) }} 
                    &bull; Poli Umum
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- Left Pane: Patient Info & History -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Data Pasien -->
                <div class="card p-5 border-t-4 border-t-primary shadow-sm">
                    <h2 class="font-semibold flex items-center gap-2 text-slate-800 mb-4 pb-2 border-b">
                        <User class="w-5 h-5 text-primary" /> Profil Pasien
                    </h2>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tipe Pasien</span>
                            <span class="font-semibold uppercase text-xs px-2 py-0.5 rounded-full bg-slate-100 border text-slate-700">
                                {{ patient.patient_type }}
                            </span>
                        </div>
                        <div class="flex justify-between border-t border-slate-50 pt-2">
                            <span class="text-slate-500">Tanggal Lahir</span>
                            <span class="font-medium text-slate-800">
                                {{ patient.date_of_birth ? new Date(patient.date_of_birth).toLocaleDateString('id-ID', { day:'numeric', month:'long', year:'numeric' }) : '-' }}
                            </span>
                        </div>
                        <div class="flex justify-between border-t border-slate-50 pt-2">
                            <span class="text-slate-500">Umur</span>
                            <span class="font-medium text-slate-800">{{ patientAge ? `${patientAge} Tahun` : '-' }}</span>
                        </div>
                        <div class="flex justify-between border-t border-slate-50 pt-2">
                            <span class="text-slate-500">Jenis Kelamin</span>
                            <span class="font-medium text-slate-800">{{ patient.gender === 'L' ? 'Laki-laki' : (patient.gender === 'P' ? 'Perempuan' : '-') }}</span>
                        </div>
                        <div class="flex justify-between border-t border-slate-50 pt-2">
                            <span class="text-slate-500">Golongan Darah</span>
                            <span class="font-medium text-rose-600 font-bold">{{ patient.blood_type || 'Tidak Diketahui' }}</span>
                        </div>
                        <div class="border-t border-slate-50 pt-2">
                            <span class="block text-slate-500 mb-1">Riwayat Alergi:</span>
                            <p class="text-red-600 font-semibold bg-red-50 p-2 rounded border border-red-100 text-xs">
                                <span v-if="patient.allergies">{{ patient.allergies }}</span>
                                <span v-else class="text-slate-400 font-normal">Tidak ada riwayat alergi dicatat.</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- History Kunjungan -->
                <div class="card p-5 border-t-4 border-t-slate-400 shadow-sm">
                    <h2 class="font-semibold flex items-center gap-2 text-slate-800 mb-4 pb-2 border-b">
                        <CalendarClock class="w-5 h-5 text-slate-500" /> Riwayat Kunjungan
                    </h2>
                    
                    <div class="space-y-4 max-h-[400px] overflow-y-auto pr-2 custom-scrollbar">
                        <div 
                            v-for="h in history" 
                            :key="h.id" 
                            @click="openHistoryDetail(h)"
                            class="p-3 bg-slate-50 rounded-lg border border-slate-100 hover:border-primary/20 hover:bg-primary/5 transition-all cursor-pointer group"
                        >
                            <p class="text-xs font-semibold text-primary mb-1">{{ new Date(h.created_at).toLocaleDateString('id-ID', { year:'numeric', month:'long', day:'numeric' }) }}</p>
                            <p class="text-xs text-slate-600 mb-1 line-clamp-2"><span class="font-semibold">S:</span> {{ h.subjective || '-' }}</p>
                            <p class="text-xs text-slate-600 line-clamp-2"><span class="font-semibold">A:</span> {{ h.assessment || h.icd10_description || '-' }}</p>
                            <p class="text-[10px] text-primary font-bold mt-2 opacity-0 group-hover:opacity-100 transition-opacity">Klik untuk detail &rarr;</p>
                        </div>
                        <div v-if="!history.length" class="text-center py-4 text-xs text-slate-400">
                            Belum ada riwayat kunjungan.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Pane: SOAP Input -->
            <div class="lg:col-span-2">
                <form @submit.prevent="submit" class="card shadow-md flex flex-col">
                    <div class="p-5 flex-1 lg:max-h-[calc(100vh-180px)] overflow-y-auto custom-scrollbar">
                        
                        <!-- Vitals Section -->
                        <div class="mb-8">
                            <h2 class="font-semibold flex items-center gap-2 text-slate-800 mb-4 text-lg">
                                <HeartPulse class="w-5 h-5 text-rose-500" /> Tanda-tanda Vital
                            </h2>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                <div>
                                    <label class="form-label text-xs">Tensi (Systolic)</label>
                                    <div class="flex items-center">
                                        <input type="number" v-model="form.blood_pressure_systolic" class="form-input rounded-r-none w-full" placeholder="120" />
                                        <span class="bg-slate-100 border border-l-0 border-slate-200 px-2 py-2 text-xs text-slate-500 rounded-r-lg">mmHg</span>
                                    </div>
                                    <p v-if="form.errors.blood_pressure_systolic" class="form-error">{{ form.errors.blood_pressure_systolic }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Tensi (Diastolic)</label>
                                    <div class="flex items-center">
                                        <input type="number" v-model="form.blood_pressure_diastolic" class="form-input rounded-r-none w-full" placeholder="80" />
                                        <span class="bg-slate-100 border border-l-0 border-slate-200 px-2 py-2 text-xs text-slate-500 rounded-r-lg">mmHg</span>
                                    </div>
                                    <p v-if="form.errors.blood_pressure_diastolic" class="form-error">{{ form.errors.blood_pressure_diastolic }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Nadi</label>
                                    <div class="flex items-center">
                                        <input type="number" v-model="form.heart_rate" class="form-input rounded-r-none w-full" placeholder="80" />
                                        <span class="bg-slate-100 border border-l-0 border-slate-200 px-2 py-2 text-xs text-slate-500 rounded-r-lg">bpm</span>
                                    </div>
                                    <p v-if="form.errors.heart_rate" class="form-error">{{ form.errors.heart_rate }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Suhu</label>
                                    <div class="flex items-center">
                                        <input type="number" step="0.1" v-model="form.temperature" class="form-input rounded-r-none w-full" placeholder="36.5" />
                                        <span class="bg-slate-100 border border-l-0 border-slate-200 px-2 py-2 text-xs text-slate-500 rounded-r-lg">&deg;C</span>
                                    </div>
                                    <p v-if="form.errors.temperature" class="form-error">{{ form.errors.temperature }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Berat Badan</label>
                                    <div class="flex items-center">
                                        <input type="number" step="0.1" v-model="form.weight" class="form-input rounded-r-none w-full" placeholder="60" />
                                        <span class="bg-slate-100 border border-l-0 border-slate-200 px-2 py-2 text-xs text-slate-500 rounded-r-lg">kg</span>
                                    </div>
                                    <p v-if="form.errors.weight" class="form-error">{{ form.errors.weight }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Tinggi Badan</label>
                                    <div class="flex items-center">
                                        <input type="number" step="0.1" v-model="form.height" class="form-input rounded-r-none w-full" placeholder="165" />
                                        <span class="bg-slate-100 border border-l-0 border-slate-200 px-2 py-2 text-xs text-slate-500 rounded-r-lg">cm</span>
                                    </div>
                                    <p v-if="form.errors.height" class="form-error">{{ form.errors.height }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Saturasi O2</label>
                                    <div class="flex items-center">
                                        <input type="number" v-model="form.oxygen_saturation" class="form-input rounded-r-none w-full" placeholder="98" />
                                        <span class="bg-slate-100 border border-l-0 border-slate-200 px-2 py-2 text-xs text-slate-500 rounded-r-lg">%</span>
                                    </div>
                                    <p v-if="form.errors.oxygen_saturation" class="form-error">{{ form.errors.oxygen_saturation }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- SOAP Section -->
                        <div class="mb-4">
                            <h2 class="font-semibold flex items-center gap-2 text-slate-800 mb-4 text-lg">
                                <Stethoscope class="w-5 h-5 text-blue-500" /> Pemeriksaan (S.O.A.P)
                            </h2>
                            
                            <div class="space-y-4">
                                <div class="bg-blue-50/50 p-4 border border-blue-100 rounded-xl">
                                    <label class="form-label text-blue-900 font-bold mb-2">Subjective (S)</label>
                                    <p class="text-xs text-blue-600 mb-2">Keluhan pasien yang dirasakan.</p>
                                    <textarea v-model="form.subjective" rows="3" class="form-input border-blue-200 focus:border-blue-400 focus:ring-blue-100" placeholder="Contoh: Pasien mengeluh demam sejak 3 hari yang lalu, disertai batuk berdahak..."></textarea>
                                    <p v-if="form.errors.subjective" class="form-error">{{ form.errors.subjective }}</p>
                                </div>

                                <div class="bg-emerald-50/50 p-4 border border-emerald-100 rounded-xl">
                                    <label class="form-label text-emerald-900 font-bold mb-2">Objective (O)</label>
                                    <p class="text-xs text-emerald-600 mb-2">Hasil pemeriksaan fisik dan penunjang.</p>
                                    <textarea v-model="form.objective" rows="3" class="form-input border-emerald-200 focus:border-emerald-400 focus:ring-emerald-100" placeholder="Contoh: Tampak sakit sedang, kompos mentis. Faring hiperemis (+)..."></textarea>
                                    <p v-if="form.errors.objective" class="form-error">{{ form.errors.objective }}</p>
                                </div>

                                <div class="bg-amber-50/50 p-4 border border-amber-100 rounded-xl">
                                    <label class="form-label text-amber-900 font-bold mb-2">Assessment (A)</label>
                                    <p class="text-xs text-amber-600 mb-2">Diagnosis medis.</p>
                                    <textarea v-model="form.assessment" rows="2" class="form-input border-amber-200 focus:border-amber-400 focus:ring-amber-100" placeholder="Contoh: J06.9 Acute upper respiratory infection, unspecified"></textarea>
                                    <p v-if="form.errors.assessment" class="form-error">{{ form.errors.assessment }}</p>
                                    
                                    <div class="flex gap-3 mt-3">
                                        <div class="w-1/3">
                                            <label class="text-xs text-amber-800 font-medium block mb-1">Kode ICD-10</label>
                                            <input type="text" v-model="form.icd10_code" class="form-input text-sm border-amber-200 focus:border-amber-400 focus:ring-amber-100" placeholder="J06.9" />
                                            <p v-if="form.errors.icd10_code" class="form-error">{{ form.errors.icd10_code }}</p>
                                        </div>
                                        <div class="flex-1">
                                            <label class="text-xs text-amber-800 font-medium block mb-1">Deskripsi ICD-10 (Opsional)</label>
                                            <input type="text" v-model="form.icd10_description" class="form-input text-sm border-amber-200 focus:border-amber-400 focus:ring-amber-100" placeholder="Tonsilitis..." />
                                            <p v-if="form.errors.icd10_description" class="form-error">{{ form.errors.icd10_description }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="bg-purple-50/50 p-4 border border-purple-100 rounded-xl">
                                    <label class="form-label text-purple-900 font-bold mb-2">Plan (P)</label>
                                    <p class="text-xs text-purple-600 mb-2">Rencana pengobatan atau terapi.</p>
                                    <textarea v-model="form.plan" rows="3" class="form-input border-purple-200 focus:border-purple-400 focus:ring-purple-100" placeholder="Contoh: Paracetamol 500mg 3x1 PRN, Istirahat cukup..."></textarea>
                                    <p v-if="form.errors.plan" class="form-error">{{ form.errors.plan }}</p>
                                </div>
                                <div class="bg-rose-50/50 p-4 border border-rose-100 rounded-xl">
                                    <label class="form-label text-rose-900 font-bold mb-2">Reminder / Kontrol Ulang (Opsional)</label>
                                    <p class="text-xs text-rose-600 mb-2">Atur pengingat jika pasien diminta datang kembali untuk pemeriksaan lanjutan.</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="text-xs text-rose-800 font-medium block mb-1">Tanggal Kontrol</label>
                                            <input type="date" v-model="form.follow_up_date" class="form-input text-sm border-rose-200 focus:border-rose-400 focus:ring-rose-100" />
                                            <p v-if="form.errors.follow_up_date" class="form-error">{{ form.errors.follow_up_date }}</p>
                                        </div>
                                        <div>
                                            <label class="text-xs text-rose-800 font-medium block mb-1">Catatan Tambahan</label>
                                            <input type="text" v-model="form.follow_up_notes" class="form-input text-sm border-rose-200 focus:border-rose-400 focus:ring-rose-100" placeholder="Cek lab, Evaluasi terapi, dll" />
                                            <p v-if="form.errors.follow_up_notes" class="form-error">{{ form.errors.follow_up_notes }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- E-Prescription Component (Client-Side) -->
                        <PrescriptionForm ref="prescriptionFormRef" :visit="visit" />

                    </div>
                    <!-- Footer Actions -->
                    <div class="px-5 py-4 bg-slate-50 border-t flex justify-between items-center rounded-b-xl border-slate-200">
                         <p class="text-sm text-slate-500">
                             <template v-if="visit.status !== 'done'">Pastikan data yang dimasukkan sudah benar sebelum menyimpan.</template>
                             <template v-else>Data ini sudah disimpan dan kunjungan telah selesai.</template>
                         </p>
                         <button v-if="visit.status !== 'done'" type="submit" :disabled="form.processing" class="btn btn-primary flex items-center gap-2 px-6 py-2.5 shadow-md shadow-primary/20">
                             <Save class="w-4 h-4" /> Simpan & Selesaikan Kunjungan
                         </button>
                         <div v-else class="flex items-center gap-2 text-emerald-600 font-bold bg-emerald-50 px-4 py-2 rounded-lg border border-emerald-100">
                             <CheckCircle2 class="w-5 h-5" /> Kunjungan Selesai
                         </div>
                    </div>
                </form>
            </div>
        </div>

        <AppModal :show="showHistoryModal" @close="showHistoryModal = false" :title="`Detail Rekam Medis - ${selectedHistory ? new Date(selectedHistory.created_at).toLocaleDateString('id-ID', { day:'numeric', month:'long', year:'numeric' }) : ''}`">
            <div v-if="selectedHistory" class="space-y-6">
                <!-- Vitals -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-100">
                    <div>
                        <p class="text-[10px] uppercase font-bold text-slate-400">Tensi</p>
                        <p class="text-sm font-semibold text-slate-800">{{ selectedHistory.blood_pressure_systolic || '-' }}/{{ selectedHistory.blood_pressure_diastolic || '-' }} <span class="text-[10px] font-normal text-slate-500">mmHg</span></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-bold text-slate-400">Nadi</p>
                        <p class="text-sm font-semibold text-slate-800">{{ selectedHistory.heart_rate || '-' }} <span class="text-[10px] font-normal text-slate-500">bpm</span></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-bold text-slate-400">Suhu</p>
                        <p class="text-sm font-semibold text-slate-800">{{ selectedHistory.temperature || '-' }} <span class="text-[10px] font-normal text-slate-500">&deg;C</span></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-bold text-slate-400">Saturasi</p>
                        <p class="text-sm font-semibold text-slate-800">{{ selectedHistory.oxygen_saturation || '-' }} <span class="text-[10px] font-normal text-slate-500">%</span></p>
                    </div>
                </div>

                <!-- SOAP -->
                <div class="space-y-4">
                    <div class="border-l-4 border-blue-500 pl-3">
                        <p class="text-xs font-bold text-blue-600 uppercase">Subjective (S)</p>
                        <p class="text-sm text-slate-700 mt-1 whitespace-pre-line">{{ selectedHistory.subjective || '-' }}</p>
                    </div>
                    <div class="border-l-4 border-emerald-500 pl-3">
                        <p class="text-xs font-bold text-emerald-600 uppercase">Objective (O)</p>
                        <p class="text-sm text-slate-700 mt-1 whitespace-pre-line">{{ selectedHistory.objective || '-' }}</p>
                    </div>
                    <div class="border-l-4 border-amber-500 pl-3">
                        <p class="text-xs font-bold text-amber-600 uppercase">Assessment (A)</p>
                        <p class="text-sm text-slate-700 mt-1 font-semibold">{{ selectedHistory.assessment || '-' }}</p>
                        <p v-if="selectedHistory.icd10_code" class="text-xs text-slate-500 mt-1">ICD-10: {{ selectedHistory.icd10_code }} - {{ selectedHistory.icd10_description }}</p>
                    </div>
                    <div class="border-l-4 border-purple-500 pl-3">
                        <p class="text-xs font-bold text-purple-600 uppercase">Plan (P)</p>
                        <p class="text-sm text-slate-700 mt-1 whitespace-pre-line">{{ selectedHistory.plan || '-' }}</p>
                    </div>

                    <!-- Medication Section -->
                    <div v-if="selectedHistory.visit?.prescription?.items?.length" class="mt-4 pt-4 border-t border-slate-100">
                        <p class="text-xs font-bold text-indigo-600 uppercase mb-2">Obat yang Diberikan:</p>
                        <div class="space-y-2">
                            <div v-for="item in selectedHistory.visit.prescription.items" :key="item.id" class="flex items-start justify-between text-sm bg-indigo-50/50 p-2 rounded border border-indigo-100">
                                <div>
                                    <p class="font-bold text-indigo-900">{{ item.medicine?.name }}</p>
                                    <p class="text-xs text-indigo-600 italic">{{ item.instructions }}</p>
                                </div>
                                <p class="font-semibold text-indigo-900">{{ item.quantity }} {{ item.medicine?.unit }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t flex justify-between items-center text-xs text-slate-400">
                    <p>Oleh: {{ selectedHistory.visit?.doctor?.user?.name || 'Dokter Umum' }}</p>
                </div>
            </div>
            <template #footer>
                <button @click="showHistoryModal = false" class="btn btn-secondary w-full sm:w-auto">Tutup</button>
            </template>
        </AppModal>
    </AppLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent; 
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1; 
  border-radius: 10px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8; 
}
</style>
