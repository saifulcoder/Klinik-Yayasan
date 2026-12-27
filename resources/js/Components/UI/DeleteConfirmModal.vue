<script setup>
import AppModal from './AppModal.vue'
import { AlertTriangle } from 'lucide-vue-next'

defineProps({
    show: Boolean,
    title: { type: String, default: 'Konfirmasi Hapus' },
    message: { type: String, default: 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.' },
    processing: Boolean,
})

const emit = defineEmits(['close', 'confirm'])
</script>

<template>
    <AppModal :show="show" max-width="sm" @close="emit('close')">
        <div class="text-center py-2">
            <div class="mx-auto w-14 h-14 rounded-full bg-red-50 flex items-center justify-center mb-4">
                <AlertTriangle class="w-7 h-7 text-danger" />
            </div>
            <h3 class="text-lg font-semibold text-slate-800 mb-2">{{ title }}</h3>
            <p class="text-sm text-slate-500">{{ message }}</p>
        </div>
        <template #footer>
            <button @click="emit('close')" class="btn btn-secondary" :disabled="processing">Batal</button>
            <button @click="emit('confirm')" class="btn btn-danger" :disabled="processing">
                <span v-if="processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                <span v-else>Ya, Hapus</span>
            </button>
        </template>
    </AppModal>
</template>
