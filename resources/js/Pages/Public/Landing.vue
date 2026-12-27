<script setup>
import { computed, ref, watch } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import AppLogo from '@/Components/UI/AppLogo.vue'
import {
    Stethoscope, Building2, Calendar, Clock, HeartPulse, ClipboardList,
    Pill, ShieldCheck, ArrowRight, CheckCircle2, Search, Printer, RefreshCw,
    Phone, Mail, MapPin, UserPlus, UserCheck, Menu, X, AlertCircle, Users
} from 'lucide-vue-next'

const props = defineProps({
    clinics: { type: Array, default: () => [] },
    doctors: { type: Array, default: () => [] },
    queueStats: { type: Array, default: () => [] },
    today: { type: String, required: true },
    maxDate: { type: String, required: true },
    registrationTicket: { type: Object, default: null },
    isAuthenticated: { type: Boolean, default: false },
})

const page = usePage()
const appName = computed(() => page.props.app?.name || 'KlinikYayasan')

const mobileNavOpen = ref(false)
const liveQueueStats = ref([...props.queueStats])
const selectedHeroClinicId = ref(props.clinics[0]?.id ?? null)
const refreshingQueue = ref(false)
const lastUpdated = ref(new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }))
const activeTicket = ref(props.registrationTicket)

watch(
    () => props.registrationTicket,
    (val) => {
        if (val) {
            activeTicket.value = val
            scrollToSection('daftar-periksa')
        }
    }
)

watch(
    () => props.queueStats,
    (val) => {
        if (val) liveQueueStats.value = [...val]
    }
)

const lookupIdentifier = ref('')
const lookupLoading = ref(false)
const lookupError = ref('')
const foundPatient = ref(null)
const foundPatients = ref([])

const form = useForm({
    registration_mode: 'new',
    clinic_id: props.clinics[0]?.id ?? '',
    doctor_id: '',
    visit_date: props.today,
    visit_type: 'regular',
    chief_complaint: '',
    patient_id: '',
    identifier: '',
    patient_type: 'umum',
    name: '',
    gender: 'L',
    date_of_birth: '',
    phone: '',
    nik: '',
    bpjs_number: '',
    address: '',
    nis: '',
    class_level: '',
    school_name: '',
    dormitory_room: '',
    parent_phone: '',
    employee_id: '',
    position: '',
    department: '',
})

const filteredDoctors = computed(() => {
    if (!form.clinic_id) return []
    return props.doctors.filter((d) => Number(d.clinic_id) === Number(form.clinic_id))
})

watch(
    () => form.clinic_id,
    () => {
        if (!filteredDoctors.value.some((d) => Number(d.id) === Number(form.doctor_id))) {
            form.doctor_id = ''
        }
    }
)

const heroStat = computed(() =>
    liveQueueStats.value.find((s) => Number(s.clinic_id) === Number(selectedHeroClinicId.value)) ||
    liveQueueStats.value[0] ||
    null
)

const totalVisitsToday = computed(() =>
    liveQueueStats.value.reduce((sum, s) => sum + (Number(s.total_today) || 0), 0)
)

const doctorsForClinic = (clinicId) =>
    props.doctors.filter((d) => Number(d.clinic_id) === Number(clinicId))

const services = [
    {
        num: '01',
        title: 'Poli Umum & Konsultasi',
        desc: 'Pemeriksaan kesehatan harian, diagnosis terstruktur, serta penjadwalan kontrol ulang bersama dokter jaga.',
        icon: Stethoscope,
    },
    {
        num: '02',
        title: 'Umum, Santri & Karyawan',
        desc: 'Pencatatan terpisah dan rapi bagi pasien masyarakat umum, santri asrama, maupun pegawai internal.',
        icon: Users,
    },
    {
        num: '03',
        title: 'Rekam Medis & Farmasi',
        desc: 'Catatan medis SOAP, kode ICD-10, resep digital langsung ke apotek, serta pemantauan batch dan kadaluarsa.',
        icon: Pill,
    },
    {
        num: '04',
        title: 'Medical Check-Up (MCU)',
        desc: 'Pemeriksaan kesehatan berkala per semester lengkap dengan parameter laboratorium dan riwayat hasil.',
        icon: HeartPulse,
    },
]

const scrollToSection = (id) => {
    mobileNavOpen.value = false
    const el = document.getElementById(id)
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

const chooseClinicAndRegister = (clinicId) => {
    form.clinic_id = clinicId
    activeTicket.value = null
    scrollToSection('daftar-periksa')
}

const switchMode = (mode) => {
    form.registration_mode = mode
    form.clearErrors()
    if (mode === 'new') {
        foundPatient.value = null
        foundPatients.value = []
        form.patient_id = ''
        form.identifier = ''
        lookupError.value = ''
    }
}

const searchExistingPatient = async () => {
    lookupError.value = ''
    foundPatient.value = null
    foundPatients.value = []
    form.patient_id = ''
    form.identifier = ''

    const term = lookupIdentifier.value.trim()
    if (term.length < 4) {
        lookupError.value = 'Masukkan minimal 4 karakter No. Rekam Medis, NIK, atau Nomor WhatsApp.'
        return
    }

    lookupLoading.value = true
    try {
        const { data } = await axios.post(route('public.patient.lookup'), {
            identifier: term,
        })
        if (data?.found && data.multiple && Array.isArray(data.patients)) {
            foundPatients.value = data.patients
        } else if (data?.found && data.patient) {
            foundPatient.value = data.patient
            form.patient_id = data.patient.id
            form.identifier = term
        }
    } catch (err) {
        lookupError.value =
            err.response?.data?.message ||
            err.response?.data?.errors?.identifier?.[0] ||
            'Gagal mencari data pasien. Silakan coba lagi.'
    } finally {
        lookupLoading.value = false
    }
}

const selectFoundPatient = (patient) => {
    foundPatient.value = patient
    foundPatients.value = []
    form.patient_id = patient.id
    form.identifier = lookupIdentifier.value.trim()
}

const clearFoundPatient = () => {
    foundPatient.value = null
    foundPatients.value = []
    form.patient_id = ''
    form.identifier = ''
    lookupIdentifier.value = ''
    lookupError.value = ''
}

const refreshQueue = async () => {
    refreshingQueue.value = true
    try {
        const { data } = await axios.get(route('public.queue.status'))
        if (Array.isArray(data?.queueStats)) {
            liveQueueStats.value = data.queueStats
            lastUpdated.value = data.updated_at || lastUpdated.value
        }
    } finally {
        refreshingQueue.value = false
    }
}

const submitRegistration = () => {
    form.post(route('public.register.store'), {
        preserveScroll: true,
        onSuccess: (resp) => {
            if (resp.props?.registrationTicket) {
                activeTicket.value = resp.props.registrationTicket
            }
            if (Array.isArray(resp.props?.queueStats)) {
                liveQueueStats.value = [...resp.props.queueStats]
            }
            scrollToSection('daftar-periksa')
        },
    })
}

const resetForAnotherPatient = () => {
    activeTicket.value = null
    foundPatient.value = null
    foundPatients.value = []
    lookupIdentifier.value = ''
    lookupError.value = ''
    form.reset(
        'doctor_id',
        'chief_complaint',
        'patient_id',
        'identifier',
        'name',
        'date_of_birth',
        'phone',
        'nik',
        'bpjs_number',
        'address',
        'nis',
        'class_level',
        'school_name',
        'dormitory_room',
        'parent_phone',
        'employee_id',
        'position',
        'department'
    )
    form.visit_date = props.today
    form.clearErrors()
}

const printTicket = () => window.print()

const formatDisplayDate = (dateStr) => {
    if (!dateStr) return '-'
    const [y, m, d] = dateStr.split('-').map(Number)
    if (!y || !m || !d) return dateStr
    return new Date(y, m - 1, d).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    })
}

const formatQueueNo = (num) => {
    if (num === null || num === undefined) return '—'
    return String(num).padStart(2, '0')
}
</script>

<template>
    <Head :title="`${appName} — Pendaftaran Periksa Online`" />

    <div class="min-h-screen bg-[#F6F4EE] text-[#16201D] flex flex-col">
        <!-- Navbar -->
        <header class="sticky top-0 z-40 bg-[#FFFEFA]/95 backdrop-blur-xs border-b border-[#E5E0D5] print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="#top" class="flex items-center gap-2.5 shrink-0">
                    <AppLogo class="w-9 h-9 shrink-0" />
                    <div>
                        <p class="font-display font-semibold text-[#16201D] text-base leading-tight">{{ appName }}</p>
                        <p class="text-[10px] text-[#55615C] tracking-wide hidden sm:block">Aplikasi Manajemen Klinik Yayasan</p>
                    </div>
                </a>

                <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-[#55615C]">
                    <button type="button" @click="scrollToSection('layanan')" class="hover:text-[#135D4D] transition-colors cursor-pointer">Layanan</button>
                    <button type="button" @click="scrollToSection('klinik-dokter')" class="hover:text-[#135D4D] transition-colors cursor-pointer">Klinik & Dokter</button>
                    <button type="button" @click="scrollToSection('antrean-live')" class="hover:text-[#135D4D] transition-colors cursor-pointer">Antrean Hari Ini</button>
                    <button type="button" @click="scrollToSection('daftar-periksa')" class="hover:text-[#135D4D] transition-colors cursor-pointer">Daftar Periksa</button>
                </nav>

                <div class="hidden md:flex items-center gap-2.5">
                    <Link
                        :href="isAuthenticated ? route('dashboard') : route('login')"
                        class="btn btn-secondary btn-sm"
                    >
                        {{ isAuthenticated ? 'Dashboard' : 'Masuk Staf' }}
                    </Link>
                    <button type="button" @click="scrollToSection('daftar-periksa')" class="btn btn-primary btn-sm">
                        Daftar Periksa
                        <ArrowRight class="w-3.5 h-3.5" />
                    </button>
                </div>

                <button
                    type="button"
                    @click="mobileNavOpen = !mobileNavOpen"
                    class="md:hidden p-2 rounded-md text-[#55615C] hover:bg-[#EFECE3]"
                    aria-label="Menu"
                >
                    <X v-if="mobileNavOpen" class="w-5 h-5" />
                    <Menu v-else class="w-5 h-5" />
                </button>
            </div>

            <div v-if="mobileNavOpen" class="md:hidden border-t border-[#E5E0D5] bg-[#FFFEFA] px-4 py-4 space-y-2">
                <button type="button" @click="scrollToSection('layanan')" class="block w-full text-left py-2 text-sm font-medium text-[#2B3833]">Layanan</button>
                <button type="button" @click="scrollToSection('klinik-dokter')" class="block w-full text-left py-2 text-sm font-medium text-[#2B3833]">Klinik & Dokter</button>
                <button type="button" @click="scrollToSection('antrean-live')" class="block w-full text-left py-2 text-sm font-medium text-[#2B3833]">Antrean Hari Ini</button>
                <button type="button" @click="scrollToSection('daftar-periksa')" class="block w-full text-left py-2 text-sm font-medium text-[#2B3833]">Daftar Periksa</button>
                <div class="pt-3 border-t border-[#ECE7DC] flex flex-col gap-2">
                    <button type="button" @click="scrollToSection('daftar-periksa')" class="btn btn-primary w-full">Daftar Periksa</button>
                    <Link :href="isAuthenticated ? route('dashboard') : route('login')" class="btn btn-secondary w-full">
                        {{ isAuthenticated ? 'Dashboard Staf' : 'Masuk Staf' }}
                    </Link>
                </div>
            </div>
        </header>

        <!-- Editorial Hero -->
        <section id="top" class="border-b border-[#E5E0D5] print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20">
                <div class="grid lg:grid-cols-12 gap-12 lg:gap-14 items-center">
                    <div class="lg:col-span-7">
                        <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-[#C26D3A] font-semibold mb-5">
                            Layanan Pendaftaran Mandiri
                        </p>

                        <h1 class="font-display text-4xl sm:text-5xl lg:text-[3.5rem] font-semibold leading-[1.08] text-[#16201D]">
                            Daftar periksa lebih tenang,
                            <span class="text-[#135D4D] italic font-medium">tanpa antre di loket.</span>
                        </h1>

                        <p class="mt-6 text-[#55615C] text-base sm:text-lg leading-relaxed max-w-xl">
                            Ambil nomor antrean digital untuk pasien umum, santri, dan karyawan di seluruh cabang {{ appName }}.
                            Pantau giliran pemeriksaan langsung dari ponsel Anda.
                        </p>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <button type="button" @click="scrollToSection('daftar-periksa')" class="btn btn-primary btn-lg">
                                Daftar Periksa Sekarang
                                <ArrowRight class="w-4 h-4" />
                            </button>
                            <button type="button" @click="scrollToSection('antrean-live')" class="btn btn-secondary btn-lg">
                                <Clock class="w-4 h-4 text-[#135D4D]" />
                                Cek Antrean Hari Ini
                            </button>
                        </div>

                        <div class="mt-12 pt-7 border-t border-[#DFD9CB] grid grid-cols-3 divide-x divide-[#DFD9CB] max-w-md">
                            <div class="pr-5">
                                <p class="font-display text-3xl font-semibold text-[#16201D] tabular-nums leading-none">{{ clinics.length }}</p>
                                <p class="text-xs text-[#55615C] mt-1.5">Cabang Klinik</p>
                            </div>
                            <div class="px-5">
                                <p class="font-display text-3xl font-semibold text-[#16201D] tabular-nums leading-none">{{ doctors.length }}</p>
                                <p class="text-xs text-[#55615C] mt-1.5">Dokter Aktif</p>
                            </div>
                            <div class="pl-5">
                                <p class="font-display text-3xl font-semibold text-[#135D4D] tabular-nums leading-none">{{ totalVisitsToday }}</p>
                                <p class="text-xs text-[#55615C] mt-1.5">Kunjungan Hari Ini</p>
                            </div>
                        </div>
                    </div>

                    <!-- Clinical Queue Ledger Card -->
                    <div class="lg:col-span-5">
                        <div class="bg-[#FFFEFA] border border-[#DDD7C9] rounded-xl overflow-hidden" style="box-shadow: var(--shadow-card-hover)">
                            <div class="bg-[#0F241F] text-[#F6F4EE] px-6 py-4 flex items-center justify-between">
                                <div>
                                    <p class="font-mono text-[10px] uppercase tracking-[0.14em] text-[#E39A6C]">Papan Antrean</p>
                                    <p class="text-xs text-[#A6B8B1] mt-0.5">{{ formatDisplayDate(today) }}</p>
                                </div>
                                <button
                                    type="button"
                                    @click="refreshQueue"
                                    class="p-2 rounded-md border border-white/15 hover:bg-white/10 transition-colors cursor-pointer"
                                    title="Perbarui antrean"
                                >
                                    <RefreshCw class="w-3.5 h-3.5 text-[#F6F4EE]" :class="{ 'animate-spin': refreshingQueue }" />
                                </button>
                            </div>

                            <div class="p-6">
                                <!-- Clinic Switcher -->
                                <div class="flex flex-wrap gap-1.5 mb-5">
                                    <button
                                        v-for="stat in liveQueueStats"
                                        :key="stat.clinic_id"
                                        type="button"
                                        @click="selectedHeroClinicId = stat.clinic_id"
                                        class="px-2.5 py-1.5 rounded-md text-xs font-semibold border transition-colors cursor-pointer"
                                        :class="Number(selectedHeroClinicId) === Number(stat.clinic_id)
                                            ? 'bg-[#E6F2EE] text-[#135D4D] border-[#135D4D]'
                                            : 'bg-[#F6F4EE] text-[#55615C] border-[#E5E0D5] hover:border-[#C5BDB0]'"
                                    >
                                        {{ stat.clinic_name }}
                                    </button>
                                </div>

                                <div v-if="heroStat">
                                    <div class="border border-dashed border-[#D6CFC2] bg-[#F6F4EE] rounded-lg px-5 py-6 text-center">
                                        <p class="font-mono text-[10px] uppercase tracking-[0.14em] text-[#55615C]">Sedang Dilayani</p>
                                        <p class="font-display text-6xl font-semibold text-[#135D4D] tabular-nums leading-none my-2.5">
                                            {{ formatQueueNo(heroStat.serving_queue) }}
                                        </p>
                                        <p class="text-xs text-[#55615C]">
                                            Nomor berikutnya:
                                            <span class="font-mono font-semibold text-[#16201D]">#{{ formatQueueNo(heroStat.next_queue) }}</span>
                                        </p>
                                    </div>

                                    <div class="grid grid-cols-3 divide-x divide-[#ECE7DC] border-y border-[#ECE7DC] my-5 py-3 text-center">
                                        <div>
                                            <p class="font-display text-2xl font-semibold text-[#A35A11] tabular-nums leading-none">{{ heroStat.waiting_count }}</p>
                                            <p class="text-[11px] text-[#55615C] mt-1">Menunggu</p>
                                        </div>
                                        <div>
                                            <p class="font-display text-2xl font-semibold text-[#C26D3A] tabular-nums leading-none">{{ heroStat.in_progress_count }}</p>
                                            <p class="text-[11px] text-[#55615C] mt-1">Diperiksa</p>
                                        </div>
                                        <div>
                                            <p class="font-display text-2xl font-semibold text-[#16795A] tabular-nums leading-none">{{ heroStat.done_count }}</p>
                                            <p class="text-[11px] text-[#55615C] mt-1">Selesai</p>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        @click="chooseClinicAndRegister(heroStat.clinic_id)"
                                        class="btn btn-primary w-full justify-center py-2.5"
                                    >
                                        Ambil Antrean di {{ heroStat.clinic_name }}
                                        <ArrowRight class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Editorial Numbered Services -->
        <section id="layanan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-20 print:hidden">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
                <div class="max-w-xl">
                    <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-[#C26D3A] font-semibold mb-2">Layanan Klinik</p>
                    <h2 class="font-display text-3xl sm:text-4xl font-semibold text-[#16201D] leading-tight">
                        Pelayanan Kesehatan Terintegrasi
                    </h2>
                </div>
                <p class="text-sm text-[#55615C] max-w-sm leading-relaxed">
                    Satu alur pelayanan dari pendaftaran mandiri, ruang periksa dokter, hingga pengambilan obat di farmasi.
                </p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <div v-for="item in services" :key="item.num" class="border-t-2 border-[#16201D]/15 pt-5">
                    <div class="flex items-center justify-between mb-4">
                        <span class="font-mono text-xs font-semibold text-[#C26D3A]">{{ item.num }}</span>
                        <component :is="item.icon" class="w-4.5 h-4.5 text-[#135D4D]" />
                    </div>
                    <h3 class="font-display text-xl font-semibold text-[#16201D] leading-snug">{{ item.title }}</h3>
                    <p class="text-sm text-[#55615C] mt-2.5 leading-relaxed">{{ item.desc }}</p>
                </div>
            </div>
        </section>

        <!-- Clinics & Doctors -->
        <section id="klinik-dokter" class="bg-[#EFECE3] border-y border-[#DFD9CB] py-16 lg:py-20 print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-xl mb-12">
                    <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-[#C26D3A] font-semibold mb-2">Lokasi & Tenaga Medis</p>
                    <h2 class="font-display text-3xl sm:text-4xl font-semibold text-[#16201D] leading-tight">
                        Cabang Klinik & Jadwal Dokter
                    </h2>
                </div>

                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div v-for="clinic in clinics" :key="clinic.id" class="card flex flex-col justify-between p-6">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-4 pb-4 border-b border-[#ECE7DC]">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-md bg-[#E6F2EE] text-[#135D4D] flex items-center justify-center shrink-0">
                                        <Building2 class="w-4.5 h-4.5" />
                                    </div>
                                    <h3 class="font-display text-xl font-semibold text-[#16201D] leading-tight">{{ clinic.name }}</h3>
                                </div>
                                <span class="badge badge-active shrink-0">Buka</span>
                            </div>

                            <div class="space-y-2 text-sm text-[#55615C]">
                                <p v-if="clinic.address" class="flex items-start gap-2.5">
                                    <MapPin class="w-4 h-4 text-[#8B948F] shrink-0 mt-0.5" />
                                    <span>{{ clinic.address }}</span>
                                </p>
                                <p v-if="clinic.phone" class="flex items-center gap-2.5 font-mono text-xs">
                                    <Phone class="w-3.5 h-3.5 text-[#8B948F] shrink-0" />
                                    <span>{{ clinic.phone }}</span>
                                </p>
                                <p v-if="clinic.email" class="flex items-center gap-2.5 text-xs">
                                    <Mail class="w-3.5 h-3.5 text-[#8B948F] shrink-0" />
                                    <span>{{ clinic.email }}</span>
                                </p>
                            </div>

                            <div class="mt-5 pt-4 border-t border-[#ECE7DC]">
                                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#7C847F] mb-3">Dokter Bertugas</p>
                                <div v-if="doctorsForClinic(clinic.id).length" class="divide-y divide-[#ECE7DC]">
                                    <div
                                        v-for="doc in doctorsForClinic(clinic.id)"
                                        :key="doc.id"
                                        class="py-2.5 first:pt-0 last:pb-0 flex items-start justify-between gap-2"
                                    >
                                        <div>
                                            <p class="text-sm font-semibold text-[#16201D]">{{ doc.name }}</p>
                                            <p class="text-xs text-[#135D4D]">{{ doc.specialization }}</p>
                                        </div>
                                        <span class="font-mono text-[11px] text-[#55615C] bg-[#F6F4EE] border border-[#E5E0D5] px-2 py-0.5 rounded shrink-0">
                                            {{ doc.schedule_days }}
                                        </span>
                                    </div>
                                </div>
                                <p v-else class="text-xs text-[#7C847F] italic">Jadwal dokter sedang diperbarui.</p>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="chooseClinicAndRegister(clinic.id)"
                            class="btn btn-primary w-full mt-6 justify-center"
                        >
                            Daftar di Klinik Ini
                            <ArrowRight class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Self-Registration Form -->
        <section id="daftar-periksa" class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-20 w-full">
            <div class="text-center max-w-2xl mx-auto mb-10 print:hidden">
                <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-[#C26D3A] font-semibold mb-2">Pendaftaran Online</p>
                <h2 class="font-display text-3xl sm:text-4xl font-semibold text-[#16201D]">Formulir Pendaftaran Periksa</h2>
                <p class="text-[#55615C] text-sm sm:text-base mt-2.5">
                    Pasien baru dapat mengisi biodata singkat. Pasien lama cukup mencari No. Rekam Medis, NIK, atau Nomor WhatsApp.
                </p>
            </div>

            <!-- Printable Ticket Slip -->
            <div
                v-if="activeTicket"
                id="registration-ticket"
                class="bg-[#FFFEFA] border-2 border-[#135D4D] rounded-xl overflow-hidden mb-10"
                style="box-shadow: var(--shadow-card-hover)"
            >
                <div class="bg-[#0F241F] text-[#F6F4EE] px-6 py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-lg bg-[#1A4B3E] border border-white/10 flex items-center justify-center shrink-0">
                            <CheckCircle2 class="w-5 h-5 text-[#6ED4AE]" />
                        </div>
                        <div>
                            <h3 class="font-display text-xl font-semibold">Bukti Pendaftaran Periksa</h3>
                            <p class="text-xs text-[#A6B8B1]">Tunjukkan bukti ini kepada petugas loket saat tiba di klinik.</p>
                        </div>
                    </div>
                    <span class="font-mono px-3 py-1 rounded bg-[#1A4B3E] border border-white/15 text-[11px] font-semibold uppercase tracking-wider self-start sm:self-center">
                        {{ activeTicket.status_label }}
                    </span>
                </div>

                <div class="p-6 sm:p-8">
                    <div class="grid md:grid-cols-12 gap-7 items-center">
                        <div class="md:col-span-4 text-center p-6 rounded-lg bg-[#F6F4EE] border border-dashed border-[#CFC8B9]">
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#55615C]">Nomor Antrean</p>
                            <p class="font-display text-6xl font-semibold text-[#135D4D] tabular-nums my-2 leading-none">
                                #{{ formatQueueNo(activeTicket.queue_number) }}
                            </p>
                            <p class="text-xs font-semibold text-[#16201D] mt-2">{{ activeTicket.clinic_name }}</p>
                            <p class="text-[11px] text-[#55615C] mt-0.5">{{ formatDisplayDate(activeTicket.visit_date) }}</p>
                        </div>

                        <div class="md:col-span-8 grid sm:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.06em] text-[#7C847F] font-semibold">No. Rekam Medis</p>
                                <p class="font-bold text-[#16201D] font-mono mt-0.5 flex items-center gap-2 flex-wrap">
                                    {{ activeTicket.medical_record_number }}
                                    <span v-if="activeTicket.is_new_patient" class="badge badge-active text-[10px]">
                                        Pasien Baru
                                    </span>
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.06em] text-[#7C847F] font-semibold">Nama Pasien</p>
                                <p class="font-semibold text-[#16201D] mt-0.5">{{ activeTicket.patient_name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.06em] text-[#7C847F] font-semibold">Kategori</p>
                                <p class="font-medium text-[#2B3833] mt-0.5">{{ activeTicket.patient_type_label }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.06em] text-[#7C847F] font-semibold">Jenis Layanan</p>
                                <p class="font-medium text-[#2B3833] mt-0.5">{{ activeTicket.visit_type_label }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.06em] text-[#7C847F] font-semibold">Dokter Tujuan</p>
                                <p class="font-medium text-[#2B3833] mt-0.5">{{ activeTicket.doctor_name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.06em] text-[#7C847F] font-semibold">Waktu Registrasi</p>
                                <p class="font-mono text-xs text-[#2B3833] mt-1">{{ activeTicket.registered_at }}</p>
                            </div>
                            <div class="sm:col-span-2 pt-3 border-t border-dashed border-[#DFD9CB]">
                                <p class="text-[11px] uppercase tracking-[0.06em] text-[#7C847F] font-semibold">Keluhan Utama</p>
                                <p class="text-[#2B3833] mt-1">{{ activeTicket.chief_complaint }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-5 border-t border-[#ECE7DC] flex flex-wrap gap-3 justify-end print:hidden">
                        <button type="button" @click="printTicket" class="btn btn-secondary">
                            <Printer class="w-4 h-4" />
                            Cetak / Simpan Bukti
                        </button>
                        <button type="button" @click="resetForAnotherPatient" class="btn btn-primary">
                            <UserPlus class="w-4 h-4" />
                            Daftar Pasien Lain
                        </button>
                    </div>
                </div>
            </div>

            <!-- Registration Form Folio -->
            <div v-else class="card overflow-hidden print:hidden">
                <div class="grid grid-cols-2 border-b border-[#E5E0D5] bg-[#EFECE3]">
                    <button
                        type="button"
                        @click="switchMode('new')"
                        class="flex items-center justify-center gap-2 py-4 px-4 text-sm font-semibold transition-colors border-b-2 cursor-pointer"
                        :class="form.registration_mode === 'new'
                            ? 'bg-[#FFFEFA] text-[#135D4D] border-[#135D4D]'
                            : 'text-[#55615C] border-transparent hover:text-[#16201D]'"
                    >
                        <UserPlus class="w-4 h-4" />
                        Pasien Baru
                    </button>
                    <button
                        type="button"
                        @click="switchMode('existing')"
                        class="flex items-center justify-center gap-2 py-4 px-4 text-sm font-semibold transition-colors border-b-2 cursor-pointer"
                        :class="form.registration_mode === 'existing'
                            ? 'bg-[#FFFEFA] text-[#135D4D] border-[#135D4D]'
                            : 'text-[#55615C] border-transparent hover:text-[#16201D]'"
                    >
                        <UserCheck class="w-4 h-4" />
                        Pasien Lama (Terdaftar)
                    </button>
                </div>

                <form @submit.prevent="submitRegistration" class="p-6 sm:p-8 space-y-8">
                    <!-- Existing Patient Lookup -->
                    <div v-if="form.registration_mode === 'existing'" class="space-y-4">
                        <div>
                            <h3 class="font-display text-xl font-semibold text-[#16201D]">Cari Data Pasien Terdaftar</h3>
                            <p class="text-xs text-[#55615C] mt-1">
                                Masukkan No. Rekam Medis (contoh: <code class="font-mono px-1.5 py-0.5 bg-[#EFECE3] rounded text-[#16201D]">RM-UMM-0001</code>), NIK, atau Nomor WhatsApp (contoh: <code class="font-mono px-1.5 py-0.5 bg-[#EFECE3] rounded text-[#16201D]">0812...</code> / <code class="font-mono px-1.5 py-0.5 bg-[#EFECE3] rounded text-[#16201D]">+62812...</code>).
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3">
                            <div class="relative flex-1">
                                <Search class="w-4 h-4 text-[#8B948F] absolute left-3.5 top-1/2 -translate-y-1/2" />
                                <input
                                    v-model="lookupIdentifier"
                                    type="text"
                                    class="form-input pl-10"
                                    placeholder="No. RM, NIK, atau Nomor WhatsApp"
                                    @keyup.enter.prevent="searchExistingPatient"
                                />
                            </div>
                            <button
                                type="button"
                                @click="searchExistingPatient"
                                :disabled="lookupLoading"
                                class="btn btn-primary shrink-0"
                            >
                                <span v-if="lookupLoading" class="w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                <Search v-else class="w-4 h-4" />
                                Cari Data
                            </button>
                        </div>

                        <div v-if="lookupError" class="flex items-start gap-2.5 p-3.5 rounded-lg bg-[#FDEBEB] border border-[#ECC0C0] text-[#9F2727] text-sm">
                            <AlertCircle class="w-4 h-4 shrink-0 mt-0.5" />
                            <span>{{ lookupError }}</span>
                        </div>

                        <p v-if="form.errors.patient_id || form.errors.identifier" class="form-error">
                            {{ form.errors.patient_id || form.errors.identifier }}
                        </p>

                        <!-- Multiple matches selector (e.g. shared family WhatsApp number) -->
                        <div v-if="foundPatients.length" class="space-y-2.5">
                            <p class="text-xs font-semibold text-[#55615C]">
                                Ditemukan beberapa pasien dengan nomor ini. Pilih pasien yang akan periksa:
                            </p>
                            <div class="grid gap-2">
                                <button
                                    v-for="candidate in foundPatients"
                                    :key="candidate.id"
                                    type="button"
                                    @click="selectFoundPatient(candidate)"
                                    class="w-full flex items-center justify-between gap-3 p-3.5 rounded-lg border border-[#DDD7C9] bg-[#F6F4EE] hover:border-[#135D4D] hover:bg-[#E6F2EE]/60 text-left transition-colors cursor-pointer"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-9 h-9 rounded-md bg-[#135D4D] text-[#F6F4EE] flex items-center justify-center text-xs font-bold shrink-0">
                                            {{ candidate.name?.charAt(0) || 'P' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <p class="font-semibold text-sm text-[#16201D]">{{ candidate.name }}</p>
                                                <span class="badge badge-active text-[10px]">{{ candidate.patient_type_label }}</span>
                                            </div>
                                            <p class="text-xs text-[#55615C] font-mono mt-0.5">
                                                RM: {{ candidate.medical_record_number }} · HP: {{ candidate.phone_masked }}
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-semibold text-[#135D4D] shrink-0">Pilih</span>
                                </button>
                            </div>
                        </div>

                        <div v-if="foundPatient" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-lg bg-[#E6F5EE] border border-[#B3DEC9]">
                            <div class="flex items-center gap-3.5">
                                <div class="w-10 h-10 rounded-md bg-[#135D4D] text-[#F6F4EE] flex items-center justify-center font-bold shrink-0">
                                    {{ foundPatient.name?.charAt(0) || 'P' }}
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <p class="font-semibold text-[#16201D]">{{ foundPatient.name }}</p>
                                        <span class="badge badge-active text-[11px]">{{ foundPatient.patient_type_label }}</span>
                                    </div>
                                    <p class="text-xs text-[#2B3833] font-mono mt-0.5">
                                        RM: {{ foundPatient.medical_record_number }} · HP: {{ foundPatient.phone_masked }}
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="clearFoundPatient" class="text-xs font-semibold text-[#55615C] hover:text-[#B83232] cursor-pointer self-start sm:self-center">
                                Ganti Pasien
                            </button>
                        </div>
                    </div>

                    <!-- New Patient Form -->
                    <div v-else class="space-y-5">
                        <div>
                            <h3 class="font-display text-xl font-semibold text-[#16201D]">Biodata Pasien Baru</h3>
                            <p class="text-xs text-[#55615C] mt-1">Nomor Rekam Medis dibuat otomatis setelah formulir terkirim.</p>
                        </div>

                        <div>
                            <label class="form-label">Kategori Pasien</label>
                            <div class="grid grid-cols-3 gap-2 max-w-md">
                                <button
                                    v-for="opt in [
                                        { value: 'umum', label: 'Umum' },
                                        { value: 'santri', label: 'Santri' },
                                        { value: 'karyawan', label: 'Karyawan' },
                                    ]"
                                    :key="opt.value"
                                    type="button"
                                    @click="form.patient_type = opt.value"
                                    class="py-2.5 px-3 rounded-md text-sm font-semibold border transition-colors cursor-pointer"
                                    :class="form.patient_type === opt.value
                                        ? 'bg-[#E6F2EE] text-[#135D4D] border-[#135D4D]'
                                        : 'bg-[#FFFEFA] text-[#55615C] border-[#DDD7C9] hover:border-[#C5BDB0]'"
                                >
                                    {{ opt.label }}
                                </button>
                            </div>
                            <p v-if="form.errors.patient_type" class="form-error">{{ form.errors.patient_type }}</p>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label class="form-label">Nama Lengkap <span class="text-[#B83232]">*</span></label>
                                <input v-model="form.name" type="text" class="form-input" placeholder="Sesuai KTP / kartu identitas" />
                                <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                            </div>

                            <div>
                                <label class="form-label">Jenis Kelamin <span class="text-[#B83232]">*</span></label>
                                <select v-model="form.gender" class="form-input">
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                                <p v-if="form.errors.gender" class="form-error">{{ form.errors.gender }}</p>
                            </div>

                            <div>
                                <label class="form-label">Tanggal Lahir <span class="text-[#B83232]">*</span></label>
                                <input v-model="form.date_of_birth" type="date" :max="today" class="form-input" />
                                <p v-if="form.errors.date_of_birth" class="form-error">{{ form.errors.date_of_birth }}</p>
                            </div>

                            <div>
                                <label class="form-label">No. HP / WhatsApp <span class="text-[#B83232]">*</span></label>
                                <input v-model="form.phone" type="tel" class="form-input" placeholder="0812xxxxxxxx" />
                                <p v-if="form.errors.phone" class="form-error">{{ form.errors.phone }}</p>
                            </div>

                            <div>
                                <label class="form-label">NIK <span class="text-[#7C847F] font-normal">(opsional)</span></label>
                                <input v-model="form.nik" type="text" class="form-input font-mono" placeholder="16 digit NIK" />
                                <p v-if="form.errors.nik" class="form-error">{{ form.errors.nik }}</p>
                            </div>

                            <div>
                                <label class="form-label">No. BPJS <span class="text-[#7C847F] font-normal">(opsional)</span></label>
                                <input v-model="form.bpjs_number" type="text" class="form-input font-mono" placeholder="Nomor kartu BPJS" />
                                <p v-if="form.errors.bpjs_number" class="form-error">{{ form.errors.bpjs_number }}</p>
                            </div>

                            <div>
                                <label class="form-label">Alamat <span class="text-[#7C847F] font-normal">(opsional)</span></label>
                                <input v-model="form.address" type="text" class="form-input" placeholder="Alamat domisili saat ini" />
                                <p v-if="form.errors.address" class="form-error">{{ form.errors.address }}</p>
                            </div>
                        </div>

                        <div v-if="form.patient_type === 'santri'" class="p-4 rounded-lg bg-[#F6F4EE] border border-[#E5E0D5] space-y-4">
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#55615C]">Data Tambahan Santri (Opsional)</p>
                            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                <div>
                                    <label class="form-label">NIS</label>
                                    <input v-model="form.nis" type="text" class="form-input font-mono" placeholder="Nomor Induk Santri" />
                                </div>
                                <div>
                                    <label class="form-label">Kelas</label>
                                    <input v-model="form.class_level" type="text" class="form-input" placeholder="Contoh: 10-A" />
                                </div>
                                <div>
                                    <label class="form-label">Sekolah</label>
                                    <input v-model="form.school_name" type="text" class="form-input" placeholder="MTs / MA / SMP / SMA" />
                                </div>
                                <div>
                                    <label class="form-label">Kamar / Asrama</label>
                                    <input v-model="form.dormitory_room" type="text" class="form-input" placeholder="Asrama Putra A-01" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="form-label">No. HP Orang Tua / Wali</label>
                                    <input v-model="form.parent_phone" type="tel" class="form-input" placeholder="0812xxxxxxxx" />
                                </div>
                            </div>
                        </div>

                        <div v-if="form.patient_type === 'karyawan'" class="p-4 rounded-lg bg-[#F6F4EE] border border-[#E5E0D5] space-y-4">
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#55615C]">Data Tambahan Karyawan (Opsional)</p>
                            <div class="grid sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="form-label">ID Karyawan</label>
                                    <input v-model="form.employee_id" type="text" class="form-input font-mono" placeholder="EMP-2026-0001" />
                                </div>
                                <div>
                                    <label class="form-label">Jabatan</label>
                                    <input v-model="form.position" type="text" class="form-input" placeholder="Guru / Staf" />
                                </div>
                                <div>
                                    <label class="form-label">Departemen</label>
                                    <input v-model="form.department" type="text" class="form-input" placeholder="Akademik / Keuangan" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Visit Details -->
                    <div class="pt-6 border-t border-[#ECE7DC] space-y-4">
                        <div>
                            <h3 class="font-display text-xl font-semibold text-[#16201D]">Detail Kunjungan</h3>
                            <p class="text-xs text-[#55615C] mt-1">Pilih jadwal untuk hari ini hingga maksimal 7 hari ke depan.</p>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Lokasi Klinik <span class="text-[#B83232]">*</span></label>
                                <select v-model="form.clinic_id" class="form-input">
                                    <option v-for="clinic in clinics" :key="clinic.id" :value="clinic.id">
                                        {{ clinic.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.clinic_id" class="form-error">{{ form.errors.clinic_id }}</p>
                            </div>

                            <div>
                                <label class="form-label">Tanggal Periksa <span class="text-[#B83232]">*</span></label>
                                <input v-model="form.visit_date" type="date" :min="today" :max="maxDate" class="form-input" />
                                <p v-if="form.errors.visit_date" class="form-error">{{ form.errors.visit_date }}</p>
                            </div>

                            <div>
                                <label class="form-label">Jenis Layanan <span class="text-[#B83232]">*</span></label>
                                <select v-model="form.visit_type" class="form-input">
                                    <option value="regular">Pemeriksaan Umum</option>
                                    <option value="mcu">Medical Check-Up (MCU)</option>
                                </select>
                                <p v-if="form.errors.visit_type" class="form-error">{{ form.errors.visit_type }}</p>
                            </div>

                            <div>
                                <label class="form-label">Pilih Dokter <span class="text-[#7C847F] font-normal">(opsional)</span></label>
                                <select v-model="form.doctor_id" class="form-input">
                                    <option value="">Dokter Tersedia (Otomatis)</option>
                                    <option v-for="doc in filteredDoctors" :key="doc.id" :value="doc.id">
                                        {{ doc.name }} — {{ doc.specialization }}
                                    </option>
                                </select>
                                <p v-if="form.errors.doctor_id" class="form-error">{{ form.errors.doctor_id }}</p>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="form-label">Keluhan Utama / Keperluan <span class="text-[#B83232]">*</span></label>
                                <textarea
                                    v-model="form.chief_complaint"
                                    rows="3"
                                    class="form-input"
                                    placeholder="Contoh: Demam sejak 2 hari disertai batuk ringan..."
                                ></textarea>
                                <p v-if="form.errors.chief_complaint" class="form-error">{{ form.errors.chief_complaint }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-t border-[#ECE7DC]">
                        <p class="text-xs text-[#55615C] flex items-center gap-1.5">
                            <ShieldCheck class="w-4 h-4 text-[#135D4D] shrink-0" />
                            Data pasien hanya digunakan untuk pelayanan medis klinik.
                        </p>
                        <button
                            type="submit"
                            :disabled="form.processing || (form.registration_mode === 'existing' && !foundPatient)"
                            class="btn btn-primary btn-lg shrink-0"
                        >
                            <span v-if="form.processing" class="w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                            <ClipboardList v-else class="w-4 h-4" />
                            Kirim Pendaftaran & Ambil Antrean
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Live Queue Ledger Board -->
        <section id="antrean-live" class="bg-[#EFECE3] border-t border-[#DFD9CB] py-16 print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                    <div>
                        <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-[#C26D3A] font-semibold mb-2">Status Antrean</p>
                        <h2 class="font-display text-3xl font-semibold text-[#16201D]">Pantau Antrean Hari Ini</h2>
                        <p class="text-[#55615C] text-sm mt-1">
                            Pembaruan terakhir: <span class="font-mono font-semibold text-[#16201D]">{{ lastUpdated }}</span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="refreshQueue"
                        :disabled="refreshingQueue"
                        class="btn btn-secondary self-start sm:self-auto"
                    >
                        <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': refreshingQueue }" />
                        Perbarui Antrean
                    </button>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    <div v-for="stat in liveQueueStats" :key="stat.clinic_id" class="card p-6">
                        <div class="flex items-center justify-between gap-2 pb-4 mb-5 border-b border-[#ECE7DC]">
                            <h3 class="font-display text-lg font-semibold text-[#16201D]">{{ stat.clinic_name }}</h3>
                            <span class="font-mono text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-[#E6F5EE] text-[#126349] border border-[#B3DEC9]">
                                Aktif
                            </span>
                        </div>

                        <div class="rounded-lg bg-[#F6F4EE] border border-dashed border-[#D6CFC2] p-4 text-center mb-4">
                            <p class="font-mono text-[10px] uppercase tracking-[0.12em] text-[#55615C]">Sedang Dilayani</p>
                            <p class="font-display text-5xl font-semibold text-[#135D4D] tabular-nums mt-1 leading-none">
                                {{ formatQueueNo(stat.serving_queue) }}
                            </p>
                        </div>

                        <div class="grid grid-cols-3 divide-x divide-[#ECE7DC] text-center pt-1">
                            <div>
                                <p class="font-display text-xl font-semibold text-[#A35A11] tabular-nums leading-none">{{ stat.waiting_count }}</p>
                                <p class="text-[11px] text-[#55615C] mt-1">Menunggu</p>
                            </div>
                            <div>
                                <p class="font-display text-xl font-semibold text-[#16795A] tabular-nums leading-none">{{ stat.done_count }}</p>
                                <p class="text-[11px] text-[#55615C] mt-1">Selesai</p>
                            </div>
                            <div>
                                <p class="font-display text-xl font-semibold text-[#16201D] tabular-nums leading-none">{{ stat.total_today }}</p>
                                <p class="text-[11px] text-[#55615C] mt-1">Total</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-[#0F241F] text-[#A6B8B1] mt-auto border-t-2 border-[#C26D3A] print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-9 flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="flex items-center gap-3">
                    <AppLogo class="w-9 h-9 shrink-0" />
                    <div>
                        <p class="font-display text-base font-semibold text-[#F6F4EE] leading-tight">{{ appName }}</p>
                        <p class="text-[11px] text-[#7C958C]">Aplikasi Manajemen Klinik Yayasan · Open Source (Apache-2.0)</p>
                        <p class="text-[11px] text-[#8DA39B] mt-0.5">
                            Dikembangkan oleh <span class="text-[#F6F4EE] font-medium">Saiful Anwar</span> ·
                            <a href="mailto:saiful.coder@gmail.com" class="hover:text-[#F6F4EE] transition-colors">saiful.coder@gmail.com</a> ·
                            <a href="https://wa.me/6285647166877" target="_blank" rel="noopener" class="hover:text-[#F6F4EE] transition-colors">085647166877</a>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-6 text-xs font-medium">
                    <button type="button" @click="scrollToSection('layanan')" class="hover:text-[#F6F4EE] transition-colors cursor-pointer">Layanan</button>
                    <button type="button" @click="scrollToSection('klinik-dokter')" class="hover:text-[#F6F4EE] transition-colors cursor-pointer">Klinik & Dokter</button>
                    <button type="button" @click="scrollToSection('antrean-live')" class="hover:text-[#F6F4EE] transition-colors cursor-pointer">Antrean Hari Ini</button>
                    <button type="button" @click="scrollToSection('daftar-periksa')" class="hover:text-[#F6F4EE] transition-colors cursor-pointer">Daftar Periksa</button>
                    <Link :href="isAuthenticated ? route('dashboard') : route('login')" class="text-[#E39A6C] hover:text-[#F3BE98] transition-colors">
                        {{ isAuthenticated ? 'Dashboard Staf' : 'Portal Staf' }}
                    </Link>
                </div>

                <p class="text-xs font-mono text-[#7C958C]">© {{ new Date().getFullYear() }} {{ appName }}</p>
            </div>
        </footer>
    </div>
</template>

<style scoped>
@media print {
    #registration-ticket {
        border: 1px solid #16201d !important;
        box-shadow: none !important;
        margin: 0 !important;
    }
}
</style>
