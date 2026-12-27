<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class SettingsController extends Controller
{
    /**
     * Display settings page.
     */
    public function index()
    {
        $clinicId = session('active_clinic_id');
        $clinic = $clinicId ? Clinic::find($clinicId) : null;

        return Inertia::render('Settings/Index', [
            'clinic' => $clinic,
            'auth_user' => auth()->user(),
        ]);
    }

    /**
     * Update user profile information.
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
        ]);

        $user->update($validated);

        AuditLog::record('update', 'User', $user->id, null, $validated, "Memperbarui profil mandiri");

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Update user password.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::record('update', 'User', auth()->id(), null, null, "Mengubah kata sandi mandiri");

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }

    /**
     * Update active clinic info (Manager/SuperAdmin).
     */
    public function updateClinic(Request $request)
    {
        if (!in_array(auth()->user()->role, ['super_admin', 'manager'])) {
            abort(403);
        }

        $clinicId = session('active_clinic_id');
        if (!$clinicId) return back()->with('error', 'Klinik tidak ditemukan.');

        $clinic = Clinic::findOrFail($clinicId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
        ]);

        $before = $clinic->only(['name', 'address', 'phone', 'email']);
        $clinic->update($validated);

        AuditLog::record('update', 'Clinic', $clinic->id, $before, $validated, "Memperbarui data klinik melalui Pengaturan");

        return back()->with('success', 'Informasi klinik berhasil diperbarui.');
    }
}
