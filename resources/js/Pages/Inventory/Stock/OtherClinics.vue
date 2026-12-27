<script setup>
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import { Search, Building2, Package, Eye, Info } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({
    medicines: Object,
    clinics: Array,
    filters: Object,
})

const search = ref(props.filters?.search || '')

watch(search, debounce((val) => {
    router.get(route('inventory.other-clinics.index'), { search: val }, { preserveState: true, replace: true })
}, 300))

const getStockForClinic = (medicine, clinicId) => {
    // Collect all stocks for the medicine in that clinic
    const stocks = medicine.stocks.filter(s => s.clinic_id === clinicId)
    return stocks.reduce((acc, current) => acc + current.quantity, 0)
}
</script>

<template>
    <Head title="Stok Klinik Lain" />
    <AppLayout>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                <Building2 class="w-6 h-6 text-primary" /> Stok Klinik Lain
            </h1>
            <p class="text-sm text-slate-500 mt-1">Lihat ketersediaan obat di cabang klinik lainnya</p>
        </div>

        <div class="card p-4 mb-6">
            <div class="relative w-full sm:w-96">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                <input v-model="search" type="text" placeholder="Cari nama obat..." class="form-input pl-10 w-full" />
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th rowspan="2">Obat</th>
                            <th :colspan="clinics.length" class="text-center border-b font-bold bg-slate-50/50">Stok di Klinik</th>
                        </tr>
                        <tr>
                            <th v-for="clinic in clinics" :key="clinic.id" class="text-center text-xs">
                                {{ clinic.name }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="med in medicines.data" :key="med.id">
                            <td>
                                <p class="font-bold text-slate-800">{{ med.name }}</p>
                                <p class="text-xs text-slate-500">{{ med.generic_name }} &bull; {{ med.form }}</p>
                            </td>
                            <td v-for="clinic in clinics" :key="clinic.id" class="text-center font-mono">
                                <span 
                                    class="px-2 py-1 rounded text-sm"
                                    :class="getStockForClinic(med, clinic.id) > 0 ? 'text-emerald-700 font-bold' : 'text-slate-300'"
                                >
                                    {{ getStockForClinic(med, clinic.id) }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!medicines.data.length">
                            <td :colspan="clinics.length + 1" class="text-center py-12 text-slate-400">
                                <Package class="w-12 h-12 mx-auto mb-3 opacity-20" />
                                <p>Obat tidak ditemukan</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4 border-t">
                <AppPagination :links="medicines.links" />
            </div>
        </div>

        <div class="mt-6 bg-blue-50 border border-blue-100 p-4 rounded-xl flex gap-3">
            <Info class="w-5 h-5 text-blue-500 shrink-0" />
            <p class="text-sm text-blue-700">
                Data ini menunjukkan total stok dari semua batch yang ada di masing-masing klinik. Gunakan informasi ini jika Anda perlu melakukan transfer antar unit (TAO).
            </p>
        </div>
    </AppLayout>
</template>
