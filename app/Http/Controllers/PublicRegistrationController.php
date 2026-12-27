<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\PatientEmployeeDetail;
use App\Models\PatientSantriDetail;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PublicRegistrationController extends Controller
{
    public function index(Request $request): Response
    {
        $clinics = Clinic::where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'address', 'phone', 'email']);

        $doctors = Doctor::with('user:id,name,is_active')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->orderBy('clinic_id')
            ->orderBy('id')
            ->get()
            ->map(fn (Doctor $doctor) => [
                'id' => $doctor->id,
                'clinic_id' => $doctor->clinic_id,
                'name' => $doctor->user->name,
                'specialization' => $doctor->specialization ?: 'Dokter Umum',
                'schedule_days' => $doctor->schedule_days ?: 'Sesuai jadwal klinik',
                'sip_number' => $doctor->sip_number,
            ])
            ->values();

        return Inertia::render('Public/Landing', [
            'clinics' => $clinics,
            'doctors' => $doctors,
            'queueStats' => $this->buildQueueStats($clinics),
            'today' => Carbon::today()->toDateString(),
            'maxDate' => Carbon::today()->addDays(7)->toDateString(),
            'registrationTicket' => $request->session()->get('registration_ticket'),
            'isAuthenticated' => $request->user() !== null,
        ]);
    }

    public function queueStatus(): JsonResponse
    {
        $clinics = Clinic::where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name']);

        return response()->json([
            'updated_at' => Carbon::now()->format('H:i:s'),
            'queueStats' => $this->buildQueueStats($clinics),
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'min:4', 'max:50'],
        ], [
            'identifier.required' => 'Masukkan No. Rekam Medis, NIK, atau Nomor WA Anda.',
            'identifier.min' => 'Minimal 4 karakter untuk pencarian data pasien.',
        ]);

        $identifier = trim($validated['identifier']);

        $patients = Patient::query()
            ->where(fn ($q) => $this->applyIdentifierFilter($q, $identifier))
            ->limit(5)
            ->get();

        if ($patients->isEmpty()) {
            return response()->json([
                'found' => false,
                'message' => 'Data pasien tidak ditemukan. Pastikan No. RM, NIK, atau Nomor WA sudah benar, atau pilih tab Pasien Baru.',
            ], 404);
        }

        $formatted = $patients->map(fn (Patient $patient) => $this->formatLookupPatient($patient))->values()->all();

        if (count($formatted) === 1) {
            return response()->json([
                'found' => true,
                'multiple' => false,
                'patient' => $formatted[0],
                'patients' => $formatted,
            ]);
        }

        return response()->json([
            'found' => true,
            'multiple' => true,
            'patient' => null,
            'patients' => $formatted,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $today = Carbon::today()->toDateString();
        $maxDate = Carbon::today()->addDays(7)->toDateString();

        $baseRules = [
            'registration_mode' => ['required', Rule::in(['new', 'existing'])],
            'clinic_id' => ['required', 'exists:clinics,id'],
            'doctor_id' => ['nullable', 'exists:doctors,id'],
            'visit_date' => ['required', 'date', "after_or_equal:{$today}", "before_or_equal:{$maxDate}"],
            'visit_type' => ['required', Rule::in(['regular', 'mcu'])],
            'chief_complaint' => ['required', 'string', 'min:3', 'max:500'],
        ];

        $mode = $request->input('registration_mode', 'new');

        if ($mode === 'existing') {
            $rules = array_merge($baseRules, [
                'patient_id' => ['required', 'exists:patients,id'],
                'identifier' => ['required', 'string', 'min:4', 'max:50'],
            ]);
        } else {
            $rules = array_merge($baseRules, [
                'patient_type' => ['required', Rule::in(['umum', 'santri', 'karyawan'])],
                'name' => ['required', 'string', 'min:2', 'max:150'],
                'gender' => ['required', Rule::in(['L', 'P'])],
                'date_of_birth' => ['required', 'date', "before_or_equal:{$today}"],
                'phone' => ['required', 'string', 'min:8', 'max:20'],
                'nik' => ['nullable', 'string', 'max:20'],
                'bpjs_number' => ['nullable', 'string', 'max:50'],
                'address' => ['nullable', 'string', 'max:300'],
                // Optional Santri details
                'nis' => ['nullable', 'string', 'max:100'],
                'class_level' => ['nullable', 'string', 'max:100'],
                'school_name' => ['nullable', 'string', 'max:100'],
                'dormitory_room' => ['nullable', 'string', 'max:100'],
                'parent_phone' => ['nullable', 'string', 'max:20'],
                // Optional Karyawan details
                'employee_id' => ['nullable', 'string', 'max:100'],
                'position' => ['nullable', 'string', 'max:100'],
                'department' => ['nullable', 'string', 'max:100'],
            ]);
        }

        $messages = [
            'clinic_id.required' => 'Pilih lokasi klinik terlebih dahulu.',
            'visit_date.after_or_equal' => 'Tanggal periksa tidak boleh sebelum hari ini.',
            'visit_date.before_or_equal' => 'Pendaftaran online maksimal 7 hari ke depan.',
            'chief_complaint.required' => 'Tuliskan keluhan utama atau keperluan periksa Anda.',
            'chief_complaint.min' => 'Keluhan minimal terdiri dari 3 karakter.',
            'patient_id.required' => 'Cari dan pilih data pasien terlebih dahulu sebelum mendaftar.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'gender.required' => 'Pilih jenis kelamin.',
            'date_of_birth.required' => 'Tanggal lahir wajib diisi.',
            'phone.required' => 'Nomor HP/WhatsApp wajib diisi.',
        ];

        $validated = $request->validate($rules, $messages);

        $clinic = Clinic::where('id', $validated['clinic_id'])
            ->where('is_active', true)
            ->first();

        if (! $clinic) {
            throw ValidationException::withMessages([
                'clinic_id' => 'Lokasi klinik tidak aktif atau tidak ditemukan.',
            ]);
        }

        $doctor = null;
        if (! empty($validated['doctor_id'])) {
            $doctor = Doctor::with('user:id,name,is_active')
                ->where('id', $validated['doctor_id'])
                ->where('clinic_id', $clinic->id)
                ->whereHas('user', fn ($q) => $q->where('is_active', true))
                ->first();

            if (! $doctor) {
                throw ValidationException::withMessages([
                    'doctor_id' => 'Dokter yang dipilih tidak bertugas di klinik tersebut.',
                ]);
            }
        }

        $result = DB::transaction(function () use ($validated, $mode, $clinic, $doctor) {
            $isNewPatient = false;

            if ($mode === 'existing') {
                $identifier = trim($validated['identifier']);
                $patient = Patient::where('id', $validated['patient_id'])
                    ->where(fn ($q) => $this->applyIdentifierFilter($q, $identifier))
                    ->first();

                if (! $patient) {
                    throw ValidationException::withMessages([
                        'identifier' => 'Verifikasi data pasien tidak cocok. Silakan cari ulang No. RM, NIK, atau Nomor WA Anda.',
                    ]);
                }
            } else {
                $nik = ! empty($validated['nik']) ? trim($validated['nik']) : null;
                $patient = $nik ? Patient::where('nik', $nik)->first() : null;

                if (! $patient) {
                    $isNewPatient = true;
                    $patient = Patient::create([
                        'medical_record_number' => Patient::generateMedicalRecordNumber(),
                        'patient_type' => $validated['patient_type'],
                        'name' => trim($validated['name']),
                        'nik' => $nik,
                        'bpjs_number' => ! empty($validated['bpjs_number']) ? trim($validated['bpjs_number']) : null,
                        'date_of_birth' => $validated['date_of_birth'],
                        'gender' => $validated['gender'],
                        'phone' => trim($validated['phone']),
                        'address' => ! empty($validated['address']) ? trim($validated['address']) : null,
                    ]);

                    if ($validated['patient_type'] === 'santri') {
                        PatientSantriDetail::create([
                            'patient_id' => $patient->id,
                            'nis' => $validated['nis'] ?? null,
                            'class_level' => $validated['class_level'] ?? null,
                            'school_name' => $validated['school_name'] ?? null,
                            'dormitory_room' => $validated['dormitory_room'] ?? null,
                            'parent_phone' => $validated['parent_phone'] ?? null,
                        ]);
                    } elseif ($validated['patient_type'] === 'karyawan') {
                        PatientEmployeeDetail::create([
                            'patient_id' => $patient->id,
                            'employee_id' => $validated['employee_id'] ?? null,
                            'position' => $validated['position'] ?? null,
                            'department' => $validated['department'] ?? null,
                        ]);
                    }
                }
            }

            $existingVisit = Visit::where('clinic_id', $clinic->id)
                ->where('patient_id', $patient->id)
                ->whereDate('visit_date', $validated['visit_date'])
                ->whereNotIn('status', ['done', 'cancelled'])
                ->first();

            if ($existingVisit) {
                throw ValidationException::withMessages([
                    'visit_date' => "Anda sudah terdaftar di antrean klinik ini pada tanggal tersebut (No. Antrean #{$existingVisit->queue_number}).",
                ]);
            }

            $queueNumber = Visit::generateQueueNumber((int) $clinic->id, $validated['visit_date']);

            $visit = Visit::create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor?->id,
                'visit_date' => $validated['visit_date'],
                'queue_number' => $queueNumber,
                'status' => 'waiting',
                'visit_type' => $validated['visit_type'],
                'chief_complaint' => trim($validated['chief_complaint']),
                'created_by' => null,
            ]);

            AuditLog::log(
                null,
                'create',
                'Visit',
                $visit->id,
                null,
                $visit->toArray(),
                "Pendaftaran mandiri pasien online: {$patient->name} (Antrean #{$queueNumber})"
            );

            return [
                'patient' => $patient,
                'visit' => $visit,
                'is_new_patient' => $isNewPatient,
            ];
        });

        /** @var Patient $patient */
        $patient = $result['patient'];
        /** @var Visit $visit */
        $visit = $result['visit'];

        $ticket = [
            'queue_number' => $visit->queue_number,
            'medical_record_number' => $patient->medical_record_number,
            'patient_name' => $patient->name,
            'patient_type_label' => $patient->getPatientTypeLabel(),
            'is_new_patient' => $result['is_new_patient'],
            'clinic_name' => $clinic->name,
            'clinic_address' => $clinic->address,
            'doctor_name' => $doctor?->user?->name ?? 'Dokter Jaga / Tersedia',
            'visit_date' => Carbon::parse($visit->visit_date)->toDateString(),
            'visit_type_label' => $visit->visit_type === 'mcu' ? 'Medical Check-Up (MCU)' : 'Pemeriksaan Umum',
            'chief_complaint' => $visit->chief_complaint,
            'status_label' => $visit->getStatusLabel(),
            'registered_at' => Carbon::now()->format('d/m/Y H:i'),
        ];

        return redirect()
            ->route('landing')
            ->with('success', "Pendaftaran berhasil! Nomor antrean Anda: #{$visit->queue_number}")
            ->with('registration_ticket', $ticket);
    }

    private function buildQueueStats($clinics): array
    {
        $today = Carbon::today()->toDateString();

        return $clinics->map(function (Clinic $clinic) use ($today) {
            $visitsToday = Visit::where('clinic_id', $clinic->id)
                ->whereDate('visit_date', $today)
                ->where('status', '!=', 'cancelled')
                ->get(['queue_number', 'status']);

            $serving = $visitsToday
                ->where('status', 'in_progress')
                ->sortBy('queue_number')
                ->first();

            if (! $serving) {
                $serving = $visitsToday
                    ->where('status', 'called')
                    ->sortBy('queue_number')
                    ->first();
            }

            return [
                'clinic_id' => $clinic->id,
                'clinic_name' => $clinic->name,
                'serving_queue' => $serving?->queue_number,
                'waiting_count' => $visitsToday->whereIn('status', ['waiting', 'called'])->count(),
                'in_progress_count' => $visitsToday->where('status', 'in_progress')->count(),
                'done_count' => $visitsToday->where('status', 'done')->count(),
                'total_today' => $visitsToday->count(),
                'next_queue' => Visit::generateQueueNumber($clinic->id, $today),
            ];
        })->values()->all();
    }

    private function applyIdentifierFilter($query, string $identifier): void
    {
        $query->whereRaw('LOWER(medical_record_number) = ?', [strtolower($identifier)])
            ->orWhere('nik', $identifier);

        $phoneCandidates = $this->phoneLookupCandidates($identifier);
        if (! empty($phoneCandidates)) {
            $placeholders = implode(', ', array_fill(0, count($phoneCandidates), '?'));
            $query->orWhereRaw(
                "REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', '') IN ({$placeholders})",
                $phoneCandidates
            );
        }
    }

    private function phoneLookupCandidates(string $identifier): array
    {
        $digits = preg_replace('/\D+/', '', $identifier);
        $len = strlen($digits);

        if ($len < 8 || $len > 15) {
            return [];
        }

        if (str_starts_with($digits, '62')) {
            return array_values(array_unique([
                '0' . substr($digits, 2),
                $digits,
            ]));
        }

        if (str_starts_with($digits, '0')) {
            return array_values(array_unique([
                $digits,
                '62' . substr($digits, 1),
            ]));
        }

        if (str_starts_with($digits, '8')) {
            return array_values(array_unique([
                '0' . $digits,
                '62' . $digits,
            ]));
        }

        return [$digits];
    }

    private function formatLookupPatient(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'medical_record_number' => $patient->medical_record_number,
            'name' => $patient->name,
            'patient_type' => $patient->patient_type,
            'patient_type_label' => $patient->getPatientTypeLabel(),
            'gender' => $patient->gender,
            'phone_masked' => $this->maskPhone($patient->phone),
        ];
    }

    private function maskPhone(?string $phone): string
    {
        if (! $phone) {
            return '-';
        }

        $len = strlen($phone);
        if ($len <= 7) {
            return str_repeat('*', $len);
        }

        return substr($phone, 0, 4) . str_repeat('*', $len - 7) . substr($phone, -3);
    }
}
