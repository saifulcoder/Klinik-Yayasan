<script setup>
import { ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AppModal from '@/Components/UI/AppModal.vue'
import { Save, Building2, Users, AlertCircle } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({
    show: Boolean,
})

const emit = defineEmits(['close', 'success'])

const form = useForm({
    patient_type: 'umum',
    name: '',
    nik: '',
    bpjs_number: '',
    date_of_birth: '',
    gender: '',
    blood_type: '',
    allergies: '',
    phone: '',
    emergency_phone: '',
    address: '',
    rt: '',
    rw: '',
    kelurahan: '',
    kecamatan: '',
    city: '',
})

const existingPatient = ref(null)
const isChecking = ref(false)

const checkExisting = debounce(async () => {
    const code = form.nik
    
    if (!code || code.length < 3) {
        existingPatient.value = null
        return
    }

    isChecking.value = true
    try {
        const response = await window.axios.get(route('patients.search-code'), {
            params: { code: code, type: form.patient_type }
        })
        existingPatient.value = response.data
        
        if (existingPatient.value && !form.name) {
            form.name = existingPatient.value.name
        }
    } catch (e) {
        console.error('Check failed', e)
    } finally {
        isChecking.value = false
    }
}, 500)

watch(() => form.nik, checkExisting)

const submit = () => {
    form.post(route('patients.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset()
            emit('success')
            emit('close')
        },
    })
}

const closeModal = () => {
    form.clearErrors()
    emit('close')
}
</script>

<template>
    <AppModal :show="show" max-width="3xl" title="Pendaftaran Pasien Baru" @close="closeModal">
        <div class="space-y-6">
            <!-- Alert Existing Patient -->
            <div v-if="existingPatient" class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-start gap-4 animate-in fade-in slide-in-from-top-4 duration-300">
                <div class="p-2 bg-amber-100 text-amber-600 rounded-xl shadow-sm">
                    <AlertCircle class="w-5 h-5" />
                </div>
                <div class="flex-1">
                    <h3 class="font-bold text-amber-900 leading-none mb-1 text-sm">Pasien Sudah Terdaftar!</h3>
                    <p class="text-xs text-amber-700">Pasien dengan identitas tersebut sudah memiliki No. RM: <span class="font-mono font-bold">{{ existingPatient.medical_record_number }}</span></p>
                </div>
            </div>

            <form id="add-patient-form" @submit.prevent="submit" class="space-y-6">
                <!-- Data Pribadi -->
                <div class="space-y-4">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <Users class="w-4 h-4 text-primary" /> Data Pribadi
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="col-span-1">
                            <label class="form-label text-xs">Nama Lengkap <span class="text-danger">*</span></label>
                            <input v-model="form.name" type="text" class="form-input text-sm py-2" placeholder="Nama lengkap" />
                            <p v-if="form.errors.name" class="form-error text-[10px]">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label class="form-label text-xs">NIK</label>
                            <div class="relative">
                                <input v-model="form.nik" type="text" class="form-input text-sm py-2" placeholder="16 digit NIK" maxlength="20" />
                                <div v-if="isChecking" class="absolute right-3 top-1/2 -translate-y-1/2">
                                    <div class="w-3 h-3 border-2 border-primary/30 border-t-primary rounded-full animate-spin"></div>
                                </div>
                            </div>
                            <p v-if="form.errors.nik" class="form-error text-[10px]">{{ form.errors.nik }}</p>
                        </div>
                        <div>
                            <label class="form-label text-xs">No. BPJS Kesehatan</label>
                            <input v-model="form.bpjs_number" type="text" class="form-input text-sm py-2" placeholder="Nomor BPJS" maxlength="50" />
                            <p v-if="form.errors.bpjs_number" class="form-error text-[10px]">{{ form.errors.bpjs_number }}</p>
                        </div>
                        <div>
                            <label class="form-label text-xs">Tanggal Lahir</label>
                            <input v-model="form.date_of_birth" type="date" class="form-input text-sm py-2" />
                            <p v-if="form.errors.date_of_birth" class="form-error text-[10px]">{{ form.errors.date_of_birth }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="form-label text-xs">J. Kelamin</label>
                                <select v-model="form.gender" class="form-input text-sm py-2">
                                    <option value="">-</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label text-xs">Gol. Darah</label>
                                <select v-model="form.blood_type" class="form-input text-sm py-2">
                                    <option value="">-</option>
                                    <option v-for="bt in ['A', 'B', 'AB', 'O']" :key="bt" :value="bt">{{ bt }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label text-xs">Riwayat Alergi (Opsional)</label>
                            <textarea v-model="form.allergies" rows="1" class="form-input text-sm py-2" placeholder="Alergi obat/makanan"></textarea>
                        </div>
                        <div>
                            <label class="form-label text-xs">No. Telepon / WA</label>
                            <input v-model="form.phone" type="text" class="form-input text-sm py-2" placeholder="08xxxxxxxxxxx" />
                        </div>
                        <div>
                            <label class="form-label text-xs">No. Telp Darurat</label>
                            <input v-model="form.emergency_phone" type="text" class="form-input text-sm py-2" placeholder="08xxxxxxxxxxx" />
                        </div>
                    </div>
                </div>

                <!-- Alamat -->
                <div class="space-y-4">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <Building2 class="w-4 h-4 text-primary" /> Alamat
                    </h2>
                    <div class="space-y-3">
                        <div>
                            <label class="form-label text-xs">Alamat Lengkap</label>
                            <textarea v-model="form.address" rows="1" class="form-input text-sm py-2" placeholder="Jl. Contoh No. 123"></textarea>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div>
                                <label class="form-label text-xs">RT</label>
                                <input v-model="form.rt" type="text" class="form-input text-sm py-2" placeholder="001" />
                            </div>
                            <div>
                                <label class="form-label text-xs">RW</label>
                                <input v-model="form.rw" type="text" class="form-input text-sm py-2" placeholder="002" />
                            </div>
                            <div>
                                <label class="form-label text-xs">Kelurahan</label>
                                <input v-model="form.kelurahan" type="text" class="form-input text-sm py-2" placeholder="Kelurahan" />
                            </div>
                            <div>
                                <label class="form-label text-xs">Kecamatan</label>
                                <input v-model="form.kecamatan" type="text" class="form-input text-sm py-2" placeholder="Kecamatan" />
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <template #footer>
            <button type="button" @click="closeModal" class="btn btn-secondary text-sm">Batal</button>
            <button type="submit" form="add-patient-form" :disabled="form.processing" class="btn btn-primary text-sm min-w-[120px]">
                <span v-if="form.processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                <span v-else class="flex items-center gap-2"><Save class="w-4 h-4" /> Simpan Pasien</span>
            </button>
        </template>
    </AppModal>
</template>
