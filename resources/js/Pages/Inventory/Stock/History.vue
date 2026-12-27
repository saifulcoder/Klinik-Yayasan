<script setup>
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import { 
    History, Search, Filter, ArrowLeft, ArrowUpCircle, ArrowDownCircle, 
    RefreshCw, Trash2, User
} from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({
    history: Object,
    filters: Object
})

const search = ref(props.filters?.search || '')
const filterType = ref(props.filters?.type || '')

const applyFilters = debounce(() => {
    router.get(route('inventory.stocks.history'), {
        search: search.value || undefined,
        type: filterType.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}, 300)

watch([search, filterType], applyFilters)

const getTypeLabel = (type) => {
    return {
        'in': 'Barang Masuk',
        'out': 'Pemberian Obat',
        'adjustment': 'Penyesuaian (Opname)',
        'expired_disposal': 'Pemusnahan ED',
    }[type] || type
}

const getTypeBadge = (type) => {
    return {
        'in': 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'out': 'bg-blue-50 text-blue-700 border-blue-200',
        'adjustment': 'bg-amber-50 text-amber-700 border-amber-200',
        'expired_disposal': 'bg-rose-50 text-rose-700 border-rose-200',
    }[type] || 'bg-slate-50 text-slate-700 border-slate-200'
}

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric', month: 'short', day: 'numeric',
        hour: '2-digit', minute: '2-digit'
    })
}
</script>

<template>
    <Head title="Riwayat Stok Obat" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div class="flex items-center gap-4">
                <Link :href="route('inventory.stocks.index')" class="p-2 -ml-2 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Riwayat Mutasi Stok</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Pantau arus masuk dan keluar obat di klinik</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card p-4 mb-6">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <input v-model="search" type="text" placeholder="Cari nama obat..." class="form-input pl-10 w-full" />
                </div>
                <select v-model="filterType" class="form-input w-full sm:w-48">
                    <option value="">Semua Tipe</option>
                    <option value="in">Barang Masuk</option>
                    <option value="out">Pengeluaran (Resep)</option>
                    <option value="adjustment">Penyesuaian (Opname)</option>
                    <option value="expired_disposal">Pemusnahan ED</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Obat</th>
                            <th>Tipe Mutasi</th>
                            <th class="text-center">Perubahan</th>
                            <th class="text-center">Stok Akhir</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="log in history.data" :key="log.id">
                            <td class="whitespace-nowrap">
                                <span class="text-xs font-medium text-slate-500">{{ formatDate(log.created_at) }}</span>
                            </td>
                            <td>
                                <p class="font-semibold text-slate-800 text-sm">{{ log.medicine_stock?.medicine?.name }}</p>
                                <p class="text-[10px] text-slate-400 font-mono">Batch: {{ log.medicine_stock?.batch_number || '-' }}</p>
                            </td>
                            <td>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase border" :class="getTypeBadge(log.type)">
                                    {{ getTypeLabel(log.type) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="font-bold flex items-center justify-center gap-1" :class="log.quantity_change > 0 ? 'text-emerald-600' : 'text-rose-600'">
                                    <ArrowUpCircle v-if="log.quantity_change > 0" class="w-3 h-3" />
                                    <ArrowDownCircle v-else class="w-3 h-3" />
                                    {{ log.quantity_change > 0 ? '+' : '' }}{{ log.quantity_change }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="font-mono text-xs font-bold text-slate-600 bg-slate-100 px-2 py-1 rounded">
                                    {{ log.quantity_after }}
                                </span>
                            </td>
                            <td>
                                <p class="text-xs text-slate-600 max-w-xs truncate" :title="log.notes">{{ log.notes || '-' }}</p>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-slate-200 flex items-center justify-center text-[10px] font-bold text-slate-600">
                                        {{ log.user?.name?.charAt(0) }}
                                    </div>
                                    <span class="text-xs text-slate-600 truncate max-w-[100px]">{{ log.user?.name }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!history.data.length">
                            <td colspan="7" class="text-center py-12 text-slate-400">
                                <History class="w-12 h-12 mx-auto mb-3 opacity-30" />
                                <p>Tidak ada riwayat mutasi ditemukan</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4">
                <AppPagination :links="history.links" :from="history.from" :to="history.to" :total="history.total" />
            </div>
        </div>
    </AppLayout>
</template>
