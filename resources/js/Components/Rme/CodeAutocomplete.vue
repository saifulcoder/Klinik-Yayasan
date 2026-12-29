<script setup>
import { ref, watch, onBeforeUnmount } from 'vue'
import axios from 'axios'
import { Search, Loader2 } from 'lucide-vue-next'

const props = defineProps({
    endpoint: {
        type: String,
        required: true,
    },
    defaults: {
        type: Array,
        default: () => [],
    },
    placeholder: {
        type: String,
        default: 'Cari kode atau nama...',
    },
    clearOnSelect: {
        type: Boolean,
        default: true,
    },
})

const emit = defineEmits(['select'])

const query = ref('')
const results = ref([])
const loading = ref(false)
const open = ref(false)
const activeIndex = ref(-1)
const containerRef = ref(null)

let debounceTimer = null

const fetchCodes = async (term) => {
    loading.value = true
    try {
        const { data } = await axios.get(props.endpoint, {
            params: { q: term || undefined },
        })
        results.value = Array.isArray(data) ? data : []
        activeIndex.value = results.value.length ? 0 : -1
    } catch {
        results.value = []
    } finally {
        loading.value = false
    }
}

watch(query, (val) => {
    if (!open.value) return
    clearTimeout(debounceTimer)
    debounceTimer = setTimeout(() => {
        fetchCodes(val.trim())
    }, 220)
})

const onFocus = () => {
    open.value = true
    if (!query.value.trim() && props.defaults.length) {
        results.value = props.defaults
        activeIndex.value = 0
    } else {
        fetchCodes(query.value.trim())
    }
}

const selectItem = (item) => {
    const description = item.name_id || item.name_en || ''
    emit('select', {
        code: item.code,
        description,
        name_id: item.name_id,
        name_en: item.name_en,
        category: item.category,
    })
    open.value = false
    activeIndex.value = -1
    if (props.clearOnSelect) {
        query.value = ''
    } else {
        query.value = `${item.code} — ${description}`
    }
}

const onKeydown = (e) => {
    if (!open.value) {
        if (e.key === 'ArrowDown') {
            onFocus()
        }
        return
    }
    if (e.key === 'ArrowDown') {
        e.preventDefault()
        if (results.value.length) {
            activeIndex.value = (activeIndex.value + 1) % results.value.length
        }
    } else if (e.key === 'ArrowUp') {
        e.preventDefault()
        if (results.value.length) {
            activeIndex.value = (activeIndex.value - 1 + results.value.length) % results.value.length
        }
    } else if (e.key === 'Enter' && activeIndex.value >= 0 && results.value[activeIndex.value]) {
        e.preventDefault()
        selectItem(results.value[activeIndex.value])
    } else if (e.key === 'Escape') {
        open.value = false
    }
}

const handleClickOutside = (e) => {
    if (containerRef.value && !containerRef.value.contains(e.target)) {
        open.value = false
    }
}

if (typeof window !== 'undefined') {
    window.addEventListener('mousedown', handleClickOutside)
}

onBeforeUnmount(() => {
    clearTimeout(debounceTimer)
    if (typeof window !== 'undefined') {
        window.removeEventListener('mousedown', handleClickOutside)
    }
})
</script>

<template>
    <div ref="containerRef" class="relative">
        <div class="relative">
            <Search class="w-4 h-4 text-[#8B948F] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
                v-model="query"
                type="text"
                class="form-input pl-9 pr-9 text-sm"
                :placeholder="placeholder"
                @focus="onFocus"
                @keydown="onKeydown"
                autocomplete="off"
            />
            <Loader2
                v-if="loading"
                class="w-4 h-4 text-[#135D4D] animate-spin absolute right-3 top-1/2 -translate-y-1/2"
            />
        </div>

        <div
            v-if="open"
            class="absolute z-30 left-0 right-0 mt-1.5 bg-[#FFFEFA] border border-[#DDD7C9] rounded-lg overflow-hidden max-h-64 overflow-y-auto"
            style="box-shadow: var(--shadow-modal)"
        >
            <div v-if="!results.length && !loading" class="px-3.5 py-3 text-xs text-[#7C847F]">
                Tidak ada kode yang cocok. Anda tetap bisa mengisi manual di bawah.
            </div>
            <button
                v-for="(item, idx) in results"
                :key="item.code"
                type="button"
                @mousedown.prevent="selectItem(item)"
                class="w-full text-left px-3.5 py-2.5 flex items-start justify-between gap-3 border-b border-[#F2EFE7] last:border-b-0 transition-colors cursor-pointer"
                :class="idx === activeIndex ? 'bg-[#E6F2EE]' : 'hover:bg-[#F6F4EE]'"
            >
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-[#0F241F] text-[#F6F4EE] shrink-0">
                            {{ item.code }}
                        </span>
                        <span class="text-xs font-semibold text-[#16201D] truncate">
                            {{ item.name_id || item.name_en }}
                        </span>
                    </div>
                    <p v-if="item.name_id && item.name_en" class="text-[11px] text-[#7C847F] mt-0.5 truncate pl-0.5">
                        {{ item.name_en }}
                    </p>
                </div>
                <span v-if="item.category" class="text-[10px] font-mono uppercase tracking-wide text-[#55615C] bg-[#EFECE3] px-1.5 py-0.5 rounded shrink-0">
                    {{ item.category }}
                </span>
            </button>
        </div>
    </div>
</template>
