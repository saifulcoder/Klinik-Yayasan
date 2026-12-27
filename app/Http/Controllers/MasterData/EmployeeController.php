<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\PatientEmployeeDetail;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $employees = Patient::query()
            ->where('patient_type', 'karyawan')
            ->with('employeeDetail')
            ->when($request->search, fn($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('nik', 'like', "%{$s}%")
                  ->orWhereHas('employeeDetail', fn($ed) => $ed->where('employee_id', 'like', "%{$s}%"));
            }))
            ->when($request->department, fn($q, $d) => $q->whereHas('employeeDetail', fn($ed) => $ed->where('department', $d)))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        // Get distinct departments for filter
        $departments = PatientEmployeeDetail::select('department')
            ->distinct()
            ->whereNotNull('department')
            ->orderBy('department')
            ->pluck('department');

        return Inertia::render('MasterData/Employees/Index', [
            'employees' => $employees,
            'departments' => $departments,
            'filters' => $request->only('search', 'department'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:L,P',
            'blood_type' => 'nullable|string|max:5',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            // Employee details
            'employee_id' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'join_date' => 'nullable|date',
        ]);

        $patient = Patient::create([
            'medical_record_number' => Patient::generateMedicalRecordNumber(),
            'name' => $validated['name'],
            'nik' => $validated['nik'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'blood_type' => $validated['blood_type'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'patient_type' => 'karyawan',
        ]);

        $patient->employeeDetail()->create([
            'employee_id' => $validated['employee_id'] ?? null,
            'position' => $validated['position'] ?? null,
            'department' => $validated['department'] ?? null,
            'join_date' => $validated['join_date'] ?? null,
        ]);

        AuditLog::record('create', 'Employee', $patient->id, null, $validated);

        return redirect()->back()->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function update(Request $request, Patient $employee)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:L,P',
            'blood_type' => 'nullable|string|max:5',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'employee_id' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'join_date' => 'nullable|date',
        ]);

        $old = $employee->load('employeeDetail')->toArray();

        $employee->update([
            'name' => $validated['name'],
            'nik' => $validated['nik'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'blood_type' => $validated['blood_type'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        $employee->employeeDetail()->updateOrCreate(
            ['patient_id' => $employee->id],
            [
                'employee_id' => $validated['employee_id'] ?? null,
                'position' => $validated['position'] ?? null,
                'department' => $validated['department'] ?? null,
                'join_date' => $validated['join_date'] ?? null,
            ]
        );

        AuditLog::record('update', 'Employee', $employee->id, $old, $validated);

        return redirect()->back()->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Patient $employee)
    {
        $old = $employee->load('employeeDetail')->toArray();
        $employee->employeeDetail()->delete();
        $employee->delete();

        AuditLog::record('delete', 'Employee', $employee->id, $old);

        return redirect()->back()->with('success', 'Karyawan berhasil dihapus.');
    }
}
