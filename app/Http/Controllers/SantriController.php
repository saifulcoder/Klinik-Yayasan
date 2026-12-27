<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SantriController extends Controller
{
    public function index(Request $request)
    {
        $query = Patient::with(['santriDetail'])
            ->where('patient_type', 'santri');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('medical_record_number', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhereHas('santriDetail', function($sq) use ($search) {
                      $sq->where('nis', 'like', "%{$search}%")
                        ->orWhere('class_level', 'like', "%{$search}%")
                        ->orWhere('school_name', 'like', "%{$search}%")
                        ->orWhere('dormitory_room', 'like', "%{$search}%");
                  });
            });
        }

        $santri = $query->latest('updated_at')->paginate(10)->withQueryString();

        return Inertia::render('Santri/Index', [
            'santri' => $santri,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nis' => 'required|string|max:255|unique:patient_santri_details,nis',
            'nik' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => ['required', Rule::in(['L', 'P'])],
            'class_level' => 'nullable|string|max:255',
            'school_name' => 'nullable|string|max:255',
            'dormitory_room' => 'nullable|string|max:255',
            'hometown' => 'nullable|string|max:255',
            'parent_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'blood_type' => 'nullable|string|max:5',
            'allergies' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $patient = Patient::create([
                'medical_record_number' => Patient::generateMedicalRecordNumber(),
                'patient_type' => 'santri',
                'name' => $validated['name'],
                'nik' => $validated['nik'],
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'blood_type' => $validated['blood_type'],
                'allergies' => $validated['allergies'],
                'address' => $validated['address'],
            ]);

            $patient->santriDetail()->create([
                'nis' => $validated['nis'],
                'class_level' => $validated['class_level'],
                'school_name' => $validated['school_name'],
                'dormitory_room' => $validated['dormitory_room'],
                'hometown' => $validated['hometown'],
                'parent_phone' => $validated['parent_phone'],
            ]);

            AuditLog::record('create', 'Patient', $patient->id, null, $validated, "Menambah data santri baru: {$patient->name}");

            DB::commit();

            return back()->with('success', 'Data santri berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating santri: ' . $e->getMessage());
            return back()->with('error', 'Gagal menambah data santri.');
        }
    }

    public function update(Request $request, Patient $santri)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nis' => ['required', 'string', 'max:255', Rule::unique('patient_santri_details', 'nis')->ignore($santri->santriDetail->id)],
            'nik' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => ['required', Rule::in(['L', 'P'])],
            'class_level' => 'nullable|string|max:255',
            'school_name' => 'nullable|string|max:255',
            'dormitory_room' => 'nullable|string|max:255',
            'hometown' => 'nullable|string|max:255',
            'parent_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'blood_type' => 'nullable|string|max:5',
            'allergies' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $before = $santri->load('santriDetail')->toArray();

            $santri->update([
                'name' => $validated['name'],
                'nik' => $validated['nik'],
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'blood_type' => $validated['blood_type'],
                'allergies' => $validated['allergies'],
                'address' => $validated['address'],
            ]);

            $santri->santriDetail->update([
                'nis' => $validated['nis'],
                'class_level' => $validated['class_level'],
                'school_name' => $validated['school_name'],
                'dormitory_room' => $validated['dormitory_room'],
                'hometown' => $validated['hometown'],
                'parent_phone' => $validated['parent_phone'],
            ]);

            AuditLog::record('update', 'Patient', $santri->id, $before, $validated, "Memperbarui data santri: {$santri->name}");

            DB::commit();

            return back()->with('success', 'Data santri berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating santri: ' . $e->getMessage());
            return back()->with('error', 'Gagal memperbarui data santri.');
        }
    }

    public function destroy(Patient $santri)
    {
        if (DB::table('visits')->where('patient_id', $santri->id)->exists()) {
            return back()->with('error', 'Santri tidak dapat dihapus karena memiliki riwayat kunjungan.');
        }

        try {
            DB::beginTransaction();
            $before = $santri->load('santriDetail')->toArray();
            
            $santri->santriDetail->delete();
            $santri->delete();

            AuditLog::record('delete', 'Patient', $santri->id, $before, null, "Menghapus data santri: {$santri->name}");

            DB::commit();
            return back()->with('success', 'Data santri berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus data santri.');
        }
    }
}
