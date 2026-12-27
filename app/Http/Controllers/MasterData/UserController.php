<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Clinic;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->with('clinic')
            ->when($request->search, fn($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            }))
            ->when($request->role, fn($q, $r) => $q->where('role', $r))
            ->when(session('active_clinic_id'), fn($q, $c) => $q->where('clinic_id', $c))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Users/Index', [
            'users' => $users,
            'clinics' => Clinic::select('id', 'name')->orderBy('name')->get(),
            'filters' => $request->only('search', 'role', 'clinic_id'),
            'roles' => [
                ['value' => 'super_admin', 'label' => 'Super Admin'],
                ['value' => 'manager', 'label' => 'Manajer'],
                ['value' => 'admin', 'label' => 'Admin Klinik'],
                ['value' => 'doctor', 'label' => 'Dokter'],
                ['value' => 'pharmacist', 'label' => 'Apoteker'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(['super_admin', 'manager', 'admin', 'doctor', 'pharmacist'])],
            'clinic_id' => 'nullable|exists:clinics,id',
            'phone' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        AuditLog::record('create', 'User', $user->id, null, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        return redirect()->back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role' => ['required', Rule::in(['super_admin', 'manager', 'admin', 'doctor', 'pharmacist'])],
            'clinic_id' => 'nullable|exists:clinics,id',
            'phone' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        $old = $user->only(['name', 'email', 'role', 'clinic_id', 'phone', 'is_active']);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        AuditLog::record('update', 'User', $user->id, $old, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        return redirect()->back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $old = $user->only(['name', 'email', 'role']);
        $user->delete();

        AuditLog::record('delete', 'User', $user->id, $old);

        return redirect()->back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
