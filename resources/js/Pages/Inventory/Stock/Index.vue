<script setup>
import { ref, watch, computed, onMounted, onBeforeUnmount } from 'vue'
import { Head, router, useForm, Link, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import { 
    PackageSearch, PackagePlus, AlertTriangle, Search, Filter, BoxSelect, ArrowDownCircle, Trash2, History, FileDown, Loader2
} from 'lucide-vue-next'
import { debounce } from 'lodash-es'
import axios from 'axios'

const props = defineProps({
    stocks: Object, // Paginated
    filters: Object,
    stats: Object
})

const isManager = computed(() => usePage().props.auth?.user?.role === 'manager')

const search = ref(props.filters?.search || '')
const selectedFilter = ref(props.filters?.filter || 'all')

const applyFilters = debounce(() => {
    router.get(route('inventory.stocks.index'), {
        search: search.value || undefined,
        filter: selectedFilter.value !== 'all' ? selectedFilter.value : undefined,
    }, { preserveState: true, preserveScroll: true, replace: true })
}, 300)

watch([search, selectedFilter], applyFilters)

// Modal Add Stock
const showAddModal = ref(false)
const addForm = useForm({
    medicine_id: '',
    batch_number: '',
    expiry_date: '',
    quantity: '',
    minimum_stock_limit: 10,
    notes: 'Stok awal / penambahan manual',
})

// --- Live Search Medicine ---
const medicineSearch = ref('')
const medicineResults = ref([])
const selectedMedicine = ref(null)
const showMedicineDropdown = ref(false)
const isSearchingMedicine = ref(false)
const medicineDropdownRef = ref(null)

const searchMedicines = debounce(async (query) => {
    if (!query || query.length < 1) {
        medicineResults.value = []
        showMedicineDropdown.value = false
        return
    }
    isSearchingMedicine.value = true
    try {
        const res = await axios.get(route('api.medicines.search'), { params: { q: query } })
        medicineResults.value = res.data
        showMedicineDropdown.value = true
    } catch (e) {
        console.error('Error searching medicines:', e)
        medicineResults.value = []
    } finally {
        isSearchingMedicine.value = false
    }
}, 300)

watch(medicineSearch, (val) => {
    if (!val) {
        addForm.medicine_id = ''
        selectedMedicine.value = null
        medicineResults.value = []
        showMedicineDropdown.value = false
        return
    }
    searchMedicines(val)
})

const selectMedicine = (medicine) => {
    selectedMedicine.value = medicine
    addForm.medicine_id = medicine.id
    medicineSearch.value = medicine.name
    showMedicineDropdown.value = false
}

const clearMedicine = () => {
    selectedMedicine.value = null
    addForm.medicine_id = ''
    medicineSearch.value = ''
    medicineResults.value = []
    showMedicineDropdown.value = false
}

// Close dropdown when clicking outside
const handleClickOutside = (e) => {
    if (medicineDropdownRef.value && !medicineDropdownRef.value.contains(e.target)) {
        showMedicineDropdown.value = false
    }
}

onMounted(() => document.addEventListener('click', handleClickOutside))
onBeforeUnmount(() => document.removeEventListener('click', handleClickOutside))

const submitAdd = () => {
    addForm.post(route('inventory.stocks.store'), {
        onSuccess: () => {
            showAddModal.value = false
            addForm.reset()
            clearMedicine()
        }
    })
}

// Modal Adjust Stock
const showAdjustModal = ref(false)
const selectedStock = ref(null)
const adjustForm = useForm({
    type: 'adjustment',
    quantity_change: '',
    notes: ''
})

const openAdjust = (stock, type = 'adjustment') => {
    selectedStock.value = stock
    adjustForm.type = type
    adjustForm.quantity_change = ''
    adjustForm.notes = type === 'expired_disposal' ? 'Pemusnahan obat kadaluarsa' : ''
    showAdjustModal.value = true
}

const submitAdjust = () => {
    // Determine sign
    let change = parseInt(adjustForm.quantity_change)
    // if disposal or user typed positive but meant decrease, let's keep it straight: positive = add, negative = subtract.
    // In UI we use a toggle if it's a general adjustment.
    if (adjustMode.value === 'decrease') {
        change = -Math.abs(change)
    } else {
        change = Math.abs(change)
    }
    
    // For expired, always decrease
    if (adjustForm.type === 'expired_disposal') {
        change = -Math.abs(parseInt(adjustForm.quantity_change))
    }

    adjustForm.transform((data) => ({
        ...data,
        quantity_change: change
    })).put(route('inventory.stocks.adjust', selectedStock.value.id), {
        onSuccess: () => {
            showAdjustModal.value = false
            adjustForm.reset()
        }
    })
}

const adjustMode = ref('decrease') // or 'increase'

// Status styles
const getStatusBadge = (stock) => {
    if (new Date(stock.expiry_date) < new Date()) {
        return { label: 'Kadaluarsa', class: 'bg-rose-100 text-rose-700 border-rose-200' }
    }
    
    const daysToExpiry = Math.ceil((new Date(stock.expiry_date) - new Date()) / (1000 * 60 * 60 * 24))
    if (daysToExpiry <= 30) {
        return { label: 'Akan Expired', class: 'bg-amber-100 text-amber-700 border-amber-200' }
    }

    if (stock.quantity === 0) {
        return { label: 'Habis', class: 'bg-slate-100 text-slate-700 border-slate-200' }
    }

    if (stock.quantity <= stock.minimum_stock_limit) {
        return { label: 'Stok Menipis', class: 'bg-orange-100 text-orange-700 border-orange-200' }
    }

    return { label: 'Aman', class: 'bg-emerald-100 text-emerald-700 border-emerald-200' }
}
</script>

<template>
    <Head title="Manajemen Stok Obat" />
    <AppLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Manajemen Obat & Stok</h1>
                <p class="text-sm text-slate-500 mt-0.5">Kelola persediaan obat, batch, dan limit kadaluarsa di klinik ini</p>
            </div>
            <div class="flex items-center gap-3">
                <a :href="route('inventory.stocks.export')" class="btn bg-green-500 hover:bg-green-600 text-white border-0 inline-flex items-center gap-2">
                    <FileDown class="w-4 h-4" /> Export Excel
                </a>
                <Link :href="route('inventory.stocks.history')" class="btn btn-secondary inline-flex items-center gap-2">
                    <History class="w-4 h-4" /> Riwayat Mutasi
                </Link>
                <button v-if="!isManager" @click="showAddModal = true" class="btn btn-primary inline-flex items-center gap-2">
                    <PackagePlus class="w-4 h-4" /> Tambah Stok Batch
                </button>
            </div>
        </div>

        <!-- Warning Banners -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <button @click="selectedFilter = 'low'" class="card p-4 flex items-center gap-4 hover:border-orange-300 transition-colors" :class="{'ring-2 ring-orange-400': selectedFilter === 'low'}">
                <div class="p-3 bg-orange-100 text-orange-600 rounded-xl">
                    <ArrowDownCircle class="w-6 h-6" />
                </div>
                <div class="text-left">
                    <p class="text-xs font-bold text-orange-600 uppercase tracking-wider">Stok Menipis</p>
                    <p class="text-2xl font-bold text-slate-800">{{ stats.low }}</p>
                </div>
            </button>
            <button @click="selectedFilter = 'expiring_soon'" class="card p-4 flex items-center gap-4 hover:border-amber-300 transition-colors" :class="{'ring-2 ring-amber-400': selectedFilter === 'expiring_soon'}">
                <div class="p-3 bg-amber-100 text-amber-600 rounded-xl">
                    <AlertTriangle class="w-6 h-6" />
                </div>
                <div class="text-left">
                    <p class="text-xs font-bold text-amber-600 uppercase tracking-wider">Akan Kadaluarsa <span class="lowercase normal-case font-normal">(<30 hari)</span></p>
                    <p class="text-2xl font-bold text-slate-800">{{ stats.expiring_soon }}</p>
                </div>
            </button>
            <button @click="selectedFilter = 'expired'" class="card p-4 flex items-center gap-4 hover:border-rose-300 transition-colors" :class="{'ring-2 ring-rose-400': selectedFilter === 'expired'}">
                <div class="p-3 bg-rose-100 text-rose-600 rounded-xl">
                    <Trash2 class="w-6 h-6" />
                </div>
                <div class="text-left">
                    <p class="text-xs font-bold text-rose-600 uppercase tracking-wider">Sudah Kadaluarsa</p>
                    <p class="text-2xl font-bold text-slate-800">{{ stats.expired }}</p>
                </div>
            </button>
        </div>

        <!-- Toolbar -->
        <div class="card p-4 mb-6 flex flex-col sm:flex-row gap-3 items-center justify-between">
            <div class="relative w-full sm:w-96 flex-shrink-0">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                <input v-model="search" type="text" placeholder="Cari nama atau generic obat..." class="form-input pl-10 w-full" />
            </div>
            
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <Filter class="w-4 h-4 text-slate-400" />
                <select v-model="selectedFilter" class="form-input w-full sm:w-48 text-sm">
                    <option value="all">Semua Stok</option>
                    <option value="low">Hanya Stok Menipis</option>
                    <option value="expired">Hanya Kadaluarsa</option>
                    <option value="expiring_soon">Hanya Akan Expired (30h)</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Obat</th>
                            <th>Kategori & Form</th>
                            <th>No. Batch</th>
                            <th>Tanggal Expired (ED)</th>
                            <th class="text-center">Kuantitas</th>
                            <th>Status/Peringatan</th>
                            <th v-if="!isManager" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="stock in stocks.data" :key="stock.id">
                            <td>
                                <p class="font-semibold text-slate-800 text-sm">{{ stock.medicine.name }}</p>
                                <p class="text-xs text-slate-500 font-mono">{{ stock.medicine.generic_name || '-' }}</p>
                            </td>
                            <td>
                                <div class="flex flex-col gap-1 items-start">
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold uppercase bg-slate-100 text-slate-600 border border-slate-200">
                                        {{ stock.medicine.category?.name || 'Tanpa Kategori' }}
                                    </span>
                                    <span class="text-xs text-slate-500 capitalize">{{ stock.medicine.form }} {{ stock.medicine.strength || '' }}</span>
                                </div>
                            </td>
                            <td class="font-mono text-xs">{{ stock.batch_number || '-' }}</td>
                            <td>
                                <span class="text-sm" :class="{'text-rose-600 font-bold': new Date(stock.expiry_date) < new Date()}">
                                    {{ new Date(stock.expiry_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="font-bold text-lg inline-flex items-center gap-1" :class="{'text-orange-600': stock.quantity <= stock.minimum_stock_limit && stock.quantity > 0, 'text-primary': stock.quantity > stock.minimum_stock_limit, 'text-rose-600': stock.quantity === 0}">
                                    {{ stock.quantity }} <span class="text-xs text-slate-400 font-normal uppercase">{{ stock.medicine.unit || 'pcs' }}</span>
                                </span>
                            </td>
                            <td>
                                <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold uppercase border" :class="getStatusBadge(stock).class">
                                    {{ getStatusBadge(stock).label }}
                                </span>
                                <p v-if="stock.quantity <= stock.minimum_stock_limit" class="text-[10px] text-slate-400 mt-1">Min: {{ stock.minimum_stock_limit }}</p>
                            </td>
                            <td v-if="!isManager" class="text-right">
                                <div class="flex justify-end gap-1">
                                    <button @click="openAdjust(stock, 'adjustment')" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded" title="Sesuaikan Stok (+/-)">
                                        <BoxSelect class="w-4 h-4" />
                                    </button>
                                    <button v-if="new Date(stock.expiry_date) < new Date() && stock.quantity > 0" @click="openAdjust(stock, 'expired_disposal')" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded" title="Musnahkan Stok Kadaluarsa">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!stocks.data.length">
                            <td colspan="7" class="text-center py-12 text-slate-400">
                                <PackageSearch class="w-12 h-12 mx-auto mb-3 opacity-30" />
                                <p class="text-lg">Tidak ada data stok</p>
                                <p class="text-sm">Tidak ada stok obat yang ditemukan sesuai filter.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div v-if="stocks.last_page > 1" class="p-4 border-t flex justify-end">
                <div class="flex gap-1">
                    <Link v-for="(link, i) in stocks.links" :key="i" :href="link.url || '#'" class="px-3 py-1 text-sm border rounded" :class="{'bg-primary text-white border-primary': link.active, 'text-slate-500 cursor-not-allowed': !link.url, 'hover:bg-slate-50': link.url && !link.active}" v-html="link.label"></Link>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Stok -->
        <AppModal :show="showAddModal" @close="showAddModal = false" title="Tambah Stok Obat (Batch Baru)">
            <template #body>
                <form @submit.prevent="submitAdd" class="space-y-4 pt-2">
                    <div ref="medicineDropdownRef" class="relative">
                        <label class="form-label">Pilih Obat <span class="text-danger">*</span></label>
                        <div class="relative">
                            <Search class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" />
                            <input
                                v-model="medicineSearch"
                                type="text"
                                class="form-input pl-10 pr-10 w-full"
                                placeholder="Ketik nama obat untuk mencari..."
                                autocomplete="off"
                                @focus="medicineSearch && medicineResults.length ? showMedicineDropdown = true : null"
                                @keydown.escape="showMedicineDropdown = false"
                            />
                            <Loader2 v-if="isSearchingMedicine" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-primary animate-spin" />
                            <button v-else-if="selectedMedicine" @click="clearMedicine" type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                        </div>

                        <!-- Selected medicine badge -->
                        <div v-if="selectedMedicine" class="mt-2 flex items-center gap-2 p-2 bg-primary/5 border border-primary/20 rounded-lg">
                            <div class="w-2 h-2 rounded-full bg-primary flex-shrink-0"></div>
                            <span class="text-sm font-semibold text-slate-800">{{ selectedMedicine.name }}</span>
                            <span class="text-xs text-slate-500">({{ selectedMedicine.form }}, {{ selectedMedicine.unit }})</span>
                            <span v-if="selectedMedicine.available_stock !== undefined" class="ml-auto text-xs font-mono px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200">Stok: {{ selectedMedicine.available_stock }}</span>
                        </div>

                        <!-- Dropdown results -->
                        <div v-if="showMedicineDropdown && medicineResults.length > 0" class="absolute z-50 mt-1 w-full bg-white rounded-xl shadow-xl border border-slate-200 max-h-60 overflow-y-auto">
                            <button
                                v-for="m in medicineResults"
                                :key="m.id"
                                type="button"
                                @click="selectMedicine(m)"
                                class="w-full text-left px-4 py-3 hover:bg-slate-50 transition-colors border-b border-slate-100 last:border-b-0 flex items-center justify-between gap-3 group"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-slate-800 truncate group-hover:text-primary transition-colors">{{ m.name }}</p>
                                    <p class="text-xs text-slate-500">{{ m.generic_name || '-' }} &middot; {{ m.form }} &middot; {{ m.unit }}</p>
                                </div>
                                <span class="text-xs font-mono px-2 py-1 rounded-md flex-shrink-0"
                                    :class="m.available_stock > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-50 text-slate-400 border border-slate-200'"
                                >
                                    {{ m.available_stock }} {{ m.unit }}
                                </span>
                            </button>
                        </div>

                        <!-- No results -->
                        <div v-if="showMedicineDropdown && medicineResults.length === 0 && medicineSearch && !isSearchingMedicine" class="absolute z-50 mt-1 w-full bg-white rounded-xl shadow-xl border border-slate-200 p-4 text-center">
                            <PackageSearch class="w-8 h-8 mx-auto mb-2 text-slate-300" />
                            <p class="text-sm text-slate-500">Tidak ada obat ditemukan untuk "{{ medicineSearch }}"</p>
                        </div>

                        <p v-if="addForm.errors.medicine_id" class="form-error">{{ addForm.errors.medicine_id }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Nomor Batch</label>
                            <input type="text" v-model="addForm.batch_number" class="form-input" placeholder="Kosongkan untuk auto-generate" />
                            <p class="text-xs text-slate-400 mt-1">Jika dikosongkan, nomor batch akan diisi otomatis oleh sistem</p>
                        </div>
                        <div>
                            <label class="form-label">Tanggal Kadaluarsa (ED) <span class="text-danger">*</span></label>
                            <input type="date" v-model="addForm.expiry_date" class="form-input" required />
                            <p v-if="addForm.errors.expiry_date" class="form-error">{{ addForm.errors.expiry_date }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Jumlah Masuk <span class="text-danger">*</span></label>
                            <input type="number" min="1" v-model="addForm.quantity" class="form-input" required />
                            <p v-if="addForm.errors.quantity" class="form-error">{{ addForm.errors.quantity }}</p>
                        </div>
                        <div>
                            <label class="form-label">Limit Stok Minimum Peringatan</label>
                            <input type="number" min="1" v-model="addForm.minimum_stock_limit" class="form-input" />
                            <p v-if="addForm.errors.minimum_stock_limit" class="form-error">{{ addForm.errors.minimum_stock_limit }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Keterangan / Asal Barang</label>
                        <input type="text" v-model="addForm.notes" class="form-input" />
                    </div>
                </form>
            </template>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <button type="button" class="btn btn-secondary" @click="showAddModal = false">Batal</button>
                    <button type="button" class="btn btn-primary" @click="submitAdd" :disabled="addForm.processing">Simpan Stok</button>
                </div>
            </template>
        </AppModal>

        <!-- Modal Sesuaikan Stok (Adjust / Dispose) -->
        <AppModal :show="showAdjustModal" @close="showAdjustModal = false" :title="adjustForm.type === 'expired_disposal' ? 'Pemusnahan Obat Kadaluarsa' : 'Penyesuaian Stok (Stock Opname)'">
            <template #body>
                <form @submit.prevent="submitAdjust" class="space-y-4 pt-2">
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg flex items-center justify-between mb-4 text-sm">
                        <span class="text-slate-600 font-semibold truncate flex-1">{{ selectedStock?.medicine?.name }}</span>
                        <span class="px-2 py-0.5 bg-primary/10 text-primary rounded inline-block text-xs font-mono ml-2 border border-primary/20">Stok Saat Ini: {{ selectedStock?.quantity }} {{ selectedStock?.medicine?.unit }}</span>
                    </div>

                    <div v-if="adjustForm.type === 'adjustment'" class="flex gap-4 p-1 bg-slate-100 rounded-lg">
                        <label class="flex-1 text-center py-2 rounded-md cursor-pointer transition-colors" :class="{'bg-white shadow text-primary font-bold': adjustMode === 'decrease'}">
                            <input type="radio" v-model="adjustMode" value="decrease" class="sr-only" /> Kurangi (-)
                        </label>
                        <label class="flex-1 text-center py-2 rounded-md cursor-pointer transition-colors" :class="{'bg-white shadow text-primary font-bold': adjustMode === 'increase'}">
                            <input type="radio" v-model="adjustMode" value="increase" class="sr-only" /> Tambah (+)
                        </label>
                    </div>
                    
                    <div v-if="adjustForm.type === 'expired_disposal'" class="p-3 bg-rose-50 border border-rose-200 rounded-lg text-rose-700 text-sm flex gap-3">
                        <AlertTriangle class="w-5 h-5 flex-shrink-0" />
                        <p>Pastikan Anda hanya menarik obat yang sudah kadaluarsa (atau rusak fisik). Aksi ini akan mengurangi stok di etalase dan tercatat sebagai pemusnahan.</p>
                    </div>

                    <div>
                        <label class="form-label">
                            Jumlah Obat yang <span v-if="adjustForm.type === 'expired_disposal' || adjustMode === 'decrease'">dikurangi / dimusnahkan</span><span v-else>ditambahkan</span> <span class="text-danger">*</span>
                        </label>
                        <input type="number" min="1" :max="adjustForm.type === 'expired_disposal' || adjustMode === 'decrease' ? selectedStock?.quantity : null" v-model="adjustForm.quantity_change" class="form-input text-lg font-mono text-center" required />
                        <p v-if="adjustForm.errors.quantity_change" class="form-error">{{ adjustForm.errors.quantity_change }}</p>
                    </div>

                    <div>
                        <label class="form-label">Keterangan / Alasan Peringatan <span class="text-danger">*</span></label>
                        <textarea v-model="adjustForm.notes" class="form-input" rows="2" required placeholder="Jelaskan alasan (contoh: Selisih stok fisik, obat rusak, tumpah, dll...)"></textarea>
                        <p v-if="adjustForm.errors.notes" class="form-error">{{ adjustForm.errors.notes }}</p>
                    </div>
                </form>
            </template>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <button type="button" class="btn btn-secondary" @click="showAdjustModal = false">Batal</button>
                    <button type="button" class="btn" :class="adjustForm.type === 'expired_disposal' ? 'bg-rose-600 text-white hover:bg-rose-700' : 'btn-primary'" @click="submitAdjust" :disabled="adjustForm.processing">
                        Konfirmasi {{ adjustForm.type === 'expired_disposal' ? 'Pemusnahan' : 'Penyesuaian' }}
                    </button>
                </div>
            </template>
        </AppModal>

    </AppLayout>
</template>
