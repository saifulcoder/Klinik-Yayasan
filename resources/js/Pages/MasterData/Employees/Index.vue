<script setup>
import { ref, watch, computed } from 'vue'
import { Head, useForm, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import DeleteConfirmModal from '@/Components/UI/DeleteConfirmModal.vue'
import { Plus, Search, Pencil, Trash2, Users, Briefcase } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({ employees: Object, departments: Array, filters: Object })

const isManager = computed(() => usePage().props.auth?.user?.role === 'manager')

const search = ref(props.filters?.search || '')
const filterDepartment = ref(props.filters?.department || '')
const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editing = ref(null)

const form = useForm({
    name: '', nik: '', date_of_birth: '', gender: '', blood_type: '',
    phone: '', address: '',
    employee_id: '', position: '', department: '', join_date: '',
})

const applyFilters = debounce(() => {
    router.get(route('master.employees.index'), {
        search: search.value || undefined,
        department: filterDepartment.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}, 300)

watch([search, filterDepartment], applyFilters)

const openCreate = () => { editing.value = null; form.reset(); form.clearErrors(); showFormModal.value = true }
const openEdit = (emp) => {
    editing.value = emp
    form.name = emp.name; form.nik = emp.nik || ''; form.date_of_birth = emp.date_of_birth || ''
    form.gender = emp.gender || ''; form.blood_type = emp.blood_type || ''
    form.phone = emp.phone || ''; form.address = emp.address || ''
    const detail = emp.employee_detail || {}
    form.employee_id = detail.employee_id || ''; form.position = detail.position || ''
    form.department = detail.department || ''; form.join_date = detail.join_date || ''
    form.clearErrors(); showFormModal.value = true
}

const submit = () => {
    const opts = { onSuccess: () => { showFormModal.value = false; if (!editing.value) form.reset() } }
    if (editing.value) form.put(route('master.employees.update', editing.value.id), opts)
    else form.post(route('master.employees.store'), opts)
}

const confirmDelete = (e) => { editing.value = e; showDeleteModal.value = true }
const doDelete = () => { router.delete(route('master.employees.destroy', editing.value.id), { onSuccess: () => { showDeleteModal.value = false } }) }
</script>

<template>
    <Head title="Kelola Karyawan" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Kelola Karyawan</h1>
                <p class="text-sm text-slate-500 mt-0.5">Data karyawan pesantren untuk program MCU dan layanan kesehatan</p>
            </div>
            <button v-if="!isManager" @click="openCreate" class="btn btn-primary inline-flex items-center gap-2">
                <Plus class="w-4 h-4" /> Tambah Karyawan
            </button>
        </div>

        <div class="card p-4 mb-6">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <input v-model="search" type="text" placeholder="Cari nama, NIK, atau ID karyawan..." class="form-input pl-10 w-full" />
                </div>
                <select v-model="filterDepartment" class="form-input w-full sm:w-48">
                    <option value="">Semua Departemen</option>
                    <option v-for="d in departments" :key="d" :value="d">{{ d }}</option>
                </select>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>No. RM</th>
                            <th>ID Karyawan</th>
                            <th>Jabatan</th>
                            <th>Departemen</th>
                            <th>No. HP</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="emp in employees.data" :key="emp.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="p-2 rounded-lg bg-indigo-50"><Users class="w-4 h-4 text-indigo-600" /></div>
                                    <div>
                                        <p class="font-semibold text-slate-800">{{ emp.name }}</p>
                                        <p class="text-xs text-slate-400">{{ emp.gender === 'L' ? 'Laki-laki' : emp.gender === 'P' ? 'Perempuan' : '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="font-mono text-xs text-slate-500">{{ emp.medical_record_number }}</td>
                            <td class="text-slate-600">{{ emp.employee_detail?.employee_id || '-' }}</td>
                            <td class="text-slate-600">{{ emp.employee_detail?.position || '-' }}</td>
                            <td>
                                <span v-if="emp.employee_detail?.department" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium">
                                    <Briefcase class="w-3 h-3" /> {{ emp.employee_detail.department }}
                                </span>
                                <span v-else class="text-slate-400 text-xs">-</span>
                            </td>
                            <td class="text-slate-500">{{ emp.phone || '-' }}</td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button @click="openEdit(emp)" class="p-2 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors"><Pencil class="w-4 h-4" /></button>
                                    <button @click="confirmDelete(emp)" class="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors"><Trash2 class="w-4 h-4" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!employees.data?.length">
                            <td colspan="7" class="text-center py-8 text-slate-400">
                                <Users class="w-10 h-10 mx-auto mb-2 opacity-30" /><p>Belum ada data karyawan</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4"><AppPagination :links="employees.links" :from="employees.from" :to="employees.to" :total="employees.total" /></div>
        </div>

        <AppModal :show="showFormModal" :title="editing ? 'Edit Karyawan' : 'Tambah Karyawan'" max-width="2xl" @close="showFormModal = false">
            <form @submit.prevent="submit" class="space-y-5">
                <h4 class="text-sm font-semibold text-slate-700 border-b pb-2">Data Pribadi</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input v-model="form.name" type="text" class="form-input w-full" placeholder="Nama lengkap" />
                        <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="form-label">NIK</label>
                        <input v-model="form.nik" type="text" class="form-input w-full" placeholder="16 digit NIK" maxlength="20" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label">Tanggal Lahir</label>
                        <input v-model="form.date_of_birth" type="date" class="form-input w-full" />
                    </div>
                    <div>
                        <label class="form-label">Jenis Kelamin</label>
                        <select v-model="form.gender" class="form-input w-full">
                            <option value="">-- Pilih --</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Golongan Darah</label>
                        <select v-model="form.blood_type" class="form-input w-full">
                            <option value="">-- Pilih --</option>
                            <option v-for="bt in ['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']" :key="bt" :value="bt">{{ bt }}</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">No. HP</label>
                        <input v-model="form.phone" type="text" class="form-input w-full" placeholder="08xxxxxxxxx" />
                    </div>
                    <div>
                        <label class="form-label">Alamat</label>
                        <input v-model="form.address" type="text" class="form-input w-full" placeholder="Alamat tinggal" />
                    </div>
                </div>

                <h4 class="text-sm font-semibold text-slate-700 border-b pb-2 pt-2">Data Kepegawaian</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">ID Karyawan</label>
                        <input v-model="form.employee_id" type="text" class="form-input w-full" placeholder="KRY-001" />
                    </div>
                    <div>
                        <label class="form-label">Jabatan</label>
                        <input v-model="form.position" type="text" class="form-input w-full" placeholder="Guru, Staff, dll" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Departemen</label>
                        <input v-model="form.department" type="text" class="form-input w-full" placeholder="Pendidikan, Administrasi, dll" />
                    </div>
                    <div>
                        <label class="form-label">Tanggal Bergabung</label>
                        <input v-model="form.join_date" type="date" class="form-input w-full" />
                    </div>
                </div>
            </form>
            <template #footer>
                <button @click="showFormModal = false" class="btn btn-secondary">Batal</button>
                <button @click="submit" :disabled="form.processing" class="btn btn-primary">
                    <span v-if="form.processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span v-else>{{ editing ? 'Simpan' : 'Tambah' }}</span>
                </button>
            </template>
        </AppModal>

        <DeleteConfirmModal :show="showDeleteModal" :message="`Hapus karyawan '${editing?.name}'?`" @close="showDeleteModal = false" @confirm="doDelete" />
    </AppLayout>
</template>
