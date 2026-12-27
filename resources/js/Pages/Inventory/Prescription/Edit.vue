<script setup>
import { ref, computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import {
    ArrowLeft,
    CheckCircle2,
    Save,
    AlertTriangle,
    PackageSearch
} from 'lucide-vue-next'

const props = defineProps({
    prescription: Object,
    availableStocks: Array, // Expected to have id, medicine_id, medicine_name, batch_number, expiry_date, quantity, unit
})

const rx = computed(() => props.prescription)

// Initialize form dynamically based on items
const formItems = rx.value.items.map(item => ({
    id: item.id,
    medicine_id: item.medicine_id,
    medicine_name: item.medicine?.name || 'Obat Tidak Diketahui',
    requested_qty: item.quantity,
    medicine_stock_id: item.medicine_stock_id || '', // Start empty or pre-filled
    quantity: item.quantity // Start with requested auth quantity, editable
}))

const form = useForm({
    items: formItems,
    notes: rx.value.notes || ''
})

const submit = () => {
    form.put(route('inventory.prescriptions.finalize', rx.value.id), {
        preserveScroll: true,
        preserveState: true,
    })
}

// Helper to find stock display string
const getStockStr = (stockId) => {
    const s = props.availableStocks.find(x => x.id === stockId)
    if (!s) return 'Pilih Batch'
    return `${s.batch_number || 'No Batch'} - ED: ${new Date(s.expiry_date).toLocaleDateString('id-ID')} - Stok: ${s.quantity} ${s.unit}`
}

</script>

<template>
    <Head title="Proses Resep Obat" />

    <AppLayout>
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-col gap-1">
                <Link :href="route('inventory.prescriptions.index')" class="text-sm font-medium text-slate-500 hover:text-primary transition-colors flex items-center gap-1.5 w-fit">
                    <ArrowLeft class="w-4 h-4" />
                    Kembali ke Daftar Resep
                </Link>
                <h1 class="text-2xl font-bold text-slate-800">Proses Resep: {{ rx.prescription_number }}</h1>
            </div>
            
            <button
                v-if="rx.status === 'draft'"
                @click="submit"
                :disabled="form.processing"
                class="flex items-center gap-2 px-4 py-2 bg-primary text-white text-sm font-semibold rounded-lg hover:bg-primary-dark transition-colors ms-auto sm:ms-0"
            >
                <CheckCircle2 class="w-4 h-4" />
                Selesaikan Resep
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Prescription Info -->
            <div class="col-span-1 border border-slate-200 bg-white rounded-xl shadow-sm p-5 flex flex-col gap-3">
                <h2 class="text-lg font-bold text-slate-800 border-b border-slate-100 pb-2 mb-2">Informasi Pasien & Resep</h2>

                <div>
                    <span class="text-xs font-semibold text-slate-500 block">Pasien (RM)</span>
                    <span class="text-sm text-slate-900 font-medium">{{ rx.patient?.name }} ({{ rx.patient?.medical_record_number }})</span>
                </div>
                
                <div>
                    <span class="text-xs font-semibold text-slate-500 block">Dokter Penulis Resep</span>
                    <span class="text-sm text-slate-900">{{ rx.doctor?.user?.name }}</span>
                </div>

                <div>
                    <span class="text-xs font-semibold text-slate-500 block">Status Resep</span>
                    <div class="mt-1">
                        <span v-if="rx.status === 'draft'" class="bg-amber-100 text-amber-700 text-xs font-semibold px-2.5 py-1 rounded-md inline-flex items-center gap-1">Belum Diproses</span>
                        <span v-else class="bg-emerald-100 text-emerald-700 text-xs font-semibold px-2.5 py-1 rounded-md inline-flex items-center gap-1">Telah Diselesaikan</span>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-slate-100">
                    <label class="text-xs font-semibold text-slate-500 block mb-1">Catatan Apoteker (Opsional)</label>
                    <textarea 
                        v-model="form.notes"
                        class="w-full bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors resize-none h-24"
                        placeholder="Tambahkan catatan jika diperlukan..."
                        :disabled="rx.status !== 'draft'"
                    ></textarea>
                </div>
            </div>

            <!-- Items -->
            <div class="col-span-1 lg:col-span-2 border border-slate-200 bg-white rounded-xl shadow-sm overflow-hidden flex flex-col">
                <div class="p-5 border-b border-slate-200 bg-slate-50">
                    <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                        <PackageSearch class="w-5 h-5 text-primary" />
                        Pilih Batch Obat untuk Pengeluaran
                    </h2>
                    <p class="text-sm text-slate-500 mt-1">Selesai kan resep dengan memilih stok yang tersedia untuk setiap item.</p>
                </div>

                <div class="p-5 flex-1 overflow-auto bg-white">
                    <div class="space-y-6">
                        <div v-for="(item, index) in rx.items" :key="item.id" class="p-4 rounded-xl border border-slate-100 bg-slate-50/50">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="font-bold text-slate-800 text-sm mb-1">{{ item.medicine?.name }}</h3>
                                    <p class="text-xs text-slate-600 mb-1">Aturan Pakai: <span class="font-medium text-slate-800">{{ item.instructions || 'Tidak ada instruksi' }}</span></p>
                                </div>
                                <div class="bg-slate-200 text-slate-700 px-3 py-1 rounded-lg text-xs font-semibold">
                                    Diminta: {{ item.quantity }} {{ item.medicine?.unit }}
                                </div>
                            </div>

                            <div v-if="rx.status === 'draft'" class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Ambil dari Stok Batch <span class="text-danger">*</span></label>
                                    <select 
                                        v-model="form.items[index].medicine_stock_id"
                                        class="w-full bg-white border border-slate-200 rounded-lg p-2 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                                        required
                                    >
                                        <option value="" disabled>-- Pilih Stok / Batch --</option>
                                        <option 
                                            v-for="s in availableStocks.filter(st => st.medicine_id === item.medicine_id)" 
                                            :key="s.id" 
                                            :value="s.id"
                                            :disabled="s.quantity < form.items[index].quantity"
                                        >
                                            ED: {{ new Date(s.expiry_date).toLocaleDateString('id-ID') }} | Stok: {{ s.quantity }} | Batch: {{ s.batch_number || '-' }}
                                        </option>
                                    </select>
                                    <p v-if="!availableStocks.find(st => st.medicine_id === item.medicine_id)" class="text-[10px] text-danger mt-1 flex items-center gap-1">
                                        <AlertTriangle class="w-3 h-3" /> Stok kosong di klinik ini!
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kuantitas Dikeluarkan <span class="text-danger">*</span></label>
                                    <div class="flex items-center gap-2">
                                        <input 
                                            v-model="form.items[index].quantity"
                                            type="number"
                                            min="1"
                                            class="w-24 bg-white border border-slate-200 rounded-lg p-2 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors text-center"
                                            required
                                        >
                                        <span class="text-sm font-medium text-slate-500">{{ item.medicine?.unit }}</span>
                                    </div>
                                </div>
                            </div>
                            <!-- Readonly if not draft -->
                            <div v-else class="mt-2 text-sm text-slate-600 border-t border-slate-200 pt-3">
                                <p><span class="font-semibold">Stok Dipilih:</span> {{ getStockStr(item.medicine_stock_id) }}</p>
                                <p><span class="font-semibold">Jumlah Keluar:</span> {{ item.quantity }} {{ item.medicine?.unit }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
