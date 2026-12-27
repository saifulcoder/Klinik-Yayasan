<script setup>
import { ref } from 'vue'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { 
    Settings, User, Lock, Building2, Save, 
    ShieldCheck, Bell, Smartphone, Globe
} from 'lucide-vue-next'

const props = defineProps({
    clinic: Object,
    auth_user: Object,
})

const activeTab = ref('profile')

// User Profile Form
const profileForm = useForm({
    name: props.auth_user.name,
    email: props.auth_user.email,
})

const updateProfile = () => {
    profileForm.patch(route('settings.profile.update'), {
        preserveScroll: true
    })
}

// Password Form
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
})

const updatePassword = () => {
    passwordForm.patch(route('settings.password.update'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset()
    })
}

// Clinic Form
const clinicForm = useForm({
    name: props.clinic?.name || '',
    address: props.clinic?.address || '',
    phone: props.clinic?.phone || '',
    email: props.clinic?.email || '',
})

const updateClinic = () => {
    clinicForm.patch(route('settings.clinic.update'), {
        preserveScroll: true
    })
}

const userRole = usePage().props.auth.user.role
const canManageClinic = ['super_admin', 'manager'].includes(userRole)
</script>

<template>
    <Head title="Pengaturan" />
    <AppLayout>
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                <Settings class="w-6 h-6 text-primary" /> Pengaturan Sistem
            </h1>
            <p class="text-sm text-slate-500 mt-1">Kelola profil Anda dan konfigurasi klinik KlinikYayasan</p>
        </div>

        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Sidebar Nav -->
            <div class="w-full lg:w-64 shrink-0">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <button 
                        @click="activeTab = 'profile'"
                        class="w-full flex items-center gap-3 px-4 py-4 text-sm font-bold transition-colors border-b border-slate-100"
                        :class="activeTab === 'profile' ? 'bg-primary/5 text-primary border-r-4 border-r-primary' : 'text-slate-600 hover:bg-slate-50'"
                    >
                        <User class="w-4 h-4" /> Profil Saya
                    </button>
                    <button 
                        @click="activeTab = 'password'"
                        class="w-full flex items-center gap-3 px-4 py-4 text-sm font-bold transition-colors border-b border-slate-100"
                        :class="activeTab === 'password' ? 'bg-primary/5 text-primary border-r-4 border-r-primary' : 'text-slate-600 hover:bg-slate-50'"
                    >
                        <Lock class="w-4 h-4" /> Keamanan & Sandi
                    </button>
                    <button 
                        v-if="canManageClinic"
                        @click="activeTab = 'clinic'"
                        class="w-full flex items-center gap-3 px-4 py-4 text-sm font-bold transition-colors border-b border-slate-100"
                        :class="activeTab === 'clinic' ? 'bg-primary/5 text-primary border-r-4 border-r-primary' : 'text-slate-600 hover:bg-slate-50'"
                    >
                        <Building2 class="w-4 h-4" /> Informasi Klinik
                    </button>
                    <div class="p-4 bg-slate-50">
                        <p class="text-[10px] uppercase font-bold text-slate-400 tracking-widest mb-2">Lainnya</p>
                        <div class="space-y-1 opacity-50 pointer-events-none">
                            <div class="flex items-center gap-2 text-xs text-slate-500 p-1"><Bell class="w-3 h-3"/> Notifikasi</div>
                            <div class="flex items-center gap-2 text-xs text-slate-500 p-1"><Globe class="w-3 h-3"/> Bahasa & Region</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="flex-1 max-w-4xl">
                <!-- Profile Tab -->
                <div v-if="activeTab === 'profile'" class="card p-8">
                    <h2 class="text-xl font-bold text-slate-800 mb-6">Informasi Profil</h2>
                    <form @submit.prevent="updateProfile" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="form-label">Nama Lengkap</label>
                                <input v-model="profileForm.name" type="text" class="form-input" required />
                                <p v-if="profileForm.errors.name" class="form-error">{{ profileForm.errors.name }}</p>
                            </div>
                            <div>
                                <label class="form-label">Alamat Email</label>
                                <input v-model="profileForm.email" type="email" class="form-input" required />
                                <p v-if="profileForm.errors.email" class="form-error">{{ profileForm.errors.email }}</p>
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="btn btn-primary" :disabled="profileForm.processing">
                                <Save class="w-4 h-4 mr-2 inline" /> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Password Tab -->
                <div v-if="activeTab === 'password'" class="card p-8">
                    <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                        <ShieldCheck class="w-5 h-5 text-emerald-500" /> Ubah Kata Sandi
                    </h2>
                    <form @submit.prevent="updatePassword" class="space-y-6 max-w-lg">
                        <div>
                            <label class="form-label">Kata Sandi Saat Ini</label>
                            <input v-model="passwordForm.current_password" type="password" class="form-input" required />
                            <p v-if="passwordForm.errors.current_password" class="form-error">{{ passwordForm.errors.current_password }}</p>
                        </div>
                        <hr class="border-slate-100">
                        <div>
                            <label class="form-label">Kata Sandi Baru</label>
                            <input v-model="passwordForm.password" type="password" class="form-input" required />
                            <p v-if="passwordForm.errors.password" class="form-error">{{ passwordForm.errors.password }}</p>
                        </div>
                        <div>
                            <label class="form-label">Konfirmasi Kata Sandi Baru</label>
                            <input v-model="passwordForm.password_confirmation" type="password" class="form-input" required />
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="btn btn-primary" :disabled="passwordForm.processing">
                                Perbarui Sandi
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Clinic Tab -->
                <div v-if="activeTab === 'clinic' && canManageClinic" class="card p-8">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="w-16 h-16 rounded-2xl bg-primary/10 flex items-center justify-center text-primary">
                            <Building2 class="w-8 h-8" />
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-slate-800 font-black">Profil Klinik</h2>
                            <p class="text-sm text-slate-500">Sesuaikan informasi publik unit klinik Anda</p>
                        </div>
                    </div>

                    <form @submit.prevent="updateClinic" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="form-label">Nama Klinik</label>
                                <input v-model="clinicForm.name" type="text" class="form-input" required />
                                <p v-if="clinicForm.errors.name" class="form-error">{{ clinicForm.errors.name }}</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label">Alamat Lengkap</label>
                                <textarea v-model="clinicForm.address" class="form-input" rows="3" required></textarea>
                                <p v-if="clinicForm.errors.address" class="form-error">{{ clinicForm.errors.address }}</p>
                            </div>
                            <div>
                                <label class="form-label font-bold flex items-center gap-2"><Smartphone class="w-4 h-4"/> Telepon Klinik</label>
                                <input v-model="clinicForm.phone" type="text" class="form-input" />
                                <p v-if="clinicForm.errors.phone" class="form-error">{{ clinicForm.errors.phone }}</p>
                            </div>
                            <div>
                                <label class="form-label font-bold flex items-center gap-2"><Globe class="w-4 h-4"/> Email Klinik</label>
                                <input v-model="clinicForm.email" type="email" class="form-input" />
                                <p v-if="clinicForm.errors.email" class="form-error">{{ clinicForm.errors.email }}</p>
                            </div>
                        </div>
                        <div class="flex justify-end pt-4">
                            <button type="submit" class="btn btn-primary" :disabled="clinicForm.processing">
                                Simpan Informasi Klinik
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
