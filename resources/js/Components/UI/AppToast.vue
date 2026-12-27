<script setup>
import { ref, watch, computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { CheckCircle, AlertCircle, Info, X } from 'lucide-vue-next'

const page = usePage()
const toasts = ref([])
let toastId = 0

const addToast = (type, message) => {
    const id = ++toastId
    toasts.value.push({ id, type, message })
    setTimeout(() => {
        removeToast(id)
    }, 4000)
}

const removeToast = (id) => {
    toasts.value = toasts.value.filter(t => t.id !== id)
}

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) addToast('success', flash.success)
        if (flash?.error) addToast('error', flash.error)
        if (flash?.info) addToast('info', flash.info)
    },
    { deep: true, immediate: true }
)

const iconComponent = (type) => {
    switch (type) {
        case 'success': return CheckCircle
        case 'error': return AlertCircle
        case 'info': return Info
        default: return Info
    }
}

const toastClasses = (type) => {
    switch (type) {
        case 'success': return 'bg-[#FFFEFA] border-[#E5E0D5] border-l-4 border-l-[#16795A] text-[#16201D]'
        case 'error': return 'bg-[#FFFEFA] border-[#E5E0D5] border-l-4 border-l-[#B83232] text-[#16201D]'
        case 'info': return 'bg-[#FFFEFA] border-[#E5E0D5] border-l-4 border-l-[#1E5C7B] text-[#16201D]'
        default: return 'bg-[#FFFEFA] border-[#E5E0D5] text-[#16201D]'
    }
}

const iconColor = (type) => {
    switch (type) {
        case 'success': return 'text-[#16795A]'
        case 'error': return 'text-[#B83232]'
        case 'info': return 'text-[#1E5C7B]'
        default: return 'text-[#55615C]'
    }
}
</script>

<template>
    <Teleport to="body">
        <div class="fixed top-4 right-4 z-[9999] flex flex-col gap-2 max-w-sm">
            <TransitionGroup
                enter-active-class="transition-all duration-300 ease-out"
                enter-from-class="opacity-0 translate-x-8 scale-95"
                enter-to-class="opacity-100 translate-x-0 scale-100"
                leave-active-class="transition-all duration-200 ease-in"
                leave-from-class="opacity-100 translate-x-0"
                leave-to-class="opacity-0 translate-x-8 scale-95"
            >
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    class="flex items-start gap-3 px-4 py-3 rounded-lg border"
                    :class="toastClasses(toast.type)"
                    style="box-shadow: var(--shadow-modal)"
                >
                    <component :is="iconComponent(toast.type)" class="w-4.5 h-4.5 mt-0.5 shrink-0" :class="iconColor(toast.type)" />
                    <p class="text-sm font-medium flex-1">{{ toast.message }}</p>
                    <button @click="removeToast(toast.id)" class="mt-0.5 p-0.5 text-[#7C847F] hover:text-[#16201D] transition-colors shrink-0 cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>
