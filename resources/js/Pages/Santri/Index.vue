<script setup>
import { ref, watch, computed } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import { 
    Users, Search, UserPlus, MoreHorizontal, Edit2, 
    Trash2, MapPin, Phone, GraduationCap, Home,
    User, Calendar, Droplets, AlertCircle
} from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({
    santri: Object,
    filters: Object
})

const isManager = computed(() => usePage().props.auth?.user?.role === 'manager')

const search = ref(props.filters.search || '')
const showModal = ref(false)
const isEditing = ref(false)
const selectedSantriId = ref(null)

const form = useForm({
    name: '',
    nis: '',
    nik: '',
    date_of_birth: '',
    gender: 'L',
    class_level: '',
    school_name: '',
    dormitory_room: '',
    hometown: '',
    parent_phone: '',
    address: '',
    blood_type: '',
    allergies: '',
})

const updateSearch = debounce(() => {
    router.get(route('santri.index'), { search: search.value }, {
        preserveState: true,
        replace: true
    })
}, 300)

watch(search, updateSearch)

const openCreateModal = () => {
    isEditing.value = false
    form.reset()
    showModal.value = true
}

const openEditModal = (santri) => {
    isEditing.value = true
    selectedSantriId.value = santri.id
    form.name = santri.name
    form.nis = santri.santri_detail?.nis || ''
    form.nik = santri.nik || ''
    form.date_of_birth = santri.date_of_birth || ''
    form.gender = santri.gender || 'L'
    form.class_level = santri.santri_detail?.class_level || ''
    form.school_name = santri.santri_detail?.school_name || ''
    form.dormitory_room = santri.santri_detail?.dormitory_room || ''
    form.hometown = santri.santri_detail?.hometown || ''
    form.parent_phone = santri.santri_detail?.parent_phone || ''
    form.address = santri.address || ''
    form.blood_type = santri.blood_type || ''
    form.allergies = santri.allergies || ''
    showModal.value = true
}

const submit = () => {
    if (isEditing.value) {
        form.patch(route('santri.update', selectedSantriId.value), {
            onSuccess: () => {
                showModal.value = false
                form.reset()
            }
        })
    } else {
        form.post(route('santri.store'), {
            onSuccess: () => {
                showModal.value = false
                form.reset()
            }
        })
    }
}

const deleteSantri = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus data santri ini?')) {
        router.delete(route('santri.destroy', id))
    }
}
</script>

<template>
    <Head title="Data Santri" />
    <AppLayout>
        <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-black text-slate-800 flex items-center gap-3">
                    <div class="p-2 bg-primary/10 rounded-xl text-primary">
                        <GraduationCap class="w-8 h-8" />
                    </div>
                    Manajemen Data Santri
                </h1>
                <p class="text-slate-500 mt-1">Kelola data induk santri, informasi kelas, dan asrama</p>
            </div>
            <button v-if="!isManager" @click="openCreateModal" class="btn btn-primary inline-flex items-center gap-2 shadow-lg shadow-primary/20">
                <UserPlus class="w-5 h-5" /> Tambah Santri Baru
            </button>
        </div>

        <!-- Filters & Search -->
        <div class="card p-4 mb-6 flex flex-col md:flex-row gap-4 items-center">
            <div class="relative flex-1 w-full">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400" />
                <input 
                    v-model="search" 
                    type="text" 
                    placeholder="Cari nama, NIS, kelas, atau kamar..." 
                    class="form-input pl-10 w-full bg-slate-50 border-transparent focus:bg-white focus:border-primary transition-all text-lg"
                />
            </div>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr class="bg-slate-50/50">
                            <th class="w-16">No. RM</th>
                            <th>Nama Santri</th>
                            <th>NIS & Kelas</th>
                            <th>Kamar/Asrama</th>
                            <th>Kontak Orang Tua</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="s in santri.data" :key="s.id" class="hover:bg-primary/5 transition-colors group">
                            <td class="font-mono text-xs font-bold text-slate-400">{{ s.medical_record_number }}</td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center font-bold text-slate-500 uppercase border-2 border-white shadow-sm group-hover:bg-primary/20 group-hover:text-primary transition-colors">
                                        {{ s.name.charAt(0) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800 leading-tight group-hover:text-primary transition-colors">{{ s.name }}</p>
                                        <div class="flex items-center gap-2 text-[10px] text-slate-400 mt-1 uppercase font-bold tracking-wider">
                                            <span :class="s.gender === 'L' ? 'text-blue-500' : 'text-rose-500'">
                                                {{ s.gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                            </span>
                                            <span>•</span>
                                            <span>{{ s.blood_type || '?' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="text-sm font-bold text-slate-700">{{ s.santri_detail?.nis || '-' }}</p>
                                <div class="flex items-center gap-1 text-xs text-slate-500 mt-0.5">
                                    <GraduationCap class="w-3 h-3" /> {{ s.santri_detail?.class_level || '-' }}
                                    <span v-if="s.santri_detail?.school_name" class="text-slate-300 mx-1">|</span>
                                    <span v-if="s.santri_detail?.school_name">{{ s.santri_detail.school_name }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="p-1.5 bg-amber-50 text-amber-600 rounded-lg">
                                        <Home class="w-4 h-4" />
                                    </div>
                                    <span class="text-sm font-medium text-slate-700">{{ s.santri_detail?.dormitory_room || '-' }}</span>
                                </div>
                            </td>
                            <td>
                                <div v-if="s.santri_detail?.parent_phone" class="flex items-center gap-2">
                                    <Phone class="w-3 h-3 text-emerald-500" />
                                    <span class="text-sm text-slate-600 font-mono">{{ s.santri_detail.parent_phone }}</span>
                                </div>
                                <span v-else class="text-xs text-slate-300 italic">Tidak ada data</span>
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-2">
                                    <button @click="openEditModal(s)" class="p-2 text-blue-600 hover:bg-blue-50 rounded-xl transition-colors" title="Edit Data">
                                        <Edit2 class="w-4 h-4" />
                                    </button>
                                    <button @click="deleteSantri(s.id)" class="p-2 text-rose-600 hover:bg-rose-50 rounded-xl transition-colors" title="Hapus Data">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!santri.data.length">
                            <td colspan="6" class="text-center py-20">
                                <Users class="w-16 h-16 mx-auto mb-4 text-slate-200" />
                                <h3 class="text-lg font-bold text-slate-800">Tidak ada data santri</h3>
                                <p class="text-slate-400 max-w-xs mx-auto">Silakan gunakan tombol tambah santri atau ubah kata kunci pencarian Anda.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100 flex justify-end">
                <AppPagination :links="santri.links" />
            </div>
        </div>

        <!-- Modal Form -->
        <AppModal :show="showModal" @close="showModal = false" :title="isEditing ? 'Perbarui Data Santri' : 'Tambah Santri Baru'" maxWidth="3xl">
            <template #body>
                <form @submit.prevent="submit" class="space-y-6 pt-2">
                    <div class="p-4 bg-primary/5 rounded-2xl border border-primary/10 flex items-start gap-3">
                        <AlertCircle class="w-5 h-5 text-primary shrink-0 mt-0.5" />
                        <div class="text-xs text-slate-600 leading-relaxed">
                            <p class="font-bold text-primary mb-1 uppercase tracking-wider">Penting:</p>
                            Pastikan data nama dan NIS sesuai dengan data induk pondok pesantren. Alamat domisili digunakan untuk pendataan epidemiologi jika terjadi wabah di lingkungan pesantren.
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Left Column: Core Identity -->
                        <div class="space-y-4">
                            <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                                <User class="w-3 h-3" /> Identitas Dasar
                            </h3>
                            <div>
                                <label class="form-label">Nama Lengkap Santri <span class="text-danger">*</span></label>
                                <input v-model="form.name" type="text" class="form-input" required placeholder="Contoh: Muhammad Ali" />
                                <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="form-label">NIS (Santri) <span class="text-danger">*</span></label>
                                    <input v-model="form.nis" type="text" class="form-input" required placeholder="123456" />
                                    <p v-if="form.errors.nis" class="form-error">{{ form.errors.nis }}</p>
                                </div>
                                <div>
                                    <label class="form-label">NIK (Opsional)</label>
                                    <input v-model="form.nik" type="text" class="form-input" placeholder="3201..." />
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                    <select v-model="form.gender" class="form-input" required>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label">Gol. Darah</label>
                                    <select v-model="form.blood_type" class="form-input">
                                        <option value="">-</option>
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="AB">AB</option>
                                        <option value="O">O</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="form-label flex items-center gap-2">
                                    <Calendar class="w-3 h-3" /> Tanggal Lahir
                                </label>
                                <input v-model="form.date_of_birth" type="date" class="form-input" />
                            </div>
                        </div>

                        <!-- Right Column: Academic & Health -->
                        <div class="space-y-4">
                            <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                                <Home class="w-3 h-3" /> Akademik & Domisili
                            </h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="form-label">Level Kelas</label>
                                    <input v-model="form.class_level" type="text" class="form-input" placeholder="10-A, 1 MTs..." />
                                </div>
                                <div>
                                    <label class="form-label">Nama Sekolah</label>
                                    <input v-model="form.school_name" type="text" class="form-input" placeholder="MA Al-Hikmah, SMP..." />
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Kamar/Asrama</label>
                                <input v-model="form.dormitory_room" type="text" class="form-input" placeholder="Sunan Ampel 04" />
                            </div>
                            <div>
                                <label class="form-label flex items-center gap-2">
                                    <Phone class="w-3 h-3" /> HP Orang Tua (Emergency)
                                </label>
                                <input v-model="form.parent_phone" type="text" class="form-input" placeholder="0812..." />
                            </div>
                            <div>
                                <label class="form-label flex items-center gap-2">
                                    <MapPin class="w-3 h-3" /> Kota Asal
                                </label>
                                <input v-model="form.hometown" type="text" class="form-input" placeholder="Surabaya" />
                            </div>
                            <div>
                                <label class="form-label">Riwayat Alergi</label>
                                <textarea v-model="form.allergies" class="form-input" rows="2" placeholder="Sebutkan alergi jika ada..."></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-3 pt-6 border-t border-slate-100">
                        <button type="button" @click="showModal = false" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary" :disabled="form.processing">
                            {{ isEditing ? 'Simpan Perubahan' : 'Daftarkan Santri' }}
                        </button>
                    </div>
                </form>
            </template>
        </AppModal>
    </AppLayout>
</template>
