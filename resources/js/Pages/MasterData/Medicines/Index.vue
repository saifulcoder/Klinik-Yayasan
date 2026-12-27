<script setup>
import { ref, watch, computed } from 'vue'
import { Head, useForm, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import DeleteConfirmModal from '@/Components/UI/DeleteConfirmModal.vue'
import { Plus, Search, Pencil, Trash2, Pill } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({ medicines: Object, categories: Array, filters: Object, forms: Array })

const isManager = computed(() => usePage().props.auth?.user?.role === 'manager')

const search = ref(props.filters?.search || '')
const filterCategory = ref(props.filters?.category_id || '')
const filterForm = ref(props.filters?.form || '')
const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editing = ref(null)

const form = useForm({
    name: '', generic_name: '', category_id: '', form: 'tablet',
    strength: '', unit: '', description: '', is_active: true,
})

const applyFilters = debounce(() => {
    router.get(route('master.medicines.index'), {
        search: search.value || undefined,
        category_id: filterCategory.value || undefined,
        form: filterForm.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}, 300)

watch([search, filterCategory, filterForm], applyFilters)

const openCreate = () => { editing.value = null; form.reset(); form.form = 'tablet'; form.is_active = true; form.clearErrors(); showFormModal.value = true }
const openEdit = (m) => {
    editing.value = m
    form.name = m.name; form.generic_name = m.generic_name || ''; form.category_id = m.category_id || ''
    form.form = m.form; form.strength = m.strength || ''; form.unit = m.unit || ''
    form.description = m.description || ''; form.is_active = m.is_active
    form.clearErrors(); showFormModal.value = true
}

const submit = () => {
    const opts = { onSuccess: () => { showFormModal.value = false; if (!editing.value) form.reset() } }
    if (editing.value) form.put(route('master.medicines.update', editing.value.id), opts)
    else form.post(route('master.medicines.store'), opts)
}

const confirmDelete = (m) => { editing.value = m; showDeleteModal.value = true }
const doDelete = () => { router.delete(route('master.medicines.destroy', editing.value.id), { onSuccess: () => { showDeleteModal.value = false } }) }

const formColor = (f) => ({
    tablet: 'bg-blue-50 text-blue-700', kapsul: 'bg-purple-50 text-purple-700',
    sirup: 'bg-amber-50 text-amber-700', salep: 'bg-emerald-50 text-emerald-700',
    injeksi: 'bg-red-50 text-red-700', tetes: 'bg-cyan-50 text-cyan-700',
    lainnya: 'bg-slate-50 text-slate-700',
}[f] || 'bg-slate-50 text-slate-700')
</script>

<template>
    <Head title="Kelola Obat" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Kelola Obat</h1>
                <p class="text-sm text-slate-500 mt-0.5">Kelola master data obat dan farmasi</p>
            </div>
            <button v-if="!isManager" @click="openCreate" class="btn btn-primary inline-flex items-center gap-2">
                <Plus class="w-4 h-4" /> Tambah Obat
            </button>
        </div>

        <div class="card p-4 mb-6">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <input v-model="search" type="text" placeholder="Cari nama obat..." class="form-input pl-10 w-full" />
                </div>
                <select v-model="filterCategory" class="form-input w-full sm:w-48">
                    <option value="">Semua Kategori</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <select v-model="filterForm" class="form-input w-full sm:w-36">
                    <option value="">Semua Bentuk</option>
                    <option v-for="f in forms" :key="f.value" :value="f.value">{{ f.label }}</option>
                </select>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Obat</th>
                            <th>Nama Generik</th>
                            <th>Kategori</th>
                            <th>Bentuk</th>
                            <th>Kekuatan</th>
                            <th>Satuan</th>
                            <th>Status</th>
                            <th v-if="!isManager" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="med in medicines.data" :key="med.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="p-2 rounded-lg bg-cyan-50"><Pill class="w-4 h-4 text-cyan-600" /></div>
                                    <span class="font-semibold text-slate-800">{{ med.name }}</span>
                                </div>
                            </td>
                            <td class="text-slate-500">{{ med.generic_name || '-' }}</td>
                            <td class="text-slate-600">{{ med.category?.name || '-' }}</td>
                            <td>
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold capitalize" :class="formColor(med.form)">{{ med.form }}</span>
                            </td>
                            <td class="text-slate-500">{{ med.strength || '-' }}</td>
                            <td class="text-slate-500">{{ med.unit || '-' }}</td>
                            <td>
                                <span :class="med.is_active ? 'badge badge-active' : 'badge badge-inactive'">{{ med.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td v-if="!isManager" class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button @click="openEdit(med)" class="p-2 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors"><Pencil class="w-4 h-4" /></button>
                                    <button @click="confirmDelete(med)" class="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors"><Trash2 class="w-4 h-4" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!medicines.data?.length">
                            <td colspan="8" class="text-center py-8 text-slate-400">
                                <Pill class="w-10 h-10 mx-auto mb-2 opacity-30" /><p>Belum ada data obat</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4"><AppPagination :links="medicines.links" :from="medicines.from" :to="medicines.to" :total="medicines.total" /></div>
        </div>

        <AppModal :show="showFormModal" :title="editing ? 'Edit Obat' : 'Tambah Obat'" max-width="xl" @close="showFormModal = false">
            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Nama Obat <span class="text-danger">*</span></label>
                        <input v-model="form.name" type="text" class="form-input w-full" placeholder="Nama dagang" />
                        <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="form-label">Nama Generik</label>
                        <input v-model="form.generic_name" type="text" class="form-input w-full" placeholder="Nama generik" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label">Kategori</label>
                        <select v-model="form.category_id" class="form-input w-full">
                            <option value="">-- Pilih --</option>
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Bentuk <span class="text-danger">*</span></label>
                        <select v-model="form.form" class="form-input w-full">
                            <option v-for="f in forms" :key="f.value" :value="f.value">{{ f.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Satuan</label>
                        <input v-model="form.unit" type="text" class="form-input w-full" placeholder="tablet, ml, tube" />
                    </div>
                </div>
                <div>
                    <label class="form-label">Kekuatan/Dosis</label>
                    <input v-model="form.strength" type="text" class="form-input w-full" placeholder="500mg, 10ml" />
                </div>
                <div>
                    <label class="form-label">Deskripsi</label>
                    <textarea v-model="form.description" class="form-input w-full" rows="2" placeholder="Keterangan tambahan"></textarea>
                </div>
                <div class="flex items-center gap-2">
                    <input v-model="form.is_active" type="checkbox" id="med-active" class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/50" />
                    <label for="med-active" class="text-sm text-slate-700">Obat aktif</label>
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

        <DeleteConfirmModal :show="showDeleteModal" :message="`Hapus obat '${editing?.name}'?`" @close="showDeleteModal = false" @confirm="doDelete" />
    </AppLayout>
</template>
