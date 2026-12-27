<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { Plus, Trash2, Search, Package, AlertCircle, RefreshCw, CheckCircle2 } from 'lucide-vue-next'
import { useForm } from '@inertiajs/vue3'
import debounce from 'lodash-es/debounce'
import axios from 'axios'

const props = defineProps({
    visit: Object,
})

const items = ref(props.visit.prescription?.items?.map(i => {
    const parts = (i.instructions || '').split(' ');
    const freq = parts[0] || '3x1';
    const meal_time = parts.length > 1 ? parts.slice(1).join(' ') : 'Sesudah Makan';
    return {
        id: i.id,
        medicine_id: i.medicine_id,
        name: i.medicine?.name,
        unit: i.medicine?.unit,
        form: i.medicine?.form,
        available_stock: i.medicine_stock?.quantity || 0,
        quantity: i.quantity,
        instructions: i.instructions,
        freq: freq,
        meal_time: meal_time,
        medicine_stock_id: i.medicine_stock_id || '',
        batches: i.medicine_stock ? [i.medicine_stock] : []
    }
}) || [])
const search = ref('')
const searchResults = ref([])
const isSearching = ref(false)
const showDropdown = ref(false)
const notes = ref(props.visit.prescription?.notes || '')

const isSaving = ref(false)
const isSaved = ref(props.visit.prescription ? true : false)
const saveMessage = ref('')
const saveError = ref('')
const dispenseDirectly = ref(true)

let isInitialized = false

// Add watcher to reset isSaved if items change after initial load
watch(items, (newVal) => {
    if (!isInitialized) return
    
    // If medicines are changed, marked as unsaved
    isSaved.value = false
}, { deep: true })

// Debounced search
const searchMedicines = debounce(async (query) => {
    if (!query || query.length < 2) {
        searchResults.value = []
        showDropdown.value = false
        return
    }

    isSearching.value = true
    try {
        const response = await axios.get(route('api.medicines.search'), { params: { q: query } })
        searchResults.value = response.data
        showDropdown.value = true
    } catch (error) {
        console.error("Failed to search medicines", error)
    } finally {
        isSearching.value = false
    }
}, 300)

const onSearchInput = (e) => {
    searchMedicines(e.target.value)
}

const selectMedicine = (med) => {
    // Check if already added
    if (items.value.find(i => i.medicine_id === med.id)) {
        alert('Obat ini sudah ada di dalam daftar resep.')
        search.value = ''
        showDropdown.value = false
        return
    }

    items.value.push({
        id: Date.now(), // temp id
        medicine_id: med.id,
        name: med.name,
        unit: med.unit,
        form: med.form,
        available_stock: med.available_stock,
        quantity: 1,
        freq: '3x1',
        meal_time: 'Sesudah Makan',
        instructions: '3x1 Sesudah Makan',
        medicine_stock_id: '', // Added for batch selection
        batches: [] // To store batches for this medicine
    })

    if (dispenseDirectly.value) {
        fetchBatches(med.id, items.value.length - 1)
    }

    search.value = ''
    showDropdown.value = false
}

const fetchBatches = async (medicineId, index, keepExistingStockId = false) => {
    try {
        const response = await axios.get(route('api.medicines.batches', medicineId))
        items.value[index].batches = response.data
        // Auto-select first batch if FEFO is preferred and we are not keeping existing
        if (!keepExistingStockId || !items.value[index].medicine_stock_id) {
            if (response.data.length > 0) {
                items.value[index].medicine_stock_id = response.data[0].id
            }
        }
    } catch (error) {
        console.error("Failed to fetch batches", error)
    }
}

onMounted(() => {
    isInitialized = true
    if (dispenseDirectly.value) {
        items.value.forEach((item, index) => {
            if (!item.medicine_stock_id) {
                if (!item.batches || item.batches.length === 0) {
                    fetchBatches(item.medicine_id, index, true)
                }
            }
        })
    }
})

watch(dispenseDirectly, (newVal) => {
    if (newVal) {
        items.value.forEach((item, index) => {
            if (!item.batches || item.batches.length === 0) {
                fetchBatches(item.medicine_id, index)
            }
        })
    }
})

const removeItem = (index) => {
    items.value.splice(index, 1)
}

const sendPrescription = async () => {
    if (items.value.length === 0) {
        saveError.value = 'Pilih minimal satu obat.'
        return
    }

    // Validate instructions and stock if direct dispense
    const invalid = items.value.find(i => !i.instructions.trim() || i.quantity < 1)
    if (invalid) {
        saveError.value = 'Lengkapi instruksi pakai dan kuantitas untuk semua obat.'
        return
    }

    if (dispenseDirectly.value) {
        const outOfStock = items.value.find(i => i.quantity > i.available_stock)
        if (outOfStock) {
            saveError.value = `Stok tidak mencukupi untuk ${outOfStock.name}.`
            return
        }
    }

    isSaving.value = true
    saveError.value = ''
    saveMessage.value = ''

    try {
        const response = await axios.post(route('prescriptions.draft', props.visit.id), {
            notes: notes.value,
            dispense_directly: dispenseDirectly.value,
            items: items.value.map(i => ({
                medicine_id: i.medicine_id,
                quantity: i.quantity,
                instructions: `${i.freq} ${i.meal_time}`,
                medicine_stock_id: i.medicine_stock_id || null
            }))
        })

        if (response.data.success) {
            saveMessage.value = response.data.message
            isSaved.value = true
            setTimeout(() => { saveMessage.value = '' }, 3000)
        }
    } catch (error) {
        saveError.value = error.response?.data?.message || 'Terjadi kesalahan saat menyimpan resep.'
    } finally {
        isSaving.value = false
    }
}

defineExpose({
    items,
    isSaved
})
</script>

<template>
    <div class="bg-indigo-50/50 p-4 border border-indigo-100 rounded-xl mt-6">
        <h2 class="font-semibold flex items-center justify-between gap-2 text-indigo-900 mb-4 text-lg border-b border-indigo-200/50 pb-2">
            <span class="flex items-center gap-2">
                 <Package class="w-5 h-5 text-indigo-600" /> Pemberian Obat (Langsung)
            </span>
            <span v-if="saveMessage" class="text-xs text-emerald-600 bg-emerald-100 px-2 py-1 rounded flex items-center gap-1">
                <CheckCircle2 class="w-3 h-3" /> {{ saveMessage }}
            </span>
            <span v-if="saveError" class="text-xs text-red-600 bg-red-100 px-2 py-1 rounded flex items-center gap-1">
                <AlertCircle class="w-3 h-3" /> {{ saveError }}
            </span>
        </h2>

        <div class="space-y-4">
            <!-- Search Bar -->
            <div class="relative">
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                        <input 
                            v-model="search"
                            @input="onSearchInput"
                            @focus="search.length >= 2 && searchMedicines(search)"
                            type="text" 
                            placeholder="Cari obat (min. 2 karakter)..." 
                            class="w-full pl-9 pr-4 py-2 text-sm bg-white border border-indigo-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                        >
                        <RefreshCw v-if="isSearching" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 animate-spin" />
                    </div>
                </div>

                <!-- Dropdown -->
                <div v-if="showDropdown && searchResults.length > 0" class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                    <button 
                        v-for="med in searchResults" 
                        :key="med.id"
                        @click="selectMedicine(med)"
                        type="button"
                        class="w-full px-4 py-2 text-left hover:bg-indigo-50 flex items-center justify-between border-b border-slate-100 last:border-0 transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <div>
                            <div class="text-sm font-semibold text-slate-800">{{ med.name }}</div>
                            <div class="text-xs text-slate-500">{{ med.form }}</div>
                        </div>
                        <div class="text-xs font-medium" :class="med.available_stock > 0 ? 'text-emerald-600' : 'text-danger'">
                            Stok: {{ med.available_stock }} {{ med.unit }}
                        </div>
                    </button>
                </div>
                <div v-else-if="showDropdown && search.length >= 2 && !isSearching" class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-lg p-3 text-center text-sm text-slate-500">
                    Tidak ada obat ditemukan atau stok habis.
                </div>
            </div>

            <!-- Selected Items List -->
            <div v-if="items.length > 0" class="space-y-3">
                <div v-for="(item, index) in items" :key="item.id" class="bg-white p-3 rounded-lg border border-indigo-100 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="flex-1">
                            <div class="font-semibold text-sm text-slate-800">{{ item.name }}</div>
                            <div class="text-xs text-slate-500">Tersedia: {{ item.available_stock }} {{ item.unit }}</div>
                        </div>
                        
                        <div class="flex-1 flex gap-2">
                            <input 
                                v-model="item.freq" 
                                type="text" 
                                placeholder="3x1" 
                                class="w-16 text-sm bg-slate-50 border border-slate-200 rounded focus:ring-1 focus:ring-indigo-500 p-1.5 text-center"
                                required
                            >
                            <select 
                                v-model="item.meal_time"
                                class="flex-1 text-sm bg-slate-50 border border-slate-200 rounded focus:ring-1 focus:ring-indigo-500 p-1.5"
                            >
                                <option value="Sesudah Makan">Sesudah Makan</option>
                                <option value="Sebelum Makan">Sebelum Makan</option>
                                <option value="Saat Makan">Saat Makan</option>
                                <option value="Pagi">Pagi saja</option>
                                <option value="Malam">Malam saja</option>
                            </select>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="flex items-center">
                                <input 
                                    v-model="item.quantity" 
                                    type="number" 
                                    min="1" 
                                    class="w-16 text-sm bg-slate-50 border border-slate-200 rounded focus:ring-1 focus:ring-indigo-500 p-1.5 text-center"
                                    required
                                >
                                <span class="text-xs text-slate-500 ml-1">{{ item.unit }}</span>
                            </div>
                            <button type="button" @click="removeItem(index)" class="p-1.5 text-red-500 hover:bg-red-50 rounded transition-colors" title="Hapus">
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <!-- Batch Selection (Only if Direct Dispense is ON) -->
                    <div v-if="dispenseDirectly" class="pt-2 border-t border-slate-50">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Pilih Stok / Batch <span class="text-red-500">*</span></label>
                        <select 
                            v-model="item.medicine_stock_id"
                            class="w-full text-xs bg-emerald-50/50 border border-emerald-100 rounded p-1.5 focus:ring-1 focus:ring-emerald-500"
                            required
                        >
                            <option value="" disabled>-- Pilih Batch --</option>
                            <option 
                                v-for="batch in item.batches" 
                                :key="batch.id" 
                                :value="batch.id"
                                :disabled="batch.quantity < item.quantity"
                            >
                                Batch: {{ batch.batch_number || '-' }} | Exp: {{ new Date(batch.expiry_date).toLocaleDateString('id-ID') }} | Sisa: {{ batch.quantity }}
                            </option>
                        </select>
                        <p v-if="item.batches?.length === 0" class="text-[10px] text-red-500 mt-1 italic">
                            Tidak ada stok batch tersedia untuk obat ini.
                        </p>
                    </div>
                </div>
            </div>
            <div v-if="items.length > 0 && !isSaved" class="mt-3 flex justify-end">
                <button 
                    @click="sendPrescription"
                    type="button" 
                    class="px-4 py-2 rounded-xl text-sm font-bold transition-all flex items-center gap-2 disabled:opacity-50 shadow-sm bg-emerald-600 hover:bg-emerald-700 text-white shadow-emerald-200"
                    :disabled="isSaving"
                >
                    <RefreshCw v-if="isSaving" class="w-4 h-4 animate-spin" />
                    <CheckCircle2 v-else class="w-4 h-4" />
                    Simpan & Berikan Obat
                </button>
            </div>
            <div v-if="isSaved" class="mt-3 flex justify-end">
                <span class="px-4 py-2 bg-emerald-50 text-emerald-700 font-bold rounded-xl text-sm flex items-center gap-2 border border-emerald-200">
                    <CheckCircle2 class="w-4 h-4" /> Obat Sudah Diberikan
                </span>
            </div>
        </div>
    </div>
</template>
