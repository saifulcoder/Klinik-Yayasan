<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { ChevronLeft, Save, Building2, User, Users, Search, AlertCircle, CheckCircle2 } from 'lucide-vue-next'
import { ref, watch } from 'vue'
import { debounce } from 'lodash-es'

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

    // Santri
    nis: '',
    class_level: '',
    dormitory_room: '',
    hometown: '',
    parent_phone: '',

    // Karyawan
    employee_id: '',
    position: '',
    department: '',
    join_date: '',
})

const existingPatient = ref(null)
const isChecking = ref(false)

const checkExisting = debounce(async () => {
    const code = form.patient_type === 'santri' ? form.nis 
               : form.patient_type === 'karyawan' ? form.employee_id 
               : form.nik
    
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
        
        // If found, we could auto-fill or just show the alert
        if (existingPatient.value) {
            // Optional: auto-fill simple fields if they are empty
            if (!form.name) form.name = existingPatient.value.name
        }
    } catch (e) {
        console.error('Check failed', e)
    } finally {
        isChecking.value = false
    }
}, 500)

watch(() => form.nik, checkExisting)
watch(() => form.nis, checkExisting)
watch(() => form.employee_id, checkExisting)
watch(() => form.patient_type, () => {
    existingPatient.value = null
    checkExisting()
})

const submit = () => {
    form.post(route('patients.store'))
}
</script>

<template>
    <Head title="Pendaftaran Pasien" />
    <AppLayout>
        <div class="max-w-4xl mx-auto">
            <div class="flex items-center gap-4 mb-6">
                <Link :href="route('patients.index')" class="p-2 -ml-2 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                    <ChevronLeft class="w-5 h-5" />
                </Link>
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Pendaftaran Pasien Baru</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Lengkapi data rekam medis pasien</p>
                </div>
            </div>

            <!-- Alert Existing Patient -->
            <div v-if="existingPatient" class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-start gap-4 animate-in fade-in slide-in-from-top-4 duration-300">
                <div class="p-2 bg-amber-100 text-amber-600 rounded-xl">
                    <AlertCircle class="w-6 h-6" />
                </div>
                <div class="flex-1">
                    <h3 class="font-bold text-amber-900 leading-none mb-1">Pasien Sudah Terdaftar!</h3>
                    <p class="text-sm text-amber-700">Pasien dengan identitas tersebut sudah memiliki No. RM: <span class="font-mono font-bold">{{ existingPatient.medical_record_number }}</span></p>
                    <div class="mt-3 flex items-center gap-3">
                        <Link :href="route('patients.edit', existingPatient.id)" class="text-xs font-bold px-3 py-1.5 bg-amber-600 text-white rounded-lg hover:bg-amber-700 transition-colors">
                            Lihat/Ubah Data
                        </Link>
                        <Link :href="route('visits.index')" class="text-xs font-bold px-3 py-1.5 bg-white border border-amber-200 text-amber-700 rounded-lg hover:bg-amber-100 transition-colors">
                            Daftarkan Antrean
                        </Link>
                    </div>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Tipe Pasien -->
                <div class="card p-6">
                    <h2 class="text-base font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <User class="w-4 h-4 text-primary" /> Tipe Pasien
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <label class="relative flex cursor-pointer rounded-lg border bg-white p-4 shadow-sm focus:outline-none" :class="form.patient_type === 'umum' ? 'border-primary ring-1 ring-primary' : 'border-slate-300'">
                            <input type="radio" v-model="form.patient_type" value="umum" class="sr-only" />
                            <span class="flex flex-1">
                                <span class="flex flex-col">
                                    <span class="block text-sm font-medium text-slate-900">Umum</span>
                                    <span class="mt-1 flex items-center text-xs text-slate-500">Pasien reguler / masyarakat</span>
                                </span>
                            </span>
                            <div v-show="form.patient_type === 'umum'" class="text-primary"><svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" /></svg></div>
                        </label>

                        <label class="relative flex cursor-pointer rounded-lg border bg-white p-4 shadow-sm focus:outline-none" :class="form.patient_type === 'santri' ? 'border-blue-500 ring-1 ring-blue-500' : 'border-slate-300'">
                            <input type="radio" v-model="form.patient_type" value="santri" class="sr-only" />
                            <span class="flex flex-1">
                                <span class="flex flex-col">
                                    <span class="block text-sm font-medium text-slate-900">Santri</span>
                                    <span class="mt-1 flex items-center text-xs text-slate-500">Siswa pondok pesantren</span>
                                </span>
                            </span>
                            <div v-show="form.patient_type === 'santri'" class="text-blue-500"><svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" /></svg></div>
                        </label>

                        <label class="relative flex cursor-pointer rounded-lg border bg-white p-4 shadow-sm focus:outline-none" :class="form.patient_type === 'karyawan' ? 'border-purple-500 ring-1 ring-purple-500' : 'border-slate-300'">
                            <input type="radio" v-model="form.patient_type" value="karyawan" class="sr-only" />
                            <span class="flex flex-1">
                                <span class="flex flex-col">
                                    <span class="block text-sm font-medium text-slate-900">Karyawan</span>
                                    <span class="mt-1 flex items-center text-xs text-slate-500">Guru dan staf pengajar</span>
                                </span>
                            </span>
                            <div v-show="form.patient_type === 'karyawan'" class="text-purple-500"><svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" /></svg></div>
                        </label>
                    </div>
                </div>

                <!-- Data Pribadi -->
                <div class="card p-6">
                    <h2 class="text-base font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <Users class="w-4 h-4 text-primary" /> Data Pribadi
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-left">
                        <div>
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input v-model="form.name" type="text" class="form-input" placeholder="Nama lengkap sesuai KTP" />
                            <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label class="form-label">NIK (Nomor Induk Kependudukan)</label>
                            <div class="relative">
                                <input v-model="form.nik" type="text" class="form-input" placeholder="16 digit NIK" maxlength="20" />
                                <div v-if="isChecking" class="absolute right-3 top-1/2 -translate-y-1/2">
                                    <div class="w-4 h-4 border-2 border-primary/30 border-t-primary rounded-full animate-spin"></div>
                                </div>
                            </div>
                            <p v-if="form.errors.nik" class="form-error">{{ form.errors.nik }}</p>
                        </div>
                        <div>
                            <label class="form-label">No. BPJS Kesehatan</label>
                            <input v-model="form.bpjs_number" type="text" class="form-input" placeholder="Nomor BPJS" maxlength="50" />
                            <p v-if="form.errors.bpjs_number" class="form-error">{{ form.errors.bpjs_number }}</p>
                        </div>
                        <div>
                            <label class="form-label">Tanggal Lahir</label>
                            <input v-model="form.date_of_birth" type="date" class="form-input" />
                            <p v-if="form.errors.date_of_birth" class="form-error">{{ form.errors.date_of_birth }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Jenis Kelamin</label>
                                <select v-model="form.gender" class="form-input">
                                    <option value="">-- Pilih --</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Golongan Darah</label>
                                <select v-model="form.blood_type" class="form-input">
                                    <option value="">-- Pilih --</option>
                                    <option v-for="bt in ['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']" :key="bt" :value="bt">{{ bt }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">Riwayat Alergi (Opsional)</label>
                            <textarea v-model="form.allergies" rows="2" class="form-input" placeholder="Alergi obat, makanan, dll"></textarea>
                        </div>
                        <div>
                            <label class="form-label">No. Telepon / WhatsApp</label>
                            <input v-model="form.phone" type="text" class="form-input" placeholder="08xxxxxxxxxxx" />
                        </div>
                        <div>
                            <label class="form-label">No. Telepon Darurat</label>
                            <input v-model="form.emergency_phone" type="text" class="form-input" placeholder="08xxxxxxxxxxx" />
                        </div>
                    </div>
                </div>

                <!-- Alamat -->
                <div class="card p-6">
                    <h2 class="text-base font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <Building2 class="w-4 h-4 text-primary" /> Alamat Tempat Tinggal
                    </h2>
                    <div class="space-y-4">
                        <div>
                            <label class="form-label">Alamat Lengkap (Jalan, No. Rumah)</label>
                            <textarea v-model="form.address" rows="2" class="form-input" placeholder="Jl. Contoh No. 123"></textarea>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                            <div>
                                <label class="form-label">RT</label>
                                <input v-model="form.rt" type="text" class="form-input" placeholder="001" />
                            </div>
                            <div>
                                <label class="form-label">RW</label>
                                <input v-model="form.rw" type="text" class="form-input" placeholder="002" />
                            </div>
                            <div>
                                <label class="form-label">Kelurahan / Desa</label>
                                <input v-model="form.kelurahan" type="text" class="form-input" placeholder="Kelurahan" />
                            </div>
                            <div>
                                <label class="form-label">Kecamatan</label>
                                <input v-model="form.kecamatan" type="text" class="form-input" placeholder="Kecamatan" />
                            </div>
                        </div>
                        <div class="w-full sm:w-1/2">
                            <label class="form-label">Kota / Kabupaten</label>
                            <input v-model="form.city" type="text" class="form-input" placeholder="Kota" />
                        </div>
                    </div>
                </div>

                <!-- Santri Details -->
                <div v-if="form.patient_type === 'santri'" class="card p-6 border-blue-200 bg-blue-50/30">
                    <h2 class="text-base font-bold text-blue-800 mb-4 flex items-center gap-2">
                        Data Santri
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">NIS (Nomor Induk Santri) <span class="text-danger">*</span></label>
                            <div class="relative">
                                <input v-model="form.nis" type="text" class="form-input" placeholder="NIS" />
                                <div v-if="isChecking" class="absolute right-3 top-1/2 -translate-y-1/2">
                                    <div class="w-4 h-4 border-2 border-primary/30 border-t-primary rounded-full animate-spin"></div>
                                </div>
                            </div>
                            <p v-if="form.errors.nis" class="form-error">{{ form.errors.nis }}</p>
                        </div>
                        <div>
                            <label class="form-label">Tingkat Kelas</label>
                            <input v-model="form.class_level" type="text" class="form-input" placeholder="Contoh: 10 IPA 1" />
                        </div>
                        <div>
                            <label class="form-label">Asrama / Kamar</label>
                            <input v-model="form.dormitory_room" type="text" class="form-input" placeholder="Gedung A Kamar 10" />
                        </div>
                        <div>
                            <label class="form-label">Kota Asal</label>
                            <input v-model="form.hometown" type="text" class="form-input" placeholder="Asal Daerah" />
                        </div>
                        <div>
                            <label class="form-label">No. Telepon Orang Tua / Wali</label>
                            <input v-model="form.parent_phone" type="text" class="form-input" placeholder="08xxxxxxxxxxx" />
                        </div>
                    </div>
                </div>

                <!-- Karyawan Details -->
                <div v-if="form.patient_type === 'karyawan'" class="card p-6 border-purple-200 bg-purple-50/30">
                    <h2 class="text-base font-bold text-purple-800 mb-4 flex items-center gap-2">
                        Data Karyawan
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">ID Karyawan <span class="text-danger">*</span></label>
                            <div class="relative">
                                <input v-model="form.employee_id" type="text" class="form-input" placeholder="ID Pegawai" />
                                <div v-if="isChecking" class="absolute right-3 top-1/2 -translate-y-1/2">
                                    <div class="w-4 h-4 border-2 border-primary/30 border-t-primary rounded-full animate-spin"></div>
                                </div>
                            </div>
                            <p v-if="form.errors.employee_id" class="form-error">{{ form.errors.employee_id }}</p>
                        </div>
                        <div>
                            <label class="form-label">Jabatan</label>
                            <input v-model="form.position" type="text" class="form-input" placeholder="Guru, Staff, dll" />
                        </div>
                        <div>
                            <label class="form-label">Departemen</label>
                            <input v-model="form.department" type="text" class="form-input" placeholder="Pendidikan, Umum, dll" />
                        </div>
                        <div>
                            <label class="form-label">Tanggal Bergabung</label>
                            <input v-model="form.join_date" type="date" class="form-input" />
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex items-center justify-end gap-3 mt-6">
                    <Link :href="route('patients.index')" class="btn btn-secondary">
                        Batal
                    </Link>
                    <button type="submit" :disabled="form.processing" class="btn btn-primary min-w-[140px]">
                        <span v-if="form.processing" class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                        <span v-else class="flex items-center gap-2"><Save class="w-4 h-4" /> Simpan Data</span>
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
