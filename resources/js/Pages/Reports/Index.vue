<script setup>
import { ref, computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { 
    FileBarChart, FileText, TrendingUp, Users, Pill, 
    Calendar, Download, PieChart, Activity
} from 'lucide-vue-next'

const props = defineProps({
    visitStats: Array,
    topDiagnoses: Array,
    topMedicines: Array,
    patientTypes: Array,
})

const activeTab = ref('overview')

const reportTypes = [
    { id: 'overview', title: 'Ringkasan', icon: Activity, desc: 'Ikhtisar performa klinik' },
    { id: 'visits', title: 'Kunjungan', icon: Users, desc: 'Statistik kunjungan pasien' },
    { id: 'medicines', title: 'Obat', icon: Pill, desc: 'Penggunaan obat terbanyak' },
    { id: 'medical', title: 'Rekam Medis', icon: FileText, desc: 'Diagnosa (ICD-10) populer' },
]

const getPatientTypeLabel = (type) => {
    return {
        umum: 'Umum',
        santri: 'Santri',
        karyawan: 'Karyawan',
    }[type] || type
}

const totalVisits = computed(() => props.visitStats.reduce((acc, curr) => acc + curr.count, 0))
</script>

<template>
    <Head title="Laporan & Statistik" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <FileBarChart class="w-6 h-6 text-primary" /> Laporan Klinik
                </h1>
                <p class="text-sm text-slate-500 mt-1">Analisis performa dan data medis klinik</p>
            </div>
            <button class="btn btn-primary inline-flex items-center gap-2 shadow-lg shadow-primary/20">
                <Download class="w-4 h-4" /> Export PDF Laporan
            </button>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex flex-wrap gap-2 mb-8 bg-slate-100 p-1 rounded-xl w-fit">
            <button 
                v-for="tab in reportTypes" 
                :key="tab.id"
                @click="activeTab = tab.id"
                class="px-5 py-2.5 rounded-lg text-sm font-bold transition-all flex items-center gap-2"
                :class="activeTab === tab.id ? 'bg-white text-primary shadow-sm' : 'text-slate-500 hover:text-slate-700'"
            >
                <component :is="tab.icon" class="w-4 h-4" />
                {{ tab.title }}
            </button>
        </div>

        <!-- Content Area -->
        <div v-if="activeTab === 'overview'" class="space-y-8">
            <!-- Top Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="card p-6 border-l-4 border-l-primary">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Total Kunjungan (30 Hr)</p>
                    <div class="flex items-end gap-2">
                        <span class="text-3xl font-black text-slate-800">{{ totalVisits }}</span>
                        <span class="text-sm text-slate-400 mb-1">Kunjungan</span>
                    </div>
                </div>
                <div class="card p-6 border-l-4 border-l-emerald-500">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Diagnosa Unik</p>
                    <div class="flex items-end gap-2">
                        <span class="text-3xl font-black text-slate-800">{{ topDiagnoses.length }}</span>
                        <span class="text-sm text-slate-400 mb-1">Kode ICD-10</span>
                    </div>
                </div>
                <div class="card p-6 border-l-4 border-l-amber-500">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Obat Terpakai</p>
                    <div class="flex items-end gap-2">
                        <span class="text-3xl font-black text-slate-800">{{ topMedicines.length }}</span>
                        <span class="text-sm text-slate-400 mb-1">Jenis Item</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Top Diagnoses -->
                <div class="card">
                    <div class="p-5 border-b border-slate-100 flex justify-between items-center">
                        <h3 class="font-black text-slate-800 flex items-center gap-2">
                            <FileText class="w-5 h-5 text-emerald-500" /> Top 5 Diagnosa
                        </h3>
                        <button @click="activeTab = 'medical'" class="text-xs font-bold text-primary">Lihat Semua</button>
                    </div>
                    <div class="p-4 space-y-4">
                        <div v-for="(diag, idx) in topDiagnoses.slice(0, 5)" :key="idx" class="flex flex-col gap-1">
                            <div class="flex justify-between items-center text-sm">
                                <span class="font-bold text-slate-700 truncate max-w-[80%]">{{ diag.icd10_code }} - {{ diag.icd10_description }}</span>
                                <span class="text-xs font-black text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded">{{ diag.count }} x</span>
                            </div>
                            <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                <div class="bg-emerald-500 h-full rounded-full" :style="{ width: (diag.count / topDiagnoses[0].count * 100) + '%' }"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Medicines -->
                <div class="card">
                    <div class="p-5 border-b border-slate-100 flex justify-between items-center">
                        <h3 class="font-black text-slate-800 flex items-center gap-2">
                            <Pill class="w-5 h-5 text-amber-500" /> Top 5 Penggunaan Obat
                        </h3>
                        <button @click="activeTab = 'medicines'" class="text-xs font-bold text-primary">Lihat Semua</button>
                    </div>
                    <div class="p-4 space-y-4">
                        <div v-for="(med, idx) in topMedicines.slice(0, 5)" :key="idx" class="flex flex-col gap-1">
                            <div class="flex justify-between items-center text-sm">
                                <span class="font-bold text-slate-700">{{ med.name }}</span>
                                <span class="text-xs font-black text-amber-600 bg-amber-50 px-2 py-0.5 rounded">{{ med.total_quantity }} Unit</span>
                            </div>
                            <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                <div class="bg-amber-500 h-full rounded-full" :style="{ width: (med.total_quantity / topMedicines[0].total_quantity * 100) + '%' }"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="activeTab === 'visits'" class="space-y-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Visit Timeline -->
                <div class="lg:col-span-2 card">
                    <div class="p-5 border-b border-slate-100">
                        <h3 class="font-black text-slate-800">Tren Kunjungan Harian (30 Hari Terakhir)</h3>
                    </div>
                    <div class="p-5 overflow-x-auto">
                        <div class="flex items-end gap-2 h-48 bg-slate-50 p-4 rounded-xl min-w-[600px]">
                            <div 
                                v-for="day in visitStats" :key="day.date" 
                                class="flex-1 bg-primary/40 hover:bg-primary transition-colors rounded-t-lg relative group cursor-pointer"
                                :style="{ height: (day.count / (Math.max(...visitStats.map(d => d.count)) || 1) * 100) + '%' }"
                            >
                                <div class="absolute -top-10 left-1/2 -translate-x-1/2 bg-slate-800 text-white text-[10px] px-2 py-1 rounded opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity whitespace-nowrap z-10">
                                    {{ day.count }} Kunjungan
                                    <br>
                                    {{ new Date(day.date).toLocaleDateString('id-ID') }}
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-between mt-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest px-2 min-w-[600px]">
                            <span>{{ visitStats[0]?.date }}</span>
                            <span>{{ visitStats[Math.floor(visitStats.length/2)]?.date }}</span>
                            <span>{{ visitStats[visitStats.length-1]?.date }}</span>
                        </div>
                    </div>
                </div>

                <!-- Patient Types -->
                <div class="card">
                    <div class="p-5 border-b border-slate-100">
                        <h3 class="font-black text-slate-800">Demografi Pasien</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-6">
                            <div v-for="type in patientTypes" :key="type.patient_type" class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-primary">
                                    {{ type.count }}
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-bold text-slate-700">{{ getPatientTypeLabel(type.patient_type) }}</p>
                                    <div class="w-full bg-slate-100 h-1.5 rounded-full mt-1 overflow-hidden">
                                        <div 
                                            class="bg-primary h-full rounded-full" 
                                            :style="{ width: (type.count / totalVisits * 100) + '%' }"
                                        ></div>
                                    </div>
                                </div>
                                <span class="text-xs font-bold text-slate-400">{{ Math.round(type.count / totalVisits * 100) }}%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="activeTab === 'medicines'" class="card">
            <div class="p-5 border-b border-slate-100">
                <h3 class="font-black text-slate-800">Daftar Penggunaan Obat Terbanyak</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Obat</th>
                            <th class="text-center">Frekuensi Resep</th>
                            <th class="text-center">Total Unit Terpakai</th>
                            <th class="text-right">Efektivitas %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="med in topMedicines" :key="med.name">
                            <td class="font-bold text-slate-700">{{ med.name }}</td>
                            <td class="text-center">{{ med.prescription_count }}</td>
                            <td class="text-center font-mono font-bold text-primary">{{ med.total_quantity }}</td>
                            <td class="text-right">
                                <span class="text-xs font-black text-emerald-600 bg-emerald-100 px-2 py-0.5 rounded-full">
                                    100%
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!topMedicines.length">
                            <td colspan="4" class="text-center py-12 text-slate-400">Belum ada data obat terpakai</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-else-if="activeTab === 'medical'" class="card">
            <div class="p-5 border-b border-slate-100">
                <h3 class="font-black text-slate-800">Daftar Kasus / Diagnosa Terbanyak</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode ICD-10</th>
                            <th>Keterangan Diagnosa</th>
                            <th class="text-center">Total Kasus</th>
                            <th>Trend</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="diag in topDiagnoses" :key="diag.icd10_code">
                            <td class="font-mono font-bold text-primary">{{ diag.icd10_code }}</td>
                            <td class="text-slate-700 font-medium">{{ diag.icd10_description }}</td>
                            <td class="text-center font-black">{{ diag.count }}</td>
                            <td>
                                <TrendingUp class="w-4 h-4 text-emerald-500" />
                            </td>
                        </tr>
                        <tr v-if="!topDiagnoses.length">
                            <td colspan="4" class="text-center py-12 text-slate-400">Belum ada data rekam medis terdaftar</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </AppLayout>
</template>
