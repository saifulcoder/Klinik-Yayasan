<script setup>
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { 
    FileDown, PieChart, Activity, AlertTriangle, 
    Calendar, CheckCircle2, TrendingUp 
} from 'lucide-vue-next'

const props = defineProps({
    categoryData: Array,
    alerts: Object,
})

// Calculate total medicines and total quantity
const totalMeds = props.categoryData.reduce((acc, curr) => acc + parseInt(curr.count), 0)
const totalQty = props.categoryData.reduce((acc, curr) => acc + parseInt(curr.total_qty), 0)
</script>

<template>
    <Head title="Laporan Stok Obat" />
    <AppLayout>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                <FileDown class="w-6 h-6 text-primary" /> Laporan Stok Obat
            </h1>
            <p class="text-sm text-slate-500 mt-1">Ringkasan kesehatan inventaris obat klinik</p>
        </div>

        <!-- Quick Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="card p-5 border-l-4 border-l-blue-500 shadow-sm">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Total Item Obat</p>
                        <h3 class="text-2xl font-bold text-slate-800">{{ totalMeds }}</h3>
                    </div>
                    <div class="p-2 bg-blue-50 rounded-lg text-blue-600">
                        <Activity class="w-5 h-5" />
                    </div>
                </div>
            </div>

            <div class="card p-5 border-l-4 border-l-amber-500 shadow-sm">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Stok Menipis</p>
                        <h3 class="text-2xl font-bold text-amber-600">{{ alerts.low }}</h3>
                    </div>
                    <div class="p-2 bg-amber-50 rounded-lg text-amber-600">
                        <TrendingUp class="w-5 h-5" />
                    </div>
                </div>
            </div>

            <div class="card p-5 border-l-4 border-l-rose-500 shadow-sm">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Sudah Kadaluarsa</p>
                        <h3 class="text-2xl font-bold text-rose-600">{{ alerts.expired }}</h3>
                    </div>
                    <div class="p-2 bg-rose-50 rounded-lg text-rose-600">
                        <AlertTriangle class="w-5 h-5" />
                    </div>
                </div>
            </div>

            <div class="card p-5 border-l-4 border-l-emerald-500 shadow-sm">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Total Stok Unit</p>
                        <h3 class="text-2xl font-bold text-emerald-600">{{ totalQty }}</h3>
                    </div>
                    <div class="p-2 bg-emerald-50 rounded-lg text-emerald-600">
                        <CheckCircle2 class="w-5 h-5" />
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- category Distribution -->
            <div class="card">
                <div class="p-5 border-b border-slate-100">
                    <h2 class="font-bold text-slate-800 flex items-center gap-2">
                        <PieChart class="w-5 h-5 text-primary" /> Distribusi per Kategori
                    </h2>
                </div>
                <div class="p-5">
                    <div class="space-y-4">
                        <div v-for="cat in categoryData" :key="cat.name" class="space-y-1.5">
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-600 font-medium">{{ cat.name }}</span>
                                <span class="font-bold text-slate-800">{{ cat.total_qty }} Unit</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2">
                                <div 
                                    class="bg-primary h-2 rounded-full transition-all duration-500" 
                                    :style="{ width: (cat.total_qty / totalQty * 100) + '%' }"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Table / Notes -->
            <div class="card">
                <div class="p-5 border-b border-slate-100">
                    <h2 class="font-bold text-slate-800 flex items-center gap-2">
                        <Calendar class="w-5 h-5 text-primary" /> Catatan Kesehatan Inventaris
                    </h2>
                </div>
                <div class="p-5 space-y-4">
                    <div class="flex items-start gap-4 p-4 bg-orange-50 rounded-xl border border-orange-100">
                        <AlertTriangle class="w-6 h-6 text-orange-500 mt-1" />
                        <div>
                            <h4 class="font-bold text-orange-900">Perhatian: {{ alerts.expiring_soon }} Item Segera Kadaluarsa</h4>
                            <p class="text-sm text-orange-800">Terdapat {{ alerts.expiring_soon }} item obat yang akan kadaluarsa dalam 30 hari kedepan. Harap prioritaskan penggunaan batch tersebut (FEFO).</p>
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                        <h4 class="font-bold text-slate-800 mb-2">Anjuran Pengelolaan:</h4>
                        <ul class="text-sm text-slate-600 space-y-2 list-disc pl-4">
                            <li>Lakukan stock opname minimal satu kali setiap bulan.</li>
                            <li>Pastikan penyimpanan obat sesuai dengan suhu dan kelembaban yang dianjurkan.</li>
                            <li>Pisahkan obat yang sudah kadaluarsa di area khusus untuk proses pemusnahan.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

    </AppLayout>
</template>
