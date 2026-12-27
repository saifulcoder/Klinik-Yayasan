<script setup>
import { watch } from 'vue'
import { X } from 'lucide-vue-next'

const props = defineProps({
    show: Boolean,
    maxWidth: { type: String, default: 'lg' },
    title: String,
})

const emit = defineEmits(['close'])

const maxWidthClass = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-xl',
    '2xl': 'max-w-2xl',
    '3xl': 'max-w-3xl',
    '4xl': 'max-w-4xl',
    '5xl': 'max-w-5xl',
    '6xl': 'max-w-6xl',
    '7xl': 'max-w-7xl',
    full: 'max-w-[95vw]',
}

watch(() => props.show, (val) => {
    document.body.style.overflow = val ? 'hidden' : ''
})
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-[#0F241F]/60 backdrop-blur-xs" @click="emit('close')" />

                <Transition
                    enter-active-class="transition-all duration-200 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-2"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition-all duration-150 ease-in"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div
                        v-if="show"
                        class="relative bg-[#FFFEFA] border border-[#E5E0D5] rounded-xl w-full overflow-hidden"
                        :class="maxWidthClass[maxWidth] || maxWidthClass.lg"
                        style="box-shadow: var(--shadow-modal)"
                    >
                        <div v-if="title" class="flex items-center justify-between px-6 py-4 border-b border-[#ECE7DC]">
                            <h3 class="font-display text-lg font-semibold text-[#16201D]">{{ title }}</h3>
                            <button
                                @click="emit('close')"
                                class="p-1.5 rounded-md text-[#55615C] hover:text-[#16201D] hover:bg-[#EFECE3] transition-colors cursor-pointer"
                            >
                                <X class="w-4.5 h-4.5" />
                            </button>
                        </div>

                        <div class="px-6 py-5 max-h-[70vh] overflow-y-auto">
                            <slot name="body">
                                <slot />
                            </slot>
                        </div>

                        <div v-if="$slots.footer" class="px-6 py-4 border-t border-[#ECE7DC] bg-[#F6F4EE] flex items-center justify-end gap-3">
                            <slot name="footer" />
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
