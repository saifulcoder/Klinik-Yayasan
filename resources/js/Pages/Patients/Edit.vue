<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { ChevronLeft, Save, Building2, User, Users } from 'lucide-vue-next'

const props = defineProps({
    patient: Object,
})

const formData = {
    patient_type: props.patient.patient_type,
    name: props.patient.name,
    nik: props.patient.nik || '',
    bpjs_number: props.patient.bpjs_number || '',
    date_of_birth: props.patient.date_of_birth || '',
    gender: props.patient.gender || '',
    blood_type: props.patient.blood_type || '',
    allergies: props.patient.allergies || '',
    phone: props.patient.phone || '',
    emergency_phone: props.patient.emergency_phone || '',
    address: props.patient.address || '',
    rt: props.patient.rt || '',
    rw: props.patient.rw || '',
    kelurahan: props.patient.kelurahan || '',
    kecamatan: props.patient.kecamatan || '',
    city: props.patient.city || '',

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
};

if (props.patient.patient_type === 'santri' && props.patient.patient_santri_detail) {
    const s = props.patient.patient_santri_detail;
    formData.nis = s.nis || '';
    formData.class_level = s.class_level || '';
    formData.dormitory_room = s.dormitory_room || '';
    formData.hometown = s.hometown || '';
    formData.parent_phone = s.parent_phone || '';
}

if (props.patient.patient_type === 'karyawan' && props.patient.patient_employee_detail) {
    const e = props.patient.patient_employee_detail;
    formData.employee_id = e.employee_id || '';
    formData.position = e.position || '';
    formData.department = e.department || '';
    formData.join_date = e.join_date || '';
}

const form = useForm(formData);

const submit = () => {
    form.put(route('patients.update', props.patient.id))
}
</script>

<template>
    <Head title="Edit Pasien" />
    <AppLayout>
        <div class="max-w-4xl mx-auto">
            <div class="flex items-center gap-4 mb-6">
                <Link :href="route('patients.index')" class="p-2 -ml-2 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                    <ChevronLeft class="w-5 h-5" />
                </Link>
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Edit Data Pasien</h1>
                    <p class="text-sm text-slate-500 mt-0.5">RM: <span class="font-medium text-slate-700">{{ patient.medical_record_number }}</span></p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Tipe Pasien (Readonly if editing for safety, though technically modifiable normally) -->
                <div class="card p-6">
                    <h2 class="text-base font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <User class="w-4 h-4 text-primary" /> Tipe Pasien
                    </h2>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 inline-flex items-center gap-2">
                        <span class="font-semibold text-slate-700 capitalize">{{ patient.patient_type }}</span>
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
                            <label class="form-label">NIK</label>
                            <input v-model="form.nik" type="text" class="form-input" placeholder="16 digit NIK" maxlength="20" />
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
                            <input v-model="form.nis" type="text" class="form-input" placeholder="NIS" />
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
                            <input v-model="form.employee_id" type="text" class="form-input" placeholder="ID Pegawai" />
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
                        <span v-else class="flex items-center gap-2"><Save class="w-4 h-4" /> Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
