<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\User;
use App\Models\Clinic;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $doctors = Doctor::query()
            ->with(['user:id,name,email,phone', 'clinic:id,name'])
            ->when($request->search, fn($q, $s) => $q->whereHas('user', fn($u) => $u->where('name', 'like', "%{$s}%")))
            ->when(session('active_clinic_id'), fn($q, $c) => $q->where('clinic_id', $c))
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Get users with doctor role who are not yet assigned as doctors
        $availableUsers = User::where('role', 'doctor')
            ->whereDoesntHave('doctor')
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        return Inertia::render('MasterData/Doctors/Index', [
            'doctors' => $doctors,
            'clinics' => Clinic::select('id', 'name')->orderBy('name')->get(),
            'availableUsers' => $availableUsers,
            'filters' => $request->only('search', 'clinic_id'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id|unique:doctors,user_id',
            'clinic_id' => 'required|exists:clinics,id',
            'sip_number' => 'nullable|string|max:255',
            'nik' => 'nullable|digits:16',
            'ihs_number' => 'nullable|string|max:64',
            'pcare_doctor_code' => 'nullable|string|max:32',
            'specialization' => 'nullable|string|max:255',
            'schedule_days' => 'nullable|string|max:255',
        ]);

        $doctor = Doctor::create($validated);

        AuditLog::record('create', 'Doctor', $doctor->id, null, $validated);

        return redirect()->back()->with('success', 'Dokter berhasil ditambahkan.');
    }

    public function update(Request $request, Doctor $doctor)
    {
        $validated = $request->validate([
            'clinic_id' => 'required|exists:clinics,id',
            'sip_number' => 'nullable|string|max:255',
            'nik' => 'nullable|digits:16',
            'ihs_number' => 'nullable|string|max:64',
            'pcare_doctor_code' => 'nullable|string|max:32',
            'specialization' => 'nullable|string|max:255',
            'schedule_days' => 'nullable|string|max:255',
        ]);

        $old = $doctor->toArray();
        $doctor->update($validated);

        AuditLog::record('update', 'Doctor', $doctor->id, $old, $validated);

        return redirect()->back()->with('success', 'Data dokter berhasil diperbarui.');
    }

    public function destroy(Doctor $doctor)
    {
        $old = $doctor->toArray();
        $doctor->delete();

        AuditLog::record('delete', 'Doctor', $doctor->id, $old);

        return redirect()->back()->with('success', 'Dokter berhasil dihapus.');
    }
}
