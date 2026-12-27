<script setup>
import { ref, watch } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import DeleteConfirmModal from '@/Components/UI/DeleteConfirmModal.vue'
import { Plus, Search, Pencil, Trash2, Building2, MapPin, Phone, Mail } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({ clinics: Object, filters: Object })

const search = ref(props.filters?.search || '')
const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editingClinic = ref(null)

const form = useForm({
    name: '',
    address: '',
    phone: '',
    email: '',
    is_active: true,
})

watch(search, debounce((val) => {
    router.get(route('master.clinics.index'), { search: val || undefined }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}, 300))

const openCreate = () => {
    editingClinic.value = null
    form.reset()
    form.clearErrors()
    showFormModal.value = true
}

const openEdit = (clinic) => {
    editingClinic.value = clinic
    form.name = clinic.name
    form.address = clinic.address || ''
    form.phone = clinic.phone || ''
    form.email = clinic.email || ''
    form.is_active = clinic.is_active
    form.clearErrors()
    showFormModal.value = true
}

const submit = () => {
    if (editingClinic.value) {
        form.put(route('master.clinics.update', editingClinic.value.id), {
            onSuccess: () => { showFormModal.value = false }
        })
    } else {
        form.post(route('master.clinics.store'), {
            onSuccess: () => { showFormModal.value = false; form.reset() }
        })
    }
}

const confirmDelete = (clinic) => {
    editingClinic.value = clinic
    showDeleteModal.value = true
}

const deleteClinic = () => {
    router.delete(route('master.clinics.destroy', editingClinic.value.id), {
        onSuccess: () => { showDeleteModal.value = false }
    })
}
</script>

<template>
    <Head title="Kelola Klinik" />
    <AppLayout>
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Kelola Klinik</h1>
                <p class="text-sm text-slate-500 mt-0.5">Kelola data lokasi klinik yang terdaftar</p>
            </div>
            <button @click="openCreate" class="btn btn-primary inline-flex items-center gap-2" id="btn-add-clinic">
                <Plus class="w-4 h-4" />
                Tambah Klinik
            </button>
        </div>

        <!-- Filters -->
        <div class="card p-4 mb-6">
            <div class="relative">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari nama klinik..."
                    class="form-input pl-10 w-full sm:w-80"
                    id="search-clinic"
                />
            </div>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Klinik</th>
                            <th>Alamat</th>
                            <th>Telepon</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="clinic in clinics.data" :key="clinic.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="p-2 rounded-lg bg-primary-light">
                                        <Building2 class="w-4 h-4 text-primary" />
                                    </div>
                                    <span class="font-semibold text-slate-800">{{ clinic.name }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-1.5 text-slate-500">
                                    <MapPin class="w-3.5 h-3.5 shrink-0" />
                                    <span class="truncate max-w-[200px]">{{ clinic.address || '-' }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-1.5 text-slate-500">
                                    <Phone class="w-3.5 h-3.5 shrink-0" />
                                    {{ clinic.phone || '-' }}
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-1.5 text-slate-500">
                                    <Mail class="w-3.5 h-3.5 shrink-0" />
                                    {{ clinic.email || '-' }}
                                </div>
                            </td>
                            <td>
                                <span :class="clinic.is_active ? 'badge badge-active' : 'badge badge-inactive'">
                                    {{ clinic.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button @click="openEdit(clinic)" class="p-2 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit">
                                        <Pencil class="w-4 h-4" />
                                    </button>
                                    <button @click="confirmDelete(clinic)" class="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!clinics.data?.length">
                            <td colspan="6" class="text-center py-8 text-slate-400">
                                <Building2 class="w-10 h-10 mx-auto mb-2 opacity-30" />
                                <p>Belum ada data klinik</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4">
                <AppPagination :links="clinics.links" :from="clinics.from" :to="clinics.to" :total="clinics.total" />
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <AppModal :show="showFormModal" :title="editingClinic ? 'Edit Klinik' : 'Tambah Klinik'" @close="showFormModal = false">
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="form-label">Nama Klinik <span class="text-danger">*</span></label>
                    <input v-model="form.name" type="text" class="form-input w-full" placeholder="Masukkan nama klinik" />
                    <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label class="form-label">Alamat</label>
                    <textarea v-model="form.address" class="form-input w-full" rows="3" placeholder="Alamat lengkap klinik"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Telepon</label>
                        <input v-model="form.phone" type="text" class="form-input w-full" placeholder="021-xxxxxxx" />
                    </div>
                    <div>
                        <label class="form-label">Email</label>
                        <input v-model="form.email" type="email" class="form-input w-full" placeholder="email@klinik.id" />
                        <p v-if="form.errors.email" class="form-error">{{ form.errors.email }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <input v-model="form.is_active" type="checkbox" id="clinic-active" class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/50" />
                    <label for="clinic-active" class="text-sm text-slate-700">Klinik aktif</label>
                </div>
            </form>
            <template #footer>
                <button @click="showFormModal = false" class="btn btn-secondary">Batal</button>
                <button @click="submit" :disabled="form.processing" class="btn btn-primary">
                    <span v-if="form.processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span v-else>{{ editingClinic ? 'Simpan Perubahan' : 'Tambah Klinik' }}</span>
                </button>
            </template>
        </AppModal>

        <!-- Delete Confirm -->
        <DeleteConfirmModal
            :show="showDeleteModal"
            :message="`Apakah Anda yakin ingin menghapus klinik '${editingClinic?.name}'?`"
            @close="showDeleteModal = false"
            @confirm="deleteClinic"
        />
    </AppLayout>
</template>
