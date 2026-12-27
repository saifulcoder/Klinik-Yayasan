<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use App\Models\MedicalRecord;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MedicalRecordController extends Controller
{
    /**
     * Show the form for creating or editing the medical record for a specific visit.
     */
    public function edit(Visit $visit)
    {
        // Ensure the visit belongs to the active clinic
        if ($visit->clinic_id !== session('active_clinic_id')) {
            return redirect()->route('visits.index')->with('error', 'Akses ditolak. Pasien berbeda klinik.');
        }

        // Admin cannot serve or access medical records
        if (auth()->user()->role === 'admin') {
            return redirect()->route('visits.index')->with('error', 'Admin tidak memiliki hak akses untuk melayani pasien.');
        }

        // Load relations
        $visit->load(['patient', 'patient.santriDetail', 'patient.employeeDetail', 'doctor.user', 'medicalRecord', 'prescription.items.medicine', 'prescription.items.medicineStock']);

        // Past history of the same patient
        $history = MedicalRecord::with(['visit.doctor.user', 'visit.prescription.items.medicine'])
            ->where('patient_id', $visit->patient_id)
            ->where('visit_id', '!=', $visit->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('MedicalRecords/Edit', [
            'visit' => $visit,
            'history' => $history,
            'icd10List' => [] // can be loaded async or we skip full ICD-10 table and let doctors type freely/autocomplete if there was an API. Let's do simple text for the scope.
        ]);
    }

    /**
     * Store or Update the medical record
     */
    public function store(Request $request, Visit $visit)
    {
        if ($visit->clinic_id !== session('active_clinic_id')) {
            return redirect()->route('visits.index')->with('error', 'Akses ditolak.');
        }

        if (auth()->user()->role === 'admin') {
            return redirect()->route('visits.index')->with('error', 'Akses ditolak.');
        }

        $validated = $request->validate([
            'subjective' => 'nullable|string',
            'objective' => 'nullable|string',
            'assessment' => 'nullable|string',
            'plan' => 'nullable|string',
            'icd10_code' => 'nullable|string|max:50',
            'icd10_description' => 'nullable|string|max:255',
            'blood_pressure_systolic' => 'nullable|integer|min:0',
            'blood_pressure_diastolic' => 'nullable|integer|min:0',
            'heart_rate' => 'nullable|integer|min:0',
            'temperature' => 'nullable|numeric|min:20|max:45',
            'weight' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'oxygen_saturation' => 'nullable|integer|min:0|max:100',
            'follow_up_date' => 'nullable|date',
            'follow_up_notes' => 'nullable|string',
        ]);

        // If the visit wasn't assigned to a doctor strictly yet, and a doctor is logged in
        $doctorId = $visit->doctor_id;
        if (!$doctorId && auth()->user()->role === 'doctor' && auth()->user()->doctor) {
            $doctorId = auth()->user()->doctor->id;
            $visit->update(['doctor_id' => $doctorId]);
        }
        
        // Find existing record or create new instance mapped to visit
        $record = MedicalRecord::firstOrNew(['visit_id' => $visit->id]);
        
        $oldData = $record->exists ? $record->toArray() : null;

        $record->patient_id = $visit->patient_id;
        $record->doctor_id = $doctorId; 
        
        // Fill data
        $record->fill($validated);
        $record->save();

        // Update Visit Status to Done
        $visitOld = $visit->toArray();
        $visit->update(['status' => 'done']);

        AuditLog::log(
            auth()->id(),
            $oldData ? 'update' : 'create',
            'MedicalRecord',
            $record->id,
            $oldData,
            $record->toArray(),
            "Menyimpan rekam medis untuk antrean {$visit->queue_number} (RM: {$visit->patient->medical_record_number})"
        );

        return redirect()->route('visits.index')->with('success', 'Rekam Medis berhasil disimpan dan antrean diselesaikan.');
    }
}
