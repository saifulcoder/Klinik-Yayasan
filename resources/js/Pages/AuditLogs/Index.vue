<script setup>
import { ref, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppPagination from '@/Components/UI/AppPagination.vue'
import { Search, Shield, Clock, User, Activity } from 'lucide-vue-next'
import { debounce } from 'lodash-es'

const props = defineProps({
    logs: Object,
    filters: Object,
})

const search = ref(props.filters?.search || '')

watch(search, debounce((val) => {
    router.get(route('audit-logs.index'), { search: val }, { preserveState: true, replace: true })
}, 300))

const formatDate = (date) => {
    return new Date(date).toLocaleString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit'
    })
}

const actionColor = (action) => {
    return {
        create: 'bg-emerald-50 text-emerald-700 border-emerald-100',
        update: 'bg-blue-50 text-blue-700 border-blue-100',
        delete: 'bg-rose-50 text-rose-700 border-rose-100',
        login: 'bg-purple-50 text-purple-700 border-purple-100',
    }[action] || 'bg-slate-50 text-slate-700 border-slate-100'
}
</script>

<template>
    <Head title="Audit Log" />
    <AppLayout>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                <Shield class="w-6 h-6 text-primary" /> Audit Log
            </h1>
            <p class="text-sm text-slate-500 mt-1">Riwayat aktivitas dan perubahan data dalam sistem</p>
        </div>

        <div class="card p-4 mb-6">
            <div class="relative w-full sm:w-96">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                <input v-model="search" type="text" placeholder="Cari aktivitas, pengguna, atau modul..." class="form-input pl-10 w-full" />
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Modul</th>
                            <th>Deskripsi</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="log in logs.data" :key="log.id" class="text-sm">
                            <td class="whitespace-nowrap font-mono text-xs text-slate-500">
                                {{ formatDate(log.created_at) }}
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-[10px] font-bold text-slate-600">
                                        {{ (log.user?.name || 'System').charAt(0) }}
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-700">{{ log.user?.name || 'System' }}</p>
                                        <p class="text-[10px] text-slate-400 uppercase">{{ log.user?.role || 'System' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border" :class="actionColor(log.action)">
                                    {{ log.action }}
                                </span>
                            </td>
                            <td class="font-medium text-slate-600 italic">{{ log.model_type || '-' }}</td>
                            <td class="text-slate-500">{{ log.description || '-' }}</td>
                            <td class="text-xs text-slate-400 font-mono">{{ log.ip_address }}</td>
                        </tr>
                        <tr v-if="!logs.data.length">
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                <Activity class="w-12 h-12 mx-auto mb-3 opacity-20" />
                                <p>Tidak ada log aktivitas ditemukan</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4">
                <AppPagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
            </div>
        </div>
    </AppLayout>
</template>
