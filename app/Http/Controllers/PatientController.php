<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PatientController extends Controller
{
    /**
     * API for searching patient by unique indentifier (NIS, Employee ID, or NIK)
     */
    public function searchByCode(Request $request)
    {
        $code = $request->query('code');
        $type = $request->query('type');
        
        if (!$code) return response()->json(null);

        $query = Patient::with(['santriDetail', 'employeeDetail']);

        if ($type === 'santri') {
            $query->whereHas('santriDetail', fn($q) => $q->where('nis', $code));
        } elseif ($type === 'karyawan') {
            $query->whereHas('employeeDetail', fn($q) => $q->where('employee_id', $code));
        } else {
            $query->where('nik', $code);
        }

        $patient = $query->first();

        return response()->json($patient);
    }

    /**
     * Display a listing of the patients.
     */
    public function index(Request $request)
    {
        $clinicId = session('active_clinic_id');
        $query = Patient::with(['santriDetail', 'employeeDetail']);

        // Show all patients for now, as patients are a global resource 
        // across clinics (Santri/Employees skip between clinics)
        /*
        if ($clinicId && !auth()->user()->isSuperAdmin()) {
            $query->whereHas('visits', function($q) use ($clinicId) {
                $q->where('clinic_id', $clinicId);
            });
        }
        */

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('medical_record_number', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by Type (Default to 'umum' if no type or search is provided, 
        // to match the "Pasien Umum" menu)
        $type = $request->input('type', 'umum');
        if ($type) {
            $query->where('patient_type', $type);
        }

        $patients = $query->latest()->paginate(10)->withQueryString();

        return Inertia::render('Patients/Index', [
            'patients' => $patients,
            'filters' => [
                'search' => $search,
                'type' => $type
            ],
        ]);
    }

    /**
     * Show the form for creating a new patient.
     */
    public function create()
    {
        return Inertia::render('Patients/Create');
    }

    /**
     * Store a newly created patient in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_type' => ['required', Rule::in(['umum', 'santri', 'karyawan'])],
            'name' => 'required|string|max:255',
            'nik' => 'nullable|string|max:20',
            'bpjs_number' => 'nullable|string|max:50',
            'date_of_birth' => 'nullable|date',
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'blood_type' => 'nullable|string|max:5',
            'allergies' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'emergency_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'rt' => 'nullable|string|max:5',
            'rw' => 'nullable|string|max:5',
            'kelurahan' => 'nullable|string|max:255',
            'kecamatan' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',

            // Santri Details
            'nis' => 'nullable|required_if:patient_type,santri|string|max:255',
            'class_level' => 'nullable|string|max:255',
            'dormitory_room' => 'nullable|string|max:255',
            'hometown' => 'nullable|string|max:255',
            'parent_phone' => 'nullable|string|max:20',

            // Employee Details
            'employee_id' => 'nullable|required_if:patient_type,karyawan|string|max:255',
            'position' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'join_date' => 'nullable|date',
        ]);

        try {
            DB::beginTransaction();

            $patient = Patient::create([
                'medical_record_number' => Patient::generateMedicalRecordNumber(),
                'patient_type' => $validated['patient_type'],
                'name' => $validated['name'],
                'nik' => $validated['nik'],
                'bpjs_number' => $validated['bpjs_number'] ?? null,
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'blood_type' => $validated['blood_type'],
                'allergies' => $validated['allergies'],
                'phone' => $validated['phone'],
                'emergency_phone' => $validated['emergency_phone'],
                'address' => $validated['address'],
                'rt' => $validated['rt'],
                'rw' => $validated['rw'],
                'kelurahan' => $validated['kelurahan'],
                'kecamatan' => $validated['kecamatan'],
                'city' => $validated['city'],
            ]);

            if ($patient->patient_type === 'santri') {
                $patient->santriDetail()->create([
                    'nis' => $validated['nis'],
                    'class_level' => $validated['class_level'],
                    'dormitory_room' => $validated['dormitory_room'],
                    'hometown' => $validated['hometown'],
                    'parent_phone' => $validated['parent_phone'],
                ]);
            } elseif ($patient->patient_type === 'karyawan') {
                $patient->employeeDetail()->create([
                    'employee_id' => $validated['employee_id'],
                    'position' => $validated['position'],
                    'department' => $validated['department'],
                    'join_date' => $validated['join_date'],
                ]);
            }

            AuditLog::log(
                auth()->id(),
                'create',
                'Patient',
                $patient->id,
                null,
                ['name' => $patient->name, 'type' => $patient->patient_type, 'rm' => $patient->medical_record_number],
                "Created {$patient->patient_type} patient: {$patient->name}"
            );

            DB::commit();

            return redirect()->route('patients.index')->with('success', 'Pasien berhasil didaftarkan: ' . $patient->medical_record_number);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating patient: ' . $e->getMessage());
            return back()->with('error', 'Gagal mendaftar pasien. Silakan coba lagi.')->withInput();
        }
    }

    /**
     * Show the form for editing the specified patient.
     */
    public function edit(Patient $patient)
    {
        $patient->load(['santriDetail', 'employeeDetail']);
        
        return Inertia::render('Patients/Edit', [
            'patient' => $patient,
        ]);
    }

    /**
     * Update the specified patient in storage.
     */
    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'nullable|string|max:20',
            'bpjs_number' => 'nullable|string|max:50',
            'date_of_birth' => 'nullable|date',
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'blood_type' => 'nullable|string|max:5',
            'allergies' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'emergency_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'rt' => 'nullable|string|max:5',
            'rw' => 'nullable|string|max:5',
            'kelurahan' => 'nullable|string|max:255',
            'kecamatan' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',

            // Santri Details
            'nis' => 'nullable|required_if:patient_type,santri|string|max:255',
            'class_level' => 'nullable|string|max:255',
            'dormitory_room' => 'nullable|string|max:255',
            'hometown' => 'nullable|string|max:255',
            'parent_phone' => 'nullable|string|max:20',

            // Employee Details
            'employee_id' => 'nullable|required_if:patient_type,karyawan|string|max:255',
            'position' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'join_date' => 'nullable|date',
        ]);

        try {
            DB::beginTransaction();

            $oldData = $patient->toArray();

            $patient->update([
                'name' => $validated['name'],
                'nik' => $validated['nik'],
                'bpjs_number' => $validated['bpjs_number'] ?? null,
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'blood_type' => $validated['blood_type'],
                'allergies' => $validated['allergies'],
                'phone' => $validated['phone'],
                'emergency_phone' => $validated['emergency_phone'],
                'address' => $validated['address'],
                'rt' => $validated['rt'],
                'rw' => $validated['rw'],
                'kelurahan' => $validated['kelurahan'],
                'kecamatan' => $validated['kecamatan'],
                'city' => $validated['city'],
            ]);

            if ($patient->patient_type === 'santri') {
                if ($patient->santriDetail) {
                    $patient->santriDetail->update([
                        'nis' => $validated['nis'],
                        'class_level' => $validated['class_level'],
                        'dormitory_room' => $validated['dormitory_room'],
                        'hometown' => $validated['hometown'],
                        'parent_phone' => $validated['parent_phone'],
                    ]);
                } else {
                    $patient->santriDetail()->create([
                        'nis' => $validated['nis'],
                        'class_level' => $validated['class_level'],
                        'dormitory_room' => $validated['dormitory_room'],
                        'hometown' => $validated['hometown'],
                        'parent_phone' => $validated['parent_phone'],
                    ]);
                }
            } elseif ($patient->patient_type === 'karyawan') {
                if ($patient->employeeDetail) {
                    $patient->employeeDetail->update([
                        'employee_id' => $validated['employee_id'],
                        'position' => $validated['position'],
                        'department' => $validated['department'],
                        'join_date' => $validated['join_date'],
                    ]);
                } else {
                    $patient->employeeDetail()->create([
                        'employee_id' => $validated['employee_id'],
                        'position' => $validated['position'],
                        'department' => $validated['department'],
                        'join_date' => $validated['join_date'],
                    ]);
                }
            }

            AuditLog::log(
                auth()->id(),
                'update',
                'Patient',
                $patient->id,
                $oldData,
                $patient->fresh()->toArray(),
                "Updated patient: {$patient->name}"
            );

            DB::commit();

            return redirect()->route('patients.index')->with('success', 'Data pasien berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating patient: ' . $e->getMessage());
            return back()->with('error', 'Gagal memperbarui pasien. Silakan coba lagi.');
        }
    }

    /**
     * Remove the specified patient from storage.
     */
    public function destroy(Patient $patient)
    {
        // Don't allow deletion if patient has visits
        // Wait, since we don't have strict foreign keys in DB to avoid MariaDB error, 
        // we check relations here.
        if (DB::table('visits')->where('patient_id', $patient->id)->exists()) {
            return back()->with('error', 'Pasien tidak dapat dihapus karena sudah memiliki riwayat kunjungan.');
        }

        try {
            DB::beginTransaction();
            
            $oldData = $patient->toArray();
            
            if ($patient->santriDetail) {
                $patient->santriDetail->delete();
            }
            if ($patient->employeeDetail) {
                $patient->employeeDetail->delete();
            }
            
            $patient->delete();

            AuditLog::log(
                auth()->id(),
                'delete',
                'Patient',
                $patient->id,
                $oldData,
                null,
                "Deleted patient: {$patient->name}"
            );

            DB::commit();

            return back()->with('success', 'Pasien berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting patient: ' . $e->getMessage());
            return back()->with('error', 'Gagal menghapus pasien. Silakan coba lagi.');
        }
    }
}
