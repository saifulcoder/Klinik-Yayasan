<script setup>
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import {
    Search,
    FileText,
    CheckCircle2,
    Clock
} from 'lucide-vue-next'
import debounce from 'lodash-es/debounce'

const props = defineProps({
    prescriptions: Object,
    filters: Object,
})

const search = ref(props.filters.search)

const updateSearch = debounce((value) => {
    router.get(
        route('inventory.prescriptions.index'),
        { search: value },
        { preserveState: true, replace: true }
    )
}, 300)

watch(search, (value) => {
    updateSearch(value)
})

const statusBadge = (status) => {
    return status === 'draft'
        ? 'bg-amber-100 text-amber-700'
        : 'bg-emerald-100 text-emerald-700'
}

const statusText = (status) => {
    return status === 'draft' ? 'Belum Diproses' : 'Selesai'
}

const statusIcon = (status) => {
    return status === 'draft' ? Clock : CheckCircle2
}
</script>

<template>
    <Head title="Manajemen Resep Obat" />

    <AppLayout>
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Manajemen Resep Obat</h1>
                <p class="text-sm text-slate-500 mt-1">Daftar resep dari dokter yang perlu diproses apotek</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 mb-6" style="box-shadow: var(--shadow-sm)">
            <div class="flex items-center gap-4">
                <div class="flex-1 max-w-md relative">
                    <Search class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama pasien, no. RM, atau no. resep..."
                        class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                    >
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="box-shadow: var(--shadow-sm)">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs uppercase font-semibold text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">Nomor Resep</th>
                            <th class="px-6 py-4">Pasien</th>
                            <th class="px-6 py-4">Dokter</th>
                            <th class="px-6 py-4">Waktu Dibuat</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="rx in prescriptions.data"
                            :key="rx.id"
                            class="hover:bg-slate-50 transition-colors"
                        >
                            <td class="px-6 py-4 font-medium text-slate-900">
                                {{ rx.prescription_number }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ rx.patient?.name }}</div>
                                <div class="text-xs text-slate-500">RM: {{ rx.patient?.medical_record_number }}</div>
                            </td>
                            <td class="px-6 py-4">
                                {{ rx.doctor?.user?.name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                {{ new Date(rx.created_at).toLocaleString('id-ID', {day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute:'2-digit'}) }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium" :class="statusBadge(rx.status)">
                                    <component :is="statusIcon(rx.status)" class="w-3.5 h-3.5" />
                                    {{ statusText(rx.status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <Link
                                    v-if="rx.status === 'draft'"
                                    :href="route('inventory.prescriptions.edit', rx.id)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded-lg hover:bg-primary-dark transition-colors"
                                >
                                    Proses / Selesaikan
                                </Link>
                                <span v-else class="text-xs text-slate-400 italic">Telah Diproses</span>
                            </td>
                        </tr>
                        <tr v-if="prescriptions.data.length === 0">
                            <td colspan="6" class="px-6 py-8 text-center text-slate-500">
                                <FileText class="w-12 h-12 text-slate-300 mx-auto mb-3" />
                                <p class="font-medium text-slate-600">Tidak ada resep</p>
                                <p class="text-xs mt-1">Belum ada resep yang perlu diproses.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="prescriptions.links?.length > 3" class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between">
                <span class="text-xs text-slate-500">
                    Menampilkan {{ prescriptions.from || 0 }} - {{ prescriptions.to || 0 }} dari {{ prescriptions.total }}
                </span>
                <div class="flex items-center gap-1">
                    <template v-for="(link, p) in prescriptions.links" :key="p">
                        <div
                            v-if="link.url === null"
                            class="px-3 py-1 text-sm text-slate-400 bg-white border border-slate-200 rounded-lg cursor-not-allowed"
                            v-html="link.label"
                        />
                        <Link
                            v-else
                            :href="link.url"
                            class="px-3 py-1 text-sm rounded-lg transition-colors border"
                            :class="link.active ? 'bg-primary text-white border-primary font-semibold' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
