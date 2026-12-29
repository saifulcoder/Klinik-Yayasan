<script setup>
import { ref, computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import AppModal from '@/Components/UI/AppModal.vue'
import PrescriptionForm from '@/Components/Doctor/PrescriptionForm.vue'
import CodeAutocomplete from '@/Components/Rme/CodeAutocomplete.vue'
import {
    User, ArrowLeft, Save, HeartPulse, Stethoscope, CalendarClock,
    CheckCircle2, Activity, Scissors, X, Plus, AlertTriangle, LogOut
} from 'lucide-vue-next'

const props = defineProps({
    visit: Object,
    history: Array,
    consciousnessOptions: { type: Array, default: () => [] },
    dischargeStatusOptions: { type: Array, default: () => [] },
    commonIcd10: { type: Array, default: () => [] },
    commonIcd9: { type: Array, default: () => [] },
})

const showHistoryModal = ref(false)
const selectedHistory = ref(null)
const prescriptionFormRef = ref(null)

const openHistoryDetail = (h) => {
    selectedHistory.value = h
    showHistoryModal.value = true
}

const patient = computed(() => props.visit.patient)

const patientAge = computed(() => {
    if (!patient.value?.date_of_birth) return null
    const birthDate = new Date(patient.value.date_of_birth)
    const today = new Date()
    let age = today.getFullYear() - birthDate.getFullYear()
    const monthDiff = today.getMonth() - birthDate.getMonth()
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age--
    }
    return age
})

const record = computed(() => props.visit.medical_record)

const form = useForm({
    subjective: record.value?.subjective || props.visit.chief_complaint || '',
    objective: record.value?.objective || '',
    assessment: record.value?.assessment || '',
    plan: record.value?.plan || '',
    icd10_code: record.value?.icd10_code || '',
    icd10_description: record.value?.icd10_description || '',
    secondary_diagnoses: Array.isArray(record.value?.secondary_diagnoses)
        ? record.value.secondary_diagnoses.map((d) => ({ code: d.code, description: d.description }))
        : [],
    icd9_procedures: Array.isArray(record.value?.icd9_procedures)
        ? record.value.icd9_procedures.map((p) => ({ code: p.code, description: p.description, notes: p.notes || '' }))
        : [],
    blood_pressure_systolic: record.value?.blood_pressure_systolic ?? '',
    blood_pressure_diastolic: record.value?.blood_pressure_diastolic ?? '',
    heart_rate: record.value?.heart_rate ?? '',
    respiratory_rate: record.value?.respiratory_rate ?? '',
    temperature: record.value?.temperature ?? '',
    weight: record.value?.weight ?? '',
    height: record.value?.height ?? '',
    oxygen_saturation: record.value?.oxygen_saturation ?? '',
    consciousness: record.value?.consciousness || 'compos_mentis',
    gcs_eye: record.value?.gcs_eye ?? 4,
    gcs_verbal: record.value?.gcs_verbal ?? 5,
    gcs_motor: record.value?.gcs_motor ?? 6,
    allergy_notes: record.value?.allergy_notes || patient.value?.allergies || '',
    physical_exam_notes: record.value?.physical_exam_notes || '',
    follow_up_date: record.value?.follow_up_date ? record.value.follow_up_date.substring(0, 10) : '',
    follow_up_notes: record.value?.follow_up_notes || '',
    discharge_status: record.value?.discharge_status || 'pulang_sehat',
})

const liveBmi = computed(() => {
    const w = parseFloat(form.weight)
    const h = parseFloat(form.height)
    if (!w || !h || w <= 0 || h <= 0) return null
    const hm = h / 100
    const value = Number((w / (hm * hm)).toFixed(2))
    let category = 'Obesitas II'
    let tone = 'bg-[#FDEBEB] text-[#9F2727] border-[#ECC0C0]'
    if (value < 18.5) {
        category = 'Berat Badan Kurang'
        tone = 'bg-[#FDF2E2] text-[#924E0A] border-[#EFD0A3]'
    } else if (value < 23.0) {
        category = 'Normal'
        tone = 'bg-[#E6F5EE] text-[#126349] border-[#B3DEC9]'
    } else if (value < 25.0) {
        category = 'Berat Badan Berlebih'
        tone = 'bg-[#F9EDE5] text-[#9E5225] border-[#E9C5AD]'
    } else if (value < 30.0) {
        category = 'Obesitas I'
        tone = 'bg-[#F9EDE5] text-[#9E5225] border-[#E9C5AD]'
    }
    return { value, category, tone }
})

const liveGcsTotal = computed(() => {
    const e = parseInt(form.gcs_eye, 10)
    const v = parseInt(form.gcs_verbal, 10)
    const m = parseInt(form.gcs_motor, 10)
    if ([e, v, m].some((n) => Number.isNaN(n))) return null
    return e + v + m
})

const onSelectPrimaryIcd10 = (item) => {
    form.icd10_code = item.code
    form.icd10_description = item.description
    if (!form.assessment.trim()) {
        form.assessment = `${item.code} - ${item.description}`
    }
}

const onAddSecondaryIcd10 = (item) => {
    if (item.code === form.icd10_code) return
    if (form.secondary_diagnoses.some((d) => d.code === item.code)) return
    form.secondary_diagnoses.push({
        code: item.code,
        description: item.description,
    })
}

const removeSecondaryDiagnosis = (idx) => {
    form.secondary_diagnoses.splice(idx, 1)
}

const onAddIcd9 = (item) => {
    if (form.icd9_procedures.some((p) => p.code === item.code)) return
    form.icd9_procedures.push({
        code: item.code,
        description: item.description,
        notes: '',
    })
}

const removeProcedure = (idx) => {
    form.icd9_procedures.splice(idx, 1)
}

const consciousnessLabel = (val) => {
    return props.consciousnessOptions.find((o) => o.value === val)?.label || val || '-'
}

const dischargeLabel = (val) => {
    return props.dischargeStatusOptions.find((o) => o.value === val)?.label || val || '-'
}

const submit = () => {
    if (
        prescriptionFormRef.value &&
        prescriptionFormRef.value.items.length > 0 &&
        !prescriptionFormRef.value.isSaved
    ) {
        alert('Mohon simpan resep obat terlebih dahulu dengan menekan tombol "Simpan & Berikan Obat".')
        return
    }

    form.post(route('medical-records.store', props.visit.id), {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head title="RME — Isi Rekam Medis" />
    <AppLayout>
        <!-- Editorial Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-[#E5E0D5]">
            <div class="flex items-start gap-3">
                <Link
                    :href="route('visits.index')"
                    class="p-2 mt-0.5 rounded-md bg-[#FFFEFA] border border-[#E5E0D5] text-[#55615C] hover:text-[#135D4D] hover:border-[#135D4D] transition-colors shrink-0"
                    aria-label="Kembali ke Antrean"
                >
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.12em] text-[#C26D3A] font-semibold mb-1">
                        Rekam Medis Elektronik (RME)
                    </p>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="font-display text-2xl font-semibold text-[#16201D] leading-tight">
                            {{ patient.name }}
                        </h1>
                        <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-[#E6F2EE] text-[#135D4D] border border-[#C6E0D7]">
                            {{ patient.medical_record_number }}
                        </span>
                    </div>
                    <p class="text-xs text-[#55615C] mt-1">
                        Antrean #{{ String(visit.queue_number).padStart(2, '0') }}
                        <span class="mx-1.5 text-[#CFC8B9]">·</span>
                        {{ new Date(visit.created_at).toLocaleString('id-ID', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
                        <span class="mx-1.5 text-[#CFC8B9]">·</span>
                        {{ visit.doctor?.user?.name || 'Poli Umum' }}
                    </p>
                </div>
            </div>

            <div v-if="visit.status === 'done'" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md bg-[#E6F5EE] text-[#126349] border border-[#B3DEC9] text-xs font-semibold self-start">
                <CheckCircle2 class="w-4 h-4" /> Kunjungan Selesai
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Left Pane: Patient Profile & History -->
            <div class="lg:col-span-4 space-y-5">
                <div class="card p-5 border-t-2 border-t-[#135D4D]">
                    <h2 class="font-display text-base font-semibold text-[#16201D] flex items-center gap-2 mb-4 pb-2.5 border-b border-[#ECE7DC]">
                        <User class="w-4 h-4 text-[#135D4D]" /> Profil Pasien
                    </h2>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-[#55615C]">Tipe Pasien</span>
                            <span class="font-mono uppercase text-[10px] font-semibold px-2 py-0.5 rounded bg-[#EFECE3] text-[#42504A] border border-[#DDD7C9]">
                                {{ patient.patient_type }}
                            </span>
                        </div>
                        <div class="flex justify-between border-t border-[#F2EFE7] pt-2.5">
                            <span class="text-[#55615C]">Tanggal Lahir</span>
                            <span class="font-medium text-[#16201D]">
                                {{ patient.date_of_birth ? new Date(patient.date_of_birth).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-' }}
                            </span>
                        </div>
                        <div class="flex justify-between border-t border-[#F2EFE7] pt-2.5">
                            <span class="text-[#55615C]">Umur</span>
                            <span class="font-medium text-[#16201D] tabular-nums">{{ patientAge !== null ? `${patientAge} Tahun` : '-' }}</span>
                        </div>
                        <div class="flex justify-between border-t border-[#F2EFE7] pt-2.5">
                            <span class="text-[#55615C]">Jenis Kelamin</span>
                            <span class="font-medium text-[#16201D]">{{ patient.gender === 'L' ? 'Laki-laki' : (patient.gender === 'P' ? 'Perempuan' : '-') }}</span>
                        </div>
                        <div class="flex justify-between border-t border-[#F2EFE7] pt-2.5">
                            <span class="text-[#55615C]">No. BPJS</span>
                            <span class="font-mono text-xs text-[#16201D]">{{ patient.bpjs_number || '-' }}</span>
                        </div>
                        <div class="flex justify-between border-t border-[#F2EFE7] pt-2.5">
                            <span class="text-[#55615C]">Gol. Darah</span>
                            <span class="font-mono font-semibold text-[#B83232]">{{ patient.blood_type || '-' }}</span>
                        </div>
                        <div class="border-t border-[#F2EFE7] pt-2.5">
                            <span class="flex items-center gap-1.5 text-xs font-semibold text-[#55615C] mb-1.5">
                                <AlertTriangle class="w-3.5 h-3.5 text-[#C26D3A]" /> Riwayat Alergi Pasien
                            </span>
                            <p
                                class="p-2.5 rounded-md border text-xs"
                                :class="patient.allergies ? 'bg-[#FDEBEB] text-[#9F2727] border-[#ECC0C0] font-semibold' : 'bg-[#F6F4EE] text-[#7C847F] border-[#ECE7DC]'"
                            >
                                {{ patient.allergies || 'Tidak ada riwayat alergi tercatat.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- History Kunjungan -->
                <div class="card p-5">
                    <h2 class="font-display text-base font-semibold text-[#16201D] flex items-center gap-2 mb-4 pb-2.5 border-b border-[#ECE7DC]">
                        <CalendarClock class="w-4 h-4 text-[#C26D3A]" /> Riwayat Kunjungan
                    </h2>
                    <div class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
                        <button
                            v-for="h in history"
                            :key="h.id"
                            type="button"
                            @click="openHistoryDetail(h)"
                            class="w-full text-left p-3 rounded-lg bg-[#F6F4EE] border border-[#E5E0D5] hover:border-[#135D4D] hover:bg-[#E6F2EE]/40 transition-colors cursor-pointer group"
                        >
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <p class="font-mono text-[11px] font-semibold text-[#135D4D]">
                                    {{ new Date(h.created_at).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                                </p>
                                <span v-if="h.icd10_code" class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-[#FFFEFA] border border-[#DDD7C9] text-[#42504A]">
                                    {{ h.icd10_code }}
                                </span>
                            </div>
                            <p class="text-xs text-[#26332E] line-clamp-2"><span class="font-semibold">S:</span> {{ h.subjective || '-' }}</p>
                            <p class="text-xs text-[#55615C] line-clamp-1 mt-0.5"><span class="font-semibold">A:</span> {{ h.assessment || h.icd10_description || '-' }}</p>
                            <p class="text-[10px] text-[#135D4D] font-semibold mt-1.5 group-hover:underline">Lihat detail RME →</p>
                        </button>
                        <div v-if="!history.length" class="text-center py-6 text-xs text-[#7C847F]">
                            Belum ada riwayat kunjungan sebelumnya.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Pane: RME Form -->
            <div class="lg:col-span-8">
                <form @submit.prevent="submit" class="card overflow-hidden">
                    <div class="p-5 sm:p-6 space-y-7">
                        <!-- 1. Tanda-tanda Vital, Antropometri & Kesadaran -->
                        <section>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-2 border-b border-[#ECE7DC]">
                                <h2 class="font-display text-lg font-semibold text-[#16201D] flex items-center gap-2">
                                    <HeartPulse class="w-4.5 h-4.5 text-[#C26D3A]" /> Tanda-tanda Vital & Antropometri
                                </h2>
                                <span
                                    v-if="liveBmi"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border text-[11px] font-semibold tabular-nums"
                                    :class="liveBmi.tone"
                                >
                                    IMT {{ liveBmi.value }} · {{ liveBmi.category }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                                <div>
                                    <label class="form-label text-xs">Sistolik</label>
                                    <div class="flex">
                                        <input type="number" v-model="form.blood_pressure_systolic" class="form-input rounded-r-none tabular-nums" placeholder="120" />
                                        <span class="px-2 flex items-center text-[11px] font-mono bg-[#F2EFE7] border border-l-0 border-[#DDD7C9] rounded-r-lg text-[#55615C]">mmHg</span>
                                    </div>
                                    <p v-if="form.errors.blood_pressure_systolic" class="form-error">{{ form.errors.blood_pressure_systolic }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Diastolik</label>
                                    <div class="flex">
                                        <input type="number" v-model="form.blood_pressure_diastolic" class="form-input rounded-r-none tabular-nums" placeholder="80" />
                                        <span class="px-2 flex items-center text-[11px] font-mono bg-[#F2EFE7] border border-l-0 border-[#DDD7C9] rounded-r-lg text-[#55615C]">mmHg</span>
                                    </div>
                                    <p v-if="form.errors.blood_pressure_diastolic" class="form-error">{{ form.errors.blood_pressure_diastolic }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Nadi (HR)</label>
                                    <div class="flex">
                                        <input type="number" v-model="form.heart_rate" class="form-input rounded-r-none tabular-nums" placeholder="80" />
                                        <span class="px-2 flex items-center text-[11px] font-mono bg-[#F2EFE7] border border-l-0 border-[#DDD7C9] rounded-r-lg text-[#55615C]">bpm</span>
                                    </div>
                                    <p v-if="form.errors.heart_rate" class="form-error">{{ form.errors.heart_rate }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Napasan (RR)</label>
                                    <div class="flex">
                                        <input type="number" v-model="form.respiratory_rate" class="form-input rounded-r-none tabular-nums" placeholder="18" />
                                        <span class="px-2 flex items-center text-[11px] font-mono bg-[#F2EFE7] border border-l-0 border-[#DDD7C9] rounded-r-lg text-[#55615C]">x/mnt</span>
                                    </div>
                                    <p v-if="form.errors.respiratory_rate" class="form-error">{{ form.errors.respiratory_rate }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Suhu Tubuh</label>
                                    <div class="flex">
                                        <input type="number" step="0.1" v-model="form.temperature" class="form-input rounded-r-none tabular-nums" placeholder="36.5" />
                                        <span class="px-2 flex items-center text-[11px] font-mono bg-[#F2EFE7] border border-l-0 border-[#DDD7C9] rounded-r-lg text-[#55615C]">°C</span>
                                    </div>
                                    <p v-if="form.errors.temperature" class="form-error">{{ form.errors.temperature }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Saturasi O2</label>
                                    <div class="flex">
                                        <input type="number" v-model="form.oxygen_saturation" class="form-input rounded-r-none tabular-nums" placeholder="98" />
                                        <span class="px-2 flex items-center text-[11px] font-mono bg-[#F2EFE7] border border-l-0 border-[#DDD7C9] rounded-r-lg text-[#55615C]">%</span>
                                    </div>
                                    <p v-if="form.errors.oxygen_saturation" class="form-error">{{ form.errors.oxygen_saturation }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Berat Badan</label>
                                    <div class="flex">
                                        <input type="number" step="0.1" v-model="form.weight" class="form-input rounded-r-none tabular-nums" placeholder="60" />
                                        <span class="px-2 flex items-center text-[11px] font-mono bg-[#F2EFE7] border border-l-0 border-[#DDD7C9] rounded-r-lg text-[#55615C]">kg</span>
                                    </div>
                                    <p v-if="form.errors.weight" class="form-error">{{ form.errors.weight }}</p>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Tinggi Badan</label>
                                    <div class="flex">
                                        <input type="number" step="0.1" v-model="form.height" class="form-input rounded-r-none tabular-nums" placeholder="165" />
                                        <span class="px-2 flex items-center text-[11px] font-mono bg-[#F2EFE7] border border-l-0 border-[#DDD7C9] rounded-r-lg text-[#55615C]">cm</span>
                                    </div>
                                    <p v-if="form.errors.height" class="form-error">{{ form.errors.height }}</p>
                                </div>
                            </div>

                            <!-- Kesadaran & GCS -->
                            <div class="mt-4 p-4 rounded-lg bg-[#F6F4EE] border border-[#E5E0D5]">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <span class="text-xs font-semibold text-[#16201D] flex items-center gap-1.5">
                                        <Activity class="w-3.5 h-3.5 text-[#135D4D]" /> Kesadaran & Glasgow Coma Scale (GCS)
                                    </span>
                                    <span v-if="liveGcsTotal !== null" class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-[#E6F2EE] text-[#135D4D] border border-[#C6E0D7] tabular-nums">
                                        GCS Total: {{ liveGcsTotal }}/15
                                    </span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                    <div class="sm:col-span-6">
                                        <label class="form-label text-xs">Tingkat Kesadaran</label>
                                        <select v-model="form.consciousness" class="form-input text-sm">
                                            <option v-for="opt in consciousnessOptions" :key="opt.value" :value="opt.value">
                                                {{ opt.label }}
                                            </option>
                                        </select>
                                        <p v-if="form.errors.consciousness" class="form-error">{{ form.errors.consciousness }}</p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label text-xs">Eye (1–4)</label>
                                        <input type="number" min="1" max="4" v-model="form.gcs_eye" class="form-input text-sm tabular-nums" />
                                        <p v-if="form.errors.gcs_eye" class="form-error">{{ form.errors.gcs_eye }}</p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label text-xs">Verbal (1–5)</label>
                                        <input type="number" min="1" max="5" v-model="form.gcs_verbal" class="form-input text-sm tabular-nums" />
                                        <p v-if="form.errors.gcs_verbal" class="form-error">{{ form.errors.gcs_verbal }}</p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label text-xs">Motor (1–6)</label>
                                        <input type="number" min="1" max="6" v-model="form.gcs_motor" class="form-input text-sm tabular-nums" />
                                        <p v-if="form.errors.gcs_motor" class="form-error">{{ form.errors.gcs_motor }}</p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 2. SOAP Section -->
                        <section class="space-y-4">
                            <h2 class="font-display text-lg font-semibold text-[#16201D] flex items-center gap-2 pb-2 border-b border-[#ECE7DC]">
                                <Stethoscope class="w-4.5 h-4.5 text-[#135D4D]" /> Pemeriksaan SOAP
                            </h2>

                            <!-- Subjective -->
                            <div class="p-4 rounded-lg bg-[#FFFEFA] border border-[#E5E0D5] border-l-4 border-l-[#1E5C7B]">
                                <label class="form-label text-[#1E5C7B] font-semibold">Subjective (S) — Keluhan & Anamnesis</label>
                                <textarea v-model="form.subjective" rows="3" class="form-input mt-1" placeholder="Keluhan utama, onset, perjalanan penyakit..." />
                                <p v-if="form.errors.subjective" class="form-error">{{ form.errors.subjective }}</p>
                                <div class="mt-3">
                                    <label class="text-[11px] font-semibold text-[#55615C] block mb-1">Catatan Alergi Kunjungan (Obat / Makanan / Debu)</label>
                                    <input type="text" v-model="form.allergy_notes" class="form-input text-sm" placeholder="Contoh: Alergi Amoxicillin, tidak ada alergi makanan" />
                                    <p v-if="form.errors.allergy_notes" class="form-error">{{ form.errors.allergy_notes }}</p>
                                </div>
                            </div>

                            <!-- Objective -->
                            <div class="p-4 rounded-lg bg-[#FFFEFA] border border-[#E5E0D5] border-l-4 border-l-[#135D4D]">
                                <label class="form-label text-[#135D4D] font-semibold">Objective (O) — Pemeriksaan Fisik</label>
                                <textarea v-model="form.objective" rows="3" class="form-input mt-1" placeholder="Keadaan umum, pemeriksaan sistemik, faring hiperemis (+)..." />
                                <p v-if="form.errors.objective" class="form-error">{{ form.errors.objective }}</p>
                                <div class="mt-3">
                                    <label class="text-[11px] font-semibold text-[#55615C] block mb-1">Catatan Pemeriksaan Penunjang / Fisik Tambahan</label>
                                    <input type="text" v-model="form.physical_exam_notes" class="form-input text-sm" placeholder="Contoh: Ronkhi (-/-), wheezing (-/-), nyeri tekan epigastrium (+)" />
                                    <p v-if="form.errors.physical_exam_notes" class="form-error">{{ form.errors.physical_exam_notes }}</p>
                                </div>
                            </div>

                            <!-- Assessment + ICD-10 Autocomplete -->
                            <div class="p-4 rounded-lg bg-[#FFFEFA] border border-[#E5E0D5] border-l-4 border-l-[#C26D3A] space-y-4">
                                <div>
                                    <label class="form-label text-[#9E5225] font-semibold">Assessment (A) — Diagnosis Utama (ICD-10)</label>
                                    <CodeAutocomplete
                                        :endpoint="route('api.rme.icd10')"
                                        :defaults="commonIcd10"
                                        placeholder="Ketik kode atau nama penyakit (mis. J06.9, ISPA, maag)..."
                                        @select="onSelectPrimaryIcd10"
                                    />
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 mt-3">
                                        <div class="sm:col-span-4">
                                            <label class="text-[11px] font-semibold text-[#55615C] block mb-1">Kode ICD-10 Utama</label>
                                            <input type="text" v-model="form.icd10_code" class="form-input font-mono text-sm uppercase" placeholder="J06.9" />
                                            <p v-if="form.errors.icd10_code" class="form-error">{{ form.errors.icd10_code }}</p>
                                        </div>
                                        <div class="sm:col-span-8">
                                            <label class="text-[11px] font-semibold text-[#55615C] block mb-1">Deskripsi Diagnosis Utama</label>
                                            <input type="text" v-model="form.icd10_description" class="form-input text-sm" placeholder="ISPA (Infeksi saluran pernapasan atas akut)" />
                                            <p v-if="form.errors.icd10_description" class="form-error">{{ form.errors.icd10_description }}</p>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <label class="text-[11px] font-semibold text-[#55615C] block mb-1">Catatan Assessment / Diagnosis Klinis</label>
                                        <textarea v-model="form.assessment" rows="2" class="form-input text-sm" placeholder="Ringkasan penilaian klinis dokter..." />
                                        <p v-if="form.errors.assessment" class="form-error">{{ form.errors.assessment }}</p>
                                    </div>
                                </div>

                                <!-- Diagnosis Sekunder -->
                                <div class="pt-3 border-t border-[#ECE7DC]">
                                    <label class="text-xs font-semibold text-[#2B3833] block mb-1.5">Diagnosis Sekunder / Penyerta (Opsional)</label>
                                    <CodeAutocomplete
                                        :endpoint="route('api.rme.icd10')"
                                        :defaults="commonIcd10"
                                        placeholder="Tambah diagnosis sekunder ICD-10..."
                                        @select="onAddSecondaryIcd10"
                                    />
                                    <div v-if="form.secondary_diagnoses.length" class="flex flex-wrap gap-2 mt-3">
                                        <span
                                            v-for="(diag, idx) in form.secondary_diagnoses"
                                            :key="diag.code"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#F9EDE5] border border-[#E9C5AD] text-xs text-[#7D401A]"
                                        >
                                            <span class="font-mono font-semibold">{{ diag.code }}</span>
                                            <span>{{ diag.description }}</span>
                                            <button type="button" @click="removeSecondaryDiagnosis(idx)" class="ml-1 hover:text-[#B83232] cursor-pointer" aria-label="Hapus diagnosis">
                                                <X class="w-3.5 h-3.5" />
                                            </button>
                                        </span>
                                    </div>
                                    <p v-if="form.errors.secondary_diagnoses" class="form-error">{{ form.errors.secondary_diagnoses }}</p>
                                </div>
                            </div>

                            <!-- Tindakan Medis (ICD-9-CM) -->
                            <div class="p-4 rounded-lg bg-[#FFFEFA] border border-[#E5E0D5]">
                                <div class="flex items-center justify-between mb-2">
                                    <label class="form-label text-[#16201D] font-semibold flex items-center gap-1.5 mb-0">
                                        <Scissors class="w-4 h-4 text-[#135D4D]" /> Tindakan Medis (ICD-9-CM)
                                    </label>
                                    <span class="font-mono text-[10px] text-[#7C847F]">{{ form.icd9_procedures.length }} tindakan</span>
                                </div>
                                <CodeAutocomplete
                                    :endpoint="route('api.rme.icd9')"
                                    :defaults="commonIcd9"
                                    placeholder="Cari tindakan (mis. 93.57, perawatan luka, nebulisasi, EKG)..."
                                    @select="onAddIcd9"
                                />
                                <div v-if="form.icd9_procedures.length" class="mt-3 space-y-2">
                                    <div
                                        v-for="(proc, idx) in form.icd9_procedures"
                                        :key="proc.code"
                                        class="flex flex-col sm:flex-row sm:items-center gap-2 p-2.5 rounded-md bg-[#F6F4EE] border border-[#E5E0D5]"
                                    >
                                        <div class="flex items-center gap-2 min-w-0 sm:w-1/2">
                                            <span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-[#0F241F] text-[#F6F4EE] shrink-0">
                                                {{ proc.code }}
                                            </span>
                                            <span class="text-xs font-medium text-[#16201D] truncate">{{ proc.description }}</span>
                                        </div>
                                        <input
                                            v-model="proc.notes"
                                            type="text"
                                            class="form-input text-xs py-1.5 flex-1"
                                            placeholder="Catatan tindakan (opsional)"
                                        />
                                        <button
                                            type="button"
                                            @click="removeProcedure(idx)"
                                            class="p-1.5 text-[#7C847F] hover:text-[#B83232] hover:bg-[#FDEBEB] rounded cursor-pointer self-end sm:self-center"
                                            aria-label="Hapus tindakan"
                                        >
                                            <X class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>
                                <p v-if="form.errors.icd9_procedures" class="form-error">{{ form.errors.icd9_procedures }}</p>
                            </div>

                            <!-- Plan + Status Pulang + Kontrol -->
                            <div class="p-4 rounded-lg bg-[#FFFEFA] border border-[#E5E0D5] border-l-4 border-l-[#0F241F] space-y-4">
                                <div>
                                    <label class="form-label text-[#16201D] font-semibold">Plan (P) — Rencana Terapi & Edukasi</label>
                                    <textarea v-model="form.plan" rows="3" class="form-input mt-1" placeholder="Rencana pengobatan, edukasi istirahat/diet, tanda bahaya..." />
                                    <p v-if="form.errors.plan" class="form-error">{{ form.errors.plan }}</p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-3 border-t border-[#ECE7DC]">
                                    <div>
                                        <label class="form-label text-xs flex items-center gap-1">
                                            <LogOut class="w-3.5 h-3.5 text-[#135D4D]" /> Status Pulang
                                        </label>
                                        <select v-model="form.discharge_status" class="form-input text-sm">
                                            <option v-for="opt in dischargeStatusOptions" :key="opt.value" :value="opt.value">
                                                {{ opt.label }}
                                            </option>
                                        </select>
                                        <p v-if="form.errors.discharge_status" class="form-error">{{ form.errors.discharge_status }}</p>
                                    </div>
                                    <div>
                                        <label class="form-label text-xs">Tanggal Kontrol (Opsional)</label>
                                        <input type="date" v-model="form.follow_up_date" class="form-input text-sm" />
                                        <p v-if="form.errors.follow_up_date" class="form-error">{{ form.errors.follow_up_date }}</p>
                                    </div>
                                    <div>
                                        <label class="form-label text-xs">Catatan Kontrol</label>
                                        <input type="text" v-model="form.follow_up_notes" class="form-input text-sm" placeholder="Cek ulang / evaluasi terapi" />
                                        <p v-if="form.errors.follow_up_notes" class="form-error">{{ form.errors.follow_up_notes }}</p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- E-Prescription Component -->
                        <PrescriptionForm ref="prescriptionFormRef" :visit="visit" />
                    </div>

                    <!-- Footer Actions -->
                    <div class="px-5 py-4 bg-[#F2EFE7] border-t border-[#E5E0D5] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-[#55615C]">
                            <template v-if="visit.status !== 'done'">Pastikan tanda vital, diagnosis ICD-10, dan tindakan sudah benar sebelum menyelesaikan kunjungan.</template>
                            <template v-else>Data rekam medis sudah tersimpan dan kunjungan telah selesai.</template>
                        </p>
                        <button v-if="visit.status !== 'done'" type="submit" :disabled="form.processing" class="btn btn-primary shrink-0">
                            <Save class="w-4 h-4" /> Simpan & Selesaikan Kunjungan
                        </button>
                        <div v-else class="inline-flex items-center gap-2 text-[#126349] font-semibold text-xs bg-[#E6F5EE] px-3.5 py-2 rounded-md border border-[#B3DEC9]">
                            <CheckCircle2 class="w-4 h-4" /> Kunjungan Selesai
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- History Detail Modal -->
        <AppModal
            :show="showHistoryModal"
            @close="showHistoryModal = false"
            :title="`Detail RME — ${selectedHistory ? new Date(selectedHistory.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : ''}`"
        >
            <div v-if="selectedHistory" class="space-y-5">
                <!-- Vitals Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-[#F6F4EE] p-4 rounded-lg border border-[#E5E0D5]">
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-[#7C847F]">Tensi</p>
                        <p class="text-sm font-mono font-semibold text-[#16201D]">{{ selectedHistory.blood_pressure_systolic || '-' }}/{{ selectedHistory.blood_pressure_diastolic || '-' }} <span class="text-[10px] font-normal">mmHg</span></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-[#7C847F]">Nadi / RR</p>
                        <p class="text-sm font-mono font-semibold text-[#16201D]">{{ selectedHistory.heart_rate || '-' }} <span class="text-[10px] font-normal">bpm</span> / {{ selectedHistory.respiratory_rate || '-' }} <span class="text-[10px] font-normal">x/m</span></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-[#7C847F]">Suhu / SpO2</p>
                        <p class="text-sm font-mono font-semibold text-[#16201D]">{{ selectedHistory.temperature || '-' }}°C / {{ selectedHistory.oxygen_saturation || '-' }}%</p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-[#7C847F]">IMT / GCS</p>
                        <p class="text-sm font-mono font-semibold text-[#16201D]">{{ selectedHistory.bmi || '-' }} / {{ selectedHistory.gcs_total ? `${selectedHistory.gcs_total}/15` : '-' }}</p>
                    </div>
                </div>

                <div class="space-y-3 text-sm">
                    <div class="border-l-4 border-[#1E5C7B] pl-3">
                        <p class="text-[11px] font-semibold text-[#1E5C7B] uppercase">Subjective (S)</p>
                        <p class="text-[#26332E] mt-1 whitespace-pre-line">{{ selectedHistory.subjective || '-' }}</p>
                    </div>
                    <div class="border-l-4 border-[#135D4D] pl-3">
                        <p class="text-[11px] font-semibold text-[#135D4D] uppercase">Objective (O)</p>
                        <p class="text-[#26332E] mt-1 whitespace-pre-line">{{ selectedHistory.objective || '-' }}</p>
                        <p v-if="selectedHistory.consciousness" class="text-xs text-[#55615C] mt-1">Kesadaran: {{ consciousnessLabel(selectedHistory.consciousness) }}</p>
                    </div>
                    <div class="border-l-4 border-[#C26D3A] pl-3">
                        <p class="text-[11px] font-semibold text-[#9E5225] uppercase">Assessment (A)</p>
                        <p class="text-[#16201D] mt-1 font-semibold">{{ selectedHistory.assessment || '-' }}</p>
                        <p v-if="selectedHistory.icd10_code" class="text-xs font-mono text-[#55615C] mt-1">Utama: {{ selectedHistory.icd10_code }} — {{ selectedHistory.icd10_description }}</p>
                        <div v-if="selectedHistory.secondary_diagnoses?.length" class="mt-1.5 flex flex-wrap gap-1.5">
                            <span v-for="d in selectedHistory.secondary_diagnoses" :key="d.code" class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-[#F9EDE5] text-[#7D401A] border border-[#E9C5AD]">
                                {{ d.code }} {{ d.description }}
                            </span>
                        </div>
                    </div>
                    <div v-if="selectedHistory.icd9_procedures?.length" class="border-l-4 border-[#42504A] pl-3">
                        <p class="text-[11px] font-semibold text-[#42504A] uppercase">Tindakan (ICD-9-CM)</p>
                        <ul class="mt-1 space-y-1 text-xs text-[#26332E]">
                            <li v-for="proc in selectedHistory.icd9_procedures" :key="proc.code">
                                <span class="font-mono font-semibold">{{ proc.code }}</span> — {{ proc.description }}
                                <span v-if="proc.notes" class="text-[#7C847F]"> ({{ proc.notes }})</span>
                            </li>
                        </ul>
                    </div>
                    <div class="border-l-4 border-[#0F241F] pl-3">
                        <p class="text-[11px] font-semibold text-[#16201D] uppercase">Plan (P)</p>
                        <p class="text-[#26332E] mt-1 whitespace-pre-line">{{ selectedHistory.plan || '-' }}</p>
                        <p v-if="selectedHistory.discharge_status" class="text-xs text-[#55615C] mt-1">
                            Status Pulang: <strong>{{ dischargeLabel(selectedHistory.discharge_status) }}</strong>
                        </p>
                    </div>

                    <div v-if="selectedHistory.visit?.prescription?.items?.length" class="pt-3 border-t border-[#ECE7DC]">
                        <p class="text-[11px] font-semibold text-[#135D4D] uppercase mb-2">Obat yang Diberikan</p>
                        <div class="space-y-2">
                            <div v-for="item in selectedHistory.visit.prescription.items" :key="item.id" class="flex items-start justify-between text-xs bg-[#E6F2EE]/50 p-2.5 rounded-md border border-[#C6E0D7]">
                                <div>
                                    <p class="font-semibold text-[#16201D]">{{ item.medicine?.name }}</p>
                                    <p class="text-[#55615C] italic">{{ item.instructions }}</p>
                                </div>
                                <p class="font-mono font-semibold text-[#135D4D]">{{ item.quantity }} {{ item.medicine?.unit }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#ECE7DC] text-xs text-[#7C847F]">
                    Diperiksa oleh: {{ selectedHistory.visit?.doctor?.user?.name || 'Dokter Umum' }}
                </div>
            </div>
            <template #footer>
                <button @click="showHistoryModal = false" class="btn btn-secondary w-full sm:w-auto">Tutup</button>
            </template>
        </AppModal>
    </AppLayout>
</template>
