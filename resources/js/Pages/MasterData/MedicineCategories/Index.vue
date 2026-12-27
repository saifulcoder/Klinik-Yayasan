<script setup>
import { ref, watch } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import DeleteConfirmModal from '@/Components/UI/DeleteConfirmModal.vue'
import { Plus, Search, Pencil, Trash2, FolderOpen, Pill } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({ categories: Object, filters: Object })

const search = ref(props.filters?.search || '')
const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editing = ref(null)

const form = useForm({ name: '', description: '' })

watch(search, debounce((val) => {
    router.get(route('master.medicine-categories.index'), { search: val || undefined }, { preserveState: true, preserveScroll: true, replace: true })
}, 300))

const openCreate = () => { editing.value = null; form.reset(); form.clearErrors(); showFormModal.value = true }
const openEdit = (cat) => {
    editing.value = cat; form.name = cat.name; form.description = cat.description || ''; form.clearErrors(); showFormModal.value = true
}

const submit = () => {
    const opts = { onSuccess: () => { showFormModal.value = false; if (!editing.value) form.reset() } }
    if (editing.value) form.put(route('master.medicine-categories.update', editing.value.id), opts)
    else form.post(route('master.medicine-categories.store'), opts)
}

const confirmDelete = (cat) => { editing.value = cat; showDeleteModal.value = true }
const doDelete = () => { router.delete(route('master.medicine-categories.destroy', editing.value.id), { onSuccess: () => { showDeleteModal.value = false } }) }
</script>

<template>
    <Head title="Kategori Obat" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Kategori Obat</h1>
                <p class="text-sm text-slate-500 mt-0.5">Kelola kategori untuk pengelompokan obat</p>
            </div>
            <button @click="openCreate" class="btn btn-primary inline-flex items-center gap-2">
                <Plus class="w-4 h-4" /> Tambah Kategori
            </button>
        </div>

        <div class="card p-4 mb-6">
            <div class="relative">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                <input v-model="search" type="text" placeholder="Cari kategori..." class="form-input pl-10 w-full sm:w-80" />
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th>Jumlah Obat</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="cat in categories.data" :key="cat.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="p-2 rounded-lg bg-emerald-50"><FolderOpen class="w-4 h-4 text-emerald-600" /></div>
                                    <span class="font-semibold text-slate-800">{{ cat.name }}</span>
                                </div>
                            </td>
                            <td class="text-slate-500 max-w-xs truncate">{{ cat.description || '-' }}</td>
                            <td>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold">
                                    <Pill class="w-3 h-3" /> {{ cat.medicines_count }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button @click="openEdit(cat)" class="p-2 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors"><Pencil class="w-4 h-4" /></button>
                                    <button @click="confirmDelete(cat)" class="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors"><Trash2 class="w-4 h-4" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!categories.data?.length">
                            <td colspan="4" class="text-center py-8 text-slate-400">
                                <FolderOpen class="w-10 h-10 mx-auto mb-2 opacity-30" /><p>Belum ada kategori obat</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4"><AppPagination :links="categories.links" :from="categories.from" :to="categories.to" :total="categories.total" /></div>
        </div>

        <AppModal :show="showFormModal" :title="editing ? 'Edit Kategori' : 'Tambah Kategori'" max-width="md" @close="showFormModal = false">
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                    <input v-model="form.name" type="text" class="form-input w-full" placeholder="Contoh: Antibiotik" />
                    <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label class="form-label">Deskripsi</label>
                    <textarea v-model="form.description" class="form-input w-full" rows="3" placeholder="Deskripsi singkat"></textarea>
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

        <DeleteConfirmModal :show="showDeleteModal" :message="`Hapus kategori '${editing?.name}'? Kategori dengan obat terdaftar tidak dapat dihapus.`" @close="showDeleteModal = false" @confirm="doDelete" />
    </AppLayout>
</template>
