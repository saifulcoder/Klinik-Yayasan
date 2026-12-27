<script setup>
import { ref, watch } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { Upload, FileDown, FileSpreadsheet, Users, GraduationCap, Building2 } from 'lucide-vue-next'

const form = useForm({
    type: 'umum',
    file: null,
})

const fileInputRef = ref(null)

const handleFileChange = (e) => {
    form.file = e.target.files[0]
}

const clearFile = () => {
    form.file = null
    if (fileInputRef.value) {
        fileInputRef.value.value = ''
    }
}

const downloadTemplate = () => {
    window.location.href = route('patients.import.template', { type: form.type })
}

const submit = () => {
    form.post(route('patients.import.store'), {
        preserveScroll: true,
        onSuccess: () => {
            clearFile()
            form.reset('file')
        },
    })
}
</script>

<template>
    <Head title="Import Data Pasien" />
    <AppLayout>
        <div class="max-w-3xl mx-auto">
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-slate-800">Import Data Pasien</h1>
                <p class="text-sm text-slate-500 mt-1">Upload file Excel untuk menambahkan data pasien secara massal</p>
            </div>

            <div class="card p-6">
                <!-- Template Download Section -->
                <div class="mb-8 p-4 bg-primary/5 border border-primary/20 rounded-xl flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-white rounded-lg shadow-sm border border-slate-100 text-primary shrink-0">
                            <FileSpreadsheet class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-700 text-sm">Download Template Excel</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Gunakan template ini untuk mengisi data pasien sebelum di-upload.</p>
                        </div>
                    </div>
                    <button @click="downloadTemplate" type="button" class="btn btn-secondary border-primary/20 text-primary hover:bg-primary/10 shrink-0 inline-flex items-center gap-2 text-sm w-full sm:w-auto">
                        <FileDown class="w-4 h-4" /> Download Template
                    </button>
                </div>

                <!-- Upload Form -->
                <form @submit.prevent="submit" class="space-y-6">
                    <div>
                        <label class="form-label font-bold text-slate-700 mb-2">Pilih Tipe Pasien yang Diimport <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <!-- Type: Umum -->
                            <label class="relative flex flex-col items-center justify-center p-4 border-2 rounded-xl cursor-pointer transition-all duration-200"
                                :class="form.type === 'umum' ? 'border-primary bg-primary/5 text-primary' : 'border-slate-200 hover:border-slate-300 bg-white text-slate-500'">
                                <input type="radio" v-model="form.type" value="umum" class="sr-only" />
                                <Users class="w-6 h-6 mb-2" :class="form.type === 'umum' ? 'text-primary' : 'text-slate-400'" />
                                <span class="font-bold text-sm">Pasien Umum</span>
                            </label>
                            
                            <!-- Type: Santri -->
                            <label class="relative flex flex-col items-center justify-center p-4 border-2 rounded-xl cursor-pointer transition-all duration-200"
                                :class="form.type === 'santri' ? 'border-primary bg-primary/5 text-primary' : 'border-slate-200 hover:border-slate-300 bg-white text-slate-500'">
                                <input type="radio" v-model="form.type" value="santri" class="sr-only" />
                                <GraduationCap class="w-6 h-6 mb-2" :class="form.type === 'santri' ? 'text-primary' : 'text-slate-400'" />
                                <span class="font-bold text-sm">Data Santri</span>
                            </label>
                            
                            <!-- Type: Karyawan -->
                            <label class="relative flex flex-col items-center justify-center p-4 border-2 rounded-xl cursor-pointer transition-all duration-200"
                                :class="form.type === 'karyawan' ? 'border-primary bg-primary/5 text-primary' : 'border-slate-200 hover:border-slate-300 bg-white text-slate-500'">
                                <input type="radio" v-model="form.type" value="karyawan" class="sr-only" />
                                <Building2 class="w-6 h-6 mb-2" :class="form.type === 'karyawan' ? 'text-primary' : 'text-slate-400'" />
                                <span class="font-bold text-sm">Data Karyawan</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="form-label font-bold text-slate-700 mb-2">Upload File Excel <span class="text-rose-500">*</span></label>
                        <div 
                            class="border-2 border-dashed rounded-xl p-8 text-center relative transition-colors"
                            :class="form.file ? 'border-primary bg-primary/5' : 'border-slate-300 hover:border-primary/50 bg-slate-50'"
                        >
                            <input 
                                ref="fileInputRef"
                                type="file" 
                                @change="handleFileChange" 
                                accept=".xlsx,.xls,.csv"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                            />
                            
                            <div v-if="!form.file" class="pointer-events-none">
                                <div class="w-12 h-12 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center mx-auto mb-3">
                                    <Upload class="w-6 h-6" />
                                </div>
                                <p class="text-slate-700 font-semibold mb-1">Klik atau seret file ke area ini</p>
                                <p class="text-xs text-slate-500">Mendukung file .xlsx, .xls maksimal 5MB</p>
                            </div>
                            
                            <div v-else class="pointer-events-none flex flex-col items-center">
                                <FileSpreadsheet class="w-10 h-10 text-primary mb-2" />
                                <p class="text-slate-800 font-bold max-w-full truncate px-4">{{ form.file.name }}</p>
                                <p class="text-xs text-slate-500 mt-1">{{ (form.file.size / 1024).toFixed(2) }} KB</p>
                            </div>
                        </div>
                        <div v-if="form.file" class="flex justify-end mt-2">
                            <button type="button" @click="clearFile" class="text-xs text-rose-500 font-semibold hover:text-rose-600 hover:underline">
                                Hapus File Terpilih
                            </button>
                        </div>
                        <p v-if="form.errors.file" class="form-error mt-2">{{ form.errors.file }}</p>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                        <p class="text-xs text-slate-400 max-w-sm">
                            <span class="font-bold text-amber-500">Info:</span> Baris data dengan Nama dan Tanggal Lahir yang sudah ada di database akan dilewati secara otomatis untuk mencegah duplikasi.
                        </p>
                        <button type="submit" class="btn btn-primary inline-flex items-center gap-2 px-6" :disabled="!form.file || form.processing">
                            <span v-if="form.processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                            <Upload v-else class="w-4 h-4" />
                            {{ form.processing ? 'Mengimport...' : 'Mulai Import' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
