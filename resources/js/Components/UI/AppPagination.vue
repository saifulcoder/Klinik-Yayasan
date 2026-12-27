<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

const props = defineProps({
    links: Array,
    from: Number,
    to: Number,
    total: Number,
})

const filteredLinks = computed(() => {
    return props.links?.filter((_, i) => i > 0 && i < props.links.length - 1) || []
})
</script>

<template>
    <div v-if="links && links.length > 3" class="flex items-center justify-between px-1 py-3">
        <p class="text-sm text-slate-500">
            Menampilkan <span class="font-semibold text-slate-700">{{ from }}</span>
            — <span class="font-semibold text-slate-700">{{ to }}</span>
            dari <span class="font-semibold text-slate-700">{{ total }}</span> data
        </p>
        <div class="flex items-center gap-1">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    class="inline-flex items-center justify-center min-w-[34px] h-[34px] px-2 rounded-lg text-sm font-medium transition-all duration-200"
                    :class="link.active
                        ? 'bg-primary text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100'"
                    v-html="link.label"
                    preserve-scroll
                />
                <span
                    v-else
                    class="inline-flex items-center justify-center min-w-[34px] h-[34px] px-2 rounded-lg text-sm text-slate-300"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
