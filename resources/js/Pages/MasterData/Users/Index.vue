<script setup>
import { ref, watch } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import DeleteConfirmModal from '@/Components/UI/DeleteConfirmModal.vue'
import { Plus, Search, Pencil, Trash2, UserCog, Filter, Building2, ShieldCheck } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({ users: Object, clinics: Array, filters: Object, roles: Array })

const search = ref(props.filters?.search || '')
const filterRole = ref(props.filters?.role || '')
const filterClinic = ref(props.filters?.clinic_id || '')
const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editingUser = ref(null)

const form = useForm({
    name: '', email: '', password: '', role: 'admin',
    clinic_id: '', phone: '', is_active: true,
})

const applyFilters = debounce(() => {
    router.get(route('master.users.index'), {
        search: search.value || undefined,
        role: filterRole.value || undefined,
        clinic_id: filterClinic.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}, 300)

watch([search, filterRole, filterClinic], applyFilters)

const openCreate = () => {
    editingUser.value = null
    form.reset()
    form.clearErrors()
    showFormModal.value = true
}

const openEdit = (user) => {
    editingUser.value = user
    form.name = user.name
    form.email = user.email
    form.password = ''
    form.role = user.role
    form.clinic_id = user.clinic_id || ''
    form.phone = user.phone || ''
    form.is_active = user.is_active
    form.clearErrors()
    showFormModal.value = true
}

const submit = () => {
    const options = { onSuccess: () => { showFormModal.value = false; if (!editingUser.value) form.reset() } }
    if (editingUser.value) {
        form.put(route('master.users.update', editingUser.value.id), options)
    } else {
        form.post(route('master.users.store'), options)
    }
}

const confirmDelete = (user) => { editingUser.value = user; showDeleteModal.value = true }
const deleteUser = () => {
    router.delete(route('master.users.destroy', editingUser.value.id), {
        onSuccess: () => { showDeleteModal.value = false }
    })
}

const roleColor = (role) => {
    return {
        super_admin: 'bg-purple-50 text-purple-700 border-purple-200',
        manager: 'bg-blue-50 text-blue-700 border-blue-200',
        admin: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        doctor: 'bg-amber-50 text-amber-700 border-amber-200',
        pharmacist: 'bg-cyan-50 text-cyan-700 border-cyan-200',
    }[role] || 'bg-slate-50 text-slate-700'
}

const roleLabel = (role) => {
    return { super_admin: 'Super Admin', manager: 'Manajer', admin: 'Admin', doctor: 'Dokter', pharmacist: 'Apoteker' }[role] || role
}
</script>

<template>
    <Head title="Kelola Pengguna" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Kelola Pengguna</h1>
                <p class="text-sm text-slate-500 mt-0.5">Kelola akun pengguna dan hak akses sistem</p>
            </div>
            <button @click="openCreate" class="btn btn-primary inline-flex items-center gap-2">
                <Plus class="w-4 h-4" /> Tambah Pengguna
            </button>
        </div>

        <!-- Filters -->
        <div class="card p-4 mb-6">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <input v-model="search" type="text" placeholder="Cari nama atau email..." class="form-input pl-10 w-full" />
                </div>
                <select v-model="filterRole" class="form-input w-full sm:w-40">
                    <option value="">Semua Role</option>
                    <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                </select>
                <select v-model="filterClinic" class="form-input w-full sm:w-48">
                    <option value="">Semua Klinik</option>
                    <option v-for="c in clinics" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Klinik</th>
                            <th>Telepon</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="user in users.data" :key="user.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-primary to-blue-400 flex items-center justify-center text-white text-xs font-bold shrink-0">
                                        {{ user.name.charAt(0) }}
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-800">{{ user.name }}</p>
                                        <p class="text-xs text-slate-400">{{ user.email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border" :class="roleColor(user.role)">
                                    <ShieldCheck class="w-3 h-3" />
                                    {{ roleLabel(user.role) }}
                                </span>
                            </td>
                            <td>
                                <div v-if="user.clinic" class="flex items-center gap-1.5 text-slate-600">
                                    <Building2 class="w-3.5 h-3.5" />
                                    {{ user.clinic.name }}
                                </div>
                                <span v-else class="text-slate-400 text-xs">Global</span>
                            </td>
                            <td class="text-slate-500">{{ user.phone || '-' }}</td>
                            <td>
                                <span :class="user.is_active ? 'badge badge-active' : 'badge badge-inactive'">
                                    {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button @click="openEdit(user)" class="p-2 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors"><Pencil class="w-4 h-4" /></button>
                                    <button @click="confirmDelete(user)" class="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors"><Trash2 class="w-4 h-4" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!users.data?.length">
                            <td colspan="6" class="text-center py-8 text-slate-400">
                                <UserCog class="w-10 h-10 mx-auto mb-2 opacity-30" />
                                <p>Belum ada data pengguna</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4"><AppPagination :links="users.links" :from="users.from" :to="users.to" :total="users.total" /></div>
        </div>

        <!-- Form Modal -->
        <AppModal :show="showFormModal" :title="editingUser ? 'Edit Pengguna' : 'Tambah Pengguna'" max-width="xl" @close="showFormModal = false">
            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input v-model="form.name" type="text" class="form-input w-full" placeholder="Nama lengkap" />
                        <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input v-model="form.email" type="email" class="form-input w-full" placeholder="email@contoh.id" />
                        <p v-if="form.errors.email" class="form-error">{{ form.errors.email }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Password {{ editingUser ? '(kosongkan jika tidak diubah)' : '' }} <span v-if="!editingUser" class="text-danger">*</span></label>
                        <input v-model="form.password" type="password" class="form-input w-full" placeholder="Min. 8 karakter" />
                        <p v-if="form.errors.password" class="form-error">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select v-model="form.role" class="form-input w-full">
                            <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Klinik</label>
                        <select v-model="form.clinic_id" class="form-input w-full">
                            <option value="">-- Akses Global --</option>
                            <option v-for="c in clinics" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <p class="text-xs text-slate-400 mt-1">Kosongkan untuk Super Admin/Manajer</p>
                    </div>
                    <div>
                        <label class="form-label">Telepon</label>
                        <input v-model="form.phone" type="text" class="form-input w-full" placeholder="08xxxxxxxxx" />
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <input v-model="form.is_active" type="checkbox" id="user-active" class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/50" />
                    <label for="user-active" class="text-sm text-slate-700">Akun aktif</label>
                </div>
            </form>
            <template #footer>
                <button @click="showFormModal = false" class="btn btn-secondary">Batal</button>
                <button @click="submit" :disabled="form.processing" class="btn btn-primary">
                    <span v-if="form.processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span v-else>{{ editingUser ? 'Simpan Perubahan' : 'Tambah Pengguna' }}</span>
                </button>
            </template>
        </AppModal>

        <DeleteConfirmModal :show="showDeleteModal" :message="`Hapus pengguna '${editingUser?.name}'?`" @close="showDeleteModal = false" @confirm="deleteUser" />
    </AppLayout>
</template>
