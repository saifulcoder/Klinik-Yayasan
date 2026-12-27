<script setup>
import { ref, watch } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import DeleteConfirmModal from '@/Components/UI/DeleteConfirmModal.vue'
import { Plus, Search, Pencil, Trash2, Stethoscope, Building2 } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({ doctors: Object, clinics: Array, availableUsers: Array, filters: Object })

const search = ref(props.filters?.search || '')
const filterClinic = ref(props.filters?.clinic_id || '')
const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editingDoctor = ref(null)

const form = useForm({
    user_id: '', clinic_id: '', sip_number: '', specialization: '', schedule_days: '',
})

const applyFilters = debounce(() => {
    router.get(route('master.doctors.index'), {
        search: search.value || undefined,
        clinic_id: filterClinic.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}, 300)

watch([search, filterClinic], applyFilters)

const openCreate = () => {
    editingDoctor.value = null; form.reset(); form.clearErrors(); showFormModal.value = true
}

const openEdit = (doctor) => {
    editingDoctor.value = doctor
    form.user_id = doctor.user_id
    form.clinic_id = doctor.clinic_id
    form.sip_number = doctor.sip_number || ''
    form.specialization = doctor.specialization || ''
    form.schedule_days = doctor.schedule_days || ''
    form.clearErrors(); showFormModal.value = true
}

const submit = () => {
    const options = { onSuccess: () => { showFormModal.value = false; if (!editingDoctor.value) form.reset() } }
    if (editingDoctor.value) form.put(route('master.doctors.update', editingDoctor.value.id), options)
    else form.post(route('master.doctors.store'), options)
}

const confirmDelete = (d) => { editingDoctor.value = d; showDeleteModal.value = true }
const deleteDoctor = () => {
    router.delete(route('master.doctors.destroy', editingDoctor.value.id), { onSuccess: () => { showDeleteModal.value = false } })
}
</script>

<template>
    <Head title="Kelola Dokter" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Kelola Dokter</h1>
                <p class="text-sm text-slate-500 mt-0.5">Kelola data dan jadwal praktek dokter</p>
            </div>
            <button @click="openCreate" class="btn btn-primary inline-flex items-center gap-2">
                <Plus class="w-4 h-4" /> Tambah Dokter
            </button>
        </div>

        <div class="card p-4 mb-6">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <input v-model="search" type="text" placeholder="Cari nama dokter..." class="form-input pl-10 w-full" />
                </div>
                <select v-model="filterClinic" class="form-input w-full sm:w-48">
                    <option value="">Semua Klinik</option>
                    <option v-for="c in clinics" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Dokter</th>
                            <th>SIP</th>
                            <th>Spesialisasi</th>
                            <th>Klinik</th>
                            <th>Jadwal</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="doctor in doctors.data" :key="doctor.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="p-2 rounded-lg bg-amber-50">
                                        <Stethoscope class="w-4 h-4 text-amber-600" />
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-800">{{ doctor.user?.name || '-' }}</p>
                                        <p class="text-xs text-slate-400">{{ doctor.user?.email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-slate-600 font-mono text-xs">{{ doctor.sip_number || '-' }}</td>
                            <td class="text-slate-600">{{ doctor.specialization || '-' }}</td>
                            <td>
                                <div v-if="doctor.clinic" class="flex items-center gap-1.5 text-slate-600">
                                    <Building2 class="w-3.5 h-3.5" />
                                    {{ doctor.clinic.name }}
                                </div>
                            </td>
                            <td class="text-slate-500 text-sm">{{ doctor.schedule_days || '-' }}</td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button @click="openEdit(doctor)" class="p-2 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors"><Pencil class="w-4 h-4" /></button>
                                    <button @click="confirmDelete(doctor)" class="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors"><Trash2 class="w-4 h-4" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!doctors.data?.length">
                            <td colspan="6" class="text-center py-8 text-slate-400">
                                <Stethoscope class="w-10 h-10 mx-auto mb-2 opacity-30" /><p>Belum ada data dokter</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4"><AppPagination :links="doctors.links" :from="doctors.from" :to="doctors.to" :total="doctors.total" /></div>
        </div>

        <AppModal :show="showFormModal" :title="editingDoctor ? 'Edit Dokter' : 'Tambah Dokter'" @close="showFormModal = false">
            <form @submit.prevent="submit" class="space-y-4">
                <div v-if="!editingDoctor">
                    <label class="form-label">Pilih User (Role Dokter) <span class="text-danger">*</span></label>
                    <select v-model="form.user_id" class="form-input w-full">
                        <option value="">-- Pilih User --</option>
                        <option v-for="u in availableUsers" :key="u.id" :value="u.id">{{ u.name }} ({{ u.email }})</option>
                    </select>
                    <p v-if="form.errors.user_id" class="form-error">{{ form.errors.user_id }}</p>
                    <p v-if="!availableUsers?.length" class="text-xs text-amber-500 mt-1">Tidak ada user dengan role Dokter yang belum terdaftar.</p>
                </div>
                <div>
                    <label class="form-label">Klinik <span class="text-danger">*</span></label>
                    <select v-model="form.clinic_id" class="form-input w-full">
                        <option value="">-- Pilih Klinik --</option>
                        <option v-for="c in clinics" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <p v-if="form.errors.clinic_id" class="form-error">{{ form.errors.clinic_id }}</p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Nomor SIP</label>
                        <input v-model="form.sip_number" type="text" class="form-input w-full" placeholder="SIP-XXX-XXXX-XXX" />
                    </div>
                    <div>
                        <label class="form-label">Spesialisasi</label>
                        <input v-model="form.specialization" type="text" class="form-input w-full" placeholder="Dokter Umum" />
                    </div>
                </div>
                <div>
                    <label class="form-label">Jadwal Praktek</label>
                    <input v-model="form.schedule_days" type="text" class="form-input w-full" placeholder="Senin-Jumat, 08:00-16:00" />
                </div>
            </form>
            <template #footer>
                <button @click="showFormModal = false" class="btn btn-secondary">Batal</button>
                <button @click="submit" :disabled="form.processing" class="btn btn-primary">
                    <span v-if="form.processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span v-else>{{ editingDoctor ? 'Simpan' : 'Tambah' }}</span>
                </button>
            </template>
        </AppModal>

        <DeleteConfirmModal :show="showDeleteModal" :message="`Hapus dokter '${editingDoctor?.user?.name}'?`" @close="showDeleteModal = false" @confirm="deleteDoctor" />
    </AppLayout>
</template>
