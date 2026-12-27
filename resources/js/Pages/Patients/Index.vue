<script setup>
import { ref, watch, computed } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import DeleteConfirmModal from '@/Components/UI/DeleteConfirmModal.vue'
import PatientAddModal from '@/Components/Patients/PatientAddModal.vue'
import { Plus, Search, Pencil, Trash2, Users, FileText, Calendar, Phone } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({
    patients: Object,
    filters: Object
})

const isManager = computed(() => usePage().props.auth?.user?.role === 'manager')

const search = ref(props.filters?.search || '')
const filterType = ref(props.filters?.type || '')
const showDeleteModal = ref(false)
const showAddModal = ref(false)
const patientToDelete = ref(null)

const applyFilters = debounce(() => {
    router.get(route('patients.index'), {
        search: search.value || undefined,
        type: filterType.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}, 300)

watch([search, filterType], applyFilters)

const confirmDelete = (patient) => {
    patientToDelete.value = patient
    showDeleteModal.value = true
}

const deletePatient = () => {
    router.delete(route('patients.destroy', patientToDelete.value.id), {
        onSuccess: () => { showDeleteModal.value = false }
    })
}

const formatDate = (dateString) => {
    if (!dateString) return '-'
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric', month: 'short', day: 'numeric'
    })
}

const getPatientTypeLabel = (type) => {
    return {
        umum: 'Umum',
        santri: 'Santri',
        karyawan: 'Karyawan',
    }[type] || type
}

const getPatientTypeBadge = (type) => {
    return {
        umum: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        santri: 'bg-blue-50 text-blue-700 border-blue-200',
        karyawan: 'bg-purple-50 text-purple-700 border-purple-200',
    }[type] || 'bg-slate-50 text-slate-700 border-slate-200'
}
</script>

<template>
    <Head title="Daftar Pasien" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Daftar Pasien Umum</h1>
                <p class="text-sm text-slate-500 mt-0.5">Kelola data rekam medis pasien umum klinik</p>
            </div>
            <button v-if="!isManager" @click="showAddModal = true" class="btn btn-primary inline-flex items-center gap-2">
                <Plus class="w-4 h-4" /> Pasien Baru
            </button>
        </div>

        <!-- Filters -->
        <div class="card p-4 mb-6">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <input v-model="search" type="text" placeholder="Cari nama, No. RM, atau NIK..." class="form-input pl-10 w-full" />
                </div>
                <select v-model="filterType" class="form-input w-full sm:w-48">
                    <option value="">Semua Tipe Pasien</option>
                    <option value="umum">Umum</option>
                    <option value="santri">Santri</option>
                    <option value="karyawan">Karyawan</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th>No. RM</th>
                            <th>Tipe</th>
                            <th>L/P</th>
                            <th>Info Kontak</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="patient in patients.data" :key="patient.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-primary to-blue-400 flex items-center justify-center text-white text-xs font-bold shrink-0">
                                        {{ patient.name.charAt(0) }}
                                    </div>
                                    <div>
                                        <Link :href="route('patients.edit', patient.id)" class="font-semibold text-slate-800 hover:text-primary transition-colors cursor-pointer">
                                            {{ patient.name }}
                                        </Link>
                                        <p class="text-xs text-slate-400 flex items-center gap-1 mt-0.5">
                                            <Calendar class="w-3 h-3" />
                                            {{ formatDate(patient.date_of_birth) }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="font-mono text-xs font-semibold text-slate-600 bg-slate-100 px-2 py-1 rounded">
                                    {{ patient.medical_record_number }}
                                </span>
                            </td>
                            <td>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold border" :class="getPatientTypeBadge(patient.patient_type)">
                                    {{ getPatientTypeLabel(patient.patient_type) }}
                                </span>
                            </td>
                            <td>
                                <span class="text-slate-600 font-medium">
                                    {{ patient.gender === 'L' ? 'Laki-laki' : (patient.gender === 'P' ? 'Perempuan' : '-') }}
                                </span>
                            </td>
                            <td>
                                <div class="flex flex-col gap-1 text-sm text-slate-600">
                                    <div v-if="patient.phone" class="flex items-center gap-1.5 text-xs">
                                        <Phone class="w-3 h-3" /> {{ patient.phone }}
                                    </div>
                                    <div v-else class="text-xs text-slate-400">-</div>
                                </div>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <Link :href="route('patients.edit', patient.id)" class="p-2 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit">
                                        <Pencil class="w-4 h-4" />
                                    </Link>
                                    <button @click="confirmDelete(patient)" class="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!patients.data?.length">
                            <td colspan="6" class="text-center py-8 text-slate-400">
                                <Users class="w-10 h-10 mx-auto mb-2 opacity-30" />
                                <p>Belum ada data pasien</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4">
                <AppPagination :links="patients.links" :from="patients.from" :to="patients.to" :total="patients.total" />
            </div>
        </div>

        <DeleteConfirmModal
            :show="showDeleteModal"
            :message="`Hapus data pasien '${patientToDelete?.name}'? Riwayat rekam medis mungkin akan terpengaruh.`"
            @close="showDeleteModal = false"
            @confirm="deletePatient"
        />

        <PatientAddModal
            :show="showAddModal"
            @close="showAddModal = false"
        />
    </AppLayout>
</template>
