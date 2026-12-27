<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import { Syringe, PackagePlus, Calendar, User, ArrowUpCircle } from 'lucide-vue-next'

const props = defineProps({
    receipts: Object,
})

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'
    })
}
</script>

<template>
    <Head title="Penerimaan Obat" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <Syringe class="w-6 h-6 text-emerald-600" /> Penerimaan Obat
                </h1>
                <p class="text-sm text-slate-500 mt-1">Log penerimaan stok obat baru di klinik ini</p>
            </div>
            <Link :href="route('inventory.stocks.index')" class="btn btn-primary inline-flex items-center gap-2">
                <PackagePlus class="w-4 h-4" /> Tambah Stok Baru
            </Link>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu Penerimaan</th>
                            <th>Obat</th>
                            <th>Petugas</th>
                            <th class="text-right">Jumlah Masuk</th>
                            <th>Stok Akhir</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="receipt in receipts.data" :key="receipt.id">
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <Calendar class="w-4 h-4 text-slate-400" />
                                    <span class="text-sm">{{ formatDate(receipt.created_at) }}</span>
                                </div>
                            </td>
                            <td>
                                <p class="font-bold text-slate-800">{{ receipt.medicine_stock?.medicine?.name }}</p>
                                <p class="text-xs text-slate-500">Batch: {{ receipt.medicine_stock?.batch_number || '-' }}</p>
                            </td>
                            <td>
                                <div class="flex items-center gap-2 text-sm text-slate-600">
                                    <User class="w-3.5 h-3.5" />
                                    {{ receipt.user?.name }}
                                </div>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-full font-bold text-sm">
                                    <ArrowUpCircle class="w-3.5 h-3.5" />
                                    +{{ receipt.quantity_change }}
                                </div>
                            </td>
                            <td class="font-mono text-sm font-semibold">
                                {{ receipt.quantity_after }}
                            </td>
                            <td class="text-xs text-slate-500 max-w-xs truncate">
                                {{ receipt.notes }}
                            </td>
                        </tr>
                        <tr v-if="!receipts.data.length">
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                <Syringe class="w-12 h-12 mx-auto mb-3 opacity-20" />
                                <p>Belum ada log penerimaan obat</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4 border-t">
                <AppPagination :links="receipts.links" />
            </div>
        </div>
    </AppLayout>
</template>
